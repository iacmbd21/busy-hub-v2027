<?php
namespace App\Models;

use App\Core\Database;
use RuntimeException;
use Throwable;

class Cart
{
    public function addProduct(int $userId, int $productId, int $quantity, ?int $salesReferrerCustomerId = null): bool
    {
        $pdo=Database::pdo();
        if ($salesReferrerCustomerId === $userId) {
            $salesReferrerCustomerId = null;
        }
        $pdo->beginTransaction();
        try {
            $user=$pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
            $user->execute([$userId]);
            if(!$user->fetchColumn()){throw new RuntimeException('Customer account no longer exists.');}

            $product=$pdo->prepare("SELECT p.status,p.deleted_at,pp.selling_price,pp.discount_price,CASE WHEN COALESCE(ps.is_in_stock,1)=1 AND ".Product::giftPackageAvailableCondition()." THEN 1 ELSE 0 END AS is_in_stock FROM products p JOIN product_prices pp ON pp.product_id=p.id LEFT JOIN product_stock ps ON ps.product_id=p.id WHERE p.id=? FOR UPDATE");
            $product->execute([$productId]);
            $details=$product->fetch();
            if(!$details || $details['deleted_at']!==null || !(int)$details['is_in_stock'] || !in_array($details['status'],['approved','active'],true)){
                $pdo->commit();
                return false;
            }
            $unitPrice=(float)$details['discount_price']>0?(float)$details['discount_price']:(float)$details['selling_price'];

            $cartQuery=$pdo->prepare("SELECT id FROM carts WHERE user_id=? AND status='active' ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $cartQuery->execute([$userId]);
            $cartId=$cartQuery->fetchColumn();
            if($cartId===false){
                $pdo->prepare("INSERT INTO carts(user_id,status) VALUES(?,'active')")->execute([$userId]);
                $cartId=(int)$pdo->lastInsertId();
            }

            $itemQuery=$pdo->prepare('SELECT id,quantity FROM cart_items WHERE cart_id=? AND product_id=? AND variant_id IS NULL LIMIT 1 FOR UPDATE');
            $itemQuery->execute([$cartId,$productId]);
            $item=$itemQuery->fetch();
            if($item){
                if((int)$item['quantity']+$quantity>99){throw new \DomainException('You can add up to 99 of a product to your cart.');}
                $update=$pdo->prepare('UPDATE cart_items SET quantity=quantity+?,unit_price=?,sales_referrer_customer_id=COALESCE(?,sales_referrer_customer_id) WHERE id=?');
                $update->execute([$quantity,$unitPrice,$salesReferrerCustomerId,$item['id']]);
            }else{
                if($quantity>99){throw new \DomainException('You can add up to 99 of a product to your cart.');}
                $insert=$pdo->prepare('INSERT INTO cart_items(cart_id,product_id,quantity,unit_price,sales_referrer_customer_id) VALUES(?,?,?,?,?)');
                $insert->execute([$cartId,$productId,$quantity,$unitPrice,$salesReferrerCustomerId]);
            }
            $pdo->commit();
            return true;
        }catch(Throwable $error){
            if($pdo->inTransaction()){$pdo->rollBack();}
            throw $error;
        }
    }

    public function mergeGuestCart(int $userId, array $guestCart, array $guestReferrers = []): int
    {
        $unavailable=0;
        foreach($guestCart as $productId=>$quantity){
            $productId=(int)$productId;
            $quantity=filter_var($quantity,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>99]]);
            if($productId<1 || $quantity===false){
                $unavailable++;
                continue;
            }
            $existing=$this->productQuantity($userId,$productId);
            $quantityToAdd=min((int)$quantity,max(0,99-$existing));
            $referrerId=isset($guestReferrers[$productId])?(int)$guestReferrers[$productId]:null;
            if($quantityToAdd===0 || !$this->addProduct($userId,$productId,$quantityToAdd,$referrerId?:null)){
                $unavailable++;
                continue;
            }
            if($quantityToAdd<(int)$quantity){$unavailable++;}
        }
        return $unavailable;
    }

    private function productQuantity(int $userId, int $productId): int
    {
        $query=Database::pdo()->prepare("SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id=c.id WHERE c.user_id=? AND c.status='active' AND ci.product_id=? AND ci.variant_id IS NULL");
        $query->execute([$userId,$productId]);
        return (int)$query->fetchColumn();
    }

    public function items(int $userId): array
    {
        $query=Database::pdo()->prepare("SELECT ci.id,ci.product_id,ci.quantity,ci.unit_price,ci.sales_referrer_customer_id,p.name,p.status,p.deleted_at,CASE WHEN COALESCE(ps.is_in_stock,1)=1 AND ".Product::giftPackageAvailableCondition()." THEN 1 ELSE 0 END AS is_in_stock,v.business_name,(SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path FROM carts c JOIN cart_items ci ON ci.cart_id=c.id JOIN products p ON p.id=ci.product_id JOIN vendors v ON v.id=p.vendor_id LEFT JOIN product_stock ps ON ps.product_id=p.id WHERE c.user_id=? AND c.status='active' ORDER BY ci.updated_at DESC");
        $query->execute([$userId]);
        $items=$query->fetchAll();
        foreach($items as &$item){
            $item['available']=$item['deleted_at']===null && (int)$item['is_in_stock']===1 && in_array($item['status'],['approved','active'],true);
        }
        unset($item);
        return $items;
    }

    public function guestItems(array $guestCart): array
    {
        $items=[];
        $products=new Product();
        foreach($guestCart as $productId=>$quantity){
            $product=$products->find((int)$productId);
            if(!$product){
                $items[]=['product_id'=>(int)$productId,'quantity'=>(int)$quantity,'unit_price'=>0,'name'=>'Unavailable product','business_name'=>'Unknown seller','image_path'=>null,'available'=>false];
                continue;
            }
            $available=$product['deleted_at']===null && (int)($product['is_in_stock']??1)===1 && in_array($product['status'],['approved','active'],true);
            $price=(float)($product['discount_price']??0)>0?(float)$product['discount_price']:(float)($product['selling_price']??0);
            $items[]=['product_id'=>(int)$productId,'quantity'=>(int)$quantity,'unit_price'=>$price,'name'=>$product['name'],'business_name'=>$product['business_name'],'image_path'=>$product['image_path'],'available'=>$available];
        }
        return $items;
    }

    public function itemCount(int $userId): int
    {
        $query=Database::pdo()->prepare("SELECT COALESCE(SUM(ci.quantity),0) FROM carts c JOIN cart_items ci ON ci.cart_id=c.id WHERE c.user_id=? AND c.status='active'");
        $query->execute([$userId]);
        return (int)$query->fetchColumn();
    }

    public function setQuantity(int $userId, int $productId, int $quantity): bool
    {
        $pdo=Database::pdo();
        $query=$pdo->prepare("SELECT ci.id FROM cart_items ci JOIN carts c ON c.id=ci.cart_id WHERE c.user_id=? AND c.status='active' AND ci.product_id=? AND ci.variant_id IS NULL LIMIT 1");
        $query->execute([$userId,$productId]);
        $itemId=$query->fetchColumn();
        if($itemId===false){return false;}
        $query=$pdo->prepare('UPDATE cart_items SET quantity=? WHERE id=?');
        $query->execute([$quantity,$itemId]);
        return true;
    }

    public function removeProduct(int $userId, int $productId): bool
    {
        $query=Database::pdo()->prepare("DELETE ci FROM cart_items ci JOIN carts c ON c.id=ci.cart_id WHERE c.user_id=? AND c.status='active' AND ci.product_id=? AND ci.variant_id IS NULL");
        $query->execute([$userId,$productId]);
        return $query->rowCount()>0;
    }

}
