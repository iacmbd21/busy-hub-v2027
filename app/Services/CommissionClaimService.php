<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class CommissionClaimService
{
    private PDO $db;
    private CustomerWalletService $wallet;
    private CommissionSettingsService $settings;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->wallet = new CustomerWalletService();
        $this->settings = new CommissionSettingsService();
    }

    public function claim(int $customerId, string $type, int $commissionId): array
    {
        if (!in_array($type, ['personal', 'binary', 'sales_margin'], true)) {
            throw new RuntimeException('Invalid commission type.');
        }

        $holdingHours = $type === 'sales_margin' ? 0 : $this->settings->getInt('claim_holding_hours', 0);
        $table = match ($type) {
            'personal' => 'personal_commissions',
            'binary' => 'binary_commissions',
            'sales_margin' => 'order_margin_commissions',
        };
        $walletType = $type === 'binary' ? 'binary_commission_credit' : 'personal_commission_credit';

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM {$table} WHERE id = ? AND customer_id = ? FOR UPDATE"
            );
            $stmt->execute([$commissionId, $customerId]);
            $commission = $stmt->fetch();
            if (!$commission) {
                throw new RuntimeException('Commission record not found.');
            }
            if (!in_array($commission['commission_status'], ['calculated', 'available'], true)) {
                throw new RuntimeException('Commission is not available to claim.');
            }
            if ((float) $commission['commission_amount'] <= 0) {
                throw new RuntimeException('Commission amount is zero.');
            }
            if ($holdingHours > 0) {
                $eligibleAt = strtotime($commission['calculated_at']) + ($holdingHours * 3600);
                if (time() < $eligibleAt) {
                    throw new RuntimeException('Commission is still in the holding period.');
                }
            }

            $dup = $this->db->prepare(
                'SELECT id FROM commission_claims WHERE commission_type = ? AND commission_id = ? LIMIT 1'
            );
            $dup->execute([$type, $commissionId]);
            if ($dup->fetchColumn()) {
                throw new RuntimeException('This commission has already been claimed.');
            }

            $this->db->prepare(
                "UPDATE {$table} SET commission_status = 'claim_processing' WHERE id = ? AND commission_status IN ('calculated','available')"
            )->execute([$commissionId]);

            $amount = (float) $commission['commission_amount'];
            $claimRef = 'CL' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

            $this->db->prepare(
                'INSERT INTO commission_claims
                 (claim_reference, customer_id, commission_type, commission_id, claimed_amount, claim_status)
                 VALUES (?,?,?,?,?,\'processing\')'
            )->execute([$claimRef, $customerId, $type, $commissionId, $amount]);
            $claimId = (int) $this->db->lastInsertId();

            $txId = $this->wallet->credit(
                $customerId,
                $amount,
                $walletType,
                ucfirst($type) . ' commission claim ' . ($commission['commission_reference'] ?? ''),
                'commission_claim',
                $claimId,
                $customerId
            );

            $this->db->prepare(
                'UPDATE commission_claims SET claim_status = \'completed\', wallet_transaction_id = ? WHERE id = ?'
            )->execute([$txId, $claimId]);

            $this->db->prepare(
                "UPDATE {$table} SET commission_status = 'claimed', claimed_at = NOW() WHERE id = ?"
            )->execute([$commissionId]);

            $this->db->prepare(
                'INSERT INTO binary_notifications (user_id, notification_type, title, message, related_type, related_id)
                 VALUES (?,?,?,?,?,?)'
            )->execute([
                $customerId,
                'commission_claimed',
                'Commission claimed',
                '৳' . number_format($amount, 2) . ' was credited to your wallet.',
                'commission_claim',
                $claimId,
            ]);

            $this->db->commit();
            return ['claim_id' => $claimId, 'amount' => $amount, 'reference' => $claimRef];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function claimAll(int $customerId): array
    {
        $personal = (new PersonalCommissionService())->unclaimed($customerId);
        $binary = (new BinaryCommissionService())->unclaimed($customerId);
        $salesMargin = (new OrderMarginCommissionService())->unclaimed($customerId);
        $results = [];
        $errors = [];

        foreach ($personal as $row) {
            try {
                $results[] = $this->claim($customerId, 'personal', (int) $row['id']);
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
        foreach ($binary as $row) {
            try {
                $results[] = $this->claim($customerId, 'binary', (int) $row['id']);
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
        foreach ($salesMargin as $row) {
            try {
                $results[] = $this->claim($customerId, 'sales_margin', (int) $row['id']);
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        return [
            'claimed' => $results,
            'total' => array_sum(array_column($results, 'amount')),
            'errors' => $errors,
        ];
    }

    /** @return list<array> */
    public function history(int $customerId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM commission_claims WHERE customer_id = ? ORDER BY claimed_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }
}
