<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Services\BinaryCommissionService;
use App\Services\BinaryNetworkService;
use App\Services\BinaryVolumeService;
use App\Services\CommissionClaimService;
use App\Services\CommissionReportService;
use App\Services\CommissionSettingsService;
use App\Services\CustomerWalletService;
use App\Services\CustomerProductStoreService;
use App\Models\Category;
use App\Services\PersonalCommissionService;
use App\Services\WithdrawalService;

class CustomerBinaryController extends Controller
{
    private function customer(): array
    {
        return $this->requireRole(['customer']);
    }

    public function dashboard(): void
    {
        $u = $this->customer();
        $id = (int) $u['id'];
        $network = new BinaryNetworkService();
        $network->ensureProfile($id);
        $this->view('customer/binary/dashboard', [
            'title' => 'Customer Hub',
            'sectionKey' => 'dashboard',
            'summary' => (new CommissionReportService())->customerSummary($id),
            'profile' => $network->getByCustomerId($id),
            'notifications' => $this->recentNotifications($id),
            'referralLink' => url('/register?ref=' . rawurlencode($network->getByCustomerId($id)['referral_code'])),
        ]);
    }

    public function network(): void
    {
        $u = $this->customer();
        $id = (int) $u['id'];
        $network = new BinaryNetworkService();
        $network->ensureProfile($id);
        $profile = $network->getByCustomerId($id);
        $this->view('customer/binary/network', [
            'title' => 'Customer Hub',
            'sectionKey' => 'network',
            'profile' => $profile,
            'tree' => $network->getSubtree($id, 4),
            'availability' => $network->placementAvailability($id),
            'referrals' => $network->listReferredCustomers($id),
            'placementSlots' => $network->availablePlacementSlots($id),
        ]);
    }

    public function productStore(): void
    {
        $customer = $this->customer();
        $storeService = new CustomerProductStoreService();
        $store = $storeService->ensureStore((int) $customer['id']);
        $categories = (new Category())->active();
        $search = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }
        $categoryId = max(0, (int) ($_GET['category'] ?? 0));
        $validCategoryIds = array_map(static fn(array $category): int => (int) $category['id'], $categories);
        if (!in_array($categoryId, $validCategoryIds, true)) {
            $categoryId = 0;
        }
        $this->view('customer/binary/product-store', [
            'title' => 'Customer Hub',
            'sectionKey' => 'store',
            'store' => $store,
            'products' => $storeService->catalog($search, $categoryId ?: null),
            'categories' => $categories,
            'selectedProductIds' => $storeService->selectedProductIds((int) $store['id']),
            'storeUrl' => url('/store?ref=' . rawurlencode($store['store_code'])),
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function saveProductStore(): void
    {
        $customer = $this->customer();
        Csrf::verify();
        $productIds = $_POST['product_ids'] ?? [];
        if (!is_array($productIds)) {
            flash('error', 'Choose valid products for your store.');
            $this->redirect('/customer/store');
        }
        try {
            (new CustomerProductStoreService())->saveProducts((int) $customer['id'], $productIds);
            flash('success', 'Your product store was updated. Its share link is ready to use.');
        } catch (\Throwable $error) {
            flash('error', $error->getMessage());
        }
        $search = trim((string) ($_POST['store_search'] ?? ''));
        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }
        $categoryId = max(0, (int) ($_POST['store_category'] ?? 0));
        $query = array_filter(['q' => $search, 'category' => $categoryId ?: null]);
        $this->redirect('/customer/store' . ($query ? '?' . http_build_query($query) : ''));
    }

    public function placeDownline(): void
    {
        $u = $this->customer();
        Csrf::verify();
        $childId = (int) ($_POST['child_customer_id'] ?? 0);
        $slot = explode(':', trim($_POST['placement_slot'] ?? ''));
        try {
            if (count($slot) !== 2 || !ctype_digit($slot[0]) || !in_array($slot[1], ['left', 'right'], true)) {
                throw new \RuntimeException('Choose an available Left or Right position.');
            }
            (new BinaryNetworkService())->placeReferredCustomer(
                $childId,
                (int) $u['id'],
                (int) $slot[0],
                $slot[1]
            );
            flash('success', 'Your referred customer was placed in the selected network position.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/customer/network');
    }

    public function commissions(): void
    {
        $u = $this->customer();
        $id = (int) $u['id'];
        $this->view('customer/binary/commissions', [
            'title' => 'Customer Hub',
            'sectionKey' => 'commissions',
            'summary' => (new CommissionReportService())->customerSummary($id),
            'personal' => (new PersonalCommissionService())->history($id),
            'binary' => (new BinaryCommissionService())->history($id),
            'salesMargin' => (new \App\Services\OrderMarginCommissionService())->history($id),
            'unclaimedPersonal' => (new PersonalCommissionService())->unclaimed($id),
            'unclaimedBinary' => (new BinaryCommissionService())->unclaimed($id),
            'claims' => (new CommissionClaimService())->history($id),
        ]);
    }

    public function claim(): void
    {
        $u = $this->customer();
        Csrf::verify();
        $type = trim($_POST['commission_type'] ?? '');
        $commissionId = (int) ($_POST['commission_id'] ?? 0);
        $bulk = !empty($_POST['claim_all']);
        try {
            $service = new CommissionClaimService();
            if ($bulk) {
                $result = $service->claimAll((int) $u['id']);
                flash('success', 'Claimed ৳' . number_format((float) $result['total'], 2) . ' across ' . count($result['claimed']) . ' commission(s).');
                if ($result['errors']) {
                    flash('error', implode(' ', array_slice($result['errors'], 0, 3)));
                }
            } else {
                $result = $service->claim((int) $u['id'], $type, $commissionId);
                flash('success', 'Claimed ৳' . number_format((float) $result['amount'], 2) . ' to your wallet.');
            }
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/customer/commissions');
    }

    public function wallet(): void
    {
        $u = $this->customer();
        $id = (int) $u['id'];
        $settings = new CommissionSettingsService();
        $this->view('customer/binary/wallet', [
            'title' => 'Customer Hub',
            'sectionKey' => 'wallet',
            'wallet' => (new CustomerWalletService())->get($id),
            'transactions' => (new CustomerWalletService())->transactions($id),
            'withdrawals' => (new WithdrawalService())->forCustomer($id),
            'minWithdrawal' => $settings->getFloat('min_withdrawal_amount', 500),
            'maxWithdrawal' => $settings->getFloat('max_withdrawal_amount', 100000),
        ]);
    }

    public function withdraw(): void
    {
        $u = $this->customer();
        Csrf::verify();
        try {
            (new WithdrawalService())->request(
                (int) $u['id'],
                (float) ($_POST['amount'] ?? 0),
                trim($_POST['payment_method'] ?? ''),
                trim($_POST['payment_account'] ?? ''),
                trim($_POST['bank_information'] ?? '') ?: null
            );
            flash('success', 'Withdrawal request submitted. Funds are reserved until processed.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        $this->redirect('/customer/wallet');
    }

    public function volume(): void
    {
        $u = $this->customer();
        $id = (int) $u['id'];
        $this->view('customer/binary/volume', [
            'title' => 'Customer Hub',
            'sectionKey' => 'volume',
            'balances' => (new BinaryVolumeService())->getBalances($id),
            'unprocessed' => (new BinaryVolumeService())->unprocessedVolume($id),
            'summary' => (new CommissionReportService())->customerSummary($id),
            'settings' => (new CommissionSettingsService())->allActive(),
        ]);
    }

    /** @return list<array> */
    private function recentNotifications(int $customerId): array
    {
        $stmt = \App\Core\Database::pdo()->prepare(
            'SELECT * FROM binary_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 8'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }
}
