<?php $itemStatusLabels=['pending'=>'Awaiting vendor','accepted'=>'Accepted','rejected'=>'Rejected','processing'=>'Preparing','ready_to_ship'=>'Ready to ship','shipped'=>'Shipped','delivered'=>'Delivered','completed'=>'Completed','cancelled'=>'Cancelled','returned'=>'Returned','refunded'=>'Refunded']; ?>
<div class="container-fluid px-lg-4 py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h3 mb-1">My Orders</h1><p class="text-secondary mb-0">Track deliveries and request eligible returns within <?= (int)$returnWindowHours ?> hours of delivery.</p></div>
    <a class="btn btn-outline-primary" href="<?= e(url('/')) ?>">Continue shopping</a>
  </div>
  <?php if(!$orders): ?>
    <div class="dash-panel text-center"><h2 class="h5">No orders yet</h2><p class="text-secondary">Your completed checkouts will appear here.</p><a class="btn btn-primary" href="<?= e(url('/')) ?>">Browse products</a></div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach($orders as $order): ?>
        <?php
          $returnDeadlineTimestamp=!empty($order['return_deadline'])?strtotime($order['return_deadline']):false;
          $canRequestReturn=$returnDeadlineTimestamp!==false && $returnDeadlineTimestamp>=time();
        ?>
        <section class="dash-panel">
          <div class="d-flex flex-wrap justify-content-between gap-2 border-bottom pb-2 mb-2">
            <div><strong>Order <?= e($order['order_number']) ?></strong><div class="small text-secondary"><?= e($order['placed_at']) ?></div></div>
            <div class="text-end"><span class="badge text-bg-primary"><?= e(ucwords(str_replace('_',' ',$order['order_status']))) ?></span><div class="small mt-1"><?= e(ucwords(str_replace('_',' ',$order['payment_status']))) ?> · Cash on delivery</div></div>
          </div>
          <?php foreach($order['items'] as $item): ?>
            <div class="d-flex flex-wrap justify-content-between gap-2 py-2 border-bottom">
              <span><?= e($item['product_name']) ?> × <?= (int)$item['quantity'] ?><small class="d-block text-secondary">Sold by <?= e($item['business_name']) ?> · Fulfillment: <?= e($itemStatusLabels[$item['vendor_order_status']]??ucfirst(str_replace('_',' ',$item['vendor_order_status']))) ?></small></span>
              <strong><?= money($item['line_total']) ?></strong>
            </div>
          <?php endforeach; ?>
          <div class="d-flex justify-content-between mt-3"><strong>Order total</strong><strong><?= money($order['total_amount']) ?></strong></div>
          <div class="small text-secondary mt-2">Delivery to: <?= e(implode(', ',array_filter([$order['recipient_name'],$order['address_line1'],$order['area'],$order['city'],$order['district'],$order['country']]))) ?></div>
          <?php if(in_array($order['order_status'],['delivered','completed'],true) && empty($order['open_return']) && $canRequestReturn): ?>
            <form method="post" action="<?= e(url('/customer/orders/return')) ?>" class="mt-3">
              <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
              <label class="form-label" for="return-reason-<?= (int)$order['id'] ?>">Request a return <span class="small text-secondary">before <?= e(date('M j, Y g:i A',$returnDeadlineTimestamp)) ?></span></label>
              <div class="input-group"><input id="return-reason-<?= (int)$order['id'] ?>" class="form-control" name="reason" required maxlength="1000" placeholder="Tell us why you want to return this order"><button class="btn btn-outline-danger">Request return</button></div>
            </form>
          <?php elseif(!empty($order['open_return'])): ?>
            <p class="small text-warning-emphasis mb-0 mt-2">Return request is awaiting review or processing.</p>
          <?php elseif(in_array($order['order_status'],['delivered','completed'],true) && !$canRequestReturn): ?>
            <p class="small text-secondary mb-0 mt-2">The return window for this order has ended.</p>
          <?php endif; ?>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
