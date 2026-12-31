<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class CustomerWalletService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function ensure(int $customerId): array
    {
        $this->db->prepare('INSERT IGNORE INTO customer_wallets (customer_id) VALUES (?)')->execute([$customerId]);
        $stmt = $this->db->prepare('SELECT * FROM customer_wallets WHERE customer_id = ? LIMIT 1');
        $stmt->execute([$customerId]);
        return $stmt->fetch() ?: [];
    }

    public function get(int $customerId): array
    {
        return $this->ensure($customerId);
    }

    public function credit(
        int $customerId,
        float $amount,
        string $type,
        string $description,
        string $sourceType,
        int $sourceId,
        ?int $createdBy = null
    ): int {
        if ($amount <= 0) {
            throw new RuntimeException('Credit amount must be greater than zero.');
        }
        $wallet = $this->ensure($customerId);
        $before = (float) $wallet['available_balance'];
        $after = round($before + $amount, 2);
        $reserved = (float) $wallet['reserved_balance'];
        $ref = 'WT' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        $this->db->prepare(
            'UPDATE customer_wallets SET
               available_balance = ?,
               total_credited = total_credited + ?,
               last_transaction_at = NOW()
             WHERE customer_id = ?'
        )->execute([$after, $amount, $customerId]);

        $this->db->prepare(
            'INSERT INTO customer_wallet_transactions
             (transaction_reference, customer_id, transaction_type, credit_amount, debit_amount,
              balance_before, balance_after, reserved_before, reserved_after, source_type, source_id, description, created_by)
             VALUES (?,?,?,?,0,?,?,?,?,?,?,?,?)'
        )->execute([
            $ref, $customerId, $type, $amount,
            $before, $after, $reserved, $reserved,
            $sourceType, $sourceId, $description, $createdBy,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function reserve(int $customerId, float $amount, string $description, string $sourceType, int $sourceId): int
    {
        $wallet = $this->ensure($customerId);
        $available = (float) $wallet['available_balance'];
        if ($amount <= 0 || $amount > $available) {
            throw new RuntimeException('Insufficient available wallet balance.');
        }
        $before = $available;
        $after = round($available - $amount, 2);
        $reservedBefore = (float) $wallet['reserved_balance'];
        $reservedAfter = round($reservedBefore + $amount, 2);
        $ref = 'WT' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        $this->db->prepare(
            'UPDATE customer_wallets SET available_balance = ?, reserved_balance = ?, last_transaction_at = NOW()
             WHERE customer_id = ? AND available_balance >= ?'
        )->execute([$after, $reservedAfter, $customerId, $amount]);
        if ($this->rowCount() < 1) {
            throw new RuntimeException('Could not reserve funds. Balance may have changed.');
        }

        $this->db->prepare(
            'INSERT INTO customer_wallet_transactions
             (transaction_reference, customer_id, transaction_type, credit_amount, debit_amount,
              balance_before, balance_after, reserved_before, reserved_after, source_type, source_id, description)
             VALUES (?,?,\'withdrawal_reservation\',0,?,?,?,?,?,?,?,?)'
        )->execute([
            $ref, $customerId, $amount, $before, $after, $reservedBefore, $reservedAfter,
            $sourceType, $sourceId, $description,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function releaseReservation(int $customerId, float $amount, string $description, string $sourceType, int $sourceId): int
    {
        $wallet = $this->ensure($customerId);
        $reservedBefore = (float) $wallet['reserved_balance'];
        if ($amount <= 0 || $amount > $reservedBefore) {
            throw new RuntimeException('Invalid reserved amount to release.');
        }
        $availableBefore = (float) $wallet['available_balance'];
        $availableAfter = round($availableBefore + $amount, 2);
        $reservedAfter = round($reservedBefore - $amount, 2);
        $ref = 'WT' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        $this->db->prepare(
            'UPDATE customer_wallets SET available_balance = ?, reserved_balance = ?, last_transaction_at = NOW()
             WHERE customer_id = ? AND reserved_balance >= ?'
        )->execute([$availableAfter, $reservedAfter, $customerId, $amount]);

        $this->db->prepare(
            'INSERT INTO customer_wallet_transactions
             (transaction_reference, customer_id, transaction_type, credit_amount, debit_amount,
              balance_before, balance_after, reserved_before, reserved_after, source_type, source_id, description)
             VALUES (?,?,\'withdrawal_release\',?,0,?,?,?,?,?,?,?)'
        )->execute([
            $ref, $customerId, $amount, $availableBefore, $availableAfter, $reservedBefore, $reservedAfter,
            $sourceType, $sourceId, $description,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function finalizeWithdrawalDebit(int $customerId, float $amount, string $description, string $sourceType, int $sourceId, ?int $createdBy = null): int
    {
        $wallet = $this->ensure($customerId);
        $reservedBefore = (float) $wallet['reserved_balance'];
        if ($amount <= 0 || $amount > $reservedBefore) {
            throw new RuntimeException('Invalid reserved amount for payout debit.');
        }
        $available = (float) $wallet['available_balance'];
        $reservedAfter = round($reservedBefore - $amount, 2);
        $ref = 'WT' . date('YmdHis') . strtoupper(bin2hex(random_bytes(3)));

        $this->db->prepare(
            'UPDATE customer_wallets SET
               reserved_balance = ?,
               total_withdrawn = total_withdrawn + ?,
               last_transaction_at = NOW()
             WHERE customer_id = ? AND reserved_balance >= ?'
        )->execute([$reservedAfter, $amount, $customerId, $amount]);

        $this->db->prepare(
            'INSERT INTO customer_wallet_transactions
             (transaction_reference, customer_id, transaction_type, credit_amount, debit_amount,
              balance_before, balance_after, reserved_before, reserved_after, source_type, source_id, description, created_by)
             VALUES (?,?,\'withdrawal_payment_debit\',0,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $ref, $customerId, $amount, $available, $available, $reservedBefore, $reservedAfter,
            $sourceType, $sourceId, $description, $createdBy,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** @return list<array> */
    public function transactions(int $customerId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM customer_wallet_transactions WHERE customer_id = ? ORDER BY created_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    private function rowCount(): int
    {
        return (int) $this->db->query('SELECT ROW_COUNT()')->fetchColumn();
    }
}
