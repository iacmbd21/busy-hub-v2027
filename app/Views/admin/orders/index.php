<?php
$openOrderCount=count(array_filter($orders,static fn(array $order): bool=>in_array($order['order_status'],['confirmed','processing','ready_to_ship','shipped'],true)));
$paidOrderCount=count(array_filter($orders,static fn(array $order): bool=>$order['payment_status']==='paid'));
$requestedReturnCount=count(array_filter($returns,static fn(array $return): bool=>$return['status']==='requested'));
$orderStatusLabels=['pending_payment'=>'Pending payment','confirmed'=>'Confirmed','processing'=>'Processing','ready_to_ship'=>'Ready to ship','shipped'=>'Shipped','out_for_delivery'=>'Out for delivery','delivered'=>'Delivered','completed'=>'Completed','cancelled'=>'Cancelled','return_requested'=>'Return requested','returned'=>'Returned','refunded'=>'Refunded'];
$paymentStatusLabels=['unpaid'=>'Unpaid','pending'=>'Pending','paid'=>'Paid','partially_refunded'=>'Partially refunded','refunded'=>'Refunded','failed'=>'Failed'];
?>
<div class="admin-orders-page">
  <div class="admin-orders-heading">
    <div><span class="admin-orders-eyebrow"><i class="bi bi-receipt-cutoff"></i> ORDER MANAGEMENT</span><h1>Orders &amp; sale attribution</h1><p>Track fulfillment, customer payments, vendor earnings and referral attribution.</p></div>
    <span class="admin-orders-live"><i class="bi bi-circle-fill"></i> Marketplace orders</span>
  </div>

  <section class="admin-order-overview" aria-label="Order overview">
    <article><span class="admin-order-overview-icon"><i class="bi bi-receipt"></i></span><span><small>Recent orders</small><strong><?= count($orders) ?></strong></span></article>
    <article><span class="admin-order-overview-icon overview-attention"><i class="bi bi-hourglass-split"></i></span><span><small>In fulfillment</small><strong><?= $openOrderCount ?></strong></span></article>
    <article><span class="admin-order-overview-icon overview-paid"><i class="bi bi-credit-card"></i></span><span><small>Paid orders</small><strong><?= $paidOrderCount ?></strong></span></article>
    <article><span class="admin-order-overview-icon overview-returns"><i class="bi bi-arrow-return-left"></i></span><span><small>Return requests</small><strong><?= $requestedReturnCount ?></strong></span></article>
  </section>

  <section class="admin-orders-panel">
    <div class="admin-orders-panel-heading"><div><h2>Recent customer orders</h2><p>Each product line shows its vendor, platform fee, net sale and referral source.</p></div><span><?= count($orders) ?> orders</span></div>
    <div class="admin-orders-table-wrap">
      <table class="admin-orders-table">
        <thead><tr><th>Order &amp; product attribution</th><th>Customer</th><th>Placed</th><th>Order total</th><th>Payment</th><th>Status</th><th>Fulfillment</th></tr></thead>
        <tbody>
          <?php foreach($orders as $o):
            $next=['confirmed'=>['processing','cancelled'],'processing'=>['ready_to_ship','cancelled'],'ready_to_ship'=>['shipped'],'shipped'=>['delivered'],'delivered'=>['completed']][$o['order_status']]??[];
            $orderStatusClass='status-'.preg_replace('/[^a-z0-9_-]/i','',strtolower($o['order_status']));
            $paymentStatusClass='payment-'.preg_replace('/[^a-z0-9_-]/i','',strtolower($o['payment_status']));
          ?>
            <tr>
              <td class="admin-order-attribution-cell">
                <strong class="admin-order-number"><?= e($o['order_number']) ?></strong>
                <?php foreach($itemsByOrder[(int)$o['id']]??[] as $item): ?>
                  <div class="admin-order-attribution">
                    <strong><?= e($item['product_name']) ?> <span>× <?= (int)$item['quantity'] ?></span></strong>
                    <small><?= e($item['business_name']) ?> <span>·</span> <?= money($item['line_total']) ?></small>
                    <small class="attribution-detail">Hub fee <?= money($item['platform_commission_amount']??0) ?> <span>·</span> Margin <?= money($item['commissionable_amount']??0) ?> (personal <?= money($item['personal_commission_amount']??0) ?> / admin <?= money($item['admin_commission_amount']??0) ?> / upline pool <?= money($item['binary_pool_amount']??0) ?>) <span>·</span> Vendor net <?= money($item['vendor_net_amount']??$item['line_total']) ?> <span>·</span> Referrer <?= !empty($item['referrer_customer_id'])?'#'.(int)$item['referrer_customer_id']:'None' ?><?php if(!empty($item['sales_referrer_customer_id'])): ?> <span>·</span> Store credit #<?= (int)$item['sales_referrer_customer_id'] ?><?php endif; ?></small>
                  </div>
                <?php endforeach; ?>
              </td>
              <td><strong class="admin-order-customer"><?= e($o['full_name']) ?></strong><small class="admin-order-subtext">Customer #<?= (int)$o['customer_id'] ?></small></td>
              <td class="admin-order-date"><?= e(date('M j, Y',strtotime($o['placed_at']))) ?><small class="admin-order-subtext"><?= e(date('g:i A',strtotime($o['placed_at']))) ?></small></td>
              <td class="admin-order-total"><?= money($o['total_amount']) ?></td>
              <td><span class="admin-order-state <?= e($paymentStatusClass) ?>"><?= e($paymentStatusLabels[$o['payment_status']]??ucfirst($o['payment_status'])) ?></span></td>
              <td><span class="admin-order-state <?= e($orderStatusClass) ?>"><?= e($orderStatusLabels[$o['order_status']]??ucfirst(str_replace('_',' ',$o['order_status']))) ?></span></td>
              <td class="admin-order-fulfillment">
                <?php if($next): ?><form method="post" action="<?= e(url('/admin/orders/status')) ?>">
                  <?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                  <select aria-label="Next fulfillment status for <?= e($o['order_number']) ?>" name="status"><?php foreach($next as $status): ?><option value="<?= e($status) ?>"><?= e(ucwords(str_replace('_',' ',$status))) ?></option><?php endforeach; ?></select>
                  <button type="submit" title="Update order status" aria-label="Update order status"><i class="bi bi-check2"></i></button>
                </form><?php else: ?><span class="admin-order-locked"><i class="bi bi-check-circle"></i> Up to date</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if(!$orders): ?><tr><td colspan="7" class="admin-orders-empty"><i class="bi bi-inbox"></i><strong>No orders yet</strong><span>Customer orders will appear here after checkout.</span></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="admin-orders-panel admin-returns-panel">
    <div class="admin-orders-panel-heading"><div><h2>Customer return requests</h2><p>Review returns and refund requests for delivered orders.</p></div><span><?= count($returns) ?> open</span></div>
    <div class="admin-orders-table-wrap">
      <table class="admin-orders-table admin-returns-table">
        <thead><tr><th>Return</th><th>Order</th><th>Customer</th><th>Reason</th><th>Requested</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($returns as $return): ?>
            <tr>
              <td><strong class="admin-order-number"><?= e($return['return_number']) ?></strong><span class="admin-order-state status-<?= e(preg_replace('/[^a-z0-9_-]/i','',strtolower($return['status']))) ?>"><?= e(ucfirst($return['status'])) ?></span></td>
              <td><?= e($return['order_number']) ?></td><td><?= e($return['full_name']) ?></td><td class="admin-return-reason"><?= e($return['reason']) ?></td>
              <td class="admin-order-date"><?= e(date('M j, Y',strtotime($return['created_at']))) ?></td>
              <td class="admin-return-actions">
                <?php if($return['status']==='requested'): foreach(['approve'=>'Approve','reject'=>'Reject'] as $action=>$label): ?>
                  <form method="post" action="<?= e(url('/admin/orders/return')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="return_id" value="<?= (int)$return['id'] ?>"><input type="hidden" name="action" value="<?= e($action) ?>">
                    <button class="<?= $action==='approve'?'is-approve':'is-reject' ?>" type="submit"><i class="bi <?= $action==='approve'?'bi-check2':'bi-x-lg' ?>"></i> <?= e($label) ?></button>
                  </form>
                <?php endforeach; elseif($return['status']==='approved'): ?>
                  <form method="post" action="<?= e(url('/admin/orders/return')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="return_id" value="<?= (int)$return['id'] ?>"><input type="hidden" name="action" value="refunded">
                    <button class="is-approve" type="submit"><i class="bi bi-cash-coin"></i> Mark refunded</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if(!$returns): ?><tr><td colspan="6" class="admin-orders-empty"><i class="bi bi-check2-circle"></i><strong>No open return requests</strong><span>New requests will be listed here for review.</span></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
