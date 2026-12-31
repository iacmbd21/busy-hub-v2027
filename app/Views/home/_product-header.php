<?php
$viewer=current_user();
$accountUrl=$viewer?match($viewer['user_type']){'system_admin'=>'/system-admin','admin'=>'/admin','vendor'=>'/vendor',default=>'/#featured'}:'/login';
?>
<?php require __DIR__.'/_contact-bar.php'; ?>
<header class="store-header product-store-header">
  <a class="store-logo" href="<?= e(url('/')) ?>"><span class="store-logo-mark"><i class="bi bi-bag-check-fill"></i></span><span class="store-logo-copy"><strong>Business <em>Hub</em></strong><small>Shop · Deal · Grow</small></span></a>
  <form class="store-search product-store-search" action="<?= e(url('/')) ?>" method="get">
    <input type="search" name="q" placeholder="Search products, categories or vendors..." aria-label="Search products">
    <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
  </form>
  <div class="store-header-actions">
    <?php if($viewer): ?>
      <a class="store-icon-action store-account-icon" href="<?= e(url($accountUrl)) ?>" aria-label="My account" title="My account"><i class="bi bi-person-circle"></i></a>
      <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button type="submit" class="store-icon-action" aria-label="Log out" title="Log out"><i class="bi bi-box-arrow-right"></i></button></form>
    <?php else: ?>
      <a class="store-icon-action store-account-icon" href="<?= e(url('/login')) ?>" aria-label="My account" title="My account"><i class="bi bi-person-circle"></i></a>
      <a class="store-icon-action" href="<?= e(url('/login')) ?>" aria-label="Log in" title="Log in"><i class="bi bi-box-arrow-in-right"></i></a>
      <a class="store-icon-action" href="<?= e(url('/register')) ?>" aria-label="Register" title="Register"><i class="bi bi-person-plus"></i></a>
    <?php endif; ?>
    <?php if(isset($store) && (!$viewer || $viewer['user_type']==='customer')): ?>
      <button class="store-cart-link" type="button" data-store-cart-trigger aria-haspopup="dialog" aria-controls="store-cart-drawer" aria-label="Open shopping cart, <?= (int)$cartCount ?> items"><i class="bi bi-bag"></i><span>Cart</span><?php if($cartCount>0): ?><b><?= (int)$cartCount ?></b><?php endif; ?></button>
    <?php else: ?>
      <a class="store-cart-link" href="<?= e(url('/cart')) ?>" aria-label="Shopping cart, <?= (int)$cartCount ?> items"><i class="bi bi-bag"></i><span>Cart</span><?php if($cartCount>0): ?><b><?= (int)$cartCount ?></b><?php endif; ?></a>
    <?php endif; ?>
  </div>
</header>
<?php if(isset($store) && (!$viewer || $viewer['user_type']==='customer')): ?>
  <?php
    $cartSubtotal=0.0;
    foreach($cartItems as $cartItem){
      if($cartItem['available']){$cartSubtotal+=(float)$cartItem['unit_price']*(int)$cartItem['quantity'];}
    }
  ?>
  <dialog class="store-cart-drawer" id="store-cart-drawer" data-store-cart-drawer data-open-on-load="<?= !empty($openCartDrawer)?'true':'false' ?>" aria-labelledby="store-cart-title">
    <div class="store-cart-drawer-content">
      <header class="store-cart-drawer-header">
        <div><span>YOUR SHOPPING BAG</span><h2 id="store-cart-title">Your Cart <small>(<?= (int)$cartCount ?>)</small></h2></div>
        <button type="button" data-store-cart-close aria-label="Close cart"><i class="bi bi-x-lg"></i></button>
      </header>
      <?php if($cartItems): ?>
        <div class="store-cart-drawer-items">
          <?php foreach($cartItems as $cartItem): ?>
            <article class="store-cart-drawer-item">
              <span class="store-cart-drawer-image">
                <?php if(!empty($cartItem['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$cartItem['image_path'])) ?>" alt=""><?php else: ?><i class="bi bi-image"></i><?php endif; ?>
              </span>
              <div class="store-cart-drawer-item-info">
                <strong><?= e($cartItem['name']) ?></strong>
                <small>Sold by <?= e($cartItem['business_name']) ?></small>
                <?php if(!$cartItem['available']): ?><small class="is-unavailable">Currently unavailable</small><?php endif; ?>
                <span><?= (int)$cartItem['quantity'] ?> × <?= money($cartItem['unit_price']) ?></span>
                <form class="store-cart-quantity-controls" method="post" action="<?= e(url('/cart/update')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="product_id" value="<?= (int)$cartItem['product_id'] ?>">
                  <input type="hidden" name="store_return_ref" value="<?= e($store['store_code']) ?>">
                  <input type="hidden" name="reopen_cart_drawer" value="1">
                  <button type="submit" name="quantity" value="<?= max(1,(int)$cartItem['quantity']-1) ?>" aria-label="Decrease quantity of <?= e($cartItem['name']) ?>" <?= !$cartItem['available']||(int)$cartItem['quantity']<=1?'disabled':'' ?>><i class="bi bi-dash"></i></button>
                  <span><?= (int)$cartItem['quantity'] ?></span>
                  <button type="submit" name="quantity" value="<?= min(99,(int)$cartItem['quantity']+1) ?>" aria-label="Increase quantity of <?= e($cartItem['name']) ?>" <?= !$cartItem['available']||(int)$cartItem['quantity']>=99?'disabled':'' ?>><i class="bi bi-plus"></i></button>
                </form>
              </div>
              <div class="store-cart-drawer-item-actions">
                <strong class="store-cart-drawer-line-total"><?= money((float)$cartItem['unit_price']*(int)$cartItem['quantity']) ?></strong>
                <form method="post" action="<?= e(url('/cart/remove')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="product_id" value="<?= (int)$cartItem['product_id'] ?>">
                  <input type="hidden" name="store_return_ref" value="<?= e($store['store_code']) ?>">
                  <input type="hidden" name="reopen_cart_drawer" value="1">
                  <button type="submit" aria-label="Remove <?= e($cartItem['name']) ?> from cart"><i class="bi bi-trash3"></i></button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <div class="store-cart-drawer-summary">
          <div><span>Subtotal</span><strong><?= money($cartSubtotal) ?></strong></div>
          <p>Delivery is calculated during checkout.</p>
          <a href="<?= e(url('/cart')) ?>">View cart &amp; checkout <i class="bi bi-arrow-right"></i></a>
          <button type="button" data-store-cart-close>Continue shopping</button>
        </div>
      <?php else: ?>
        <div class="store-cart-drawer-empty"><i class="bi bi-bag"></i><strong>Your cart is empty</strong><span>Add something you like from this store.</span><button type="button" data-store-cart-close>Continue shopping</button></div>
      <?php endif; ?>
    </div>
  </dialog>
<?php endif; ?>
