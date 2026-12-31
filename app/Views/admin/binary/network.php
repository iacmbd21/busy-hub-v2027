<?php
function admin_render_binary_node(?array $node): void {
  if (!$node) { echo '<div class="binary-empty">Empty</div>'; return; }
  echo '<div class="binary-node"><div class="binary-card">';
  echo '<strong>#'.e((string)$node['customer_id']).' '.e($node['full_name']).'</strong>';
  echo '<small class="d-block">'.e($node['account_status']).'</small></div>';
  if (!empty($node['left_child']) || !empty($node['right_child'])) {
    echo '<div class="binary-children"><div class="binary-branch">'; admin_render_binary_node($node['left_child'] ?? null); echo '</div><div class="binary-branch">';
    admin_render_binary_node($node['right_child'] ?? null); echo '</div></div>';
  }
  echo '</div>';
}
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="dash-panel mb-3">
      <h5>Search network</h5>
      <form class="d-flex gap-2" method="get"><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Name, mobile, referral, ID"><button class="btn btn-primary">Search</button></form>
    </div>
    <div class="dash-panel mb-3">
      <h5>Place customer</h5>
      <form method="post" action="<?= e(url('/admin/binary/place')) ?>">
        <?= csrf_field() ?>
        <div class="mb-2"><label class="form-label">Customer ID</label><input class="form-control" name="customer_id" type="number" required></div>
        <div class="mb-2"><label class="form-label">Parent customer ID</label><input class="form-control" name="parent_customer_id" type="number" required></div>
        <div class="mb-2"><label class="form-label">Position</label><select class="form-select" name="position"><option value="left">Left</option><option value="right">Right</option></select></div>
        <div class="mb-2"><label class="form-label">Reason</label><input class="form-control" name="reason" value="Admin placement"></div>
        <button class="btn btn-primary w-100">Place</button>
      </form>
    </div>
    <div class="dash-panel">
      <h5>Customers</h5>
      <div class="table-responsive" style="max-height:420px;overflow:auto">
        <table class="table table-sm">
          <thead><tr><th>ID</th><th>Name</th><th>Parent</th><th>Pos</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td><?= (int)$c['customer_id'] ?></td>
              <td><?= e($c['full_name']) ?></td>
              <td><?= e($c['parent_name'] ?? '—') ?></td>
              <td><?= e($c['placement_position'] ?? '—') ?></td>
              <td><a href="<?= e(url('/admin/binary/network?customer_id='.$c['customer_id'])) ?>">Tree</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="dash-panel binary-tree-wrap">
      <h5>Network tree <?= $selectedId ? '#'.(int)$selectedId : '' ?></h5>
      <?php if ($tree): ?>
        <div class="binary-tree"><?php admin_render_binary_node($tree); ?></div>
      <?php else: ?>
        <p class="text-secondary small mb-0">Select a customer to visualize their binary tree.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
