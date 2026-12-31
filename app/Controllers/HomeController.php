<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Cart;
use App\Models\Vendor;
use App\Services\CustomerProductStoreService;
use App\Services\VendorGiftPackageService;
class HomeController extends Controller {
    public function index(): void {
        $search=trim($_GET['q']??'');
        $categoryId=max(0,(int)($_GET['category']??0));
        $categories=(new Category())->active();
        $selectedCategory=null;
        foreach($categories as $category){if((int)$category['id']===$categoryId){$selectedCategory=$category;break;}}
        $productModel=new Product();
        $user=current_user();
        $cartCount=$user && $user['user_type']==='customer'?(new Cart())->itemCount((int)$user['id']):(!$user?array_sum($_SESSION['guest_cart']??[]):0);
        $this->view('home/index',[
            'title'=>'Business Hub | Shop • Deal • Grow',
            'storefront'=>true,
            'products'=>$productModel->browse($search,$selectedCategory?(int)$selectedCategory['id']:null,12),
            'categories'=>$categories,
            'selectedCategory'=>$selectedCategory,
            'search'=>$search,
            'deal'=>$productModel->dealOfTheDay(),
            'cartCount'=>(int)$cartCount,
        ]);
    }
    public function product(): void {
        $id=(int)($_GET['id']??0); $p=(new Product())->find($id);
        $user=current_user();
        $publiclyVisible=$p && in_array($p['status'],['approved','active'],true);
        $vendorPreview=false;
        if($p && !$publiclyVisible && $user && $user['user_type']==='vendor'){
            $vendor=(new Vendor())->findByUser((int)$user['id']);
            $vendorPreview=$vendor && (int)$vendor['id']===(int)$p['vendor_id'];
        }
        if(!$p || $p['deleted_at']!==null || (!$publiclyVisible && !$vendorPreview)){http_response_code(404);$this->view('errors/404',['title'=>'Product not found']);return;}
        $storeRef=strtoupper(trim((string)($_GET['store']??'')));
        $storeService=new CustomerProductStoreService();
        if($storeRef!==''){
            if($storeService->contains($storeRef,$id)){
                $_SESSION['customer_store_ref']=$storeRef;
            }else{
                $storeRef='';
            }
        }else{
            $sessionStoreRef=strtoupper(trim((string)($_SESSION['customer_store_ref']??'')));
            if($sessionStoreRef!=='' && $storeService->contains($sessionStoreRef,$id)){
                $storeRef=$sessionStoreRef;
            }
        }
        $cartCount=$user && $user['user_type']==='customer'?(new Cart())->itemCount((int)$user['id']):(!$user?array_sum($_SESSION['guest_cart']??[]):0);
        $giftPackage=(int)($p['is_gift_package']??0)===1
            ?(new VendorGiftPackageService())->forProduct($id)
            :null;
        $this->view('home/product',['title'=>$p['name'],'storefront'=>true,'product'=>$p,'giftPackage'=>$giftPackage,'vendorPreview'=>$vendorPreview,'storeRef'=>$storeRef,'cartCount'=>(int)$cartCount]);
    }

    public function customerStore(): void
    {
        $code = strtoupper(trim((string) ($_GET['ref'] ?? '')));
        $storeService = new CustomerProductStoreService();
        $store = $code !== '' ? $storeService->findByCode($code) : null;
        if (!$store) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Store not found']);
            return;
        }
        $_SESSION['customer_store_ref']=$code;

        $user = current_user();
        $cartItems=[];
        $cartCount=0;
        if($user && $user['user_type']==='customer'){
            $cart=new Cart();
            $cartItems=$cart->items((int)$user['id']);
            $cartCount=$cart->itemCount((int)$user['id']);
        }elseif(!$user){
            $cartItems=(new Cart())->guestItems($_SESSION['guest_cart']??[]);
            $cartCount=array_sum($_SESSION['guest_cart']??[]);
        }
        $openCartDrawer=!empty($_SESSION['open_store_cart_drawer']);
        unset($_SESSION['open_store_cart_drawer']);
        $this->view('home/customer-store', [
            'title' => $store['full_name'] . '\'s Product Store',
            'storefront' => true,
            'store' => $store,
            'products' => $storeService->products((int) $store['id']),
            'cartItems' => $cartItems,
            'openCartDrawer' => $openCartDrawer,
            'cartCount' => (int) $cartCount,
        ]);
    }
}
