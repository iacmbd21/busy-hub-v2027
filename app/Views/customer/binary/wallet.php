<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat-card"><div class="stat-icon"><i class="bi bi-wallet2"></i></div><div><small>Available</small><h3><?= e(money($wallet['available_balance'] ?? 0)) ?></h3></div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-icon"><i class="bi bi-lock"></i></div><div><small>Reserved</small><h3><?= e(money($wallet['reserved_balance'] ?? 0)) ?></h3></div></div></div>
  <div class="col-md-4"><div class="stat-card"><div class="stat-icon"><i class="bi bi-bank"></i></div><div><small>Total withdrawn</small><h3><?= e(money($wallet['total_withdrawn'] ?? 0)) ?></h3></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="dash-panel">
      <h5>Request withdrawal</h5>
      <form method="post" action="<?= e(url('/customer/wallet/withdraw')) ?>">
        <?= csrf_field() ?>
        <div class="mb-2">
          <label class="form-label">Amount</label>
          <input class="form-control" type="number" step="0.01" min="<?= e((string)$minWithdrawal) ?>" max="<?= e((string)$maxWithdrawal) ?>" name="amount" required>
          <div class="form-text">Min <?= e(money($minWithdrawal)) ?> · Max <?= e(money($maxWithdrawal)) ?></div>
        </div>
        <div class="mb-2">
          <label class="form-label">Payment method</label>
          <select class="form-select" name="payment_method" required>
            <option value="bkash">bKash</option>
            <option value="nagad">Nagad</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label">Account / wallet number</label>
          <input class="form-control" name="payment_account" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Bank details (if bank transfer)</label>
          <textarea class="form-control" name="bank_information" rows="2"></textarea>
        </div>
        <button class="btn btn-primary w-100">Submit request</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="dash-panel mb-3">
      <h5>Withdrawal requests</h5>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Ref</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
          <?php if (!$withdrawals): ?><tr><td colspan="5" class="text-secondary">No withdrawals yet.</td></tr><?php endif; ?>
          <?php foreach ($withdrawals as $w): ?>
            <tr>
              <td><?= e($w['withdrawal_reference']) ?></td>
              <td><?= e(money($w['requested_amount'])) ?></td>
              <td><?= e($w['payment_method']) ?></td>
              <td><?= e($w['withdrawal_status']) ?></td>
              <td><?= e($w['requested_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="dash-panel">
      <h5>Wallet ledger</h5>
      <div class="table-responsive">
        <table class="table table-sm">
          <thead><tr><th>Ref</th><th>Type</th><th>Credit</th><th>Debit</th><th>Balance</th><th>Date</th></tr></thead>
          <tbody>
          <?php if (!$transactions): ?><tr><td colspan="6" class="text-secondary">No wallet transactions yet.</td></tr><?php endif; ?>
          <?php foreach ($transactions as $t): ?>
            <tr>
              <td><small><?= e($t['transaction_reference']) ?></small></td>
              <td><small><?= e($t['transaction_type']) ?></small></td>
              <td><?= e(money($t['credit_amount'])) ?></td>
              <td><?= e(money($t['debit_amount'])) ?></td>
              <td><?= e(money($t['balance_after'])) ?></td>
              <td><small><?= e($t['created_at']) ?></small></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
