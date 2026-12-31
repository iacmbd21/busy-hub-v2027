<div class="mb-3">
  <h1 class="h4 mb-1">Team volume &amp; carry-forward</h1>
  <p class="text-secondary small mb-0">Matched volume uses MIN(left, right). Unmatched volume carries forward.</p>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="bi bi-arrow-left"></i></div><div><small>Left carry</small><h3><?= e(money($balances['left_carry_forward'] ?? 0)) ?></h3></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="bi bi-arrow-right"></i></div><div><small>Right carry</small><h3><?= e(money($balances['right_carry_forward'] ?? 0)) ?></h3></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="bi bi-plus-circle"></i></div><div><small>Unprocessed L / R</small><h3 class="fs-6"><?= e(money($unprocessed['left'])) ?> / <?= e(money($unprocessed['right'])) ?></h3></div></div></div>
  <div class="col-md-3"><div class="stat-card"><div class="stat-icon"><i class="bi bi-intersect"></i></div><div><small>Total matched</small><h3><?= e(money($balances['total_matched_volume'] ?? 0)) ?></h3></div></div></div>
</div>
<div class="dash-panel">
  <h5>How matching works</h5>
  <ol class="small mb-0">
    <li>Available Left = previous left carry + new left eligible sales</li>
    <li>Available Right = previous right carry + new right eligible sales</li>
    <li>Matched = MIN(Left, Right)</li>
    <li>Commission = Matched × <?= e($settings['binary_sales_rate'] ?? '0') ?>%</li>
    <li>Remaining unmatched volume stays as carry-forward (claims do not reset it)</li>
  </ol>
</div>
