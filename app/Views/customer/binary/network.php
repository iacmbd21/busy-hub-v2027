<?php
function render_binary_node(?array $node, string $side = 'root'): void {
  if (!$node) {
    echo '<div class="binary-empty">Empty '.$side.'</div>';
    return;
  }
  echo '<div class="binary-node">';
  echo '<div class="binary-card">';
  echo '<strong>#'.e((string)$node['customer_id']).' '.e($node['full_name']).'</strong>';
  echo '<small class="d-block">'.e($node['account_status']).' · '.e($node['placement_position'] ?? 'root').'</small>';
  echo '<small class="d-block text-secondary">L '.money($node['left_total_volume'] ?? 0).' · R '.money($node['right_total_volume'] ?? 0).'</small>';
  echo '</div>';
  if (!empty($node['left_child']) || !empty($node['right_child']) || !empty($node['left_customer_id']) || !empty($node['right_customer_id'])) {
    echo '<div class="binary-children">';
    echo '<div class="binary-branch">'; render_binary_node($node['left_child'] ?? null, 'left'); echo '</div>';
    echo '<div class="binary-branch">'; render_binary_node($node['right_child'] ?? null, 'right'); echo '</div>';
    echo '</div>';
  }
  echo '</div>';
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-1">Binary Network</h1>
    <p class="text-secondary small mb-0">Your referral code: <strong><?= e($profile['referral_code'] ?? '') ?></strong></p>
  </div>
  <div class="small">
    Direct slots:
    Left slot: <?= !empty($availability['left']) ? '<span class="text-success">Open</span>' : '<span class="text-danger">Filled</span>' ?>
    · Right slot: <?= !empty($availability['right']) ? '<span class="text-success">Open</span>' : '<span class="text-danger">Filled</span>' ?>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-4">
    <div class="dash-panel">
      <h5>Place a customer</h5>
      <form method="post" action="<?= e(url('/customer/network/place')) ?>">
        <?= csrf_field() ?>
        <div class="mb-2">
          <label class="form-label">Customer referred by you</label>
          <select class="form-select" name="child_customer_id" required>
            <option value="">Select a customer</option>
            <?php foreach ($referrals as $referral): ?>
              <?php if (empty($referral['parent_customer_id'])): ?>
                <option value="<?= (int) $referral['customer_id'] ?>">
                  #<?= (int) $referral['customer_id'] ?> <?= e($referral['full_name']) ?>
                </option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Open network position</label>
          <select class="form-select" name="placement_slot" required>
            <option value="">Select an open position</option>
            <?php foreach ($placementSlots as $slot): ?>
              <option value="<?= (int) $slot['parent_customer_id'] ?>:<?= e($slot['position']) ?>">
                #<?= (int) $slot['parent_customer_id'] ?> <?= e($slot['parent_name']) ?> — <?= ucfirst(e($slot['position'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-primary w-100" <?= !$placementSlots || !array_filter($referrals, static function ($referral) { return empty($referral['parent_customer_id']); }) ? 'disabled' : '' ?>>Place customer</button>
      </form>
      <p class="small text-secondary mt-3 mb-0">Share your referral link. New registrations will appear here even if your network has no open position yet:<br><code><?= e(url('/register?ref=' . ($profile['referral_code'] ?? ''))) ?></code></p>
      <p class="small text-secondary mt-2 mb-0">Earlier unplaced registrations may not have a saved sponsor and cannot be matched automatically.</p>
      <?php if (!$placementSlots): ?>
        <p class="small text-warning mt-2 mb-0">There are no open Left/Right positions in your network.</p>
      <?php endif; ?>
      <?php if (!$referrals): ?>
        <p class="small text-secondary mt-2 mb-0">No linked referrals yet. New registrations will appear here.</p>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="dash-panel binary-tree-wrap">
      <h5>Network tree</h5>
      <div class="binary-tree">
        <?php render_binary_node($tree ?: null); ?>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="dash-panel">
      <h5>Customers referred by you</h5>
      <?php if ($referrals): ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Customer</th><th>Registered</th><th>Placement</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($referrals as $referral): ?>
                <tr>
                  <td>
                    <strong>#<?= (int) $referral['customer_id'] ?> <?= e($referral['full_name']) ?></strong>
                    <small class="d-block text-secondary"><?= e($referral['email'] ?: $referral['mobile'] ?: '') ?></small>
                  </td>
                  <td><?= e(date('M j, Y', strtotime($referral['created_at']))) ?></td>
                  <td>
                    <?php if (!empty($referral['parent_customer_id'])): ?>
                      <?= e(ucfirst($referral['placement_position'] ?? '')) ?> under #<?= (int) $referral['parent_customer_id'] ?> <?= e($referral['placement_parent_name'] ?? '') ?>
                    <?php else: ?>
                      <span class="text-warning">Waiting for placement</span>
                    <?php endif; ?>
                  </td>
                  <td><?= e(ucfirst($referral['account_status'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-secondary mb-0">Your referral registrations will be listed here.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
