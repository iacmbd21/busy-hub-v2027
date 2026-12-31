<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Services\BinaryCommissionService;
use App\Services\BinaryNetworkService;
use App\Services\BinaryVolumeService;
use App\Services\CommissionReportService;
use App\Services\CommissionSettingsService;
use App\Services\PersonalCommissionService;
use App\Services\WithdrawalService;

class AdminBinaryController extends Controller
{
    private function admin(): array
    {
        return $this->requireRole(['admin', 'system_admin']);
    }

    public function dashboard(): void
    {
        $this->admin();
        $this->view('admin/binary/dashboard', [
            'title' => 'Admin Section',
            'sectionKey' => 'binary',
            'pageTitle' => 'Binary Commission Hub',
            'summary' => (new CommissionReportService())->adminSummary(),
            'pendingWithdrawals' => (new WithdrawalService())->listAll('requested', 10),
            'settings' => (new CommissionSettingsService())->allActive(),
        ]);
    }

    public function network(): void
    {
        $this->admin();
        $search = trim($_GET['search'] ?? '');
        $customerId = (int) ($_GET['customer_id'] ?? 0);
        $network = new BinaryNetworkService();
        $this->view('admin/binary/network', [
            'title' => 'Admin Section',
            'sectionKey' => 'binary-network',
            'pageTitle' => 'Binary Network',
            'customers' => $network->listCustomers($search ?: null),
            'search' => $search,
            'tree' => $customerId ? $network->getSubtree($customerId, 5) : null,
            'selectedId' => $customerId,
        ]);
    }

    public function place(): void
    {
        $admin = $this->admin();
        Csrf::verify();
        try {
            (new BinaryNetworkService())->placeCustomer(
                (int) ($_POST['customer_id'] ?? 0),
                (int) ($_POST['parent_customer_id'] ?? 0),
                trim($_POST['position'] ?? ''),
                (int) $admin['id'],
                trim($_POST['reason'] ?? 'Admin placement')
            );
            flash('success', 'Customer placed in binary network.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/binary/network');
    }

    public function commissions(): void
    {
        $this->admin();
        $type = trim($_GET['type'] ?? 'binary');
        $status = trim($_GET['status'] ?? '');
        $db = Database::pdo();
        if ($type === 'sales_margin') {
            $sql = 'SELECT sm.*, u.full_name FROM order_margin_commissions sm INNER JOIN users u ON u.id = sm.customer_id WHERE 1=1';
            $params = [];
            if ($status) {
                $sql .= ' AND sm.commission_status = ?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY sm.calculated_at DESC LIMIT 200';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
        } elseif ($type === 'personal') {
            $sql = 'SELECT pc.*, u.full_name FROM personal_commissions pc INNER JOIN users u ON u.id = pc.customer_id WHERE 1=1';
            $params = [];
            if ($status) {
                $sql .= ' AND pc.commission_status = ?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY pc.calculated_at DESC LIMIT 200';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
        } else {
            $sql = 'SELECT bc.*, u.full_name FROM binary_commissions bc INNER JOIN users u ON u.id = bc.customer_id WHERE 1=1';
            $params = [];
            if ($status) {
                $sql .= ' AND bc.commission_status = ?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY bc.calculated_at DESC LIMIT 200';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            $type = 'binary';
        }
        $this->view('admin/binary/commissions', [
            'title' => 'Admin Section',
            'sectionKey' => 'binary-commissions',
            'pageTitle' => 'Commissions',
            'rows' => $rows,
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function calculate(): void
    {
        $this->admin();
        Csrf::verify();
        try {
            $synced = (new BinaryVolumeService())->syncEligibleOrders(90);
            $personal = (new PersonalCommissionService())->calculatePendingOrders(90);
            $binary = (new BinaryCommissionService())->calculateAll();
            flash('success', "Synced {$synced} order volume row sets, {$personal} personal commissions, " . count($binary) . ' binary calculations.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/binary');
    }

    public function withdrawals(): void
    {
        $this->admin();
        $status = trim($_GET['status'] ?? '');
        $this->view('admin/binary/withdrawals', [
            'title' => 'Admin Section',
            'sectionKey' => 'binary-withdrawals',
            'pageTitle' => 'Customer Withdrawals',
            'rows' => (new WithdrawalService())->listAll($status ?: null),
            'status' => $status,
            'detail' => !empty($_GET['id']) ? (new WithdrawalService())->find((int) $_GET['id']) : null,
        ]);
    }

    public function withdrawalAction(): void
    {
        $admin = $this->admin();
        Csrf::verify();
        $id = (int) ($_POST['withdrawal_id'] ?? 0);
        $action = trim($_POST['action'] ?? '');
        $service = new WithdrawalService();
        try {
            match ($action) {
                'approve' => $service->approve($id, (int) $admin['id'], trim($_POST['remarks'] ?? '') ?: null),
                'reject' => $service->reject($id, (int) $admin['id'], trim($_POST['remarks'] ?? 'Rejected by admin')),
                'processing' => $service->markProcessing($id, (int) $admin['id']),
                'paid' => $service->recordPayment(
                    $id,
                    (int) $admin['id'],
                    trim($_POST['payment_reference'] ?? ''),
                    trim($_POST['transaction_number'] ?? '') ?: null,
                    trim($_POST['remarks'] ?? '') ?: null,
                    true
                ),
                'failed' => $service->recordPayment(
                    $id,
                    (int) $admin['id'],
                    trim($_POST['payment_reference'] ?? ('FAIL-' . $id)),
                    trim($_POST['transaction_number'] ?? '') ?: null,
                    trim($_POST['remarks'] ?? 'Payment failed') ?: null,
                    false
                ),
                default => throw new \RuntimeException('Unknown withdrawal action.'),
            };
            flash('success', 'Withdrawal updated.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/admin/binary/withdrawals?id=' . $id);
    }

    public function settings(): void
    {
        $admin = $this->admin();
        $service = new CommissionSettingsService();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
            $keys = [
                'personal_sales_target',
                'binary_sales_rate', 'binary_requires_personal_eligibility',
                'binary_sales_enabled', 'platform_commission_rate', 'sales_return_window_hours',
                'order_margin_commissions_enabled', 'order_margin_personal_rate', 'order_margin_admin_rate',
                'order_margin_binary_rate', 'order_margin_upline_level_1', 'order_margin_upline_level_2',
                'order_margin_upline_level_3',
                'claim_holding_hours', 'carry_forward_expiry_days',
                'min_withdrawal_amount', 'max_withdrawal_amount', 'withdrawal_fee_percent', 'withdrawal_fee_fixed',
                'calculation_frequency', 'auto_activate_on_register',
            ];
            foreach ([
                'binary_sales_rate','platform_commission_rate','order_margin_personal_rate',
                'order_margin_admin_rate','order_margin_binary_rate','order_margin_upline_level_1',
                'order_margin_upline_level_2','order_margin_upline_level_3',
            ] as $rateKey) {
                if (isset($_POST[$rateKey]) && (!is_numeric($_POST[$rateKey]) || (float)$_POST[$rateKey]<0 || (float)$_POST[$rateKey]>100)) {
                    flash('error','Commission rates must be between 0 and 100 percent.');
                    $this->redirect('/admin/binary/settings');
                }
            }
            if(isset($_POST['sales_return_window_hours']) && (!ctype_digit((string)$_POST['sales_return_window_hours']) || (int)$_POST['sales_return_window_hours']<1 || (int)$_POST['sales_return_window_hours']>720)){
                flash('error','The return window must be between 1 and 720 hours.');
                $this->redirect('/admin/binary/settings');
            }
            if(isset($_POST['binary_sales_enabled']) && !in_array((string)$_POST['binary_sales_enabled'],['0','1'],true)){
                flash('error','Commission switch must be enabled or disabled.');
                $this->redirect('/admin/binary/settings');
            }
            if(isset($_POST['order_margin_commissions_enabled']) && !in_array((string)$_POST['order_margin_commissions_enabled'],['0','1'],true)){
                flash('error','Order margin commissions must be enabled or disabled.');
                $this->redirect('/admin/binary/settings');
            }
            $marginRateKeys = ['order_margin_personal_rate','order_margin_admin_rate','order_margin_binary_rate'];
            $uplineRateKeys = ['order_margin_upline_level_1','order_margin_upline_level_2','order_margin_upline_level_3'];
            if (count(array_intersect($marginRateKeys, array_keys($_POST))) === count($marginRateKeys)
                && abs(array_sum(array_map(static fn(string $key): float => (float) $_POST[$key], $marginRateKeys)) - 100) > 0.0001) {
                flash('error','Personal, admin and binary pool shares must total 100%.');
                $this->redirect('/admin/binary/settings');
            }
            if (count(array_intersect($uplineRateKeys, array_keys($_POST))) === count($uplineRateKeys)
                && abs(array_sum(array_map(static fn(string $key): float => (float) $_POST[$key], $uplineRateKeys)) - 100) > 0.0001) {
                flash('error','Upline level allocations must total 100%.');
                $this->redirect('/admin/binary/settings');
            }
            foreach ($keys as $key) {
                if (isset($_POST[$key])) {
                    $service->update($key, trim((string) $_POST[$key]), (int) $admin['id']);
                }
            }
            flash('success', 'Commission settings updated with a new version.');
            $this->redirect('/admin/binary/settings');
        }
        $this->view('admin/binary/settings', [
            'title' => 'Admin Section',
            'sectionKey' => 'binary-settings',
            'pageTitle' => 'Commission Settings',
            'settings' => $service->allActive(),
        ]);
    }
}
