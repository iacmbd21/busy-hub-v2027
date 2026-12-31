<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class WithdrawalService
{
    private PDO $db;
    private CustomerWalletService $wallet;
    private CommissionSettingsService $settings;
    private BinaryNetworkService $network;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->wallet = new CustomerWalletService();
        $this->settings = new CommissionSettingsService();
        $this->network = new BinaryNetworkService();
    }

    public function request(
        int $customerId,
        float $amount,
        string $method,
        string $account,
        ?string $bankInfo = null
    ): array {
        $profile = $this->network->ensureProfile($customerId);
        if (($profile['account_status'] ?? '') !== 'active') {
            throw new RuntimeException('Only active customers can request withdrawals.');
        }
        if ($amount <= 0) {
            throw new RuntimeException('Withdrawal amount must be greater than zero.');
        }
        $min = $this->settings->getFloat('min_withdrawal_amount', 500);
        $max = $this->settings->getFloat('max_withdrawal_amount', 100000);
        if ($amount < $min) {
            throw new RuntimeException('Minimum withdrawal is ৳' . number_format($min, 2));
        }
        if ($amount > $max) {
            throw new RuntimeException('Maximum withdrawal is ৳' . number_format($max, 2));
        }
        if (!in_array($method, ['bkash', 'nagad', 'bank_transfer', 'other'], true)) {
            throw new RuntimeException('Unsupported payment method.');
        }
        $account = trim($account);
        if ($account === '') {
            throw new RuntimeException('Payment account is required.');
        }

        $feePercent = $this->settings->getFloat('withdrawal_fee_percent', 0);
        $feeFixed = $this->settings->getFloat('withdrawal_fee_fixed', 0);
        $fee = round(($amount * $feePercent / 100) + $feeFixed, 2);
        $net = round($amount - $fee, 2);
        if ($net <= 0) {
            throw new RuntimeException('Net payout after fees must be greater than zero.');
        }

        $wallet = $this->wallet->get($customerId);
        if ($amount > (float) $wallet['available_balance']) {
            throw new RuntimeException('Requested amount exceeds available wallet balance.');
        }

        $ref = 'WD' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO withdrawal_requests
                 (withdrawal_reference, customer_id, requested_amount, fee_amount, net_amount,
                  payment_method, payment_account, bank_information, reserved_amount, withdrawal_status)
                 VALUES (?,?,?,?,?,?,?,?,?,\'requested\')'
            )->execute([
                $ref, $customerId, $amount, $fee, $net,
                $method, $account, $bankInfo, $amount,
            ]);
            $withdrawalId = (int) $this->db->lastInsertId();

            $this->wallet->reserve(
                $customerId,
                $amount,
                'Withdrawal reservation ' . $ref,
                'withdrawal_request',
                $withdrawalId
            );

            $this->notifyAdmins($withdrawalId, $amount, $customerId);
            $this->notifyCustomer($customerId, 'withdrawal_submitted', 'Withdrawal submitted',
                'Your withdrawal request ' . $ref . ' for ৳' . number_format($amount, 2) . ' is under review.',
                $withdrawalId);

            $this->db->commit();
            return $this->find($withdrawalId) ?? [];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function approve(int $withdrawalId, int $adminId, ?string $remarks = null): void
    {
        $this->transition($withdrawalId, ['requested', 'under_review'], 'approved', $adminId, $remarks);
        $w = $this->find($withdrawalId);
        if ($w) {
            $this->notifyCustomer((int) $w['customer_id'], 'withdrawal_approved', 'Withdrawal approved',
                'Withdrawal ' . $w['withdrawal_reference'] . ' was approved and will be processed.', $withdrawalId);
        }
    }

    public function reject(int $withdrawalId, int $adminId, string $remarks): void
    {
        $this->db->beginTransaction();
        try {
            $w = $this->lock($withdrawalId);
            if (!in_array($w['withdrawal_status'], ['requested', 'under_review', 'approved'], true)) {
                throw new RuntimeException('Withdrawal cannot be rejected in its current status.');
            }
            $this->wallet->releaseReservation(
                (int) $w['customer_id'],
                (float) $w['reserved_amount'],
                'Withdrawal rejected ' . $w['withdrawal_reference'],
                'withdrawal_request',
                $withdrawalId
            );
            $this->db->prepare(
                'UPDATE withdrawal_requests SET withdrawal_status = \'rejected\', reviewed_by = ?, reviewed_at = NOW(), admin_remarks = ?
                 WHERE id = ?'
            )->execute([$adminId, $remarks, $withdrawalId]);
            $this->notifyCustomer((int) $w['customer_id'], 'withdrawal_rejected', 'Withdrawal rejected',
                'Withdrawal ' . $w['withdrawal_reference'] . ' was rejected. Reserved funds were released.', $withdrawalId);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function markProcessing(int $withdrawalId, int $adminId): void
    {
        $this->transition($withdrawalId, ['approved'], 'processing', $adminId, null);
    }

    public function recordPayment(
        int $withdrawalId,
        int $adminId,
        string $paymentReference,
        ?string $transactionNumber = null,
        ?string $remarks = null,
        bool $success = true
    ): void {
        $this->db->beginTransaction();
        try {
            $w = $this->lock($withdrawalId);
            if (!in_array($w['withdrawal_status'], ['approved', 'processing'], true)) {
                throw new RuntimeException('Withdrawal is not ready for payment recording.');
            }
            $status = $success ? 'success' : 'failed';
            $this->db->prepare(
                'INSERT INTO withdrawal_payments
                 (withdrawal_id, payment_reference, payment_method, paid_amount, payment_status,
                  transaction_number, processed_by, remarks)
                 VALUES (?,?,?,?,?,?,?,?)'
            )->execute([
                $withdrawalId,
                $paymentReference,
                $w['payment_method'],
                $w['net_amount'],
                $status,
                $transactionNumber,
                $adminId,
                $remarks,
            ]);

            if ($success) {
                $this->wallet->finalizeWithdrawalDebit(
                    (int) $w['customer_id'],
                    (float) $w['reserved_amount'],
                    'Withdrawal paid ' . $w['withdrawal_reference'],
                    'withdrawal_request',
                    $withdrawalId,
                    $adminId
                );
                $this->db->prepare(
                    'UPDATE withdrawal_requests SET withdrawal_status = \'paid\', reviewed_by = ?, reviewed_at = NOW(), admin_remarks = COALESCE(?, admin_remarks)
                     WHERE id = ?'
                )->execute([$adminId, $remarks, $withdrawalId]);
                $this->notifyCustomer((int) $w['customer_id'], 'withdrawal_paid', 'Withdrawal paid',
                    'Payment for ' . $w['withdrawal_reference'] . ' was completed.', $withdrawalId);
            } else {
                $this->wallet->releaseReservation(
                    (int) $w['customer_id'],
                    (float) $w['reserved_amount'],
                    'Withdrawal payment failed ' . $w['withdrawal_reference'],
                    'withdrawal_request',
                    $withdrawalId
                );
                $this->db->prepare(
                    'UPDATE withdrawal_requests SET withdrawal_status = \'failed\', reviewed_by = ?, reviewed_at = NOW(), admin_remarks = ?
                     WHERE id = ?'
                )->execute([$adminId, $remarks ?: 'Payment failed', $withdrawalId]);
                $this->notifyCustomer((int) $w['customer_id'], 'withdrawal_failed', 'Withdrawal payment failed',
                    'Payment for ' . $w['withdrawal_reference'] . ' failed. Reserved funds were released.', $withdrawalId);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT wr.*, u.full_name, u.email, u.mobile
             FROM withdrawal_requests wr
             INNER JOIN users u ON u.id = wr.customer_id
             WHERE wr.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array> */
    public function forCustomer(int $customerId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM withdrawal_requests WHERE customer_id = ? ORDER BY requested_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    /** @return list<array> */
    public function listAll(?string $status = null, int $limit = 100): array
    {
        $sql = 'SELECT wr.*, u.full_name, u.mobile
                FROM withdrawal_requests wr
                INNER JOIN users u ON u.id = wr.customer_id';
        $params = [];
        if ($status) {
            $sql .= ' WHERE wr.withdrawal_status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY wr.requested_at DESC LIMIT ' . (int) $limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function transition(int $id, array $from, string $to, int $adminId, ?string $remarks): void
    {
        $placeholders = implode(',', array_fill(0, count($from), '?'));
        $params = array_merge([$to, $adminId, $remarks], $from, [$id]);
        $stmt = $this->db->prepare(
            "UPDATE withdrawal_requests
             SET withdrawal_status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_remarks = COALESCE(?, admin_remarks)
             WHERE withdrawal_status IN ($placeholders) AND id = ?"
        );
        $stmt->execute($params);
        if ($stmt->rowCount() < 1) {
            throw new RuntimeException('Invalid withdrawal status transition.');
        }
    }

    private function lock(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM withdrawal_requests WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Withdrawal not found.');
        }
        return $row;
    }

    private function notifyCustomer(int $userId, string $type, string $title, string $message, int $relatedId): void
    {
        $this->db->prepare(
            'INSERT INTO binary_notifications (user_id, notification_type, title, message, related_type, related_id)
             VALUES (?,?,?,?,\'withdrawal\',?)'
        )->execute([$userId, $type, $title, $message, $relatedId]);
    }

    private function notifyAdmins(int $withdrawalId, float $amount, int $customerId): void
    {
        $admins = $this->db->query(
            "SELECT id FROM users WHERE user_type IN ('admin','system_admin') AND status = 'active' AND deleted_at IS NULL"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $adminId) {
            $this->db->prepare(
                'INSERT INTO binary_notifications (user_id, notification_type, title, message, related_type, related_id)
                 VALUES (?,?,?,?,\'withdrawal\',?)'
            )->execute([
                (int) $adminId,
                'withdrawal_request',
                'New withdrawal request',
                'Customer #' . $customerId . ' requested ৳' . number_format($amount, 2),
                $withdrawalId,
            ]);
        }
    }
}
