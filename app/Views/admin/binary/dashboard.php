<?php $s = $summary; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-1"><?= e($pageTitle ?? 'Binary Commission Hub') ?></h1>
    <p class="text-secondary small mb-0">Network, commissions, wallets and withdrawals</p>
  </div>
  <form method="post" action="<?= e(url('/admin/binary/calculate')) ?>"><?= csrf_field() ?>
    <button class="btn btn-primary">Run commission calculation</button>
  </form>
</div>

<div class="row g-3 mb-4">
  <?php
  $cards = [
    ['Active binary customers', number_format($s['active_binary']), 'bi-people'],
    ['Network size', number_format($s['total_network']), 'bi-diagram-3'],
    ['Calculated commission', money($s['total_calculated']), 'bi-calculator'],
    ['Unclaimed', money($s['total_unclaimed']), 'bi-hourglass'],
    ['Claimed', money($s['total_claimed']), 'bi-check2-circle'],
    ['Wallet liability', money($s['wallet_liability']), 'bi-wallet2'],
    ['Pending withdrawals', money($s['pending_withdrawal_amount']), 'bi-clock-history'],
    ['Paid withdrawals', money($s['total_paid_withdrawals']), 'bi-bank'],
  ];
  foreach ($cards as [$label,$value,$icon]): ?>
    <div class="col-6 col-md-3"><div class="stat-card"><div class="stat-icon"><i class="bi <?= e($icon) ?>"></i></div><div><small><?= e($label) ?></small><h3 class="fs-5"><?= e($value) ?></h3></div></div></div>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="dash-panel">
      <h5>Pending withdrawal requests</h5>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Ref</th><th>Customer</th><th>Amount</th><th>Method</th><th></th></tr></thead>
          <tbody>
          <?php if (!$pendingWithdrawals): ?><tr><td colspan="5" class="text-secondary">No pending requests.</td></tr><?php endif; ?>
          <?php foreach ($pendingWithdrawals as $w): ?>
            <tr>
              <td><?= e($w['withdrawal_reference']) ?></td>
              <td><?= e($w['full_name']) ?></td>
              <td><?= e(money($w['requested_amount'])) ?></td>
              <td><?= e($w['payment_method']) ?></td>
              <td><a href="<?= e(url('/admin/binary/withdrawals?id='.$w['id'])) ?>">Review</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="dash-panel">
      <h5>Quick links</h5>
      <a class="dash-link" href="<?= e(url('/admin/binary/network')) ?>"><i class="bi bi-diagram-3"></i><span>Manage network</span></a>
      <a class="dash-link" href="<?= e(url('/admin/binary/commissions')) ?>"><i class="bi bi-cash-stack"></i><span>Commission ledger</span></a>
      <a class="dash-link" href="<?= e(url('/admin/binary/withdrawals')) ?>"><i class="bi bi-arrow-left-right"></i><span>All withdrawals</span></a>
      <a class="dash-link" href="<?= e(url('/admin/binary/settings')) ?>"><i class="bi bi-sliders"></i><span>Rates &amp; policies</span></a>
      <hr>
      <p class="small text-secondary mb-0">Binary rate: <?= e($settings['binary_sales_rate'] ?? '0') ?>% · Personal purchases: no commission · New sale commissions: <?= ($settings['binary_sales_enabled']??'0')==='1'?'enabled':'disabled' ?></p>
    </div>
  </div>
</div>
