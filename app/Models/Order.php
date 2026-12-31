<?php
namespace App\Models;

use App\Core\Database;
use App\Services\BinaryNetworkService;
use App\Services\CommissionSettingsService;
use App\Services\GlobalLocationService;
use RuntimeException;

class Order
{
    public function createCashOnDelivery(int $customerId, array $shipping): int
    {
        $db=Database::pdo();
        $db->beginTransaction();
        try {
            $cartQuery=$db->prepare("SELECT id FROM carts WHERE user_id=? AND status='active' ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $cartQuery->execute([$customerId]);
            $cartId=$cartQuery->fetchColumn();
            if($cartId===false){throw new RuntimeException('Your cart is empty.');}

            $itemsQuery=$db->prepare(
                "SELECT ci.product_id,ci.quantity,ci.sales_referrer_customer_id,p.vendor_id,p.name,p.sku,p.status,p.deleted_at,
                        CASE WHEN COALESCE(ps.is_in_stock,1)=1 AND ".Product::giftPackageAvailableCondition()." THEN 1 ELSE 0 END AS is_in_stock,
                        pp.selling_price,pp.discount_price,pp.wholesale_price
                 FROM cart_items ci
                 JOIN products p ON p.id=ci.product_id
                 LEFT JOIN product_stock ps ON ps.product_id=p.id
                 JOIN product_prices pp ON pp.product_id=p.id
                 WHERE ci.cart_id=? AND ci.variant_id IS NULL
                 ORDER BY ci.id FOR UPDATE"
            );
            $itemsQuery->execute([(int)$cartId]);
            $items=$itemsQuery->fetchAll();
            if(!$items){throw new RuntimeException('Your cart is empty.');}
            foreach($items as $item){
                if($item['deleted_at']!==null || !(int)$item['is_in_stock'] || !in_array($item['status'],['approved','active'],true)){
                    throw new RuntimeException('A cart product is no longer available. Remove it and try again.');
                }
            }

            $recipient=trim((string)($shipping['recipient_name']??''));
            $mobile=trim((string)($shipping['mobile']??''));
            $address=trim((string)($shipping['address_line1']??''));
            $location=(new GlobalLocationService())->resolveCheckoutLocation(
                (string)($shipping['country_code']??''),
                (string)($shipping['district']??''),
                (string)($shipping['city']??''),
                (string)($shipping['district_custom']??''),
                (string)($shipping['city_custom']??'')
            );
            $country=$location['country'];
            $district=$location['region'];
            $city=$location['city'];
            if($recipient==='' || $mobile==='' || $address==='' || $city===''){
                throw new RuntimeException('Name, mobile, delivery address and city are required.');
            }
            if(mb_strlen($recipient)>150 || mb_strlen($mobile)>30 || mb_strlen($address)>255
                || mb_strlen((string)($shipping['area']??''))>120 || mb_strlen($city)>120
                || mb_strlen($district)>120 || mb_strlen($country)>100 || mb_strlen((string)($shipping['customer_note']??''))>1000){
                throw new RuntimeException('One or more delivery fields exceed their allowed length.');
            }

            $db->prepare(
                "INSERT INTO user_addresses (user_id,address_type,recipient_name,mobile,address_line1,area,city,district,country,is_default)
                 VALUES (?,'shipping',?,?,?,?,?,?,?,0)"
            )->execute([
                $customerId,$recipient,$mobile,$address,
                trim((string)($shipping['area']??''))?:null,
                $city,$district,$country,
            ]);
            $addressId=(int)$db->lastInsertId();

            $subtotal=0.0;
            foreach($items as $item){
                $price=(float)$item['discount_price']>0?(float)$item['discount_price']:(float)$item['selling_price'];
                $subtotal+=round($price*(int)$item['quantity'],2);
            }
            $orderNumber='BH'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
            $db->prepare(
                "INSERT INTO orders (order_number,customer_id,shipping_address_id,subtotal,total_amount,payment_status,order_status,customer_note)
                 VALUES (?,?,?, ?,?,'pending','confirmed',?)"
            )->execute([$orderNumber,$customerId,$addressId,$subtotal,$subtotal,trim((string)($shipping['customer_note']??''))?:null]);
            $orderId=(int)$db->lastInsertId();

            $settings=new CommissionSettingsService();
            $platformRate=$settings->getFloat('platform_commission_rate',0);
            $network=new BinaryNetworkService();
            $profile=$network->ensureProfile($customerId);
            $referrerId=!empty($profile['sponsor_customer_id'])?(int)$profile['sponsor_customer_id']:null;
            $marginCommissions = new \App\Services\OrderMarginCommissionService();
            $marginCommissionsEnabled = $settings->getBool('order_margin_commissions_enabled', true);
            $insertItem=$db->prepare(
                'INSERT INTO order_items (order_id,vendor_id,product_id,product_name,sku,quantity,unit_price,wholesale_unit_price,discount_amount,tax_amount,line_total)
                 VALUES (?,?,?,?,?,?,?,?,0,0,?)'
            );
            $insertAttribution=$db->prepare(
                "INSERT INTO order_commission_attributions
                 (order_item_id,order_id,buyer_customer_id,vendor_id,referrer_customer_id,sale_amount,
                  sales_referrer_customer_id,platform_commission_rate,platform_commission_amount,vendor_net_amount)
                 VALUES (?,?,?,?,?,?,?,?,?,?)"
            );
            foreach($items as $item){
                $unit=(float)$item['discount_price']>0?(float)$item['discount_price']:(float)$item['selling_price'];
                $line=round($unit*(int)$item['quantity'],2);
                $wholesaleUnitPrice = $item['wholesale_price'] !== null ? (float) $item['wholesale_price'] : null;
                $wholesaleAmount = $wholesaleUnitPrice === null
                    ? 0.0
                    : round(max(0, $wholesaleUnitPrice) * (int) $item['quantity'], 2);
                $commissionable = $wholesaleUnitPrice === null
                    ? 0.0
                    : round(max(0, $line - $wholesaleAmount), 2);
                $insertItem->execute([
                    $orderId,(int)$item['vendor_id'],(int)$item['product_id'],$item['name'],$item['sku'],
                    (int)$item['quantity'],$unit,$wholesaleUnitPrice,$line,
                ]);
                $itemId=(int)$db->lastInsertId();
                $platformAmount=round($line*($platformRate/100),2);
                $insertAttribution->execute([
                    $itemId,$orderId,$customerId,(int)$item['vendor_id'],$referrerId,
                    $line,$item['sales_referrer_customer_id']?(int)$item['sales_referrer_customer_id']:null,
                    $platformRate,$platformAmount,$line-$platformAmount-($marginCommissionsEnabled?$commissionable:0),
                ]);
                $marginCommissions->recordForOrderItem(
                    $orderId,
                    $itemId,
                    $customerId,
                    $item['sales_referrer_customer_id'] ? (int) $item['sales_referrer_customer_id'] : null,
                    $line,
                    $wholesaleUnitPrice,
                    (int) $item['quantity']
                );
            }
            $db->prepare(
                "INSERT INTO payments (order_id,payment_method,amount,currency,status)
                 VALUES (?,'cash_on_delivery',?,'BDT','pending')"
            )->execute([$orderId,$subtotal]);
            $db->prepare("UPDATE carts SET status='converted' WHERE id=?")->execute([(int)$cartId]);
            $db->commit();
            return $orderId;
        } catch(\Throwable $error) {
            if($db->inTransaction()){$db->rollBack();}
            throw $error;
        }
    }

    public function forCustomer(int $customerId): array
    {
        $returnWindowHours=max(1,(new CommissionSettingsService())->getInt('sales_return_window_hours',12));
        $query=Database::pdo()->prepare(
            'SELECT o.*,a.recipient_name,a.mobile,a.address_line1,a.area,a.city,a.district,a.country,
                    (SELECT COUNT(*) FROM return_requests rr WHERE rr.order_id=o.id AND rr.status IN (\'requested\',\'approved\',\'received\')) AS open_return,
                    COALESCE(
                        (SELECT MAX(eligible_at) FROM order_commission_attributions WHERE order_id=o.id),
                        DATE_ADD(COALESCE(o.completed_at,o.updated_at), INTERVAL ? HOUR)
                    ) AS return_deadline
             FROM orders o LEFT JOIN user_addresses a ON a.id=o.shipping_address_id
             WHERE o.customer_id=? ORDER BY o.placed_at DESC LIMIT 100'
        );
        $query->execute([$returnWindowHours,$customerId]);
        $orders=$query->fetchAll();
        if(!$orders){return [];}
        $ids=array_map(static fn(array $order): int=>(int)$order['id'],$orders);
        $placeholders=implode(',',array_fill(0,count($ids),'?'));
        $itemsQuery=Database::pdo()->prepare(
            "SELECT oi.*,v.business_name FROM order_items oi JOIN vendors v ON v.id=oi.vendor_id
             WHERE oi.order_id IN ({$placeholders}) ORDER BY oi.order_id,oi.id"
        );
        $itemsQuery->execute($ids);
        $itemsByOrder=[];
        foreach($itemsQuery->fetchAll() as $item){$itemsByOrder[(int)$item['order_id']][]=$item;}
        foreach($orders as &$order){
            $order['items']=$itemsByOrder[(int)$order['id']]??[];
        }
        unset($order);
        return $orders;
    }

    public function requestReturn(int $customerId,int $orderId,string $reason): void
    {
        $db=Database::pdo();
        $windowHours=max(1,(new CommissionSettingsService())->getInt('sales_return_window_hours',12));
        $db->beginTransaction();
        try{
            $query=$db->prepare('SELECT * FROM orders WHERE id=? AND customer_id=? FOR UPDATE');
            $query->execute([$orderId,$customerId]);
            $order=$query->fetch();
            if(!$order || !in_array($order['order_status'],['delivered','completed'],true)){
                throw new RuntimeException('Only delivered orders can be returned.');
            }
            $eligibleAtQuery=$db->prepare('SELECT MAX(eligible_at) FROM order_commission_attributions WHERE order_id=?');
            $eligibleAtQuery->execute([$orderId]);
            $eligibleAt=$eligibleAtQuery->fetchColumn();
            $returnDeadline=$eligibleAt?:date('Y-m-d H:i:s',strtotime(($order['completed_at']??$order['updated_at']).' +'.$windowHours.' hours'));
            if(strtotime($returnDeadline)<time()){
                throw new RuntimeException('The return window for this order has ended.');
            }
            $notReturnable=$db->prepare(
                'SELECT COUNT(*) FROM order_items oi JOIN products p ON p.id=oi.product_id
                 WHERE oi.order_id=? AND p.return_allowed=0'
            );
            $notReturnable->execute([$orderId]);
            if((int)$notReturnable->fetchColumn()>0){throw new RuntimeException('One or more products in this order are not returnable.');}
            $existing=$db->prepare("SELECT id FROM return_requests WHERE order_id=? AND status NOT IN ('rejected','closed') LIMIT 1");
            $existing->execute([$orderId]);
            if($existing->fetchColumn()){throw new RuntimeException('A return request is already open for this order.');}
            $number='RT'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
            $db->prepare(
                "INSERT INTO return_requests (return_number,order_id,customer_id,reason,status)
                 VALUES (?,?,?,?,'requested')"
            )->execute([$number,$orderId,$customerId,$reason]);
            $db->commit();
        }catch(\Throwable $error){
            if($db->inTransaction()){$db->rollBack();}
            throw $error;
        }
    }
}
