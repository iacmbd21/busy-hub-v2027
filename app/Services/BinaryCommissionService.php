<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class BinaryCommissionService
{
    private PDO $db;
    private CommissionSettingsService $settings;
    private BinaryVolumeService $volume;
    private BinaryNetworkService $network;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->settings = new CommissionSettingsService();
        $this->volume = new BinaryVolumeService();
        $this->network = new BinaryNetworkService();
    }

    public function calculateForCustomer(int $customerId): ?array
    {
        if(!$this->settings->getBool('binary_sales_enabled',false)){return null;}
        $profile = $this->network->ensureProfile($customerId);
        if (($profile['account_status'] ?? '') !== 'active') {
            return null;
        }
        $rate = $this->settings->getFloat('binary_sales_rate', 0.0);
        if($rate<=0){return null;}

        if ($this->settings->getBool('binary_requires_personal_eligibility', false)) {
            $personalSales = $this->periodPersonalEligibleSales($customerId);
            $target = $this->settings->getFloat('personal_sales_target', 100000);
            if ($personalSales < $target) {
                return null;
            }
        }

        $balances = $this->volume->getBalances($customerId);
        $new = $this->volume->unprocessedVolume($customerId);
        $leftPrev = (float) $balances['left_carry_forward'];
        $rightPrev = (float) $balances['right_carry_forward'];
        $leftNew = (float) $new['left'];
        $rightNew = (float) $new['right'];

        $leftAvailable = $leftPrev + $leftNew;
        $rightAvailable = $rightPrev + $rightNew;

        if ($leftAvailable <= 0 && $rightAvailable <= 0) {
            return null;
        }
        if ($leftNew <= 0 && $rightNew <= 0 && min($leftAvailable, $rightAvailable) <= 0) {
            // No new volume and nothing to match
            return null;
        }

        $matched = min($leftAvailable, $rightAvailable);
        if ($matched <= 0 && $leftNew <= 0 && $rightNew <= 0) {
            return null;
        }

        // Even if matched is 0, we may still need to roll new volume into carry-forward
        $commissionAmount = round($matched * ($rate / 100), 2);
        $leftRemaining = round($leftAvailable - $matched, 2);
        $rightRemaining = round($rightAvailable - $matched, 2);
        $settingsVersion = $this->settings->currentVersion('binary_sales_rate');
        $ref = 'BC' . date('Ymd') . strtoupper(bin2hex(random_bytes(4)));

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO binary_commissions
                 (commission_reference, customer_id, calculation_period,
                  left_previous_balance, right_previous_balance, left_new_sales, right_new_sales,
                  left_available_volume, right_available_volume, matched_volume, commission_rate,
                  commission_amount, left_remaining_balance, right_remaining_balance,
                  commission_status, settings_version)
                 VALUES (?,?,CURDATE(),?,?,?,?,?,?,?,?,?,?,?,\'available\',?)'
            )->execute([
                $ref, $customerId,
                $leftPrev, $rightPrev, $leftNew, $rightNew,
                $leftAvailable, $rightAvailable, $matched, $rate,
                $commissionAmount, $leftRemaining, $rightRemaining,
                $settingsVersion,
            ]);
            $calculationId = (int) $this->db->lastInsertId();

            $this->db->prepare(
                'UPDATE binary_volume_balances SET
                   left_carry_forward = ?,
                   right_carry_forward = ?,
                   left_total_volume = left_total_volume + ?,
                   right_total_volume = right_total_volume + ?,
                   total_matched_volume = total_matched_volume + ?,
                   last_calculation_id = ?
                 WHERE customer_id = ?'
            )->execute([
                $leftRemaining, $rightRemaining,
                $leftNew, $rightNew, $matched,
                $calculationId, $customerId,
            ]);

            $this->db->prepare(
                'INSERT INTO binary_volume_ledger
                 (customer_id, calculation_id, left_before, right_before, left_new_sales, right_new_sales,
                  matched_volume, left_after, right_after, entry_type, note)
                 VALUES (?,?,?,?,?,?,?,?,?,\'calculation\',?)'
            )->execute([
                $customerId, $calculationId, $leftPrev, $rightPrev, $leftNew, $rightNew,
                $matched, $leftRemaining, $rightRemaining,
                'Binary matching calculation ' . $ref,
            ]);

            $this->volume->markVolumeProcessed($customerId, $calculationId);

            $this->db->commit();

            if ($commissionAmount > 0) {
                $this->notify($customerId, 'binary_commission_calculated', 'Binary commission calculated',
                    'Your binary commission of ৳' . number_format($commissionAmount, 2) . ' is available to claim.',
                    'binary_commission', $calculationId);
            }

            return $this->find($calculationId);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function calculateAll(): array
    {
        $ids = $this->db->query(
            'SELECT DISTINCT customer_id FROM binary_sales_volume
             WHERE eligibility_status = \'eligible\' AND processed_at IS NULL
             UNION
             SELECT customer_id FROM binary_volume_balances
             WHERE left_carry_forward > 0 AND right_carry_forward > 0'
        )->fetchAll(PDO::FETCH_COLUMN);

        $created = [];
        foreach ($ids as $id) {
            $row = $this->calculateForCustomer((int) $id);
            if ($row && (float) $row['commission_amount'] > 0) {
                $created[] = $row;
            } elseif ($row) {
                $created[] = $row; // carry-forward updates still count
            }
        }
        return $created;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM binary_commissions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array> */
    public function history(int $customerId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM binary_commissions WHERE customer_id = ? ORDER BY calculated_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    /** @return list<array> */
    public function unclaimed(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM binary_commissions
             WHERE customer_id = ? AND commission_status IN (\'calculated\',\'available\')
               AND commission_amount > 0
             ORDER BY calculated_at ASC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    private function periodPersonalEligibleSales(int $customerId): float
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(total_amount - tax_amount - shipping_amount),0)
             FROM orders
             WHERE customer_id = ?
               AND payment_status IN (\'paid\',\'partially_refunded\')
               AND order_status NOT IN (\'cancelled\',\'refunded\',\'returned\')
               AND MONTH(placed_at) = MONTH(CURDATE()) AND YEAR(placed_at) = YEAR(CURDATE())'
        );
        $stmt->execute([$customerId]);
        return (float) $stmt->fetchColumn();
    }

    private function notify(int $userId, string $type, string $title, string $message, string $relatedType, int $relatedId): void
    {
        $this->db->prepare(
            'INSERT INTO binary_notifications (user_id, notification_type, title, message, related_type, related_id)
             VALUES (?,?,?,?,?,?)'
        )->execute([$userId, $type, $title, $message, $relatedType, $relatedId]);
    }
}
