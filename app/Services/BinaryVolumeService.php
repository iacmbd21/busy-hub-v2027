<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class BinaryVolumeService
{
    private PDO $db;
    private CommissionSettingsService $settings;
    private BinaryNetworkService $network;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->settings = new CommissionSettingsService();
        $this->network = new BinaryNetworkService();
    }

    /** Allocate each order item's eligible volume through its attributed customer's binary upline. */
    public function recordEligibleOrder(int $orderId): void
    {
        $stmt = $this->db->prepare(
            'SELECT o.* FROM orders o WHERE o.id = ? LIMIT 1'
        );
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new RuntimeException('Order not found.');
        }

        if (!$this->isEligibleOrder($order)) {
            return;
        }

        $attributions = $this->db->prepare(
            "SELECT buyer_customer_id,sales_referrer_customer_id,SUM(sale_amount) AS sale_amount
             FROM order_commission_attributions
             WHERE order_id=? AND attribution_status IN ('pending','eligible')
             GROUP BY buyer_customer_id,sales_referrer_customer_id"
        );
        $attributions->execute([$orderId]);
        $salesBySource = [];
        foreach ($attributions->fetchAll() as $attribution) {
            $sourceId = (int) ($attribution['sales_referrer_customer_id'] ?: $attribution['buyer_customer_id']);
            $salesBySource[$sourceId] = ($salesBySource[$sourceId] ?? 0.0) + (float) $attribution['sale_amount'];
        }
        if (!$salesBySource) {
            $salesBySource[(int) $order['customer_id']] = $this->netEligibleAmount($order);
        }
        if (array_sum($salesBySource) <= 0) {
            return;
        }

        $this->db->beginTransaction();
        try {
            foreach ($salesBySource as $sourceCustomerId => $amount) {
                if ($amount <= 0) {
                    continue;
                }
                $this->network->ensureProfile((int) $sourceCustomerId);
                $currentId = (int) $sourceCustomerId;
                $guard = 0;
                while ($guard < 10000) {
                    $profile = $this->network->getByCustomerId($currentId);
                    if (!$profile || empty($profile['parent_customer_id'])) {
                        break;
                    }
                    $parentId = (int) $profile['parent_customer_id'];
                    $leg = $profile['placement_position'] ?? null;
                    if (!in_array($leg, ['left', 'right'], true)) {
                        break;
                    }

                    $this->insertVolumeRow($parentId, (int) $sourceCustomerId, $orderId, $leg, (float) $amount, 'sale');
                    $currentId = $parentId;
                    $guard++;
                }
            }

            $this->db->prepare(
                "UPDATE order_commission_attributions SET attribution_status='eligible'
                 WHERE order_id=? AND attribution_status='pending'"
            )->execute([$orderId]);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function insertVolumeRow(
        int $beneficiaryCustomerId,
        int $sourceCustomerId,
        int $orderId,
        string $leg,
        float $amount,
        string $type = 'sale'
    ): bool {
        try {
            $this->db->prepare(
                'INSERT INTO binary_sales_volume
                 (customer_id, source_customer_id, order_id, binary_leg, eligible_sales_amount, transaction_type, eligibility_status)
                 VALUES (?,?,?,?,?,?,\'eligible\')'
            )->execute([$beneficiaryCustomerId, $sourceCustomerId, $orderId, $leg, $amount, $type]);
            $this->db->prepare(
                'INSERT IGNORE INTO binary_volume_balances (customer_id) VALUES (?)'
            )->execute([$beneficiaryCustomerId]);
            return true;
        } catch (\PDOException $e) {
            // Duplicate unique key = already recorded
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $e;
        }
    }

    public function unprocessedVolume(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT binary_leg, COALESCE(SUM(eligible_sales_amount),0) AS total
             FROM binary_sales_volume
             WHERE customer_id = ? AND eligibility_status = \'eligible\' AND processed_at IS NULL
               AND transaction_type IN (\'sale\',\'adjustment\')
             GROUP BY binary_leg'
        );
        $stmt->execute([$customerId]);
        $left = 0.0;
        $right = 0.0;
        foreach ($stmt->fetchAll() as $row) {
            if ($row['binary_leg'] === 'left') {
                $left = (float) $row['total'];
            } else {
                $right = (float) $row['total'];
            }
        }
        return ['left' => $left, 'right' => $right];
    }

    public function markVolumeProcessed(int $customerId, int $calculationId): void
    {
        $this->db->prepare(
            'UPDATE binary_sales_volume
             SET eligibility_status = \'processed\', processed_at = NOW(), calculation_id = ?
             WHERE customer_id = ? AND eligibility_status = \'eligible\' AND processed_at IS NULL'
        )->execute([$calculationId, $customerId]);
    }

    public function getBalances(int $customerId): array
    {
        $this->db->prepare('INSERT IGNORE INTO binary_volume_balances (customer_id) VALUES (?)')->execute([$customerId]);
        $stmt = $this->db->prepare('SELECT * FROM binary_volume_balances WHERE customer_id = ? LIMIT 1');
        $stmt->execute([$customerId]);
        return $stmt->fetch() ?: [
            'customer_id' => $customerId,
            'left_carry_forward' => 0,
            'right_carry_forward' => 0,
            'left_total_volume' => 0,
            'right_total_volume' => 0,
            'total_matched_volume' => 0,
        ];
    }

    public function isEligibleOrder(array $order): bool
    {
        if (!$this->settings->getBool('binary_sales_enabled', false)) {
            return false;
        }
        if (!in_array($order['order_status'], ['delivered', 'completed'], true)
            || !in_array($order['payment_status'], ['paid', 'partially_refunded'], true)
            || empty($order['completed_at'])) {
            return false;
        }
        $windowHours=max(1,$this->settings->getInt('sales_return_window_hours',12));
        $eligibleAt=$this->db->prepare('SELECT MAX(eligible_at) FROM order_commission_attributions WHERE order_id=?');
        $eligibleAt->execute([(int)$order['id']]);
        $deadline=$eligibleAt->fetchColumn();
        $eligibleAtTimestamp=$deadline?strtotime((string)$deadline):strtotime((string)$order['completed_at'].' +'.$windowHours.' hours');
        if($eligibleAtTimestamp>time()){
            return false;
        }
        $return=$this->db->prepare(
            "SELECT id FROM return_requests WHERE order_id=? AND status IN ('requested','approved','received','refunded') LIMIT 1"
        );
        $return->execute([(int)$order['id']]);
        return !$return->fetchColumn();
    }

    public function netEligibleAmount(array $order): float
    {
        $amount = (float) $order['total_amount'] - (float) $order['tax_amount'] - (float) $order['shipping_amount'];
        return max(0, round($amount, 2));
    }

    /** Scan recently paid orders and allocate missing volume. */
    public function syncEligibleOrders(?int $sinceDays = 30): int
    {
        if(!$this->settings->getBool('binary_sales_enabled',false)){return 0;}
        $stmt = $this->db->prepare(
            'SELECT id FROM orders
             WHERE payment_status IN (\'paid\',\'partially_refunded\')
               AND order_status IN (\'delivered\',\'completed\')
               AND NOT EXISTS (
                 SELECT 1 FROM return_requests rr
                 WHERE rr.order_id=orders.id AND rr.status IN (\'requested\',\'approved\',\'received\',\'refunded\')
               )
               AND placed_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
             ORDER BY id ASC'
        );
        $stmt->execute([$sinceDays ?? 30]);
        $count = 0;
        foreach ($stmt->fetchAll() as $row) {
            $this->recordEligibleOrder((int) $row['id']);
            $count++;
        }
        return $count;
    }
}
