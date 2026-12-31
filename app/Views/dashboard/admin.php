<?php
$chartMax=max(array_map(static fn(array $day): float=>(float)$day['sales'],$salesHistory));
$chartPoints=[];
foreach($salesHistory as $index=>$day){
    $x=count($salesHistory)>1?round($index*340/(count($salesHistory)-1),1):170;
    $y=round(96-((float)$day['sales']/max(1,$chartMax))*76,1);
    $chartPoints[]=$x.','.$y;
}
$chartLine=implode(' ',$chartPoints);
$vendorTotal=max(1,(int)($vendorBreakdown['total']??0));
$activePercent=(int)round(((int)($vendorBreakdown['active']??0))/$vendorTotal*100);
$pendingPercent=(int)round(((int)($vendorBreakdown['pending']??0))/$vendorTotal*100);
$suspendedPercent=(int)round(((int)($vendorBreakdown['suspended']??0))/$vendorTotal*100);
$rejectedPercent=max(0,100-$activePercent-$pendingPercent-$suspendedPercent);
$donutStyle='conic-gradient(#42bc78 0 '.$activePercent.'%,#f0b83f '.$activePercent.'% '.($activePercent+$pendingPercent).'%,#ef625e '.($activePercent+$pendingPercent).'% '.($activePercent+$pendingPercent+$suspendedPercent).'%,#c2cad6 '.($activePercent+$pendingPercent+$suspendedPercent).'% 100%)';
$trendText=static function(mixed $value): string {
    if($value===null){return 'New';}
    $number=(float)$value;
    return ($number>0?'+':'').number_format($number,1).'%';
};
$orderStatusLabels=['pending_payment'=>'Payment pending','confirmed'=>'Confirmed','processing'=>'Processing','ready_to_ship'=>'Ready to ship','shipped'=>'Shipped','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered','completed'=>'Completed','cancelled'=>'Cancelled','return_requested'=>'Return requested','returned'=>'Returned','refunded'=>'Refunded'];
$user=current_user();
?>
<div class="admin-dashboard">
  <?php $sectionKey='dashboard'; require __DIR__.'/../layouts/admin-sidebar.php'; ?>

  <div class="admin-main">
    <header class="admin-topbar">
      <a class="admin-brand" href="<?= e(url('/admin')) ?>"><span class="admin-brand-icon"><i class="bi bi-shop-window"></i></span><span>Business<span>Hub</span></span></a>
      <form class="admin-search" action="<?= e(url('/admin/products')) ?>" method="get"><i class="bi bi-search"></i><input name="search" type="search" placeholder="Search products by name or SKU..." aria-label="Search products"><kbd>Ctrl K</kbd></form>
      <div class="admin-topbar-actions">
        <a href="<?= e(url('/admin/vendors')) ?>" class="admin-top-icon admin-notification" aria-label="Notifications"><i class="bi bi-bell"></i><?php if((int)$stats['pending_vendors']>0): ?><b><?= (int)$stats['pending_vendors'] ?></b><?php endif; ?></a>
        <a href="#system-overview" class="admin-top-icon" aria-label="Help"><i class="bi bi-question-circle"></i></a>
        <span class="admin-avatar"><?= e(mb_substr($user['full_name']??'A',0,1,'UTF-8')) ?></span>
        <div class="admin-account"><strong><?= e($user['full_name']??'Admin') ?></strong><small><?= $user && $user['user_type']==='system_admin'?'System Administrator':'Administrator' ?></small></div>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="admin-account-toggle" aria-label="Log out"><i class="bi bi-box-arrow-right"></i></button></form>
      </div>
    </header>

    <main class="admin-content">
      <div class="admin-page-heading">
        <div><h1>Dashboard</h1><p>Welcome back! Here's what's happening with your marketplace.</p></div>
        <div class="admin-heading-actions"><span class="admin-date-range"><i class="bi bi-calendar3"></i><?= e(date('M j',strtotime('-6 days'))) ?> – <?= e(date('M j, Y')) ?></span><a class="admin-export-button" href="<?= e(url('/admin/orders')) ?>"><i class="bi bi-download"></i> View reports <i class="bi bi-chevron-down"></i></a></div>
      </div>

      <section class="admin-overview-grid">
        <div class="admin-dashboard-primary">
          <div class="admin-kpis">
            <article class="admin-kpi"><div class="admin-kpi-label">Total Sales <span class="admin-kpi-icon sales"><i class="bi bi-currency-exchange"></i></span></div><strong><?= money($stats['revenue']) ?></strong><small class="<?= (float)$stats['revenue_change']>=0?'trend-up':'trend-down' ?>"><i class="bi bi-arrow-up-right"></i> <?= e($trendText($stats['revenue_change'])) ?> <span>vs last 7 days</span></small></article>
            <article class="admin-kpi"><div class="admin-kpi-label">Total Orders <span class="admin-kpi-icon orders"><i class="bi bi-cart3"></i></span></div><strong><?= number_format((int)$stats['orders']) ?></strong><small class="<?= (float)$stats['orders_change']>=0?'trend-up':'trend-down' ?>"><i class="bi bi-arrow-up-right"></i> <?= e($trendText($stats['orders_change'])) ?> <span>vs last 7 days</span></small></article>
            <article class="admin-kpi"><div class="admin-kpi-label">Total Vendors <span class="admin-kpi-icon vendors"><i class="bi bi-shop"></i></span></div><strong><?= number_format((int)$stats['vendors']) ?></strong><small class="<?= (float)$stats['vendors_change']>=0?'trend-up':'trend-down' ?>"><i class="bi bi-arrow-up-right"></i> <?= e($trendText($stats['vendors_change'])) ?> <span>vs last 7 days</span></small></article>
            <article class="admin-kpi"><div class="admin-kpi-label">Total Customers <span class="admin-kpi-icon customers"><i class="bi bi-people-fill"></i></span></div><strong><?= number_format((int)$stats['customers']) ?></strong><small class="<?= (float)$stats['customers_change']>=0?'trend-up':'trend-down' ?>"><i class="bi bi-arrow-up-right"></i> <?= e($trendText($stats['customers_change'])) ?> <span>vs last 7 days</span></small></article>
            <article class="admin-kpi"><div class="admin-kpi-label">Total Products <span class="admin-kpi-icon products"><i class="bi bi-box-seam"></i></span></div><strong><?= number_format((int)$stats['products']) ?></strong><small class="<?= (float)$stats['products_change']>=0?'trend-up':'trend-down' ?>"><i class="bi bi-arrow-up-right"></i> <?= e($trendText($stats['products_change'])) ?> <span>vs last 7 days</span></small></article>
          </div>

          <section class="admin-primary-row">
            <article class="admin-card admin-sales-card" id="sales-overview">
              <div class="admin-card-heading"><div><h2>Sales Overview</h2><p>Paid order totals over the last 7 days</p></div><span class="admin-period-pill">Last 7 Days <i class="bi bi-chevron-down"></i></span></div>
              <div class="admin-chart-legend"><span></span> Sales (৳)</div>
              <div class="admin-sales-chart">
                <div class="admin-chart-y-labels"><span><?= money($chartMax) ?></span><span><?= money($chartMax*.75) ?></span><span><?= money($chartMax*.5) ?></span><span><?= money($chartMax*.25) ?></span><span>৳ 0</span></div>
                <svg viewBox="0 0 340 112" preserveAspectRatio="none" role="img" aria-label="Paid sales for the last seven days">
                  <defs><linearGradient id="adminSalesGradient" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#8055ed" stop-opacity=".22"/><stop offset="100%" stop-color="#8055ed" stop-opacity=".015"/></linearGradient></defs>
                  <path class="admin-chart-area" d="M<?= str_replace(' ', ' L',$chartLine) ?> L340,104 L0,104 Z"/>
                  <polyline class="admin-chart-line" points="<?= e($chartLine) ?>"/>
                  <?php foreach($salesHistory as $index=>$day): $coords=explode(',',$chartPoints[$index]); ?><circle class="admin-chart-point" cx="<?= e($coords[0]) ?>" cy="<?= e($coords[1]) ?>" r="2.8"/><?php endforeach; ?>
                </svg>
              </div>
              <div class="admin-chart-x-labels"><?php foreach($salesHistory as $day): ?><span><?= e($day['label']) ?></span><?php endforeach; ?></div>
            </article>

            <article class="admin-card admin-orders-card">
              <div class="admin-card-heading"><div><h2>Recent Orders</h2><p>Latest marketplace activity</p></div><a href="<?= e(url('/admin/orders')) ?>" class="admin-view-link">View All</a></div>
              <div class="admin-recent-orders">
                <?php foreach(array_slice($orders,0,5) as $order): $statusClass=in_array($order['order_status'],['completed','delivered'],true)?'status-complete':(in_array($order['order_status'],['cancelled','refunded','returned'],true)?'status-cancelled':'status-processing'); ?>
                  <div class="admin-order-row"><span class="admin-mini-avatar"><?= e(mb_substr($order['full_name'],0,1,'UTF-8')) ?></span><div class="admin-order-copy"><strong>#<?= e($order['order_number']) ?></strong><small><?= e($order['full_name']) ?></small></div><div class="admin-order-meta"><strong><?= money($order['total_amount']) ?></strong><small><?= e(date('M j, g:i A',strtotime($order['placed_at']))) ?></small></div><span class="admin-order-status <?= e($statusClass) ?>"><?= e($orderStatusLabels[$order['order_status']]??ucfirst($order['order_status'])) ?></span></div>
                <?php endforeach; ?>
                <?php if(!$orders): ?><div class="admin-empty">Orders will appear here when customers check out.</div><?php endif; ?>
              </div>
            </article>
          </section>

          <section class="admin-bottom-row">
            <article class="admin-card admin-vendor-overview">
              <div class="admin-card-heading"><div><h2>Vendor Overview</h2><p>Account verification status</p></div><a href="<?= e(url('/admin/vendors')) ?>" class="admin-view-link">Manage vendors</a></div>
              <div class="admin-vendor-overview-content">
                <div class="admin-vendor-donut-wrap"><div class="admin-vendor-donut" style="background:<?= e($donutStyle) ?>"><div><strong><?= number_format((int)($vendorBreakdown['total']??0)) ?></strong><small>Total Vendors</small></div></div></div>
                <div class="admin-vendor-legend">
                  <div><i class="legend-active"></i><span>Active</span><strong><?= number_format((int)($vendorBreakdown['active']??0)) ?></strong><small><?= $activePercent ?>%</small></div>
                  <div><i class="legend-pending"></i><span>Pending approval</span><strong><?= number_format((int)($vendorBreakdown['pending']??0)) ?></strong><small><?= $pendingPercent ?>%</small></div>
                  <div><i class="legend-suspended"></i><span>Suspended</span><strong><?= number_format((int)($vendorBreakdown['suspended']??0)) ?></strong><small><?= $suspendedPercent ?>%</small></div>
                  <div><i class="legend-rejected"></i><span>Rejected</span><strong><?= number_format((int)($vendorBreakdown['rejected']??0)) ?></strong><small><?= $rejectedPercent ?>%</small></div>
                </div>
              </div>
            </article>

            <article class="admin-card admin-registrations" id="recent-registrations">
              <div class="admin-card-heading"><div><h2>Recent Registrations</h2><p>Newest vendor applications</p></div><a href="<?= e(url('/admin/vendors')) ?>" class="admin-view-link">View All</a></div>
              <div class="admin-registration-list">
                <?php foreach($registrations as $index=>$registration): $registrationClass=$registration['status']==='active'?'registration-active':($registration['status']==='pending'?'registration-pending':'registration-other'); ?>
                  <div class="admin-registration-row"><span class="admin-registration-avatar registration-color-<?= $index%4 ?>"><i class="bi bi-shop"></i></span><div class="admin-registration-copy"><strong><?= e($registration['business_name']) ?></strong><small><?= e($registration['email']??'No email provided') ?></small></div><time><?= e(date('M j, Y',strtotime($registration['created_at']))) ?></time><span class="admin-registration-status <?= e($registrationClass) ?>"><?= e(ucfirst($registration['status'])) ?></span></div>
                <?php endforeach; ?>
                <?php if(!$registrations): ?><div class="admin-empty">New vendor applications will appear here.</div><?php endif; ?>
              </div>
            </article>
          </section>
        </div>

        <aside class="admin-dashboard-aside">
          <article class="admin-card admin-top-vendors">
            <div class="admin-card-heading"><div><h2>Top Vendors</h2><p>By paid sales</p></div><a href="<?= e(url('/admin/vendors')) ?>" class="admin-view-link">View All</a></div>
            <div class="admin-top-vendor-list">
              <?php foreach($topVendors as $index=>$vendor): ?>
                <div class="admin-top-vendor"><span class="admin-rank rank-<?= $index+1 ?>"><?= $index+1 ?></span><span class="admin-vendor-avatar"><?= e(mb_substr($vendor['business_name'],0,1,'UTF-8')) ?></span>                <div class="admin-top-vendor-copy"><strong><?= e($vendor['business_name']) ?></strong><small><i class="bi bi-shop"></i> <?= e(ucfirst($vendor['status'])) ?></small></div><div class="admin-top-vendor-sales"><strong><?= money($vendor['sales']) ?></strong><small><?= number_format((int)$vendor['paid_orders']) ?> orders</small></div></div>
              <?php endforeach; ?>
              <?php if(!$topVendors): ?><div class="admin-empty">Approved vendors will be listed here.</div><?php endif; ?>
            </div>
          </article>

          <article class="admin-card admin-system-overview" id="system-overview">
            <div class="admin-card-heading"><div><h2>System Overview</h2><p>Marketplace operations</p></div><i class="bi bi-three-dots"></i></div>
            <div class="admin-system-metric"><span class="system-metric-icon revenue-icon"><i class="bi bi-currency-exchange"></i></span><div><small>Total Revenue</small><strong><?= money($stats['revenue']) ?></strong></div></div>
            <div class="admin-system-metric"><span class="system-metric-icon payout-icon"><i class="bi bi-wallet2"></i></span><div><small>Pending Payouts</small><strong><?= money($stats['pending_payouts']) ?></strong></div></div>
            <div class="admin-system-metric"><span class="system-metric-icon returns-icon"><i class="bi bi-arrow-counterclockwise"></i></span><div><small>Return Requests</small><strong><?= number_format((int)$stats['pending_returns']) ?></strong></div></div>
            <div class="admin-system-metric"><span class="system-metric-icon vendor-review-icon"><i class="bi bi-person-check"></i></span><div><small>Vendor Approvals</small><strong><?= number_format((int)$stats['pending_vendors']) ?> pending</strong></div></div>
          </article>
        </aside>
      </section>
      <footer class="admin-footer"><span>Business Hub <span>·</span> Marketplace administration</span><span><i class="bi bi-shield-check"></i> Secure admin session</span></footer>
    </main>
  </div>
</div>
