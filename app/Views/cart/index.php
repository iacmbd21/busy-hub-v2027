<div class="customer-storefront cart-storefront">
  <?php require __DIR__.'/../home/_product-header.php'; ?>
  <main class="store-main cart-page">
    <nav class="product-breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('/')) ?>">Home</a><i class="bi bi-chevron-right"></i><span>Your cart</span></nav>
    <div class="cart-heading"><div><span class="store-section-kicker">YOUR SHOPPING BAG</span><h1>Your Cart <span>(<?= (int)$cartCount ?>)</span></h1><p>Review your items before continuing to the marketplace.</p></div><a href="<?= e(url('/')) ?>"><i class="bi bi-arrow-left"></i> Continue shopping</a></div>
    <?php if($items): ?>
      <div class="cart-layout">
        <section class="cart-items-card" aria-label="Cart items">
          <?php foreach($items as $item): ?>
            <article class="cart-item">
              <a class="cart-item-image" href="<?= e(url('/product?id='.(int)$item['product_id'])) ?>">
                <?php if(!empty($item['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$item['image_path'])) ?>" alt="<?= e($item['name']) ?>"><?php else: ?><i class="bi bi-image"></i><?php endif; ?>
              </a>
              <div class="cart-item-info">
                <a class="cart-item-name" href="<?= e(url('/product?id='.(int)$item['product_id'])) ?>"><?= e($item['name']) ?></a>
                <small class="text-secondary">Sold by <?= e($item['business_name']) ?></small>
                <span class="cart-item-status <?= $item['available']?'':'unavailable' ?>"><i class="bi <?= $item['available']?'bi-check-circle-fill':'bi-exclamation-circle-fill' ?>"></i> <?= $item['available']?'Available listing':'No longer available' ?></span>
                <strong><?= money($item['unit_price']) ?></strong>
              </div>
              <form class="cart-quantity-form" method="post" action="<?= e(url('/cart/update')) ?>">
                <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                <label class="visually-hidden" for="quantity-<?= (int)$item['product_id'] ?>">Quantity for <?= e($item['name']) ?></label>
                <input id="quantity-<?= (int)$item['product_id'] ?>" type="number" name="quantity" min="1" max="99" value="<?= (int)$item['quantity'] ?>" <?= $item['available']?'':'disabled' ?>>
                <button type="submit" aria-label="Update quantity for <?= e($item['name']) ?>" <?= $item['available']?'':'disabled' ?>><i class="bi bi-arrow-repeat"></i></button>
              </form>
              <strong class="cart-item-total"><?= money((float)$item['unit_price']*(int)$item['quantity']) ?></strong>
              <form method="post" action="<?= e(url('/cart/remove')) ?>" class="cart-remove-form">
                <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
                <button type="submit" aria-label="Remove <?= e($item['name']) ?> from cart"><i class="bi bi-trash3"></i></button>
              </form>
            </article>
          <?php endforeach; ?>
        </section>
        <aside class="cart-summary-card">
          <h2>Order summary</h2>
          <div><span>Items (<?= (int)$cartCount ?>)</span><strong><?= money($subtotal) ?></strong></div>
          <div><span>Delivery</span><span>Calculated later</span></div>
          <div class="cart-summary-total"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
          <?php if($cartSaved): ?>
            <p>Your cart is saved to your customer account. Checkout is cash on delivery.</p>
            <a href="<?= e(url('/checkout')) ?>">Proceed to checkout <i class="bi bi-arrow-right"></i></a>
          <?php else: ?>
            <p>Checkout is not enabled yet. Sign in to save these items to your account.</p>
            <a href="<?= e(url('/login')) ?>">Sign in to save cart <i class="bi bi-person-check"></i></a>
          <?php endif; ?>
          <a href="<?= e(url('/')) ?>">Continue shopping <i class="bi bi-arrow-right"></i></a>
        </aside>
      </div>
    <?php else: ?>
      <section class="cart-empty-card"><span><i class="bi bi-bag"></i></span><h2>Your cart is waiting for something good</h2><p>Browse the marketplace and add products you like.</p><a href="<?= e(url('/')) ?>">Explore products <i class="bi bi-arrow-right"></i></a></section>
    <?php endif; ?>
  </main>
</div>
