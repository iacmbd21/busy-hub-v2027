<?php
namespace App\Models;
use App\Core\Database;
class Dashboard {
    public function stats(): array {
        $pdo=Database::pdo();
        return [
            'customers'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE user_type='customer' AND deleted_at IS NULL")->fetchColumn(),
            'vendors'=>(int)$pdo->query("SELECT COUNT(*) FROM vendors")->fetchColumn(),
            'pending_vendors'=>(int)$pdo->query("SELECT COUNT(*) FROM vendors WHERE status='pending'")->fetchColumn(),
            'products'=>(int)$pdo->query("SELECT COUNT(*) FROM products WHERE deleted_at IS NULL")->fetchColumn(),
            'pending_products'=>(int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='pending' AND deleted_at IS NULL")->fetchColumn(),
            'orders'=>(int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
            'revenue'=>(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid'")->fetchColumn(),
        ];
    }
    public function recentOrders(): array {
        return Database::pdo()->query("SELECT o.*,u.full_name FROM orders o JOIN users u ON u.id=o.customer_id ORDER BY o.placed_at DESC LIMIT 8")->fetchAll();
    }
    public function adminOverview(): array {
        $sql="SELECT
            (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid') AS revenue,
            (SELECT COUNT(*) FROM orders) AS orders,
            (SELECT COUNT(*) FROM vendors) AS vendors,
            (SELECT COUNT(*) FROM vendors WHERE status='active') AS active_vendors,
            (SELECT COUNT(*) FROM vendors WHERE status='pending') AS pending_vendors,
            (SELECT COUNT(*) FROM vendors WHERE status IN ('suspended','rejected')) AS suspended_vendors,
            (SELECT COUNT(*) FROM users WHERE user_type='customer' AND deleted_at IS NULL) AS customers,
            (SELECT COUNT(*) FROM products WHERE deleted_at IS NULL) AS products,
            (SELECT COUNT(*) FROM orders WHERE placed_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS orders_current_week,
            (SELECT COUNT(*) FROM orders WHERE placed_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) AND placed_at<DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS orders_previous_week,
            (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND placed_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS revenue_current_week,
            (SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status='paid' AND placed_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) AND placed_at<DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS revenue_previous_week,
            (SELECT COUNT(*) FROM vendors WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS vendors_current_week,
            (SELECT COUNT(*) FROM vendors WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) AND created_at<DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS vendors_previous_week,
            (SELECT COUNT(*) FROM users WHERE user_type='customer' AND deleted_at IS NULL AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS customers_current_week,
            (SELECT COUNT(*) FROM users WHERE user_type='customer' AND deleted_at IS NULL AND created_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) AND created_at<DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS customers_previous_week,
            (SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS products_current_week,
            (SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND created_at>=DATE_SUB(CURDATE(),INTERVAL 13 DAY) AND created_at<DATE_SUB(CURDATE(),INTERVAL 6 DAY)) AS products_previous_week,
            (SELECT COALESCE(SUM(amount),0) FROM payout_requests WHERE status IN ('requested','approved','processing')) AS pending_payouts,
            (SELECT COUNT(*) FROM return_requests WHERE status='requested') AS pending_returns";
        $stats=Database::pdo()->query($sql)->fetch() ?: [];
        foreach(['revenue','orders','vendors','customers','products'] as $metric){
            $current=(float)$stats[$metric.'_current_week'];
            $previous=(float)$stats[$metric.'_previous_week'];
            $stats[$metric.'_change']=$previous>0?(($current-$previous)/$previous)*100:($current>0?null:0);
        }
        return $stats;
    }
    public function adminSalesLastWeek(): array {
        return Database::pdo()->query("SELECT DATE(placed_at) AS sale_date,COALESCE(SUM(total_amount),0) AS sales
            FROM orders
            WHERE payment_status='paid'
              AND placed_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)
              AND placed_at<DATE_ADD(CURDATE(),INTERVAL 1 DAY)
            GROUP BY DATE(placed_at)
            ORDER BY sale_date")->fetchAll();
    }
    public function topVendors(int $limit = 5): array {
        $s=Database::pdo()->prepare("SELECT v.id,v.business_name,v.status,u.profile_photo,
                COUNT(DISTINCT CASE WHEN o.payment_status='paid' THEN o.id END) AS paid_orders,
                COALESCE(SUM(CASE WHEN o.payment_status='paid' THEN oi.line_total ELSE 0 END),0) AS sales
            FROM vendors v
            JOIN users u ON u.id=v.user_id
            LEFT JOIN order_items oi ON oi.vendor_id=v.id
            LEFT JOIN orders o ON o.id=oi.order_id
            GROUP BY v.id,v.business_name,v.status,u.profile_photo
            ORDER BY sales DESC,v.id DESC
            LIMIT ?");
        $s->bindValue(1,$limit,\PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }
    public function vendorStatusBreakdown(): array {
        return Database::pdo()->query("SELECT
            COUNT(*) AS total,
            SUM(status='active') AS active,
            SUM(status='pending') AS pending,
            SUM(status='suspended') AS suspended,
            SUM(status='rejected') AS rejected
            FROM vendors")->fetch() ?: [];
    }
    public function recentVendorRegistrations(int $limit = 4): array {
        $s=Database::pdo()->prepare("SELECT v.id,v.business_name,v.status,v.created_at,u.email
            FROM vendors v JOIN users u ON u.id=v.user_id
            ORDER BY v.created_at DESC LIMIT ?");
        $s->bindValue(1,$limit,\PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }
    public function vendorOverview(int $vendorId): array {
        $pdo=Database::pdo();
        $s=$pdo->prepare("SELECT
            (SELECT COUNT(*) FROM products WHERE vendor_id=? AND deleted_at IS NULL) AS products_total,
            (SELECT COUNT(*) FROM products WHERE vendor_id=? AND status IN ('approved','active') AND deleted_at IS NULL) AS products_active,
            (SELECT COUNT(*) FROM products WHERE vendor_id=? AND status='pending' AND deleted_at IS NULL) AS products_pending,
            COUNT(DISTINCT CASE WHEN DATE(o.placed_at)=CURDATE() THEN oi.order_id END) AS orders_today,
            COUNT(DISTINCT CASE WHEN oi.vendor_order_status='pending' THEN oi.order_id END) AS orders_pending,
            COUNT(DISTINCT CASE WHEN o.placed_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY) THEN o.customer_id END) AS customers_week,
            COALESCE(SUM(CASE WHEN o.payment_status='paid' AND DATE(o.placed_at)=CURDATE() THEN oi.line_total ELSE 0 END),0) AS sales_today
            FROM order_items oi
            JOIN orders o ON o.id=oi.order_id
            WHERE oi.vendor_id=?");
        $s->execute([$vendorId,$vendorId,$vendorId,$vendorId]);
        $stats=$s->fetch() ?: [];
        $s=$pdo->prepare('SELECT available_balance,pending_balance,lifetime_earned FROM vendor_wallets WHERE vendor_id=? LIMIT 1');
        $s->execute([$vendorId]);
        $wallet=$s->fetch() ?: ['available_balance'=>0,'pending_balance'=>0,'lifetime_earned'=>0];
        return array_merge($stats,[
            'available_balance'=>(float)$wallet['available_balance'],
            'pending_balance'=>(float)$wallet['pending_balance'],
            'lifetime_earned'=>(float)$wallet['lifetime_earned'],
        ]);
    }
    public function vendorRecentOrders(int $vendorId, int $limit = 5): array {
        $s=Database::pdo()->prepare("SELECT o.order_number,o.order_status,o.placed_at,u.full_name,oi.product_name,oi.quantity,oi.line_total,oi.vendor_order_status
            FROM order_items oi
            JOIN orders o ON o.id=oi.order_id
            JOIN users u ON u.id=o.customer_id
            WHERE oi.vendor_id=?
            ORDER BY o.placed_at DESC,oi.id DESC
            LIMIT ?");
        $s->bindValue(1,$vendorId,\PDO::PARAM_INT);
        $s->bindValue(2,$limit,\PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll();
    }
    public function vendorOrders(int $vendorId, string $status = '', string $search = ''): array {
        $sql="SELECT oi.id AS order_item_id,oi.order_id,oi.product_name,oi.sku,oi.quantity,oi.unit_price,oi.line_total,
                     (SELECT GROUP_CONCAT(included_product.name ORDER BY gift_item.sort_order SEPARATOR ', ')
                      FROM vendor_gift_packages gift_package
                      JOIN vendor_gift_package_items gift_item ON gift_item.package_id=gift_package.id
                      JOIN products included_product ON included_product.id=gift_item.product_id
                      WHERE gift_package.package_product_id=oi.product_id) AS gift_package_items,
                     oi.vendor_order_status,o.order_number,o.order_status,o.payment_status,o.placed_at,o.total_amount,
                     u.full_name,ua.recipient_name,ua.mobile,ua.address_line1,ua.area,ua.city,ua.district,ua.country
              FROM order_items oi
              JOIN orders o ON o.id=oi.order_id
              JOIN users u ON u.id=o.customer_id
              LEFT JOIN user_addresses ua ON ua.id=o.shipping_address_id
              WHERE oi.vendor_id=?";
        $params=[$vendorId];
        $validStatuses=['pending','accepted','rejected','processing','ready_to_ship','shipped','delivered','completed','cancelled','returned','refunded'];
        if(in_array($status,$validStatuses,true)){$sql.=' AND oi.vendor_order_status=?';$params[]=$status;}
        if($search!==''){$sql.=' AND (o.order_number LIKE ? OR oi.product_name LIKE ? OR u.full_name LIKE ?)';$term='%'.$search.'%';array_push($params,$term,$term,$term);}
        $sql.=' ORDER BY o.placed_at DESC,oi.id DESC LIMIT 300';
        $s=Database::pdo()->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }
    public function vendorOrderSummary(int $vendorId): array {
        $s=Database::pdo()->prepare("SELECT COUNT(*) AS total,
                SUM(vendor_order_status='pending') AS pending,
                SUM(vendor_order_status IN ('accepted','processing','ready_to_ship')) AS processing,
                SUM(vendor_order_status='shipped') AS shipped
            FROM order_items WHERE vendor_id=?");
        $s->execute([$vendorId]);
        $summary=$s->fetch()?:[];
        return array_map('intval',array_merge(['total'=>0,'pending'=>0,'processing'=>0,'shipped'=>0],$summary));
    }
    public function vendorSalesLastWeek(int $vendorId): array {
        $s=Database::pdo()->prepare("SELECT DATE(o.placed_at) AS sale_date,COALESCE(SUM(oi.line_total),0) AS sales
            FROM order_items oi
            JOIN orders o ON o.id=oi.order_id
            WHERE oi.vendor_id=? AND o.payment_status='paid'
              AND o.placed_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY)
              AND o.placed_at<DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            GROUP BY DATE(o.placed_at)
            ORDER BY sale_date");
        $s->execute([$vendorId]);
        return $s->fetchAll();
    }
}
