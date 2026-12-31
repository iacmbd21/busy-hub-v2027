<?php
namespace App\Models;

use App\Core\Database;

class Product
{
    public static function giftPackageAvailableCondition(string $productAlias = 'p'): string
    {
        return "NOT EXISTS (
            SELECT 1
            FROM vendor_gift_packages gift_package
            WHERE gift_package.package_product_id={$productAlias}.id
              AND (
                NOT EXISTS (
                  SELECT 1 FROM vendor_gift_package_items any_item
                  WHERE any_item.package_id=gift_package.id
                )
                OR EXISTS (
                  SELECT 1
                  FROM vendor_gift_package_items gift_item
                  JOIN products included_product ON included_product.id=gift_item.product_id
                  LEFT JOIN product_stock included_stock ON included_stock.product_id=included_product.id
                  WHERE gift_item.package_id=gift_package.id
                    AND (included_product.status NOT IN ('approved','active')
                      OR included_product.deleted_at IS NOT NULL
                      OR COALESCE(included_stock.is_in_stock,1)=0)
                )
              )
        )";
    }

    public function featured(int $limit = 8): array {
        $s=Database::pdo()->prepare("SELECT p.*, pp.selling_price, pp.regular_price, pp.discount_price, c.name AS category_name, v.business_name, (SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.id ASC LIMIT 1) AS image_path,CASE WHEN gift_package.package_product_id IS NULL THEN 0 ELSE 1 END AS is_gift_package FROM products p JOIN product_prices pp ON pp.product_id=p.id JOIN categories c ON c.id=p.category_id JOIN vendors v ON v.id=p.vendor_id LEFT JOIN product_stock ps ON ps.product_id=p.id LEFT JOIN vendor_gift_packages gift_package ON gift_package.package_product_id=p.id WHERE p.status='approved' AND p.deleted_at IS NULL AND COALESCE(ps.is_in_stock,1)=1 AND ".self::giftPackageAvailableCondition()." ORDER BY p.is_featured DESC,p.id DESC LIMIT ?");
        $s->bindValue(1,$limit,\PDO::PARAM_INT); $s->execute(); return $s->fetchAll();
    }
    public function browse(string $search = '', ?int $categoryId = null, int $limit = 12): array {
        $sql="SELECT p.*,pp.selling_price,pp.regular_price,pp.discount_price,c.name AS category_name,v.business_name,pt.name AS type_name,pc.name AS product_category_name,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.id ASC LIMIT 1) AS image_path,CASE WHEN gift_package.package_product_id IS NULL THEN 0 ELSE 1 END AS is_gift_package
            FROM products p
            JOIN (SELECT product_id,MAX(id) AS id FROM product_prices GROUP BY product_id) latest_price ON latest_price.product_id=p.id
            JOIN product_prices pp ON pp.id=latest_price.id
            JOIN categories c ON c.id=p.category_id
            JOIN vendors v ON v.id=p.vendor_id
            LEFT JOIN product_types pt ON pt.id=p.product_type_id
            LEFT JOIN product_categories pc ON pc.id=p.product_category_id
            LEFT JOIN product_stock ps ON ps.product_id=p.id
            LEFT JOIN vendor_gift_packages gift_package ON gift_package.package_product_id=p.id
            WHERE p.status='approved' AND p.deleted_at IS NULL AND COALESCE(ps.is_in_stock,1)=1
              AND ".self::giftPackageAvailableCondition();
        $params=[];
        if($categoryId){$sql.=' AND (p.category_id=? OR p.subcategory_id=?)';$params[]=$categoryId;$params[]=$categoryId;}
        if($search!==''){$sql.=' AND (p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR v.business_name LIKE ?)';$term='%'.$search.'%';array_push($params,$term,$term,$term,$term);}
        $sql.=' ORDER BY p.is_featured DESC,p.id DESC LIMIT ?';
        $s=Database::pdo()->prepare($sql);
        foreach($params as $index=>$value){$s->bindValue($index+1,$value,is_int($value)?\PDO::PARAM_INT:\PDO::PARAM_STR);}
        $s->bindValue(count($params)+1,$limit,\PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }
    public function dealOfTheDay(): ?array {
        $s=Database::pdo()->query("SELECT p.*,pp.selling_price,pp.regular_price,pp.discount_price,c.name AS category_name,v.business_name,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.id ASC LIMIT 1) AS image_path
            FROM products p
            JOIN product_prices pp ON pp.product_id=p.id
            JOIN categories c ON c.id=p.category_id
            JOIN vendors v ON v.id=p.vendor_id
            LEFT JOIN product_stock ps ON ps.product_id=p.id
            WHERE p.status='approved' AND p.deleted_at IS NULL
              AND COALESCE(ps.is_in_stock,1)=1
              AND ".self::giftPackageAvailableCondition()."
              AND COALESCE(NULLIF(pp.discount_price,0),pp.selling_price)<pp.regular_price
              AND (pp.offer_start_at IS NULL OR pp.offer_start_at<=NOW())
              AND (pp.offer_end_at IS NULL OR pp.offer_end_at>=NOW())
            ORDER BY (pp.regular_price-COALESCE(NULLIF(pp.discount_price,0),pp.selling_price))/NULLIF(pp.regular_price,0) DESC,p.id DESC
            LIMIT 1");
        return $s->fetch() ?: null;
    }
    public function byVendor(int $vendorId): array {
        $s=Database::pdo()->prepare("SELECT p.*,pp.selling_price,pp.regular_price,pp.discount_price,c.name AS category_name,pt.name AS type_name,pc.name AS product_category_name,ps.quantity AS stock_quantity,COALESCE(ps.is_in_stock,1) AS is_in_stock,EXISTS(SELECT 1 FROM vendor_gift_packages gift_package WHERE gift_package.package_product_id=p.id) AS is_gift_package,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.id ASC LIMIT 1) AS image_path FROM products p LEFT JOIN product_prices pp ON pp.product_id=p.id LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN product_types pt ON pt.id=p.product_type_id LEFT JOIN product_categories pc ON pc.id=p.product_category_id LEFT JOIN product_stock ps ON ps.product_id=p.id WHERE p.vendor_id=? AND p.deleted_at IS NULL ORDER BY p.id DESC");
        $s->execute([$vendorId]); return $s->fetchAll();
    }
    public function allForAdmin(?string $status = null, string $search = ''): array {
        $sql="SELECT p.*,pp.selling_price,v.business_name,c.name AS category_name FROM products p JOIN vendors v ON v.id=p.vendor_id LEFT JOIN product_prices pp ON pp.product_id=p.id LEFT JOIN categories c ON c.id=p.category_id WHERE p.deleted_at IS NULL";
        $params=[]; if ($status) { $sql.=" AND p.status=?"; $params[]=$status; }
        if ($search!=='') { $sql.=" AND (p.name LIKE ? OR p.sku LIKE ? OR v.business_name LIKE ?)"; $term='%'.$search.'%'; array_push($params,$term,$term,$term); }
        $sql.=" ORDER BY p.created_at DESC LIMIT 300";
        $s=Database::pdo()->prepare($sql); $s->execute($params); return $s->fetchAll();
    }
    public function find(int $id): ?array {
        $s=Database::pdo()->prepare("SELECT p.*,pp.regular_price,pp.selling_price,pp.discount_price,pp.wholesale_price,c.name AS category_name,v.business_name,CASE WHEN COALESCE(ps.is_in_stock,1)=1 AND ".self::giftPackageAvailableCondition()." THEN 1 ELSE 0 END AS is_in_stock,EXISTS(SELECT 1 FROM vendor_gift_packages gift_package WHERE gift_package.package_product_id=p.id) AS is_gift_package,(SELECT image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) AS image_path FROM products p LEFT JOIN product_prices pp ON pp.product_id=p.id LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN vendors v ON v.id=p.vendor_id LEFT JOIN product_stock ps ON ps.product_id=p.id WHERE p.id=? LIMIT 1");
        $s->execute([$id]); return $s->fetch() ?: null;
    }
    public function save(array $d, ?int $id = null): int {
        $pdo=Database::pdo(); $pdo->beginTransaction();
        try {
            if ($id) {
                $current=$pdo->prepare(
                    'SELECT category_id,product_type_id,product_category_id,sku,name,short_description,
                            description,brand,status
                     FROM products WHERE id=? AND vendor_id=? FOR UPDATE'
                );
                $current->execute([$id,$d['vendor_id']]);
                $existing=$current->fetch();
                if(!$existing){throw new \RuntimeException('Product not found or no longer belongs to this vendor.');}
                $currentPrice=$pdo->prepare(
                    'SELECT regular_price,selling_price,discount_price,wholesale_price
                     FROM product_prices WHERE product_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE'
                );
                $currentPrice->execute([$id]);
                $existing=array_merge($existing,$currentPrice->fetch()?:[]);
                $currentStock=$pdo->prepare('SELECT is_in_stock FROM product_stock WHERE product_id=? FOR UPDATE');
                $currentStock->execute([$id]);
                $stockValue=$currentStock->fetchColumn();
                $existing['is_in_stock']=$stockValue===false?1:(int)$stockValue;

                $approvalRequired=self::requiresPriceOnlyApproval($existing,$d);
                $status=$approvalRequired?'pending':$existing['status'];
                $s=$pdo->prepare('UPDATE products SET category_id=?,product_type_id=?,product_category_id=?,sku=?,name=?,slug=?,short_description=?,description=?,brand=?,status=? WHERE id=? AND vendor_id=?');
                $s->execute([$d['category_id'],$d['product_type_id'],$d['product_category_id'],$d['sku'],$d['name'],$d['slug'],$d['short_description'],$d['description'],$d['brand'],$status,$id,$d['vendor_id']]);
                $productId=$id;
                $p=$pdo->prepare("UPDATE product_prices SET regular_price=?,selling_price=?,discount_price=?,wholesale_price=? WHERE product_id=?");
                $p->execute([$d['regular_price'],$d['selling_price'],$d['discount_price'] ?: null,$d['wholesale_price'] ?: null,$productId]);
                $priceExists=$pdo->prepare("SELECT 1 FROM product_prices WHERE product_id=? LIMIT 1");
                $priceExists->execute([$productId]);
                if ($priceExists->fetchColumn()===false) {
                    $p=$pdo->prepare("INSERT INTO product_prices(product_id,regular_price,selling_price,discount_price,wholesale_price) VALUES(?,?,?,?,?)");
                    $p->execute([$productId,$d['regular_price'],$d['selling_price'],$d['discount_price'] ?: null,$d['wholesale_price'] ?: null]);
                }
                $stock=$pdo->prepare(
                    'INSERT INTO product_stock (product_id,quantity,is_in_stock) VALUES (?,0,?)
                     ON DUPLICATE KEY UPDATE is_in_stock=VALUES(is_in_stock)'
                );
                $stock->execute([$productId,(int)!empty($d['is_in_stock'])]);
            } else {
                $s=$pdo->prepare("INSERT INTO products(vendor_id,category_id,product_type_id,product_category_id,sku,name,slug,short_description,description,brand,status) VALUES(?,?,?,?,?,?,?,?,?,?,'pending')");
                $s->execute([$d['vendor_id'],$d['category_id'],$d['product_type_id'],$d['product_category_id'],$d['sku'],$d['name'],$d['slug'],$d['short_description'],$d['description'],$d['brand']]);
                $productId=(int)$pdo->lastInsertId();
                $p=$pdo->prepare("INSERT INTO product_prices(product_id,regular_price,selling_price,discount_price,wholesale_price) VALUES(?,?,?,?,?)");
                $p->execute([$productId,$d['regular_price'],$d['selling_price'],$d['discount_price'] ?: null,$d['wholesale_price'] ?: null]);
                $st=$pdo->prepare("INSERT INTO product_stock(product_id,quantity,is_in_stock) VALUES(?,0,?)");
                $st->execute([$productId,(int)!empty($d['is_in_stock'])]);
            }
            $pdo->commit(); return $productId;
        } catch (\Throwable $e) { $pdo->rollBack(); throw $e; }
    }

    public static function requiresPriceOnlyApproval(array $existing, array $data): bool
    {
        $priceChanged=false;
        foreach (['regular_price','selling_price','discount_price','wholesale_price'] as $field) {
            $before=$existing[$field]??null;
            $after=$data[$field]??null;
            if(in_array($field,['discount_price','wholesale_price'],true)){
                if($before!==null && $before!=='' && (float)$before===0.0){$before=null;}
                if($after!==null && $after!=='' && (float)$after===0.0){$after=null;}
            }
            $before=$before===null || $before===''?null:round((float)$before,2);
            $after=$after===null || $after===''?null:round((float)$after,2);
            if($before!==$after){$priceChanged=true;break;}
        }
        if(!$priceChanged){return false;}

        foreach (['category_id','product_type_id','product_category_id'] as $field) {
            if((int)($existing[$field]??0)!==(int)($data[$field]??0)){return false;}
        }
        foreach (['sku','name','short_description','description','brand'] as $field) {
            if(trim((string)($existing[$field]??''))!==trim((string)($data[$field]??''))){return false;}
        }
        if((int)($existing['is_in_stock']??1)!==(int)!empty($data['is_in_stock'])){return false;}
        return empty($data['image_changed']);
    }

    public function savePrimaryImage(int $productId, string $filename): void {
        $pdo=Database::pdo();
        $pdo->prepare('UPDATE product_images SET is_primary=0 WHERE product_id=?')->execute([$productId]);
        $s=$pdo->prepare('INSERT INTO product_images(product_id,image_path,alt_text,is_primary) VALUES(?,?,?,1)');
        $s->execute([$productId,$filename,'Product image']);
    }
    public function deleteForVendor(int $id,int $vendorId): void {
        $s=Database::pdo()->prepare('UPDATE products SET deleted_at=NOW() WHERE id=? AND vendor_id=? AND deleted_at IS NULL');
        $s->execute([$id,$vendorId]);
        if($s->rowCount()!==1) throw new \RuntimeException('Product could not be deleted.');
    }
    public function updateStatus(int $id,string $status,int $reviewer,?string $reason=null): void {
        $pdo=Database::pdo(); $pdo->beginTransaction();
        try {
            $s=$pdo->prepare('UPDATE products SET status=?,rejection_reason=? WHERE id=?'); $s->execute([$status,$reason,$id]);
            $a=$pdo->prepare('INSERT INTO product_approvals(product_id,reviewed_by,action,reason) VALUES(?,?,?,?)');
            $action = $status==='approved' ? 'approved' : ($status==='rejected' ? 'rejected' : 'suspended');
            $a->execute([$id,$reviewer,$action,$reason]); $pdo->commit();
        } catch (\Throwable $e) { $pdo->rollBack(); throw $e; }
    }
    public function count(?string $status=null): int {
        $sql='SELECT COUNT(*) FROM products WHERE deleted_at IS NULL'; $params=[];
        if($status){$sql.=' AND status=?';$params[]=$status;}
        $s=Database::pdo()->prepare($sql);$s->execute($params);return (int)$s->fetchColumn();
    }
}
