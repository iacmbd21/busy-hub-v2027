<?php
$activeSection = match ($title ?? '') {
    'Vendor Management' => 'vendors',
    'System Settings' => 'settings',
    default => 'dashboard',
};
?>
<div class="operations-page">
  <div class="operations-window">
    <header class="operations-topbar">
      <a class="operations-brand" href="<?= e(url('/system-admin')) ?>">Operations Portal</a>
      <div class="operations-actions">
        <a href="<?= e(url('/admin/vendors')) ?>" class="operations-action" aria-label="Vendor notifications"><i class="bi bi-envelope-fill"></i><span>Notifications</span></a>
        <a href="<?= e(url('/system-admin#reports')) ?>" class="operations-action"><i class="bi bi-question-circle"></i><span>Support</span></a>
        <a href="<?= e(url('/system-admin/settings')) ?>" class="operations-action operations-wallet"><i class="bi bi-gear-fill"></i><span>Settings</span></a>
        <div class="operations-profile">
          <span class="operations-avatar"><i class="bi bi-person-fill"></i></span>
          <span>Admin</span>
        </div>
      </div>
    </header>

    <aside class="operations-sidebar">
      <nav class="operations-nav">
        <a class="operations-nav-link <?= $activeSection === 'dashboard' ? 'active' : '' ?>" href="<?= e(url('/system-admin')) ?>" title="Dashboard" <?= $activeSection === 'dashboard' ? 'aria-current="page"' : '' ?>><i class="bi bi-house-door-fill"></i><span>Dashboard</span></a>
        <a class="operations-nav-link <?= $activeSection === 'vendors' ? 'active' : '' ?>" href="<?= e(url('/admin/vendors')) ?>" title="User Management" <?= $activeSection === 'vendors' ? 'aria-current="page"' : '' ?>><i class="bi bi-person-fill"></i><span>User Management</span></a>
        <a class="operations-nav-link" href="<?= e(url('/system-admin#access-control')) ?>" title="Access Control"><i class="bi bi-building-fill"></i><span>Access Control</span></a>
        <a class="operations-nav-link" href="<?= e(url('/system-admin#analytics')) ?>" title="Analytics"><i class="bi bi-bar-chart-fill"></i><span>Analytics</span></a>
        <a class="operations-nav-link" href="<?= e(url('/system-admin#reports')) ?>" title="Reports"><i class="bi bi-file-earmark-text-fill"></i><span>Reports</span></a>
        <a class="operations-nav-link <?= $activeSection === 'settings' ? 'active' : '' ?>" href="<?= e(url('/system-admin/settings')) ?>" title="Settings" <?= $activeSection === 'settings' ? 'aria-current="page"' : '' ?>><i class="bi bi-gear-fill"></i><span>Settings</span></a>
      </nav>
      <form method="post" action="<?= e(url('/logout')) ?>" class="operations-logout-form">
        <?= csrf_field() ?>
        <button type="submit" class="operations-nav-link operations-logout"><i class="bi bi-power"></i><span>Logout</span></button>
      </form>
    </aside>

    <main class="operations-main"><?= $content ?></main>
  </div>
</div>
