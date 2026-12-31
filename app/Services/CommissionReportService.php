<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class CommissionReportService
{
    private PDO $db;
    private CommissionSettingsService $settings;

    public function __construct()
    {
        $this->db = Database::pdo();
        $this->settings = new CommissionSettingsService();
    }

    public function customerSummary(int $customerId): array
    {
        $wallet = (new CustomerWalletService())->get($customerId);
        $balances = (new BinaryVolumeService())->getBalances($customerId);
        $personalSales = (new PersonalCommissionService())->monthToDateSales($customerId);
        $target = $this->settings->getFloat('personal_sales_target', 100000);
        $personalRate = $this->settings->getFloat('personal_commission_rate', 5);
        $binaryRate = $this->settings->getFloat('binary_sales_rate', 0);

        $personalCalc = (float) $this->sum('personal_commissions', $customerId, null);
        $personalClaimed = (float) $this->sum('personal_commissions', $customerId, ['claimed']);
        $personalUnclaimed = (float) $this->sum('personal_commissions', $customerId, ['calculated', 'available']);
        $binaryCalc = (float) $this->sum('binary_commissions', $customerId, null);
        $binaryClaimed = (float) $this->sum('binary_commissions', $customerId, ['claimed']);
        $binaryUnclaimed = (float) $this->sum('binary_commissions', $customerId, ['calculated', 'available']);
        $marginCalc = (float) $this->sum('order_margin_commissions', $customerId, null);
        $marginClaimed = (float) $this->sum('order_margin_commissions', $customerId, ['claimed']);
        $marginUnclaimed = (float) $this->sum('order_margin_commissions', $customerId, ['calculated', 'available']);

        return [
            'personal_sales' => $personalSales,
            'personal_sales_target' => $target,
            'personal_target_pct' => $target > 0 ? min(100, round(($personalSales / $target) * 100, 1)) : 0,
            'personal_commission_rate' => $personalRate,
            'personal_commission_enabled' => false,
            'personal_commission' => $personalCalc,
            'personal_claimed' => $personalClaimed,
            'left_team_sales' => (float) $balances['left_total_volume'],
            'right_team_sales' => (float) $balances['right_total_volume'],
            'left_carry_forward' => (float) $balances['left_carry_forward'],
            'right_carry_forward' => (float) $balances['right_carry_forward'],
            'total_matched_sales' => (float) $balances['total_matched_volume'],
            'binary_commission_rate' => $binaryRate,
            'binary_commission' => $binaryCalc,
            'binary_claimed' => $binaryClaimed,
            'sales_margin_commission' => $marginCalc,
            'sales_margin_claimed' => $marginClaimed,
            'total_unclaimed' => $personalUnclaimed + $binaryUnclaimed + $marginUnclaimed,
            'claimed_commission' => $personalClaimed + $binaryClaimed + $marginClaimed,
            'available_wallet' => (float) ($wallet['available_balance'] ?? 0),
            'reserved_wallet' => (float) ($wallet['reserved_balance'] ?? 0),
            'total_withdrawn' => (float) ($wallet['total_withdrawn'] ?? 0),
            'total_credited' => (float) ($wallet['total_credited'] ?? 0),
        ];
    }

    public function adminSummary(): array
    {
        return [
            'total_customers' => (int) $this->db->query("SELECT COUNT(*) FROM users WHERE user_type='customer' AND deleted_at IS NULL")->fetchColumn(),
            'active_binary' => (int) $this->db->query("SELECT COUNT(*) FROM binary_customers WHERE account_status='active'")->fetchColumn(),
            'total_network' => (int) $this->db->query('SELECT COUNT(*) FROM binary_customers')->fetchColumn(),
            'total_personal_sales' => (float) $this->db->query(
                "SELECT COALESCE(SUM(total_amount - tax_amount - shipping_amount),0) FROM orders
                 WHERE payment_status IN ('paid','partially_refunded') AND order_status NOT IN ('cancelled','refunded','returned')"
            )->fetchColumn(),
            'total_team_sales' => (float) $this->db->query('SELECT COALESCE(SUM(left_total_volume + right_total_volume),0) FROM binary_volume_balances')->fetchColumn(),
            'total_calculated' => (float) $this->db->query(
                'SELECT COALESCE((SELECT SUM(commission_amount) FROM personal_commissions),0)
                       + COALESCE((SELECT SUM(commission_amount) FROM binary_commissions),0)
                       + COALESCE((SELECT SUM(commission_amount) FROM order_margin_commissions),0)'
            )->fetchColumn(),
            'total_unclaimed' => (float) $this->db->query(
                "SELECT COALESCE((SELECT SUM(commission_amount) FROM personal_commissions WHERE commission_status IN ('calculated','available')),0)
                       + COALESCE((SELECT SUM(commission_amount) FROM binary_commissions WHERE commission_status IN ('calculated','available')),0)
                       + COALESCE((SELECT SUM(commission_amount) FROM order_margin_commissions WHERE commission_status IN ('calculated','available')),0)"
            )->fetchColumn(),
            'total_claimed' => (float) $this->db->query(
                "SELECT COALESCE((SELECT SUM(commission_amount) FROM personal_commissions WHERE commission_status='claimed'),0)
                       + COALESCE((SELECT SUM(commission_amount) FROM binary_commissions WHERE commission_status='claimed'),0)
                       + COALESCE((SELECT SUM(commission_amount) FROM order_margin_commissions WHERE commission_status='claimed'),0)"
            )->fetchColumn(),
            'wallet_liability' => (float) $this->db->query(
                'SELECT COALESCE(SUM(available_balance + reserved_balance),0) FROM customer_wallets'
            )->fetchColumn(),
            'withdrawal_requests' => (int) $this->db->query('SELECT COUNT(*) FROM withdrawal_requests')->fetchColumn(),
            'pending_withdrawal_amount' => (float) $this->db->query(
                "SELECT COALESCE(SUM(requested_amount),0) FROM withdrawal_requests
                 WHERE withdrawal_status IN ('requested','under_review','approved','processing')"
            )->fetchColumn(),
            'total_paid_withdrawals' => (float) $this->db->query(
                "SELECT COALESCE(SUM(requested_amount),0) FROM withdrawal_requests WHERE withdrawal_status='paid'"
            )->fetchColumn(),
        ];
    }

    private function sum(string $table, int $customerId, ?array $statuses): float
    {
        $sql = "SELECT COALESCE(SUM(commission_amount),0) FROM {$table} WHERE customer_id = ?";
        $params = [$customerId];
        if ($statuses) {
            $in = implode(',', array_fill(0, count($statuses), '?'));
            $sql .= " AND commission_status IN ($in)";
            $params = array_merge($params, $statuses);
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (float) $stmt->fetchColumn();
    }
}
