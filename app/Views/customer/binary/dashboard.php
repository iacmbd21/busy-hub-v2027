<?php
$s = $summary;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-1">Commission Overview</h1>
    <p class="text-secondary mb-0 small">Sales → Calculate → Claim → Wallet → Withdraw</p>
  </div>
  <?php if (!empty($profile['referral_code'])): ?>
    <div class="badge text-bg-primary p-2">Referral: <?= e($profile['referral_code']) ?></div>
  <?php endif; ?>
</div>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Personal Sales', money($s['personal_sales']), 'bi-bag-check'],
    ['Sales Target', money($s['personal_sales_target']), 'bi-bullseye'],
    ['Unclaimed Commission', money($s['total_unclaimed']), 'bi-hourglass-split'],
    ['Wallet Available', money($s['available_wallet']), 'bi-wallet2'],
    ['Left Carry Forward', money($s['left_carry_forward']), 'bi-arrow-left-circle'],
    ['Right Carry Forward', money($s['right_carry_forward']), 'bi-arrow-right-circle'],
    ['Binary Commission', money($s['binary_commission']), 'bi-diagram-3'],
    ['Total Withdrawn', money($s['total_withdrawn']), 'bi-bank'],
  ];
  foreach ($cards as [$label, $value, $icon]): ?>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-icon"><i class="bi <?= e($icon) ?>"></i></div>
        <div><small><?= e($label) ?></small><h3><?= e($value) ?></h3></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="dash-panel">
      <h5>Target progress</h5>
      <div class="progress mb-2" style="height:12px">
        <div class="progress-bar" style="width:<?= e((string)$s['personal_target_pct']) ?>%"><?= e((string)$s['personal_target_pct']) ?>%</div>
      </div>
      <p class="small text-secondary mb-0">Personal purchase commissions <?= !empty($s['personal_commission_enabled'])?'enabled':'disabled' ?> · Binary rate <?= e((string)$s['binary_commission_rate']) ?>%</p>
      <div class="d-flex flex-wrap gap-2 mt-3">
        <a class="btn btn-success btn-sm" href="<?= e($referralLink) ?>"><i class="bi bi-person-plus"></i> Invite a customer</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/customer/commissions')) ?>">Claim commissions</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/customer/orders')) ?>">My orders</a>
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url('/customer/wallet')) ?>">Withdraw</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/customer/network')) ?>">View network</a>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="dash-panel">
      <h5>Recent notifications</h5>
      <?php if (empty($notifications)): ?>
        <p class="text-secondary small mb-0">No notifications yet.</p>
      <?php else: foreach ($notifications as $n): ?>
        <div class="border-bottom py-2">
          <strong class="d-block small"><?= e($n['title']) ?></strong>
          <span class="small text-secondary"><?= e($n['message']) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>
