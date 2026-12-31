<?php
$vendorProductCount=(int)($vendorProductCount??($stats['products_total']??0));
$vendorOrderPendingCount=(int)($vendorOrderPendingCount??($stats['orders_pending']??0));
$vendorActivePage=$vendorActivePage??'dashboard';
?>
<header class="vendor-topbar">
  <a class="vendor-brand" href="<?= e(url('/vendor')) ?>"><span class="vendor-brand-mark"><i class="bi bi-bag-check-fill"></i></span><span>Business<span>Hub</span></span></a>
  <span class="vendor-store-name"><?= e($vendor['business_name']) ?><i class="bi bi-chevron-down"></i></span>
  <div class="vendor-search"><i class="bi bi-search"></i><input type="search" placeholder="Buscar productos, pedidos, clientes..." aria-label="Buscar en el panel"><kbd>⌘ K</kbd></div>
  <div class="vendor-top-actions">
    <a href="<?= e(url('/vendor')) ?>#pedidos" class="vendor-icon-button" aria-label="Mensajes"><i class="bi bi-chat-dots"></i></a>
    <a href="<?= e(url('/vendor')) ?>#pedidos" class="vendor-icon-button vendor-notify" aria-label="Notificaciones"><i class="bi bi-bell"></i><span></span></a>
    <a href="<?= e(url('/vendor')) ?>#wallet" class="vendor-icon-button" aria-label="Configuración"><i class="bi bi-gear"></i></a>
    <span class="vendor-profile"><?= e(mb_substr($vendor['business_name'],0,1,'UTF-8')) ?></span>
    <span class="vendor-user-name"><?= e(current_user()['full_name'] ?? 'Vendedor') ?></span>
    <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="vendor-logout">Salir <i class="bi bi-box-arrow-right"></i></button></form>
  </div>
</header>

<aside class="vendor-sidebar">
  <div class="vendor-sidebar-heading">Dashboard</div>
  <nav class="vendor-menu">
    <a class="vendor-menu-link <?= $vendorActivePage==='dashboard'?'active':'' ?>" href="<?= e(url('/vendor')) ?>"><i class="bi bi-grid-1x2-fill"></i><span>Home</span></a>
    <a class="vendor-menu-link <?= $vendorActivePage==='products'?'active':'' ?>" href="<?= e(url('/vendor/products')) ?>"><i class="bi bi-box-seam"></i><span>Productos</span><small><?= $vendorProductCount ?></small></a>
    <a class="vendor-menu-link <?= $vendorActivePage==='orders'?'active':'' ?>" href="<?= e(url('/vendor/orders')) ?>" <?= $vendorActivePage==='orders'?'aria-current="page"':'' ?>><i class="bi bi-receipt"></i><span>Orders</span><?php if(!empty($vendorOrderPendingCount)): ?><small><?= (int)$vendorOrderPendingCount ?></small><?php endif; ?></a>
    <a class="vendor-menu-link <?= $vendorActivePage==='gift-packages'?'active':'' ?>" href="<?= e(url('/vendor/gift-packages')) ?>" <?= $vendorActivePage==='gift-packages'?'aria-current="page"':'' ?>><i class="bi bi-gift"></i><span>Gift Package</span></a>
    <a class="vendor-menu-link" href="<?= e(url('/vendor#ventas')) ?>"><i class="bi bi-file-earmark-bar-graph"></i><span>Reports</span></a>
  </nav>
  <div class="vendor-sidebar-bottom"><span class="vendor-online-dot"></span>Your Panel</div>
</aside>
