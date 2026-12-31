<div class="row g-3">
  <div class="col-lg-7">
    <div class="dash-panel">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="mb-0"><?= e($pageTitle) ?></h5>
        <form method="get" class="d-flex gap-2">
          <select class="form-select form-select-sm" name="status">
            <option value="">All</option>
            <?php foreach (['requested','under_review','approved','processing','paid','rejected','failed','cancelled'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $status===$st?'selected':'' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
      </div>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Ref</th><th>Customer</th><th>Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $w): ?>
            <tr>
              <td><?= e($w['withdrawal_reference']) ?></td>
              <td><?= e($w['full_name']) ?></td>
              <td><?= e(money($w['requested_amount'])) ?></td>
              <td><?= e($w['withdrawal_status']) ?></td>
              <td><a href="<?= e(url('/admin/binary/withdrawals?id='.$w['id'].($status?('&status='.$status):''))) ?>">Open</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="dash-panel">
      <h5>Review / pay</h5>
      <?php if (!$detail): ?>
        <p class="text-secondary small mb-0">Select a withdrawal request.</p>
      <?php else: ?>
        <dl class="row small mb-3">
          <dt class="col-5">Reference</dt><dd class="col-7"><?= e($detail['withdrawal_reference']) ?></dd>
          <dt class="col-5">Customer</dt><dd class="col-7"><?= e($detail['full_name']) ?> (#<?= (int)$detail['customer_id'] ?>)</dd>
          <dt class="col-5">Amount</dt><dd class="col-7"><?= e(money($detail['requested_amount'])) ?> (net <?= e(money($detail['net_amount'])) ?>)</dd>
          <dt class="col-5">Method</dt><dd class="col-7"><?= e($detail['payment_method']) ?> · <?= e($detail['payment_account']) ?></dd>
          <dt class="col-5">Status</dt><dd class="col-7"><?= e($detail['withdrawal_status']) ?></dd>
        </dl>
        <form method="post" action="<?= e(url('/admin/binary/withdrawals/action')) ?>" class="vstack gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="withdrawal_id" value="<?= (int)$detail['id'] ?>">
          <textarea class="form-control" name="remarks" rows="2" placeholder="Admin remarks"></textarea>
          <input class="form-control" name="payment_reference" placeholder="Payment reference (for paid/failed)">
          <input class="form-control" name="transaction_number" placeholder="Gateway / bank txn no.">
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-primary" name="action" value="approve">Approve</button>
            <button class="btn btn-sm btn-outline-secondary" name="action" value="processing">Processing</button>
            <button class="btn btn-sm btn-success" name="action" value="paid">Mark paid</button>
            <button class="btn btn-sm btn-outline-danger" name="action" value="reject">Reject</button>
            <button class="btn btn-sm btn-danger" name="action" value="failed">Payment failed</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
