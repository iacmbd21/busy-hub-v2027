<?php
$statusLabels=[
    'pending'=>'Awaiting response','accepted'=>'Accepted','rejected'=>'Rejected',
    'processing'=>'Preparing','ready_to_ship'=>'Ready to ship','shipped'=>'Shipped',
    'delivered'=>'Delivered','completed'=>'Completed','cancelled'=>'Cancelled',
    'returned'=>'Returned','refunded'=>'Refunded',
];
$nextStatusLabels=[
    'accepted'=>'Accept order','rejected'=>'Reject order','processing'=>'Start preparing',
    'ready_to_ship'=>'Mark ready to ship','shipped'=>'Mark shipped','delivered'=>'Mark delivered',
    'completed'=>'Mark completed','cancelled'=>'Cancel order',
];
$transitions=[
    'pending'=>['accepted','rejected'],
    'accepted'=>['processing','cancelled'],
    'processing'=>['ready_to_ship','cancelled'],
    'ready_to_ship'=>['shipped','cancelled'],
    'shipped'=>['delivered'],
    'delivered'=>['completed'],
];
$closedOrderStatuses=['completed','cancelled','return_requested','returned','refunded'];
$statusOptions=['pending','accepted','rejected','processing','ready_to_ship','shipped','delivered','completed','cancelled','returned','refunded'];
?>
<div class="vendor-portal">
  <?php $vendorActivePage='orders'; require __DIR__.'/../_navigation.php'; ?>
  <main class="vendor-main vendor-orders-page">
    <div class="vendor-heading">
      <div>
        <div class="vendor-eyebrow">COMERCIO <span>/</span> PEDIDOS</div>
        <h1>Orders &amp; Fulfillment</h1>
        <p>Review customer purchases and keep each order line moving.</p>
      </div>
    </div>

    <section class="vendor-order-summary" aria-label="Order summary">
      <article><span class="vendor-order-summary-icon summary-all"><i class="bi bi-receipt"></i></span><span><small>Order items</small><strong><?= (int)$orderSummary['total'] ?></strong></span></article>
      <article><span class="vendor-order-summary-icon summary-pending"><i class="bi bi-hourglass-split"></i></span><span><small>Needs response</small><strong><?= (int)$orderSummary['pending'] ?></strong></span></article>
      <article><span class="vendor-order-summary-icon summary-processing"><i class="bi bi-box-seam"></i></span><span><small>In fulfillment</small><strong><?= (int)$orderSummary['processing'] ?></strong></span></article>
      <article><span class="vendor-order-summary-icon summary-shipped"><i class="bi bi-truck"></i></span><span><small>Shipped</small><strong><?= (int)$orderSummary['shipped'] ?></strong></span></article>
    </section>

    <section class="vendor-panel vendor-orders-list-panel">
      <div class="vendor-orders-toolbar">
        <div><h2>Customer orders</h2><p>Order updates apply only to your products.</p></div>
        <form class="vendor-order-filters" method="get" action="<?= e(url('/vendor/orders')) ?>">
          <label class="visually-hidden" for="vendorOrderSearch">Search orders</label>
          <div class="vendor-order-search"><i class="bi bi-search"></i><input id="vendorOrderSearch" type="search" name="search" value="<?= e($search) ?>" placeholder="Order, customer, product"></div>
          <label class="visually-hidden" for="vendorOrderStatus">Filter by status</label>
          <select id="vendorOrderStatus" name="status">
            <option value="">All statuses</option>
            <?php foreach($statusOptions as $option): ?><option value="<?= e($option) ?>" <?= $selectedStatus===$option?'selected':'' ?>><?= e($statusLabels[$option]) ?></option><?php endforeach; ?>
          </select>
          <button type="submit"><i class="bi bi-sliders"></i><span>Filter</span></button>
        </form>
      </div>

      <div class="vendor-orders-list">
        <?php foreach($orders as $order):
          $currentStatus=$order['vendor_order_status'];
          $availableStatuses=in_array($order['order_status'],$closedOrderStatuses,true)?[]:($transitions[$currentStatus]??[]);
          $statusClass='order-status-'.preg_replace('/[^a-z0-9_-]/i','',strtolower($currentStatus));
          $addressParts=array_filter([$order['address_line1'],$order['area'],$order['city'],$order['district'],$order['country']]);
        ?>
          <article class="vendor-order-card">
            <div class="vendor-order-card-main">
              <div class="vendor-order-card-heading">
                <div><span class="vendor-order-number">#<?= e($order['order_number']) ?></span><span class="vendor-order-date"><i class="bi bi-calendar3"></i> <?= e(date('M j, Y · g:i A',strtotime($order['placed_at']))) ?></span></div>
                <span class="vendor-order-item-status <?= e($statusClass) ?>"><i class="bi bi-circle-fill"></i><?= e($statusLabels[$currentStatus]??ucfirst(str_replace('_',' ',$currentStatus))) ?></span>
              </div>
              <div class="vendor-order-product">
                <span class="vendor-order-product-icon"><i class="bi bi-box-seam"></i></span>
                <span><strong><?= e($order['product_name']) ?></strong><small>SKU <?= e($order['sku']?:'—') ?> <span>·</span> Qty <?= (int)$order['quantity'] ?></small><?php if(!empty($order['gift_package_items'])): ?><small>Package contents: <?= e($order['gift_package_items']) ?></small><?php endif; ?></span>
                <strong class="vendor-order-line-total"><?= money($order['line_total']) ?></strong>
              </div>
              <div class="vendor-order-customer">
                <div><i class="bi bi-person"></i><span><strong><?= e($order['recipient_name']?:$order['full_name']) ?></strong><small>Customer account: <?= e($order['full_name']) ?></small></span></div>
                <?php if(!empty($order['mobile'])): ?><div><i class="bi bi-telephone"></i><span><?= e($order['mobile']) ?></span></div><?php endif; ?>
                <?php if($addressParts): ?><div class="vendor-order-address"><i class="bi bi-geo-alt"></i><span><?= e(implode(', ',$addressParts)) ?></span></div><?php endif; ?>
              </div>
              <div class="vendor-order-card-footer">
                <span class="vendor-payment-state"><i class="bi bi-credit-card"></i> Payment: <strong><?= e(ucfirst(str_replace('_',' ',$order['payment_status']))) ?></strong></span>
                <span>Full order total <?= money($order['total_amount']) ?></span>
              </div>
            </div>
            <div class="vendor-order-card-actions">
              <span class="vendor-order-action-label">Fulfillment</span>
              <?php if($availableStatuses): ?>
                <form method="post" action="<?= e(url('/vendor/orders/status')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_item_id" value="<?= (int)$order['order_item_id'] ?>">
                  <label class="visually-hidden" for="vendor-order-status-<?= (int)$order['order_item_id'] ?>">Update status for <?= e($order['product_name']) ?></label>
                  <select id="vendor-order-status-<?= (int)$order['order_item_id'] ?>" name="status">
                    <?php foreach($availableStatuses as $nextStatus): ?><option value="<?= e($nextStatus) ?>"><?= e($nextStatusLabels[$nextStatus]) ?></option><?php endforeach; ?>
                  </select>
                  <button type="submit"><i class="bi bi-check2"></i> Update</button>
                </form>
              <?php else: ?>
                <span class="vendor-order-action-locked"><i class="bi bi-check-circle"></i> <?= e($statusLabels[$currentStatus]??ucfirst(str_replace('_',' ',$currentStatus))) ?></span>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
        <?php if(!$orders): ?>
          <div class="vendor-orders-empty"><i class="bi bi-inbox"></i><strong>No orders found</strong><span><?= $search!==''||$selectedStatus!==''?'Try changing your search or status filter.':'New customer orders will appear here.' ?></span><?php if($search!==''||$selectedStatus!==''): ?><a href="<?= e(url('/vendor/orders')) ?>">Clear filters</a><?php endif; ?></div>
        <?php endif; ?>
      </div>
    </section>
  </main>
</div>
