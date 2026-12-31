<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Models\Dashboard;
use App\Models\Vendor;
use App\Models\Product;
use App\Models\Category;
use App\Core\Csrf;
use App\Core\Database;

class DashboardController extends Controller {
    public function admin(): void {
        $this->requireRole(['admin','system_admin']);
        $dashboard=new Dashboard();
        $salesByDate=[];
        foreach($dashboard->adminSalesLastWeek() as $row){$salesByDate[$row['sale_date']]=(float)$row['sales'];}
        $salesHistory=[];
        for($days=6;$days>=0;$days--){
            $date=date('Y-m-d',strtotime('-'.$days.' days'));
            $salesHistory[]=['date'=>$date,'label'=>date('M j',strtotime($date)),'sales'=>$salesByDate[$date]??0];
        }
        $this->view('dashboard/admin',[
            'title'=>'Admin Dashboard',
            'stats'=>$dashboard->adminOverview(),
            'orders'=>$dashboard->recentOrders(),
            'topVendors'=>$dashboard->topVendors(),
            'vendorBreakdown'=>$dashboard->vendorStatusBreakdown(),
            'registrations'=>$dashboard->recentVendorRegistrations(),
            'salesHistory'=>$salesHistory,
        ]);
    }
    public function systemAdmin(): void {
        $this->requireRole(['system_admin']);
        $this->view('dashboard/system-admin',['title'=>'System Admin Dashboard','stats'=>(new Dashboard())->stats()]);
    }
    public function vendor(): void {
        $u=$this->requireRole(['vendor']);$v=(new Vendor())->findByUser((int)$u['id']);
        if(!$v){http_response_code(403);exit('Vendor profile not found.');}
        $dashboard=new Dashboard();
        $salesByDate=[];
        foreach($dashboard->vendorSalesLastWeek((int)$v['id']) as $row){$salesByDate[$row['sale_date']]=(float)$row['sales'];}
        $salesHistory=[];
        for($days=6;$days>=0;$days--){
            $date=date('Y-m-d',strtotime('-'.$days.' days'));
            $salesHistory[]=['date'=>$date,'label'=>date('D',strtotime($date)),'sales'=>$salesByDate[$date]??0];
        }
        $products=(new Product())->byVendor((int)$v['id']);
        $this->view('dashboard/vendor',[
            'title'=>'Vendor Dashboard',
            'vendorPortal'=>true,
            'vendor'=>$v,
            'stats'=>$dashboard->vendorOverview((int)$v['id']),
            'orders'=>$dashboard->vendorRecentOrders((int)$v['id']),
            'salesHistory'=>$salesHistory,
            'products'=>array_slice(array_values(array_filter($products,static fn(array $p): bool=>$p['status']==='approved'||$p['status']==='active')),0,4),
        ]);
    }
    public function products(): void {
        $u=$this->requireRole(['vendor']);$v=(new Vendor())->findByUser((int)$u['id']);
        $products=(new Product())->byVendor((int)$v['id']);
        $this->view('vendor/products/index',['title'=>'My Products','vendorPortal'=>true,'vendorActivePage'=>'products','vendorProductCount'=>count($products),'products'=>$products,'vendor'=>$v]);
    }
    public function vendorOrders(): void {
        $u=$this->requireRole(['vendor']);$v=(new Vendor())->findByUser((int)$u['id']);
        $validStatuses=['pending','accepted','rejected','processing','ready_to_ship','shipped','delivered','completed','cancelled','returned','refunded'];
        $status=trim((string)($_GET['status']??''));
        if(!in_array($status,$validStatuses,true)){$status='';}
        $search=trim((string)($_GET['search']??''));
        if(mb_strlen($search)>120){$search=mb_substr($search,0,120);}
        $dashboard=new Dashboard();
        $summary=$dashboard->vendorOrderSummary((int)$v['id']);
        $this->view('vendor/orders/index',[
            'title'=>'Manage Orders',
            'vendorPortal'=>true,
            'vendorActivePage'=>'orders',
            'vendorProductCount'=>count((new Product())->byVendor((int)$v['id'])),
            'vendorOrderPendingCount'=>$summary['pending'],
            'vendor'=>$v,
            'orders'=>$dashboard->vendorOrders((int)$v['id'],$status,$search),
            'orderSummary'=>$summary,
            'selectedStatus'=>$status,
            'search'=>$search,
        ]);
    }
    public function updateVendorOrderStatus(): void {
        $u=$this->requireRole(['vendor']);Csrf::verify();
        $v=(new Vendor())->findByUser((int)$u['id']);
        $itemId=(int)($_POST['order_item_id']??0);
        $newStatus=trim((string)($_POST['status']??''));
        if($itemId<1 || !in_array($newStatus,['accepted','rejected','processing','ready_to_ship','shipped','delivered','completed','cancelled'],true)){
            http_response_code(400);exit('Invalid order item status.');
        }
        $db=Database::pdo();$db->beginTransaction();
        try{
            $query=$db->prepare("SELECT oi.order_id,oi.vendor_order_status,o.order_status
                FROM order_items oi JOIN orders o ON o.id=oi.order_id
                WHERE oi.id=? AND oi.vendor_id=? FOR UPDATE");
            $query->execute([$itemId,(int)$v['id']]);$item=$query->fetch();
            if(!$item){$db->rollBack();http_response_code(404);exit('Order item not found.');}
            $transitions=[
                'pending'=>['accepted','rejected'],
                'accepted'=>['processing','cancelled'],
                'processing'=>['ready_to_ship','cancelled'],
                'ready_to_ship'=>['shipped','cancelled'],
                'shipped'=>['delivered'],
                'delivered'=>['completed'],
            ];
            if(in_array($item['order_status'],['cancelled','return_requested','returned','refunded','completed'],true)
                || !in_array($newStatus,$transitions[$item['vendor_order_status']]??[],true)){
                $db->rollBack();flash('error','This fulfillment status change is not allowed.');
                $this->redirect('/vendor/orders');
            }
            $db->prepare('UPDATE order_items SET vendor_order_status=? WHERE id=? AND vendor_id=?')
                ->execute([$newStatus,$itemId,(int)$v['id']]);
            $db->prepare('INSERT INTO order_status_history(order_id,order_item_id,old_status,new_status,note,changed_by) VALUES(?,?,?,?,?,?)')
                ->execute([(int)$item['order_id'],$itemId,$item['vendor_order_status'],$newStatus,'Fulfillment updated by vendor.',(int)$u['id']]);
            if(in_array($newStatus,['delivered','completed'],true)){
                $progress=$db->prepare(
                    "SELECT COUNT(CASE WHEN vendor_order_status NOT IN ('rejected','cancelled','returned','refunded') THEN 1 END) AS active_items,
                            SUM(vendor_order_status IN ('delivered','completed')) AS delivered_items,
                            SUM(vendor_order_status='completed') AS completed_items
                     FROM order_items WHERE order_id=?"
                );
                $progress->execute([(int)$item['order_id']]);
                $counts=$progress->fetch();
                $activeItems=(int)($counts['active_items']??0);
                if($activeItems>0 && (int)$counts['delivered_items']===$activeItems){
                    $orderStatus=(int)$counts['completed_items']===$activeItems?'completed':'delivered';
                    $db->prepare(
                        "UPDATE orders SET order_status=?,payment_status='paid',
                           completed_at=COALESCE(completed_at,NOW()) WHERE id=?"
                    )->execute([$orderStatus,(int)$item['order_id']]);
                    $db->prepare(
                        "UPDATE payments SET status='success',paid_at=COALESCE(paid_at,NOW())
                         WHERE order_id=? AND status IN ('initiated','pending')"
                    )->execute([(int)$item['order_id']]);
                    $windowHours=max(1,(new \App\Services\CommissionSettingsService())->getInt('sales_return_window_hours',12));
                    $db->prepare(
                        "UPDATE order_commission_attributions
                         SET eligible_at=COALESCE(eligible_at,DATE_ADD(NOW(),INTERVAL ? HOUR))
                         WHERE order_id=? AND attribution_status='pending'"
                    )->execute([$windowHours,(int)$item['order_id']]);
                }
            }
            if(in_array($newStatus,['rejected','cancelled'],true)){
                $db->prepare("UPDATE order_commission_attributions SET attribution_status='reversed'
                    WHERE order_item_id=? AND attribution_status='pending'")->execute([$itemId]);
                (new \App\Services\OrderMarginCommissionService())->reverseForOrder((int)$item['order_id'],$itemId);
            }
            $db->commit();flash('success','Order fulfillment updated.');
        }catch(\Throwable $error){
            if($db->inTransaction()){$db->rollBack();}
            throw $error;
        }
        $this->redirect('/vendor/orders');
    }
    public function productForm(): void {
        $u=$this->requireRole(['vendor']);$v=(new Vendor())->findByUser((int)$u['id']);
        if($v['status']!=='active'){flash('error','Your vendor account must be approved before adding products.');$this->redirect('/vendor');}
        $id=(int)($_GET['id']??0);$product=null;
        if($id){$product=(new Product())->find($id);if(!$product || (int)$product['vendor_id']!==(int)$v['id']){http_response_code(404);exit('Product not found');}}
        if($_SERVER['REQUEST_METHOD']==='POST'){
            Csrf::verify();
            $name=trim($_POST['name']??'');$sku=trim($_POST['sku']??'');
            if(!$name||!$sku||!is_numeric($_POST['selling_price']??null)||!is_numeric($_POST['regular_price']??null)){flash('error','Product name, SKU and valid prices are required.');$this->redirect('/vendor/products/create');}
            $stockStatus=$_POST['is_in_stock']??'0';
            if(!in_array((string)$stockStatus,['0','1'],true)){flash('error','Choose whether this product is in stock.');$this->redirect($id?'/vendor/products/edit?id='.$id:'/vendor/products/create');}
            $slug=$product && $name===$product['name']
                ?$product['slug']
                :strtolower(trim(preg_replace('/[^a-z0-9]+/i','-',$name),'-')).'-'.bin2hex(random_bytes(3));
            try {
                $imageExtension=null;
                if(!empty($_FILES['product_image']['tmp_name']) && is_uploaded_file($_FILES['product_image']['tmp_name'])){
                    $size=(int)($_FILES['product_image']['size']??0);
                    $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($_FILES['product_image']['tmp_name']);
                    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                    if(!isset($allowed[$mime]) || $size>5*1024*1024){
                        flash('error','Image must be JPG, PNG or WEBP and no larger than 5 MB.');
                        $this->redirect($id?'/vendor/products/edit?id='.$id:'/vendor/products/create');
                    }
                    $imageExtension=$allowed[$mime];
                }
                $data=['vendor_id'=>(int)$v['id'],'category_id'=>(int)$_POST['category_id'],'product_type_id'=>(int)$_POST['product_type_id'],'product_category_id'=>(int)$_POST['product_category_id'],'sku'=>$sku,'name'=>$name,'slug'=>$slug,'short_description'=>trim($_POST['short_description']??''),'description'=>trim($_POST['description']??''),'brand'=>trim($_POST['brand']??''),'regular_price'=>(float)$_POST['regular_price'],'selling_price'=>(float)$_POST['selling_price'],'discount_price'=>$_POST['discount_price']!==''?(float)$_POST['discount_price']:null,'wholesale_price'=>$_POST['wholesale_price']!==''?(float)$_POST['wholesale_price']:null,'is_in_stock'=>$stockStatus==='1','image_changed'=>$imageExtension!==null];
                $productModel=new Product();
                $savedId=$productModel->save($data,$id?:null);
                if ($imageExtension!==null) {
                    $tmp=$_FILES['product_image']['tmp_name'];
                    $filename='product_'.$savedId.'_'.bin2hex(random_bytes(6)).'.'.$imageExtension;
                    $destination=BASE_PATH.'/public/uploads/products/'.$filename;
                    if (move_uploaded_file($tmp,$destination)) (new Product())->savePrimaryImage($savedId,$filename);
                }
                if(!$id){
                    flash('success','Product submitted for admin review.');
                }else{
                    $savedProduct=$productModel->find($savedId);
                    flash('success',($savedProduct['status']??'')==='pending'
                        ?'Product saved. This product is awaiting admin approval.'
                        :'Product saved. Admin approval is not required for this change.');
                }
                $this->redirect('/vendor/products');
            } catch(\Throwable $e){flash('error','Could not save product. Check SKU uniqueness and required fields.');}
        }
        $this->view('vendor/products/form',['title'=>$id?'Edit Product':'Add Product','vendorPortal'=>true,'vendorActivePage'=>'products','vendorProductCount'=>count((new Product())->byVendor((int)$v['id'])),'vendor'=>$v,'product'=>$product,'categories'=>(new Category())->active(),'types'=>Database::pdo()->query('SELECT * FROM product_types WHERE status=1 ORDER BY sort_order')->fetchAll(),'productCategories'=>Database::pdo()->query('SELECT * FROM product_categories WHERE status=1 ORDER BY sort_order')->fetchAll()]);
    }
    public function deleteVendorProduct(): void {
        $u=$this->requireRole(['vendor']);Csrf::verify();
        $v=(new Vendor())->findByUser((int)$u['id']);
        $id=(int)($_POST['product_id']??0);
        $product=$id?(new Product())->find($id):null;
        if(!$product || $product['deleted_at']!==null || (int)$product['vendor_id']!==(int)$v['id']){
            http_response_code(404);exit('Product not found');
        }
        (new Product())->deleteForVendor($id,(int)$v['id']);
        flash('success','Product deleted from your catalogue.');
        $this->redirect('/vendor/products');
    }
    public function adminProducts(): void {
        $this->requireRole(['admin','system_admin']);
        $status=trim($_GET['status']??'');$search=trim($_GET['search']??'');
        $this->view('admin/products/index',['title'=>'Admin Section','sectionKey'=>'products','pageTitle'=>'Products','products'=>(new Product())->allForAdmin($status?:null,$search),'status'=>$status,'search'=>$search]);
    }
    public function reviewProduct(): void {
        $u=$this->requireRole(['admin','system_admin']);Csrf::verify();
        $id=(int)($_POST['product_id']??0);$status=$_POST['status']??'';
        if(!in_array($status,['approved','rejected','suspended'],true)){http_response_code(400);exit('Invalid status');}
        (new Product())->updateStatus($id,$status,(int)$u['id'],trim($_POST['reason']??'')?:null);
        flash('success','Product review saved.');$this->redirect('/admin/products');
    }
    public function vendors(): void {
        $this->requireRole(['admin','system_admin']);
        $this->view('admin/vendors/index',['title'=>'Admin Section','sectionKey'=>'vendors','pageTitle'=>'Vendors','vendors'=>(new Vendor())->all()]);
    }
    public function reviewVendor(): void {
        $u=$this->requireRole(['admin','system_admin']);Csrf::verify();
        $id=(int)($_POST['vendor_id']??0);$status=$_POST['status']??'';
        if(!in_array($status,['active','rejected','suspended'],true)){http_response_code(400);exit('Invalid status');}
        (new Vendor())->verify($id,(int)$u['id'],$status);flash('success','Vendor status updated.');$this->redirect('/admin/vendors');
    }
    public function categories(): void {
        $this->requireRole(['admin','system_admin']);
        if($_SERVER['REQUEST_METHOD']==='POST'){Csrf::verify();$name=trim($_POST['name']??'');$parent=(int)($_POST['parent_id']??0)?:null;if($name){try{(new Category())->create($name,$parent);flash('success','Category created.');}catch(\Throwable $e){flash('error','Could not create category. Name may already exist.');}}$this->redirect('/admin/categories');}
        $this->view('admin/categories/index',['title'=>'Admin Section','sectionKey'=>'categories','pageTitle'=>'Categories','categories'=>(new Category())->all()]);
    }
    public function orders(): void {
        $this->requireRole(['admin','system_admin']);
        $db=Database::pdo();
        $orders=$db->query("SELECT o.*,u.full_name FROM orders o JOIN users u ON u.id=o.customer_id ORDER BY o.placed_at DESC LIMIT 300")->fetchAll();
        $orderIds=array_map(static fn(array $order): int=>(int)$order['id'],$orders);
        $items=[];
        if($orderIds){
            $placeholders=implode(',',array_fill(0,count($orderIds),'?'));
            $itemQuery=$db->prepare("SELECT oi.order_id,oi.product_name,oi.quantity,oi.line_total,v.business_name,a.platform_commission_amount,a.vendor_net_amount,a.referrer_customer_id,a.sales_referrer_customer_id,a.wholesale_amount,a.commissionable_amount,a.personal_commission_amount,a.admin_commission_amount,a.binary_pool_amount
                                     FROM order_items oi JOIN vendors v ON v.id=oi.vendor_id
                                     LEFT JOIN order_commission_attributions a ON a.order_item_id=oi.id
                                     WHERE oi.order_id IN ({$placeholders}) ORDER BY oi.id");
            $itemQuery->execute($orderIds);$items=$itemQuery->fetchAll();
        }
        $itemsByOrder=[];
        foreach($items as $item){$itemsByOrder[(int)$item['order_id']][]=$item;}
        $returns=$db->query("SELECT rr.*,o.order_number,u.full_name FROM return_requests rr JOIN orders o ON o.id=rr.order_id JOIN users u ON u.id=rr.customer_id WHERE rr.status IN ('requested','approved') ORDER BY rr.created_at DESC LIMIT 200")->fetchAll();
        $this->view('admin/orders/index',['title'=>'Admin Section','sectionKey'=>'orders','pageTitle'=>'Orders','orders'=>$orders,'itemsByOrder'=>$itemsByOrder,'returns'=>$returns]);
    }
    public function updateOrderStatus(): void {
        $this->requireRole(['admin','system_admin']);Csrf::verify();
        $id=(int)($_POST['order_id']??0);$status=trim((string)($_POST['status']??''));
        if($id<1 || !in_array($status,['processing','ready_to_ship','shipped','delivered','completed','cancelled'],true)){
            http_response_code(400);exit('Invalid order status.');
        }
        $db=Database::pdo();$db->beginTransaction();
        try{
            $query=$db->prepare('SELECT order_status FROM orders WHERE id=? FOR UPDATE');$query->execute([$id]);$current=$query->fetchColumn();
            if($current===false){throw new \RuntimeException('Order not found.');}
            $transitions=[
                'confirmed'=>['processing','cancelled'],
                'processing'=>['ready_to_ship','cancelled'],
                'ready_to_ship'=>['shipped','cancelled'],
                'shipped'=>['delivered'],
                'delivered'=>['completed'],
            ];
            if(!in_array($status,$transitions[$current]??[],true)){throw new \RuntimeException('This order status transition is not allowed.');}
            if(in_array($status,['delivered','completed'],true)){
                $db->prepare("UPDATE orders SET order_status=?,payment_status='paid',completed_at=COALESCE(completed_at,NOW()) WHERE id=?")->execute([$status,$id]);
                $db->prepare("UPDATE payments SET status='success',paid_at=COALESCE(paid_at,NOW()) WHERE order_id=? AND status IN ('initiated','pending')")->execute([$id]);
                $windowHours=max(1,(new \App\Services\CommissionSettingsService())->getInt('sales_return_window_hours',12));
                $db->prepare("UPDATE order_commission_attributions SET eligible_at=COALESCE(eligible_at,DATE_ADD(NOW(),INTERVAL ? HOUR)) WHERE order_id=? AND attribution_status='pending'")->execute([$windowHours,$id]);
            }else{
                $db->prepare('UPDATE orders SET order_status=? WHERE id=?')->execute([$status,$id]);
            }
            $itemStatus=['processing'=>'processing','ready_to_ship'=>'ready_to_ship','shipped'=>'shipped','delivered'=>'delivered','completed'=>'completed','cancelled'=>'cancelled'][$status]??null;
            if($itemStatus!==null){$db->prepare("UPDATE order_items SET vendor_order_status=? WHERE order_id=? AND vendor_order_status NOT IN ('rejected','cancelled','returned','refunded')")->execute([$itemStatus,$id]);}
            if($status==='cancelled'){
                $db->prepare("UPDATE order_commission_attributions SET attribution_status='reversed' WHERE order_id=?")->execute([$id]);
                (new \App\Services\OrderMarginCommissionService())->reverseForOrder($id);
            }
            $db->commit();flash('success','Order status updated.');
        }catch(\Throwable $error){
            if($db->inTransaction()){$db->rollBack();}
            flash('error',$error->getMessage());
        }
        $this->redirect('/admin/orders');
    }
    public function reviewReturn(): void {
        $admin=$this->requireRole(['admin','system_admin']);Csrf::verify();
        $id=(int)($_POST['return_id']??0);$action=trim((string)($_POST['action']??''));
        if($id<1 || !in_array($action,['approve','reject','refunded'],true)){http_response_code(400);exit('Invalid return action.');}
        $db=Database::pdo();$db->beginTransaction();
        try{
            $query=$db->prepare("SELECT rr.*,o.order_status,o.payment_status,o.id AS order_id FROM return_requests rr JOIN orders o ON o.id=rr.order_id WHERE rr.id=? FOR UPDATE");
            $query->execute([$id]);$return=$query->fetch();
            if(!$return){throw new \RuntimeException('Return request not found.');}
            if($action==='refunded' && $return['status']!=='approved'){throw new \RuntimeException('Approve the return before marking it refunded.');}
            if(in_array($action,['approve','reject'],true) && $return['status']!=='requested'){throw new \RuntimeException('This return request has already been reviewed.');}
            $newStatus=['approve'=>'approved','reject'=>'rejected','refunded'=>'refunded'][$action];
            $db->prepare('UPDATE return_requests SET status=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?')->execute([$newStatus,(int)$admin['id'],$id]);
            if($action==='approve'){
                $db->prepare("UPDATE orders SET order_status='return_requested' WHERE id=?")->execute([$return['order_id']]);
            }elseif($action==='reject'){
                $db->prepare("UPDATE orders SET order_status='delivered' WHERE id=? AND order_status='return_requested'")->execute([$return['order_id']]);
            }else{
                $db->prepare("UPDATE orders SET order_status='returned',payment_status='refunded' WHERE id=?")->execute([$return['order_id']]);
                $db->prepare("UPDATE payments SET status='refunded' WHERE order_id=? AND status IN ('success','partially_refunded')")->execute([$return['order_id']]);
                $db->prepare("UPDATE order_commission_attributions SET attribution_status='returned' WHERE order_id=?")->execute([$return['order_id']]);
                (new \App\Services\OrderMarginCommissionService())->reverseForOrder((int)$return['order_id']);
            }
            $db->commit();flash('success','Return request updated.');
        }catch(\Throwable $error){
            if($db->inTransaction()){$db->rollBack();}
            flash('error',$error->getMessage());
        }
        $this->redirect('/admin/orders');
    }
    public function adminModule(): void {
        $user=$this->requireRole(['admin','system_admin']);
        $section=trim($_GET['section']??'');
        $modules=[
            'customers'=>[
                'title'=>'Customers',
                'description'=>'Customer accounts registered in the marketplace.',
                'columns'=>['Name','Email','Mobile','Status','Joined'],
                'sql'=>"SELECT full_name,email,mobile,status,created_at AS joined FROM users WHERE user_type='customer' AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 100",
            ],
            'coupons'=>[
                'title'=>'Coupons',
                'description'=>'Coupon codes and their current validity.',
                'columns'=>['Code','Discount','Minimum order','Status','Starts','Ends'],
                'sql'=>"SELECT code,CONCAT(discount_type,' ',discount_value),minimum_order_amount,CASE WHEN status=1 THEN 'Active' ELSE 'Inactive' END,starts_at,ends_at FROM coupons ORDER BY created_at DESC LIMIT 100",
            ],
            'payments'=>[
                'title'=>'Payments',
                'description'=>'Recent payment transactions. Sensitive gateway details are not displayed.',
                'columns'=>['Transaction','Order','Customer','Method','Amount','Status','Created'],
                'sql'=>"SELECT COALESCE(p.transaction_reference,'—'),o.order_number,u.full_name,p.payment_method,CONCAT(p.currency,' ',FORMAT(p.amount,2)),p.status,p.created_at FROM payments p JOIN orders o ON o.id=p.order_id JOIN users u ON u.id=o.customer_id ORDER BY p.created_at DESC LIMIT 100",
            ],
            'withdrawals'=>[
                'title'=>'Withdrawals',
                'description'=>'Vendor payout requests. Bank account details are not displayed.',
                'columns'=>['Payout','Vendor','Amount','Method','Provider','Status','Requested'],
                'sql'=>"SELECT p.payout_number,v.business_name,CONCAT('BDT ',FORMAT(p.amount,2)),p.payment_method,COALESCE(p.bank_or_provider,'—'),p.status,p.created_at FROM payout_requests p JOIN vendors v ON v.id=p.vendor_id ORDER BY p.created_at DESC LIMIT 100",
            ],
            'reviews'=>[
                'title'=>'Reviews & Ratings',
                'description'=>'Customer product reviews and their moderation status.',
                'columns'=>['Product','Customer','Rating','Title','Review','Status','Created'],
                'sql'=>"SELECT p.name,u.full_name,r.rating,COALESCE(r.title,'—'),LEFT(COALESCE(r.review_text,''),120),r.status,r.created_at FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.customer_id ORDER BY r.created_at DESC LIMIT 100",
            ],
            'disputes'=>[
                'title'=>'Disputes',
                'description'=>'Customer support cases that may need follow-up.',
                'columns'=>['Ticket','Customer','Subject','Priority','Status','Updated'],
                'sql'=>"SELECT t.ticket_number,u.full_name,t.subject,t.priority,t.status,t.updated_at FROM support_tickets t JOIN users u ON u.id=t.user_id ORDER BY t.updated_at DESC LIMIT 100",
            ],
            'cms'=>[
                'title'=>'CMS',
                'description'=>'Homepage banners and their publication status.',
                'columns'=>['Title','Placement','Target URL','Status','Starts','Ends'],
                'sql'=>"SELECT title,placement,COALESCE(target_url,'—'),CASE WHEN status=1 THEN 'Active' ELSE 'Inactive' END,starts_at,ends_at FROM banners ORDER BY sort_order,created_at DESC LIMIT 100",
            ],
            'notifications'=>[
                'title'=>'Notifications',
                'description'=>'Recent system notifications and their recipients.',
                'columns'=>['Title','Type','Recipient','Read','Created'],
                'sql'=>"SELECT n.title,n.notification_type,COALESCE(u.full_name,'All users'),CASE WHEN n.is_read=1 THEN 'Read' ELSE 'Unread' END,n.created_at FROM notifications n LEFT JOIN users u ON u.id=n.user_id ORDER BY n.created_at DESC LIMIT 100",
            ],
            'activity-logs'=>[
                'title'=>'Activity Logs',
                'description'=>'Recent administrative actions.',
                'columns'=>['Administrator','Module','Action','Description','Date'],
                'sql'=>"SELECT COALESCE(u.full_name,'Unknown'),l.module_name,l.action,COALESCE(l.description,'—'),l.created_at FROM admin_activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.created_at DESC LIMIT 100",
            ],
        ];
        if($section==='settings'){
            if($user['user_type']!=='system_admin'){
                http_response_code(403);
                $this->view('admin/module',['title'=>'Admin Section','sectionKey'=>'settings','pageTitle'=>'Settings','description'=>'System settings require a system administrator.','columns'=>[],'rows'=>[],'emptyMessage'=>'Access to system settings is limited to system administrators.']);
                return;
            }
            $this->redirect('/system-admin/settings');
        }
        if(!isset($modules[$section])){
            http_response_code(404);
            $this->view('errors/404',['title'=>'Page not found']);
            return;
        }
        $module=$modules[$section];
        $rows=Database::pdo()->query($module['sql'])->fetchAll(\PDO::FETCH_NUM);
        $this->view('admin/module',[
            'title'=>'Admin Section',
            'sectionKey'=>$section,
            'pageTitle'=>$module['title'],
            'description'=>$module['description'],
            'columns'=>$module['columns'],
            'rows'=>$rows,
        ]);
    }
    public function settings(): void {
        $this->requireRole(['system_admin']);
        if($_SERVER['REQUEST_METHOD']==='POST'){
            Csrf::verify();
            $contactKeys=['site_email','site_mobile'];
            $socialKeys=['social_facebook','social_instagram','social_youtube','social_whatsapp','social_tiktok','social_x','social_linkedin'];
            $email=trim((string)($_POST['site_email']??''));
            if($email!=='' && filter_var($email,FILTER_VALIDATE_EMAIL)===false){
                flash('error','Enter a valid contact email address.');
                $this->redirect('/system-admin/settings');
            }
            $mobile=trim((string)($_POST['site_mobile']??''));
            if($mobile!=='' && !preg_match('/^[0-9+().\-\s]{5,30}$/D',$mobile)){
                flash('error','Enter a valid contact phone or mobile number.');
                $this->redirect('/system-admin/settings');
            }
            foreach($socialKeys as $key){
                $socialUrl=trim((string)($_POST[$key]??''));
                if($socialUrl!=='' && (!filter_var($socialUrl,FILTER_VALIDATE_URL) || strtolower((string)parse_url($socialUrl,PHP_URL_SCHEME))!=='https')){
                    flash('error','Social profile links must be valid HTTPS URLs.');
                    $this->redirect('/system-admin/settings');
                }
            }
            $keys=array_merge(
                ['site_name','site_tagline','default_currency','default_country','default_commission_percent'],
                $contactKeys,
                $socialKeys
            );
            $save=Database::pdo()->prepare(
                "INSERT INTO system_settings (setting_group,setting_key,setting_value,value_type,is_public)
                 VALUES ('general',?,?, 'string',1)
                 ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),is_public=1"
            );
            foreach($keys as $key){
                if(isset($_POST[$key])){$save->execute([$key,trim((string)$_POST[$key])]);}
            }
            flash('success','System settings updated.');$this->redirect('/system-admin/settings');
        }
        $rows=Database::pdo()->query("SELECT setting_key,setting_value FROM system_settings WHERE setting_key IN ('site_name','site_tagline','default_currency','default_country','default_commission_percent','site_email','site_mobile','social_facebook','social_instagram','social_youtube','social_whatsapp','social_tiktok','social_x','social_linkedin')")->fetchAll();
        $settings=[];foreach($rows as $r)$settings[$r['setting_key']]=$r['setting_value'];
        $this->view('admin/settings/index',['title'=>'System Settings','settings'=>$settings]);
    }
}
