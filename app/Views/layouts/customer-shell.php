<div class="admin-dashboard customer-hub">
  <?php require __DIR__.'/customer-sidebar.php'; ?>
  <div class="admin-main">
    <header class="admin-topbar">
      <a class="admin-brand" href="<?= e(url('/customer')) ?>"><span class="admin-brand-icon"><i class="bi bi-people-fill"></i></span><span>Busy<span>Hub</span></span></a>
      <div class="admin-topbar-actions">
        <a href="<?= e(url('/')) ?>" class="admin-top-icon" aria-label="Storefront"><i class="bi bi-shop"></i></a>
        <span class="admin-avatar"><?= e(mb_substr(($user['full_name'] ?? 'C'), 0, 1, 'UTF-8')) ?></span>
        <div class="admin-account"><strong><?= e($user['full_name'] ?? 'Customer') ?></strong><small>Customer Binary Hub</small></div>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="admin-account-toggle" aria-label="Log out"><i class="bi bi-box-arrow-right"></i></button></form>
      </div>
    </header>
    <main class="admin-content"><?= $content ?></main>
  </div>
</div>
