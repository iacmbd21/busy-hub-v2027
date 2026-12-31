<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Cart;
use App\Models\Product;
use App\Services\CustomerProductStoreService;

class CartController extends Controller
{
    public function index(): void
    {
        $user=current_user();
        if($user && $user['user_type']!=='customer'){
            flash('error','Shopping carts are available to customer accounts.');
            $this->redirect('/');
        }

        if($user){
            $cart=new Cart();
            $items=$cart->items((int)$user['id']);
            $cartCount=$cart->itemCount((int)$user['id']);
        }else{
            $items=(new Cart())->guestItems($_SESSION['guest_cart']??[]);
            $cartCount=array_sum($_SESSION['guest_cart']??[]);
        }
        $subtotal=0.0;
        foreach($items as $item){if($item['available']){$subtotal+=(float)$item['unit_price']*(int)$item['quantity'];}}
        $this->view('cart/index',[
            'title'=>'Your Shopping Cart',
            'storefront'=>true,
            'items'=>$items,
            'cartCount'=>(int)$cartCount,
            'subtotal'=>$subtotal,
            'cartSaved'=>$user!==null,
        ]);
    }

    public function add(): void
    {
        Csrf::verify();
        $productId=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $quantity=filter_var($_POST['quantity']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>99]]);
        if($productId===false || $quantity===false){
            flash('error','Choose a valid product quantity.');
            $this->redirect('/');
        }

        $product=(new Product())->find((int)$productId);
        if(!$product || $product['deleted_at']!==null || !in_array($product['status'],['approved','active'],true)){
            http_response_code(404);
            $this->view('errors/404',['title'=>'Product not found']);
            return;
        }
        if(!(int)($product['is_in_stock']??1)){
            flash('error','This product is currently out of stock.');
            $this->redirect('/product?id='.(int)$productId);
        }
        $submittedStoreCode=strtoupper(trim((string)($_POST['store_ref']??'')));
        $storeCode=$submittedStoreCode!==''?$submittedStoreCode:strtoupper(trim((string)($_SESSION['customer_store_ref']??'')));
        $salesReferrerCustomerId=null;
        $storeReturnCode='';
        if($storeCode!==''){
            $storeService=new CustomerProductStoreService();
            $store=$storeService->findByCode($storeCode);
            if($submittedStoreCode!=='' && (!$store || !$storeService->contains($storeCode,(int)$productId))){
                http_response_code(400);
                exit('This product is not available from that customer store.');
            }
            if(!$store){
                unset($_SESSION['customer_store_ref']);
            }elseif($storeService->contains($storeCode,(int)$productId)){
                $salesReferrerCustomerId=(int)$store['customer_id'];
                $storeReturnCode=$storeCode;
            }
        }
        $productUrl='/product?id='.(int)$productId.($storeReturnCode!==''?'&store='.rawurlencode($storeReturnCode):'');

        $user=current_user();
        if($user && $user['user_type']!=='customer'){
            flash('error','Shopping carts are available to customer accounts.');
            $this->redirect($productUrl);
        }
        if($user){
            try{
                if($salesReferrerCustomerId===(int)$user['id']){$salesReferrerCustomerId=null;}
                if(!(new Cart())->addProduct((int)$user['id'],(int)$productId,(int)$quantity,$salesReferrerCustomerId)){
                    flash('error','This product is no longer available.');
                    $this->redirect($productUrl);
                }
            }catch(\DomainException $error){
                flash('error',$error->getMessage());
                $this->redirect($productUrl);
            }
        }else{
            $cart=$_SESSION['guest_cart']??[];
            $newQuantity=(int)($cart[(int)$productId]??0)+(int)$quantity;
            if($newQuantity>99){
                flash('error','You can add up to 99 of a product to your cart.');
                $this->redirect($productUrl);
            }
            $cart[(int)$productId]=$newQuantity;
            $_SESSION['guest_cart']=$cart;
            if($salesReferrerCustomerId!==null){
                $_SESSION['guest_cart_referrers'][(int)$productId]=$salesReferrerCustomerId;
            }
        }
        flash('success','Product added to your cart.');
        $this->redirect($storeReturnCode!==''?'/store?ref='.rawurlencode($storeReturnCode):'/cart');
    }

    public function update(): void
    {
        Csrf::verify();
        $productId=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $quantity=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>99]]);
        if($productId===false || $quantity===false){
            flash('error','Choose a quantity between 1 and 99.');
            $this->redirect($this->cartReturnUrl());
        }
        $user=current_user();
        if($user && $user['user_type']==='customer'){
            $updated=(new Cart())->setQuantity((int)$user['id'],(int)$productId,(int)$quantity);
        }elseif(!$user){
            $cart=$_SESSION['guest_cart']??[];
            $updated=array_key_exists((int)$productId,$cart);
            if($updated){$cart[(int)$productId]=(int)$quantity;$_SESSION['guest_cart']=$cart;}
        }else{
            flash('error','Shopping carts are available to customer accounts.');
            $this->redirect('/');
        }
        flash($updated?'success':'error',$updated?'Cart quantity updated.':'That item is no longer in your cart.');
        $this->redirect($this->cartReturnUrl());
    }

    public function remove(): void
    {
        Csrf::verify();
        $productId=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($productId===false){
            flash('error','Choose a valid cart item.');
            $this->redirect($this->cartReturnUrl());
        }
        $user=current_user();
        if($user && $user['user_type']==='customer'){
            $removed=(new Cart())->removeProduct((int)$user['id'],(int)$productId);
        }elseif(!$user){
            $cart=$_SESSION['guest_cart']??[];
            $removed=array_key_exists((int)$productId,$cart);
            unset($cart[(int)$productId]);
            $_SESSION['guest_cart']=$cart;
            unset($_SESSION['guest_cart_referrers'][(int)$productId]);
        }else{
            flash('error','Shopping carts are available to customer accounts.');
            $this->redirect('/');
        }
        flash($removed?'success':'error',$removed?'Item removed from your cart.':'That item is no longer in your cart.');
        $this->redirect($this->cartReturnUrl());
    }

    private function cartReturnUrl(): string
    {
        $storeCode=strtoupper(trim((string)($_POST['store_return_ref']??'')));
        if($storeCode!=='' && (new CustomerProductStoreService())->findByCode($storeCode)){
            if(($_POST['reopen_cart_drawer']??'')==='1'){
                $_SESSION['open_store_cart_drawer']=true;
            }
            return '/store?ref='.rawurlencode($storeCode);
        }
        return '/cart';
    }

}
