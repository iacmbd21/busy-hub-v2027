<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Cart;
use App\Models\Order;
use App\Services\GlobalLocationService;

class OrderController extends Controller
{
    private function customer(): array
    {
        return $this->requireRole(['customer']);
    }

    public function checkout(): void
    {
        $customer=$this->customer();
        $items=(new Cart())->items((int)$customer['id']);
        if(!$items){flash('error','Add products to your cart before checkout.');$this->redirect('/cart');}
        foreach($items as $item){
            if(!$item['available']){flash('error','Remove unavailable products before checkout.');$this->redirect('/cart');}
        }
        $this->view('orders/checkout',[
            'title'=>'Checkout',
            'items'=>$items,
            'countries'=>(new GlobalLocationService())->countries(),
        ]);
    }

    public function place(): void
    {
        $customer=$this->customer();
        Csrf::verify();
        try{
            $id=(new Order())->createCashOnDelivery((int)$customer['id'],$_POST);
            flash('success','Order placed. Pay cash on delivery and track its status in My Orders.');
            $this->redirect('/customer/orders?id='.$id);
        }catch(\Throwable $error){
            flash('error',$error->getMessage());
            $this->redirect('/checkout');
        }
    }

    public function index(): void
    {
        $customer=$this->customer();
        $this->view('orders/customer-index',[
            'title'=>'My Orders',
            'orders'=>(new Order())->forCustomer((int)$customer['id']),
            'returnWindowHours'=>max(1,(new \App\Services\CommissionSettingsService())->getInt('sales_return_window_hours',12)),
        ]);
    }

    public function requestReturn(): void
    {
        $customer=$this->customer();
        Csrf::verify();
        $orderId=filter_var($_POST['order_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $reason=trim((string)($_POST['reason']??''));
        if($orderId===false || $reason===''){
            flash('error','Choose an order and provide a return reason.');
            $this->redirect('/customer/orders');
        }
        try{
            (new Order())->requestReturn((int)$customer['id'],(int)$orderId,$reason);
            flash('success','Return request submitted for review.');
        }catch(\Throwable $error){
            flash('error',$error->getMessage());
        }
        $this->redirect('/customer/orders');
    }
}
