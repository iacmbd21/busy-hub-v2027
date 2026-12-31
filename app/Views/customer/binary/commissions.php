<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-1">Commissions</h1>
    <p class="text-secondary small mb-0">Unclaimed: <?= e(money($summary['total_unclaimed'])) ?> · Claimed: <?= e(money($summary['claimed_commission'])) ?></p>
  </div>
  <form method="post" action="<?= e(url('/customer/commissions/claim')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="claim_all" value="1">
    <button class="btn btn-success" <?= $summary['total_unclaimed'] <= 0 ? 'disabled' : '' ?>>Claim all</button>
  </form>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="dash-panel">
      <h5>Personal commissions</h5>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead><tr><th>Ref</th><th>Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php if (!$personal): ?><tr><td colspan="4" class="text-secondary">No personal commissions yet.</td></tr><?php endif; ?>
          <?php foreach ($personal as $row): ?>
            <tr>
              <td><small><?= e($row['commission_reference']) ?></small></td>
              <td><?= e(money($row['commission_amount'])) ?></td>
              <td><span class="badge text-bg-light"><?= e($row['commission_status']) ?></span></td>
              <td>
                <?php if (in_array($row['commission_status'], ['available','calculated'], true) && (float)$row['commission_amount'] > 0): ?>
                  <form method="post" action="<?= e(url('/customer/commissions/claim')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="commission_type" value="personal">
                    <input type="hidden" name="commission_id" value="<?= (int)$row['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary">Claim</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="dash-panel">
      <h5>Binary commissions</h5>
      <div class="table-responsive">
        <table class="table table-sm align-middle">
          <thead><tr><th>Ref</th><th>Matched</th><th>Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php if (!$binary): ?><tr><td colspan="5" class="text-secondary">No binary commissions yet.</td></tr><?php endif; ?>
          <?php foreach ($binary as $row): ?>
            <tr>
              <td><small><?= e($row['commission_reference']) ?></small></td>
              <td><?= e(money($row['matched_volume'])) ?></td>
              <td><?= e(money($row['commission_amount'])) ?></td>
              <td><span class="badge text-bg-light"><?= e($row['commission_status']) ?></span></td>
              <td>
                <?php if (in_array($row['commission_status'], ['available','calculated'], true) && (float)$row['commission_amount'] > 0): ?>
                  <form method="post" action="<?= e(url('/customer/commissions/claim')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="commission_type" value="binary">
                    <input type="hidden" name="commission_id" value="<?= (int)$row['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary">Claim</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="dash-panel mt-3">
  <h5>Order margin commissions</h5>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead><tr><th>Ref</th><th>Type</th><th>Margin</th><th>Rate</th><th>Amount</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php if (!$salesMargin): ?><tr><td colspan="7" class="text-secondary">No order margin commissions yet.</td></tr><?php endif; ?>
      <?php foreach ($salesMargin as $row): ?>
        <tr>
          <td><small><?= e($row['commission_reference']) ?></small></td>
          <td><?= $row['commission_kind']==='upline'?'Upline level '.(int)$row['commission_level']:'Personal' ?></td>
          <td><?= e(money($row['commissionable_amount'])) ?></td>
          <td><?= e((string)$row['commission_rate']) ?>%</td>
          <td><?= e(money($row['commission_amount'])) ?></td>
          <td>
            <span class="badge text-bg-light"><?= e($row['commission_status']) ?></span>
            <?php if (!empty($row['recovery_required'])): ?><small class="text-danger d-block">Order reversed; admin recovery required</small><?php endif; ?>
          </td>
          <td>
            <?php if (in_array($row['commission_status'], ['available','calculated'], true) && (float)$row['commission_amount'] > 0): ?>
              <form method="post" action="<?= e(url('/customer/commissions/claim')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="commission_type" value="sales_margin">
                <input type="hidden" name="commission_id" value="<?= (int)$row['id'] ?>">
                <button class="btn btn-sm btn-outline-primary">Claim</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="dash-panel mt-3">
  <h5>Claim history</h5>
  <div class="table-responsive">
    <table class="table table-sm">
      <thead><tr><th>Reference</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php if (!$claims): ?><tr><td colspan="5" class="text-secondary">No claims yet.</td></tr><?php endif; ?>
      <?php foreach ($claims as $c): ?>
        <tr>
          <td><?= e($c['claim_reference']) ?></td>
          <td><?= e($c['commission_type']) ?></td>
          <td><?= e(money($c['claimed_amount'])) ?></td>
          <td><?= e($c['claim_status']) ?></td>
          <td><?= e($c['claimed_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
