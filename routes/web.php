<?php
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\CartController;
use App\Controllers\OrderController;
use App\Controllers\CustomerBinaryController;
use App\Controllers\AdminBinaryController;
use App\Controllers\VendorGiftPackageController;
use App\Controllers\SupportController;
use App\Controllers\AdminSupportController;

$router->get('/', [HomeController::class,'index']);
$router->get('/product', [HomeController::class,'product']);
$router->get('/store', [HomeController::class,'customerStore']);
$router->get('/login', [AuthController::class,'login']);
$router->post('/login', [AuthController::class,'login']);
$router->get('/register', [AuthController::class,'register']);
$router->post('/register', [AuthController::class,'register']);
$router->get('/vendor/register', [AuthController::class,'vendorRegister']);
$router->post('/vendor/register', [AuthController::class,'vendorRegister']);
$router->post('/logout', [AuthController::class,'logout']);
$router->get('/support/messages', [SupportController::class,'messages']);
$router->post('/support/message', [SupportController::class,'send']);
$router->get('/admin/messages', [AdminSupportController::class,'index']);
$router->post('/admin/messages/update', [AdminSupportController::class,'update']);
$router->get('/cart', [CartController::class,'index']);
$router->post('/cart/add', [CartController::class,'add']);
$router->post('/cart/update', [CartController::class,'update']);
$router->post('/cart/remove', [CartController::class,'remove']);
$router->get('/checkout', [OrderController::class,'checkout']);
$router->post('/checkout', [OrderController::class,'place']);
$router->get('/customer/orders', [OrderController::class,'index']);
$router->post('/customer/orders/return', [OrderController::class,'requestReturn']);

$router->get('/admin', [DashboardController::class,'admin']);
$router->get('/system-admin', [DashboardController::class,'systemAdmin']);
$router->get('/vendor', [DashboardController::class,'vendor']);

$router->get('/vendor/orders', [DashboardController::class,'vendorOrders']);
$router->post('/vendor/orders/status', [DashboardController::class,'updateVendorOrderStatus']);
$router->get('/vendor/products', [DashboardController::class,'products']);
$router->get('/vendor/products/create', [DashboardController::class,'productForm']);
$router->post('/vendor/products/create', [DashboardController::class,'productForm']);
$router->get('/vendor/products/edit', [DashboardController::class,'productForm']);
$router->post('/vendor/products/edit', [DashboardController::class,'productForm']);
$router->post('/vendor/products/delete', [DashboardController::class,'deleteVendorProduct']);
$router->get('/vendor/gift-packages', [VendorGiftPackageController::class,'index']);
$router->post('/vendor/gift-packages', [VendorGiftPackageController::class,'index']);

$router->get('/admin/products', [DashboardController::class,'adminProducts']);
$router->post('/admin/products/review', [DashboardController::class,'reviewProduct']);
$router->get('/admin/vendors', [DashboardController::class,'vendors']);
$router->post('/admin/vendors/review', [DashboardController::class,'reviewVendor']);
$router->get('/admin/categories', [DashboardController::class,'categories']);
$router->post('/admin/categories', [DashboardController::class,'categories']);
$router->get('/admin/orders', [DashboardController::class,'orders']);
$router->post('/admin/orders/status', [DashboardController::class,'updateOrderStatus']);
$router->post('/admin/orders/return', [DashboardController::class,'reviewReturn']);
$router->get('/admin/section', [DashboardController::class,'adminModule']);
$router->get('/system-admin/settings', [DashboardController::class,'settings']);
$router->post('/system-admin/settings', [DashboardController::class,'settings']);

/* Customer binary hub */
$router->get('/customer', [CustomerBinaryController::class, 'dashboard']);
$router->get('/customer/network', [CustomerBinaryController::class, 'network']);
$router->get('/customer/store', [CustomerBinaryController::class, 'productStore']);
$router->post('/customer/store', [CustomerBinaryController::class, 'saveProductStore']);
$router->post('/customer/network/place', [CustomerBinaryController::class, 'placeDownline']);
$router->get('/customer/volume', [CustomerBinaryController::class, 'volume']);
$router->get('/customer/commissions', [CustomerBinaryController::class, 'commissions']);
$router->post('/customer/commissions/claim', [CustomerBinaryController::class, 'claim']);
$router->get('/customer/wallet', [CustomerBinaryController::class, 'wallet']);
$router->post('/customer/wallet/withdraw', [CustomerBinaryController::class, 'withdraw']);

/* Admin binary module */
$router->get('/admin/binary', [AdminBinaryController::class, 'dashboard']);
$router->get('/admin/binary/network', [AdminBinaryController::class, 'network']);
$router->post('/admin/binary/place', [AdminBinaryController::class, 'place']);
$router->get('/admin/binary/commissions', [AdminBinaryController::class, 'commissions']);
$router->post('/admin/binary/calculate', [AdminBinaryController::class, 'calculate']);
$router->get('/admin/binary/withdrawals', [AdminBinaryController::class, 'withdrawals']);
$router->post('/admin/binary/withdrawals/action', [AdminBinaryController::class, 'withdrawalAction']);
$router->get('/admin/binary/settings', [AdminBinaryController::class, 'settings']);
$router->post('/admin/binary/settings', [AdminBinaryController::class, 'settings']);
