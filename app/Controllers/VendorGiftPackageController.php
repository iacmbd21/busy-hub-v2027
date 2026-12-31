<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\VendorGiftPackageService;

class VendorGiftPackageController extends Controller
{
    public function index(): void
    {
        $user = $this->requireRole(['vendor']);
        $vendor = (new Vendor())->findByUser((int) $user['id']);
        if (!$vendor || $vendor['status'] !== 'active') {
            flash('error', 'Your vendor account must be approved before creating gift packages.');
            $this->redirect('/vendor');
        }

        $service = new VendorGiftPackageService();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
            $purpose = is_string($_POST['purpose'] ?? null) ? trim($_POST['purpose']) : '';
            $otherPurpose = is_string($_POST['other_purpose'] ?? null) ? trim($_POST['other_purpose']) : '';
            $ageRange = is_string($_POST['age_range'] ?? null) ? trim($_POST['age_range']) : '';
            $gender = is_string($_POST['gender'] ?? null) ? trim($_POST['gender']) : '';
            $livingPlace = is_string($_POST['living_place'] ?? null) ? trim($_POST['living_place']) : '';
            $otherLivingPlace = is_string($_POST['other_living_place'] ?? null) ? trim($_POST['other_living_place']) : '';
            $price = $_POST['package_price'] ?? null;
            $submittedIds = $_POST['product_ids'] ?? [];
            if (!is_array($submittedIds) || !is_numeric($price)) {
                flash('error', 'Enter a valid package price and select products.');
                $this->redirect('/vendor/gift-packages');
            }
            $productIds = [];
            foreach ($submittedIds as $submittedId) {
                $productId = filter_var($submittedId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($productId === false) {
                    flash('error', 'One or more selected products are invalid.');
                    $this->redirect('/vendor/gift-packages');
                }
                $productIds[] = (int) $productId;
            }

            try {
                $service->create(
                    (int) $vendor['id'],
                    $purpose,
                    $otherPurpose,
                    $ageRange,
                    $gender,
                    $livingPlace,
                    $otherLivingPlace,
                    (float) $price,
                    $productIds
                );
                flash('success', 'Gift package created and submitted for admin approval.');
                $this->redirect('/vendor/gift-packages');
            } catch (\Throwable $error) {
                flash('error', $error->getMessage());
                $this->redirect('/vendor/gift-packages');
            }
        }

        $products = $service->productsForVendor((int) $vendor['id']);
        $this->view('vendor/gift-packages/index', [
            'title' => 'Create Gift Package',
            'vendorPortal' => true,
            'vendorActivePage' => 'gift-packages',
            'vendorProductCount' => count((new Product())->byVendor((int) $vendor['id'])),
            'vendor' => $vendor,
            'products' => $products,
            'packages' => $service->forVendor((int) $vendor['id']),
            'purposeLabels' => VendorGiftPackageService::OCCASIONS,
            'purposeIcons' => VendorGiftPackageService::OCCASION_ICONS,
            'ageRangeLabels' => VendorGiftPackageService::AGE_RANGES,
        ]);
    }
}
