<div class="admin-dashboard">
  <?php require __DIR__.'/admin-sidebar.php'; ?>
  <div class="admin-main">
    <header class="admin-topbar">
      <a class="admin-brand" href="<?= e(url('/admin')) ?>"><span class="admin-brand-icon"><i class="bi bi-shop-window"></i></span><span>Business<span>Hub</span></span></a>
      <form class="admin-search" action="<?= e(url('/admin/products')) ?>" method="get"><i class="bi bi-search"></i><input name="search" type="search" placeholder="Search products by name or SKU..." aria-label="Search products"><kbd>Ctrl K</kbd></form>
      <div class="admin-topbar-actions">
        <a href="<?= e(url('/admin/section?section=notifications')) ?>" class="admin-top-icon" aria-label="Notifications"><i class="bi bi-bell"></i></a>
        <a href="<?= e(url('/admin#sales-overview')) ?>" class="admin-top-icon" aria-label="Help and reports"><i class="bi bi-question-circle"></i></a>
        <span class="admin-avatar"><?= e(mb_substr($user['full_name']??'A',0,1,'UTF-8')) ?></span>
        <div class="admin-account"><strong><?= e($user['full_name']??'Admin') ?></strong><small><?= ($user['user_type']??'')==='system_admin'?'System Administrator':'Administrator' ?></small></div>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="admin-account-toggle" aria-label="Log out"><i class="bi bi-box-arrow-right"></i></button></form>
      </div>
    </header>
    <main class="admin-content"><?= $content ?></main>
  </div>
</div>
