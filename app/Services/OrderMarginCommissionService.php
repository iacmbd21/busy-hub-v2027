<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

class OrderMarginCommissionService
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

    public function recordForOrderItem(
        int $orderId,
        int $orderItemId,
        int $buyerId,
        ?int $salesReferrerId,
        float $saleAmount,
        ?float $wholesaleUnitPrice,
        int $quantity
    ): void {
        $wholesaleAmount = $wholesaleUnitPrice === null
            ? 0.0
            : round(max(0, $wholesaleUnitPrice) * $quantity, 2);
        $commissionable = self::commissionableAmount($saleAmount, $wholesaleUnitPrice, $quantity);

        $personalRate = $this->settings->getFloat('order_margin_personal_rate', 15);
        $adminRate = $this->settings->getFloat('order_margin_admin_rate', 25);
        $binaryRate = $this->settings->getFloat('order_margin_binary_rate', 60);
        $levelRates = [
            $this->settings->getFloat('order_margin_upline_level_1', 50),
            $this->settings->getFloat('order_margin_upline_level_2', 30),
            $this->settings->getFloat('order_margin_upline_level_3', 20),
        ];

        if (abs($personalRate + $adminRate + $binaryRate - 100) > 0.0001
            || abs(array_sum($levelRates) - 100) > 0.0001
            || min($personalRate, $adminRate, $binaryRate, ...$levelRates) < 0) {
            throw new RuntimeException('Order margin commission percentages must total 100%, and upline allocations must total 100%.');
        }

        $enabled = $this->settings->getBool('order_margin_commissions_enabled', true);
        $personalAmount = $enabled ? round($commissionable * ($personalRate / 100), 2) : 0.0;
        $adminAmount = $enabled ? round($commissionable * ($adminRate / 100), 2) : 0.0;
        $binaryPool = $enabled ? round($commissionable - $personalAmount - $adminAmount, 2) : 0.0;
        $this->db->prepare(
            'UPDATE order_commission_attributions
             SET wholesale_amount = ?, commissionable_amount = ?, personal_commission_amount = ?,
                 admin_commission_amount = ?, binary_pool_amount = ?
             WHERE order_item_id = ?'
        )->execute([
            $wholesaleAmount, $commissionable, $personalAmount, $adminAmount, $binaryPool, $orderItemId,
        ]);

        if (!$enabled || $commissionable <= 0) {
            return;
        }

        $settingsVersion = $this->settings->currentVersion('order_margin_personal_rate');
        $this->insertCommission(
            $orderId,
            $orderItemId,
            $buyerId,
            'personal',
            0,
            $saleAmount,
            $commissionable,
            $personalRate,
            $personalAmount,
            $settingsVersion
        );

        $uplines = $this->findUplines($buyerId, $salesReferrerId);
        if (!$uplines || $binaryPool <= 0) {
            return;
        }

        $allocations = self::allocateBinaryPool($binaryPool, $binaryRate, $levelRates, count($uplines));
        foreach ($uplines as $index => $customerId) {
            $amount = $allocations[$index]['amount'];
            $effectiveRate = $allocations[$index]['rate'];
            $this->insertCommission(
                $orderId,
                $orderItemId,
                $customerId,
                'upline',
                $index + 1,
                $saleAmount,
                $commissionable,
                $effectiveRate,
                $amount,
                $settingsVersion
            );
        }
    }

    public static function commissionableAmount(float $saleAmount, ?float $wholesaleUnitPrice, int $quantity): float
    {
        if ($wholesaleUnitPrice === null || $quantity < 1) {
            return 0.0;
        }
        return round(max(0, $saleAmount - max(0, $wholesaleUnitPrice) * $quantity), 2);
    }

    /** @return list<array{rate:float,amount:float}> */
    public static function allocateBinaryPool(float $poolAmount, float $binaryRate, array $levelRates, int $availableLevels): array
    {
        $weights = array_slice($levelRates, 0, max(0, min(3, $availableLevels)));
        $weightTotal = array_sum($weights);
        if ($poolAmount <= 0 || !$weights || $weightTotal <= 0) {
            return [];
        }

        $allocations = [];
        $allocated = 0.0;
        foreach ($weights as $index => $weight) {
            $amount = $index === count($weights) - 1
                ? round($poolAmount - $allocated, 2)
                : round($poolAmount * ($weight / $weightTotal), 2);
            $allocated += $amount;
            $allocations[] = [
                'rate' => round($binaryRate * ($weight / $weightTotal), 4),
                'amount' => $amount,
            ];
        }
        return $allocations;
    }

    /** @return list<array> */
    public function history(int $customerId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM order_margin_commissions WHERE customer_id = ?
             ORDER BY calculated_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    /** @return list<array> */
    public function unclaimed(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM order_margin_commissions
             WHERE customer_id = ? AND commission_status IN (\'calculated\',\'available\')
               AND commission_amount > 0
             ORDER BY calculated_at ASC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function reverseForOrder(int $orderId, ?int $orderItemId = null): void
    {
        $condition = $orderItemId === null ? 'order_id = ?' : 'order_id = ? AND order_item_id = ?';
        $params = $orderItemId === null ? [$orderId] : [$orderId, $orderItemId];
        $this->db->prepare(
            "UPDATE order_margin_commissions
             SET commission_status = 'reversed', reversed_at = NOW()
             WHERE {$condition} AND commission_status IN ('calculated','available')"
        )->execute($params);
        $this->db->prepare(
            "UPDATE order_margin_commissions
             SET recovery_required = 1, reversed_at = NOW()
             WHERE {$condition} AND commission_status = 'claimed'"
        )->execute($params);
    }

    /** @return list<int> */
    private function findUplines(int $buyerId, ?int $salesReferrerId): array
    {
        $sourceId = $salesReferrerId;
        if (!$sourceId || !$this->network->getByCustomerId($sourceId)) {
            $buyer = $this->network->getByCustomerId($buyerId);
            $sourceId = !empty($buyer['sponsor_customer_id']) ? (int) $buyer['sponsor_customer_id'] : null;
        }
        if (!$sourceId) {
            return [];
        }

        $uplines = [];
        $visited = [];
        $customerId = $sourceId;
        while ($customerId > 0 && count($uplines) < 3 && !isset($visited[$customerId])) {
            $profile = $this->network->getByCustomerId($customerId);
            if (!$profile) {
                break;
            }
            $visited[$customerId] = true;
            $uplines[] = $customerId;
            $customerId = (int) ($profile['parent_customer_id'] ?? 0);
        }
        return $uplines;
    }

    private function insertCommission(
        int $orderId,
        int $orderItemId,
        int $customerId,
        string $kind,
        int $level,
        float $saleAmount,
        float $commissionable,
        float $rate,
        float $amount,
        int $settingsVersion
    ): void {
        if ($amount <= 0) {
            return;
        }
        $reference = 'SM' . date('Ymd') . strtoupper(bin2hex(random_bytes(4)));
        $this->db->prepare(
            'INSERT INTO order_margin_commissions
             (commission_reference, order_id, order_item_id, customer_id, commission_kind,
              commission_level, eligible_sales_amount, commissionable_amount, commission_rate,
              commission_amount, commission_status, settings_version)
             VALUES (?,?,?,?,?,?,?,?,?,?,\'available\',?)'
        )->execute([
            $reference, $orderId, $orderItemId, $customerId, $kind, $level,
            $saleAmount, $commissionable, $rate, $amount, $settingsVersion,
        ]);
    }
}
