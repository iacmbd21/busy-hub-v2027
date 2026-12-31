<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class PersonalCommissionService
{
    private PDO $db;
    private CommissionSettingsService $settings;
    private BinaryNetworkService $network;
    private BinaryVolumeService $volume;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->settings = new CommissionSettingsService();
        $this->network = new BinaryNetworkService();
        $this->volume = new BinaryVolumeService();
    }

    public function calculateForOrder(int $orderId): ?array
    {
        if(!$this->settings->getBool('personal_commission_enabled',false)){return null;}
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order || !$this->volume->isEligibleOrder($order)) {
            return null;
        }

        $customerId = (int) $order['customer_id'];
        $this->network->ensureProfile($customerId);

        $existing = $this->db->prepare(
            'SELECT id FROM personal_commissions WHERE customer_id = ? AND order_id = ? LIMIT 1'
        );
        $existing->execute([$customerId, $orderId]);
        if ($existing->fetchColumn()) {
            return null;
        }

        $eligible = $this->volume->netEligibleAmount($order);
        $mode = $this->settings->get('personal_commission_mode', 'above_target');
        $target = $this->settings->getFloat('personal_sales_target', 100000);
        $rate = $this->settings->getFloat('personal_commission_rate', 5.0);
        $version = $this->settings->currentVersion('personal_commission_rate');

        // For per-order calculation with "above_target", use month-to-date progress.
        $mtdBefore = $this->monthToDateSales($customerId, $orderId);
        $mtdAfter = $mtdBefore + $eligible;

        if ($mode === 'above_target') {
            $commissionable = max(0, $mtdAfter - $target) - max(0, $mtdBefore - $target);
        } elseif ($mode === 'total_if_target_met') {
            $commissionable = ($mtdAfter >= $target) ? $eligible : 0.0;
        } else {
            $commissionable = $eligible;
        }
        $commissionable = round($commissionable, 2);
        $amount = round($commissionable * ($rate / 100), 2);

        if ($amount <= 0 && $commissionable <= 0) {
            // Still record zero? Skip zero noise.
            return null;
        }

        $ref = 'PC' . date('Ymd') . strtoupper(bin2hex(random_bytes(4)));
        $this->db->prepare(
            'INSERT INTO personal_commissions
             (commission_reference, customer_id, order_id, calculation_period,
              eligible_sales_amount, sales_target, commissionable_amount, commission_rate,
              commission_amount, commission_status, settings_version)
             VALUES (?,?,?,CURDATE(),?,?,?,?,?,\'available\',?)'
        )->execute([
            $ref, $customerId, $orderId,
            $eligible, $target, $commissionable, $rate, $amount, $version,
        ]);
        $id = (int) $this->db->lastInsertId();

        $this->db->prepare(
            'INSERT INTO binary_notifications (user_id, notification_type, title, message, related_type, related_id)
             VALUES (?,?,?,?,?,?)'
        )->execute([
            $customerId,
            'personal_commission_calculated',
            'Personal commission calculated',
            'Personal commission of ৳' . number_format($amount, 2) . ' is available to claim.',
            'personal_commission',
            $id,
        ]);

        $stmt = $this->db->prepare('SELECT * FROM personal_commissions WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function calculatePendingOrders(?int $sinceDays = 30): int
    {
        $stmt = $this->db->prepare(
            'SELECT o.id FROM orders o
             LEFT JOIN personal_commissions pc ON pc.order_id = o.id
             WHERE pc.id IS NULL
               AND o.payment_status IN (\'paid\',\'partially_refunded\')
               AND o.order_status NOT IN (\'cancelled\',\'refunded\',\'returned\')
               AND o.placed_at >= DATE_SUB(NOW(), INTERVAL ? DAY)'
        );
        $stmt->execute([$sinceDays ?? 30]);
        $n = 0;
        foreach ($stmt->fetchAll() as $row) {
            if ($this->calculateForOrder((int) $row['id'])) {
                $n++;
            }
        }
        return $n;
    }

    /** @return list<array> */
    public function history(int $customerId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM personal_commissions WHERE customer_id = ? ORDER BY calculated_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    /** @return list<array> */
    public function unclaimed(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM personal_commissions
             WHERE customer_id = ? AND commission_status IN (\'calculated\',\'available\')
               AND commission_amount > 0
             ORDER BY calculated_at ASC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function monthToDateSales(int $customerId, ?int $excludeOrderId = null): float
    {
        $sql = 'SELECT COALESCE(SUM(total_amount - tax_amount - shipping_amount),0)
                FROM orders
                WHERE customer_id = ?
                  AND payment_status IN (\'paid\',\'partially_refunded\')
                  AND order_status NOT IN (\'cancelled\',\'refunded\',\'returned\')
                  AND MONTH(placed_at) = MONTH(CURDATE()) AND YEAR(placed_at) = YEAR(CURDATE())';
        $params = [$customerId];
        if ($excludeOrderId) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeOrderId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }
}
