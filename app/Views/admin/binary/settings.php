<?php $s = $settings; ?>
<div class="mb-3">
  <h1 class="h4 mb-1"><?= e($pageTitle) ?></h1>
  <p class="text-secondary small mb-0">Changes are versioned. Binary payouts are disabled by default and only accrue after delivery plus the return window. Confirm the funding budget before enabling multi-level matching.</p>
</div>
<form method="post" class="dash-panel">
  <?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-12"><h2 class="h6 mb-0">Order margin commissions</h2><p class="text-secondary small mb-0">Commissionable amount is the effective selling price minus wholesale price. Discount price is used when set; otherwise selling price applies.</p></div>
    <div class="col-md-4"><label class="form-label">Enable order margin commissions</label>
      <select class="form-select" name="order_margin_commissions_enabled"><option value="0" <?= ($s['order_margin_commissions_enabled']??'1')==='0'?'selected':'' ?>>Disabled</option><option value="1" <?= ($s['order_margin_commissions_enabled']??'1')==='1'?'selected':'' ?>>Enabled</option></select>
    </div>
    <div class="col-md-4"><label class="form-label">Personal commission %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="order_margin_personal_rate" value="<?= e($s['order_margin_personal_rate'] ?? '15') ?>"></div>
    <div class="col-md-4"><label class="form-label">System admin commission %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="order_margin_admin_rate" value="<?= e($s['order_margin_admin_rate'] ?? '25') ?>"></div>
    <div class="col-md-4"><label class="form-label">Binary upline pool %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="order_margin_binary_rate" value="<?= e($s['order_margin_binary_rate'] ?? '60') ?>"></div>
    <div class="col-md-4"><label class="form-label">Upline level 1 allocation %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="order_margin_upline_level_1" value="<?= e($s['order_margin_upline_level_1'] ?? '50') ?>"></div>
    <div class="col-md-4"><label class="form-label">Upline level 2 allocation %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="order_margin_upline_level_2" value="<?= e($s['order_margin_upline_level_2'] ?? '30') ?>"></div>
    <div class="col-md-4"><label class="form-label">Upline level 3 allocation %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="order_margin_upline_level_3" value="<?= e($s['order_margin_upline_level_3'] ?? '20') ?>"></div>
    <div class="col-12"><hr class="my-1"></div>
    <div class="col-md-4"><label class="form-label">Personal sales target</label><input class="form-control" name="personal_sales_target" value="<?= e($s['personal_sales_target'] ?? '100000') ?>"></div>
    <div class="col-md-4"><label class="form-label">Binary commission rate %</label><input class="form-control" min="0" max="100" step="0.01" type="number" name="binary_sales_rate" value="<?= e($s['binary_sales_rate'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Enable customer binary earnings from delivered sales</label>
      <select class="form-select" name="binary_sales_enabled"><option value="0" <?= ($s['binary_sales_enabled']??'0')==='0'?'selected':'' ?>>Disabled</option><option value="1" <?= ($s['binary_sales_enabled']??'')==='1'?'selected':'' ?>>Enabled</option></select>
    </div>
    <div class="col-md-4"><label class="form-label">Busy Hub platform fee %</label><input class="form-control" name="platform_commission_rate" min="0" max="100" step="0.01" type="number" value="<?= e($s['platform_commission_rate'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Customer return window (hours)</label><input class="form-control" name="sales_return_window_hours" min="1" max="720" type="number" value="<?= e($s['sales_return_window_hours'] ?? '12') ?>"></div>
    <div class="col-md-4"><label class="form-label">Binary requires personal target</label>
      <select class="form-select" name="binary_requires_personal_eligibility">
        <option value="0" <?= ($s['binary_requires_personal_eligibility'] ?? '0')==='0'?'selected':'' ?>>No</option>
        <option value="1" <?= ($s['binary_requires_personal_eligibility'] ?? '')==='1'?'selected':'' ?>>Yes</option>
      </select>
    </div>
    <div class="col-md-4"><label class="form-label">Claim holding hours</label><input class="form-control" name="claim_holding_hours" value="<?= e($s['claim_holding_hours'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Carry-forward expiry days (0=never)</label><input class="form-control" name="carry_forward_expiry_days" value="<?= e($s['carry_forward_expiry_days'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Min withdrawal</label><input class="form-control" name="min_withdrawal_amount" value="<?= e($s['min_withdrawal_amount'] ?? '500') ?>"></div>
    <div class="col-md-4"><label class="form-label">Max withdrawal</label><input class="form-control" name="max_withdrawal_amount" value="<?= e($s['max_withdrawal_amount'] ?? '100000') ?>"></div>
    <div class="col-md-4"><label class="form-label">Withdrawal fee %</label><input class="form-control" name="withdrawal_fee_percent" value="<?= e($s['withdrawal_fee_percent'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Withdrawal fee fixed</label><input class="form-control" name="withdrawal_fee_fixed" value="<?= e($s['withdrawal_fee_fixed'] ?? '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Calculation frequency</label>
      <select class="form-select" name="calculation_frequency">
        <?php foreach (['realtime','hourly','daily','manual'] as $f): ?>
          <option value="<?= e($f) ?>" <?= ($s['calculation_frequency'] ?? '')===$f?'selected':'' ?>><?= e($f) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4"><label class="form-label">Auto-activate on register</label>
      <select class="form-select" name="auto_activate_on_register">
        <option value="1" <?= ($s['auto_activate_on_register'] ?? '1')==='1'?'selected':'' ?>>Yes</option>
        <option value="0" <?= ($s['auto_activate_on_register'] ?? '')==='0'?'selected':'' ?>>No</option>
      </select>
    </div>
  </div>
  <button class="btn btn-primary mt-3">Save settings</button>
</form>
