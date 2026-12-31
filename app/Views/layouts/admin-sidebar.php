<?php $activeSection=$sectionKey??'dashboard'; ?>
<aside class="admin-sidebar">
  <nav class="admin-menu" aria-label="Admin navigation">
    <a class="admin-menu-link <?= $activeSection==='dashboard'?'active':'' ?>" href="<?= e(url('/admin')) ?>" <?= $activeSection==='dashboard'?'aria-current="page"':'' ?>><i class="bi bi-grid-fill"></i><span>Dashboard</span></a>
    <a class="admin-menu-link <?= $activeSection==='vendors'?'active':'' ?>" href="<?= e(url('/admin/vendors')) ?>" <?= $activeSection==='vendors'?'aria-current="page"':'' ?>><i class="bi bi-shop"></i><span>Vendors</span></a>
    <a class="admin-menu-link <?= $activeSection==='products'?'active':'' ?>" href="<?= e(url('/admin/products')) ?>" <?= $activeSection==='products'?'aria-current="page"':'' ?>><i class="bi bi-box-seam"></i><span>Products</span></a>
    <a class="admin-menu-link <?= $activeSection==='orders'?'active':'' ?>" href="<?= e(url('/admin/orders')) ?>" <?= $activeSection==='orders'?'aria-current="page"':'' ?>><i class="bi bi-cart3"></i><span>Orders</span></a>
    <a class="admin-menu-link <?= $activeSection==='support-messages'?'active':'' ?>" href="<?= e(url('/admin/messages')) ?>" <?= $activeSection==='support-messages'?'aria-current="page"':'' ?>><i class="bi bi-chat-dots"></i><span>Support Messages</span></a>
    <a class="admin-menu-link <?= $activeSection==='customers'?'active':'' ?>" href="<?= e(url('/admin/section?section=customers')) ?>" <?= $activeSection==='customers'?'aria-current="page"':'' ?>><i class="bi bi-people"></i><span>Customers</span></a>
    <a class="admin-menu-link <?= $activeSection==='categories'?'active':'' ?>" href="<?= e(url('/admin/categories')) ?>" <?= $activeSection==='categories'?'aria-current="page"':'' ?>><i class="bi bi-tags"></i><span>Categories</span></a>
    <a class="admin-menu-link <?= $activeSection==='coupons'?'active':'' ?>" href="<?= e(url('/admin/section?section=coupons')) ?>" <?= $activeSection==='coupons'?'aria-current="page"':'' ?>><i class="bi bi-ticket-perforated"></i><span>Coupons</span></a>
    <a class="admin-menu-link <?= $activeSection==='payments'?'active':'' ?>" href="<?= e(url('/admin/section?section=payments')) ?>" <?= $activeSection==='payments'?'aria-current="page"':'' ?>><i class="bi bi-credit-card"></i><span>Payments</span></a>
    <a class="admin-menu-link <?= in_array($activeSection,['binary','binary-network','binary-commissions','binary-withdrawals','binary-settings'],true)?'active':'' ?>" href="<?= e(url('/admin/binary')) ?>"><i class="bi bi-diagram-3-fill"></i><span>Binary Hub</span></a>
    <a class="admin-menu-link <?= $activeSection==='withdrawals'?'active':'' ?>" href="<?= e(url('/admin/binary/withdrawals')) ?>" <?= $activeSection==='withdrawals'?'aria-current="page"':'' ?>><i class="bi bi-arrow-left-right"></i><span>Withdrawals</span></a>
    <a class="admin-menu-link <?= $activeSection==='reviews'?'active':'' ?>" href="<?= e(url('/admin/section?section=reviews')) ?>" <?= $activeSection==='reviews'?'aria-current="page"':'' ?>><i class="bi bi-star"></i><span>Reviews &amp; Ratings</span></a>
    <a class="admin-menu-link <?= $activeSection==='disputes'?'active':'' ?>" href="<?= e(url('/admin/section?section=disputes')) ?>" <?= $activeSection==='disputes'?'aria-current="page"':'' ?>><i class="bi bi-shield-exclamation"></i><span>Disputes</span></a>
    <a class="admin-menu-link" href="<?= e(url('/admin#sales-overview')) ?>"><i class="bi bi-bar-chart-line"></i><span>Reports</span></a>
    <a class="admin-menu-link <?= $activeSection==='cms'?'active':'' ?>" href="<?= e(url('/admin/section?section=cms')) ?>" <?= $activeSection==='cms'?'aria-current="page"':'' ?>><i class="bi bi-file-earmark-richtext"></i><span>CMS</span></a>
    <a class="admin-menu-link <?= $activeSection==='notifications'?'active':'' ?>" href="<?= e(url('/admin/section?section=notifications')) ?>" <?= $activeSection==='notifications'?'aria-current="page"':'' ?>><i class="bi bi-bell"></i><span>Notifications</span></a>
    <a class="admin-menu-link <?= $activeSection==='settings'?'active':'' ?>" href="<?= e(url('/admin/section?section=settings')) ?>" <?= $activeSection==='settings'?'aria-current="page"':'' ?>><i class="bi bi-gear"></i><span>Settings</span></a>
    <a class="admin-menu-link <?= $activeSection==='activity-logs'?'active':'' ?>" href="<?= e(url('/admin/section?section=activity-logs')) ?>" <?= $activeSection==='activity-logs'?'aria-current="page"':'' ?>><i class="bi bi-clock-history"></i><span>Activity Logs</span></a>
  </nav>
  <div class="admin-sidebar-footer"><span class="admin-online-dot"></span><span>Marketplace online</span></div>
</aside>
