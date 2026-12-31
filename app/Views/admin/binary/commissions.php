<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 mb-0"><?= e($pageTitle) ?></h1>
  <form class="d-flex gap-2" method="get">
    <select class="form-select form-select-sm" name="type">
      <option value="binary" <?= $type==='binary'?'selected':'' ?>>Binary</option>
      <option value="personal" <?= $type==='personal'?'selected':'' ?>>Personal</option>
      <option value="sales_margin" <?= $type==='sales_margin'?'selected':'' ?>>Order margin</option>
    </select>
    <select class="form-select form-select-sm" name="status">
      <option value="">All statuses</option>
      <?php foreach (['available','claimed','reversed','cancelled','claim_processing'] as $st): ?>
        <option value="<?= e($st) ?>" <?= $status===$st?'selected':'' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-primary">Filter</button>
  </form>
</div>
<div class="dash-panel">
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr>
          <th>Ref</th><th>Customer</th>
          <?php if ($type==='binary'): ?><th>Matched</th><th>L/R avail</th>
          <?php elseif ($type==='sales_margin'): ?><th>Order / item</th><th>Kind</th><th>Commissionable</th>
          <?php else: ?><th>Eligible</th><th>Commissionable</th><?php endif; ?>
          <th>Rate</th><th>Amount</th><th>Status</th><?php if ($type==='sales_margin'): ?><th>Recovery</th><?php endif; ?><th>Date</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="<?= $type==='sales_margin'?10:8 ?>" class="text-secondary">No records.</td></tr><?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><small><?= e($r['commission_reference']) ?></small></td>
          <td><?= e($r['full_name']) ?> <small class="text-secondary">#<?= (int)$r['customer_id'] ?></small></td>
          <?php if ($type==='binary'): ?>
            <td><?= e(money($r['matched_volume'])) ?></td>
            <td><small><?= e(money($r['left_available_volume'])) ?> / <?= e(money($r['right_available_volume'])) ?></small></td>
          <?php elseif ($type==='sales_margin'): ?>
            <td><small>#<?= (int)$r['order_id'] ?> / #<?= (int)$r['order_item_id'] ?></small></td>
            <td><?= $r['commission_kind']==='upline'?'Upline level '.(int)$r['commission_level']:'Personal' ?></td>
            <td><?= e(money($r['commissionable_amount'])) ?></td>
          <?php else: ?>
            <td><?= e(money($r['eligible_sales_amount'])) ?></td>
            <td><?= e(money($r['commissionable_amount'])) ?></td>
          <?php endif; ?>
          <td><?= e((string)$r['commission_rate']) ?>%</td>
          <td><?= e(money($r['commission_amount'])) ?></td>
          <td><?= e($r['commission_status']) ?></td>
          <?php if ($type==='sales_margin'): ?><td><?= !empty($r['recovery_required'])?'Required':'—' ?></td><?php endif; ?>
          <td><small><?= e($r['calculated_at']) ?></small></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
