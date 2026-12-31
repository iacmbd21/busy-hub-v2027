<?php
$price=(float)($product['discount_price']??0)>0?(float)$product['discount_price']:(float)($product['selling_price']??0);
$regularPrice=(float)($product['regular_price']??0);
$discountPercent=$regularPrice>$price && $regularPrice>0?(int)round((1-$price/$regularPrice)*100):0;
$viewer=current_user();
?>
<div class="customer-storefront product-detail-storefront">
  <?php require __DIR__.'/_product-header.php'; ?>
  <main class="store-main product-detail-main">
    <nav class="product-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(url('/')) ?>">Home</a><i class="bi bi-chevron-right"></i>
      <a href="<?= e(url('/?category='.(int)($product['category_id']??0).'#featured')) ?>"><?= e($product['category_name']??'Products') ?></a><i class="bi bi-chevron-right"></i>
      <span><?= e($product['name']) ?></span>
    </nav>

    <section class="product-detail-layout">
      <div class="product-gallery-card">
        <div class="product-image-stage">
          <?php if(!empty($product['image_path'])): ?>
            <button type="button" class="product-image-zoom-trigger" data-image-zoom data-image-src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" data-image-alt="<?= e($product['name']) ?>" aria-label="Zoom product image">
              <img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt="<?= e($product['name']) ?>">
              <span class="product-zoom-hint"><i class="bi bi-zoom-in"></i> Click to zoom</span>
            </button>
          <?php else: ?>
            <div class="product-image-placeholder"><i class="bi bi-image"></i><span>Image coming soon</span></div>
          <?php endif; ?>
          <?php if($discountPercent>0): ?><span class="product-detail-discount"><?= $discountPercent ?>% OFF</span><?php endif; ?>
        </div>
        <div class="product-gallery-caption"><i class="bi bi-camera"></i> <?= !empty($giftPackage)?'Gift package preview':'Product image' ?></div>
      </div>

      <section class="product-detail-info">
        <div class="product-detail-tags">
          <?php if(!empty($giftPackage)): ?><span><i class="bi bi-gift"></i> <?= e($giftPackage['purpose_icon']) ?> <?= e($giftPackage['purpose_label']) ?></span><?php else: ?><span><?= e($product['category_name']??'Marketplace find') ?></span><?php endif; ?>
          <span><i class="bi bi-patch-check-fill"></i> <?= !empty($vendorPreview)?'Vendor preview · '.e(ucfirst($product['status'])):'Approved listing' ?></span>
        </div>
        <h1><?= e($product['name']) ?></h1>
        <p class="product-detail-subtitle"><?= e($product['short_description']??'') ?></p>
        <a class="product-seller-link" href="<?= e(url('/')) ?>"><span class="product-seller-icon"><i class="bi bi-shop"></i></span><span><small>Sold by</small><strong><?= e($product['business_name']??'Marketplace vendor') ?></strong></span><i class="bi bi-chevron-right"></i></a>

        <div class="product-detail-price">
          <strong><?= money($price) ?></strong>
          <?php if($regularPrice>$price): ?><del><?= money($regularPrice) ?></del><span>Save <?= money($regularPrice-$price) ?></span><?php endif; ?>
        </div>
        <div class="product-price-note"><i class="bi bi-shield-check"></i> Secure shopping from a verified marketplace seller</div>

        <?php if(!(int)($product['is_in_stock']??1)): ?>
          <div class="product-account-notice"><i class="bi bi-x-circle"></i> This product is currently out of stock.</div>
        <?php elseif(!$viewer || $viewer['user_type']==='customer'): ?>
          <form class="product-add-form" method="post" action="<?= e(url('/cart/add')) ?>">
            <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <?php if(!empty($storeRef)): ?><input type="hidden" name="store_ref" value="<?= e($storeRef) ?>"><?php endif; ?>
            <label for="productQuantity">Quantity</label>
            <div class="product-buy-actions">
              <input id="productQuantity" type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric" aria-label="Quantity">
              <button type="submit"><i class="bi bi-bag-plus"></i> Add to cart</button>
            </div>
          </form>
        <?php else: ?>
          <div class="product-account-notice"><i class="bi bi-info-circle"></i> Shopping carts are available to customer accounts.</div>
        <?php endif; ?>
        <div class="product-detail-benefits"><span><i class="bi bi-truck"></i> Seller-arranged delivery</span><span><i class="bi bi-arrow-repeat"></i> Returns depend on seller policy</span></div>
      </section>
    </section>

    <?php if(!empty($giftPackage)): ?>
      <section class="gift-package-detail-card">
        <div class="gift-package-detail-heading">
          <span class="gift-package-detail-icon"><?= e($giftPackage['purpose_icon']) ?></span>
          <div><span>THOUGHTFULLY CURATED</span><h2>Inside this gift package</h2><p><?= e($giftPackage['purpose_label']) ?></p></div>
        </div>
        <?php if(!empty($giftPackage['age_range_label'])||!empty($giftPackage['gender_label'])||!empty($giftPackage['living_place_label'])): ?>
          <div class="gift-package-detail-preferences">
            <?php if(!empty($giftPackage['age_range_label'])): ?><span><i class="bi bi-person"></i> <?= e($giftPackage['age_range_label']) ?></span><?php endif; ?>
            <?php if(!empty($giftPackage['gender_label'])): ?><span><i class="bi bi-people"></i> <?= e($giftPackage['gender_label']) ?></span><?php endif; ?>
            <?php if(!empty($giftPackage['living_place_label'])): ?><span><i class="bi bi-geo-alt"></i> <?= e($giftPackage['living_place_label']) ?></span><?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="gift-package-detail-items">
          <?php foreach($giftPackage['items'] as $index=>$item): ?>
            <article>
              <span class="gift-package-detail-item-image">
                <?php if(!empty($item['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$item['image_path'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy"><?php else: ?><i class="bi bi-box-seam"></i><?php endif; ?>
                <b><?= $index+1 ?></b>
              </span>
              <strong><?= e($item['name']) ?></strong>
            </article>
          <?php endforeach; ?>
        </div>
        <p class="gift-package-detail-note"><i class="bi bi-box2-heart"></i> All listed items are included in this single gift package.</p>
      </section>
    <?php endif; ?>

    <section class="product-description-card">
      <h2><?= !empty($giftPackage)?'About this gift package':'About this product' ?></h2>
      <div><?= nl2br(e($product['description']??$product['short_description']??'No additional product details provided.')) ?></div>
    </section>
  </main>
</div>

<?php if(!empty($product['image_path'])): ?>
  <dialog class="product-zoom-dialog" aria-label="Zoomed product image">
    <button type="button" class="product-zoom-close" data-close-zoom aria-label="Close zoomed image"><i class="bi bi-x-lg"></i></button>
    <img data-zoom-image alt="<?= e($product['name']) ?>">
  </dialog>
<?php endif; ?>
