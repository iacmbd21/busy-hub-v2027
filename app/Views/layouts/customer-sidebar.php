<?php $activeSection = $sectionKey ?? 'dashboard'; ?>
<aside class="admin-sidebar customer-hub-sidebar">
  <nav class="admin-menu" aria-label="Customer hub navigation">
    <a class="admin-menu-link <?= $activeSection==='dashboard'?'active':'' ?>" href="<?= e(url('/customer')) ?>"><i class="bi bi-grid-fill"></i><span>Overview</span></a>
    <a class="admin-menu-link <?= $activeSection==='network'?'active':'' ?>" href="<?= e(url('/customer/network')) ?>"><i class="bi bi-diagram-3"></i><span>Binary Network</span></a>
    <a class="admin-menu-link <?= $activeSection==='store'?'active':'' ?>" href="<?= e(url('/customer/store')) ?>"><i class="bi bi-shop-window"></i><span>My Product Store</span></a>
    <a class="admin-menu-link <?= $activeSection==='volume'?'active':'' ?>" href="<?= e(url('/customer/volume')) ?>"><i class="bi bi-bar-chart"></i><span>Team Volume</span></a>
    <a class="admin-menu-link <?= $activeSection==='commissions'?'active':'' ?>" href="<?= e(url('/customer/commissions')) ?>"><i class="bi bi-cash-coin"></i><span>Commissions</span></a>
    <a class="admin-menu-link <?= $activeSection==='wallet'?'active':'' ?>" href="<?= e(url('/customer/wallet')) ?>"><i class="bi bi-wallet2"></i><span>Wallet &amp; Withdraw</span></a>
    <a class="admin-menu-link" href="<?= e(url('/')) ?>"><i class="bi bi-bag"></i><span>Shop</span></a>
  </nav>
  <div class="admin-sidebar-footer"><span class="admin-online-dot"></span><span>Binary hub online</span></div>
</aside>
