<?php
$user=current_user();
$success=flash('success');
$error=flash('error');
$systemAdminPage=$user && $user['user_type']==='system_admin' && in_array($title ?? '',['System Admin Dashboard','System Settings','Vendor Management'],true);
$adminSectionPage=$user && in_array($user['user_type'],['admin','system_admin'],true) && ($title ?? '')==='Admin Section';
$adminDashboardPage=$user && in_array($user['user_type'],['admin','system_admin'],true) && ($title ?? '')==='Admin Dashboard';
$customerHubPage=$user && ($user['user_type']??'')==='customer' && ($title ?? '')==='Customer Hub';
$vendorPortalPage=!empty($vendorPortal);
$loginPortalPage=($title ?? '')==='Login';
$vendorRegisterPage=($title ?? '')==='Become a seller';
$customerRegisterPage=($title ?? '')==='Create account';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Business Hub') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>?v=<?= (int)filemtime(BASE_PATH.'/public/assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="<?= !empty($storefront) ? 'storefront-layout' : ((($title ?? '')==='Admin Dashboard' && $user && in_array($user['user_type'],['admin','system_admin'],true)) || $adminSectionPage || $customerHubPage ? 'admin-dashboard-layout' : ($systemAdminPage ? 'system-admin-layout' : ($vendorPortalPage ? 'vendor-dashboard-layout' : ($loginPortalPage ? 'login-portal-layout' : ($vendorRegisterPage ? 'vendor-register-layout' : ($customerRegisterPage ? 'customer-register-layout' : '')))))) ?>">
<?php if(!$customerHubPage && !$vendorPortalPage && !$vendorRegisterPage && !$customerRegisterPage): ?>
<nav class="navbar navbar-expand-lg navbar-dark bh-topbar">
 <div class="container-fluid px-lg-5">
  <a class="navbar-brand fw-bold fs-4" href="<?= e(url('/')) ?>"><i class="bi bi-bag-check-fill me-2"></i>Business <span class="text-success">Hub</span></a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="mainNav">
   <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
    <li class="nav-item"><a class="nav-link" href="<?= e(url('/')) ?>">Home</a></li>
    <?php if($user): ?>
      <?php $dash=match($user['user_type']){'system_admin'=>'/system-admin','admin'=>'/admin','vendor'=>'/vendor','customer'=>'/customer',default=>'/'}; ?>
      <li class="nav-item"><a class="nav-link" href="<?= e(url($dash)) ?>">Dashboard</a></li>
      <li class="nav-item"><span class="nav-link text-white-50"><?= e($user['full_name']) ?></span></li>
      <li class="nav-item"><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-outline-light btn-sm">Logout</button></form></li>
    <?php else: ?>
      <li class="nav-item"><a class="nav-link" href="<?= e(url('/vendor/register')) ?>">Become a Seller</a></li>
      <li class="nav-item"><a class="nav-link" href="<?= e(url('/register')) ?>">Register</a></li>
      <li class="nav-item"><a class="btn btn-light btn-sm px-3" href="<?= e(url('/login')) ?>">Login</a></li>
    <?php endif; ?>
   </ul>
  </div>
 </div>
</nav>
<?php endif; ?>
<?php if($success): ?><div class="<?= $customerHubPage||$adminSectionPage?'admin-flash':'' ?> container mt-3"><div class="alert alert-success alert-dismissible fade show"><?= e($success) ?><button class="btn-close" data-bs-dismiss="alert"></button></div></div><?php endif; ?>
<?php if($error): ?><div class="<?= $customerHubPage||$adminSectionPage?'admin-flash':'' ?> container mt-3"><div class="alert alert-danger alert-dismissible fade show"><?= e($error) ?><button class="btn-close" data-bs-dismiss="alert"></button></div></div><?php endif; ?>
<?php if($systemAdminPage): ?>
  <?php require __DIR__.'/system-admin-shell.php'; ?>
<?php elseif($adminSectionPage): ?>
  <?php require __DIR__.'/admin-shell.php'; ?>
<?php elseif($customerHubPage): ?>
  <?php require __DIR__.'/customer-shell.php'; ?>
<?php elseif($vendorPortalPage): ?>
  <main><?= $content ?></main>
<?php else: ?>
  <main><?= $content ?></main>
<?php endif; ?>
<?php if(!$adminDashboardPage && !$adminSectionPage && !$systemAdminPage && !$customerHubPage && !$vendorPortalPage): ?>
  <?php require __DIR__.'/_public-support-chat.php'; ?>
<?php endif; ?>
<?php if(!$customerHubPage && !$adminSectionPage && !$systemAdminPage && !$vendorPortalPage && !$vendorRegisterPage && !$customerRegisterPage): ?>
<footer class="py-4 mt-5 border-top bg-white"><div class="container text-center text-secondary small">© <?= date('Y') ?> Business Hub · Shop · Deal · Grow</div></footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int)filemtime(BASE_PATH.'/public/assets/js/app.js') ?>"></script>
</body></html>
