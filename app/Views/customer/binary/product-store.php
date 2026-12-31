<?php $selected = array_fill_keys($selectedProductIds, true); ?>
<?php
$shareText='Shop my selected products on Business Hub';
$shareUrl=rawurlencode($storeUrl);
$encodedShareText=rawurlencode($shareText);
?>
<div class="customer-store-page">
  <div class="customer-store-page-heading">
    <div>
      <span class="customer-store-eyebrow">CUSTOMER HUB / MY STORE</span>
      <h1>My Product Store</h1>
      <p>Build a curated product page from approved marketplace listings and share it with customers.</p>
    </div>
    <span class="customer-store-selection-pill"><i class="bi bi-check2-square"></i> <?= count($selectedProductIds) ?> selected</span>
  </div>

  <section class="dash-panel customer-store-share">
    <div>
      <strong><span class="customer-store-link-icon"><i class="bi bi-link-45deg"></i></span>Your shareable store link</strong>
      <p>Vendors fulfill their own products. Eligible sales from this link follow your binary network.</p>
      <div class="input-group customer-store-link-field">
        <input class="form-control" type="text" value="<?= e($storeUrl) ?>" readonly aria-label="Your store link" data-store-link>
        <button class="btn btn-outline-primary" type="button" data-copy-store-link><i class="bi bi-copy"></i> Copy link</button>
      </div>
      <div class="customer-store-social-row" aria-label="Share your store">
        <span>Share:</span>
        <a class="customer-store-social whatsapp" href="<?= e('https://wa.me/?text='.$encodedShareText.'%20'.$shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i><span>WhatsApp</span></a>
        <a class="customer-store-social facebook" href="<?= e('https://www.facebook.com/sharer/sharer.php?u='.$shareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook" title="Facebook"><i class="bi bi-facebook"></i><span>Facebook</span></a>
        <a class="customer-store-social telegram" href="<?= e('https://t.me/share/url?url='.$shareUrl.'&text='.$encodedShareText) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Telegram" title="Telegram"><i class="bi bi-telegram"></i><span>Telegram</span></a>
        <a class="customer-store-social x-social" href="<?= e('https://twitter.com/intent/tweet?url='.$shareUrl.'&text='.$encodedShareText) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on X" title="X"><i class="bi bi-twitter-x"></i><span>X</span></a>
        <a class="customer-store-social email" href="<?= e('mailto:?subject='.rawurlencode('My Business Hub product store').'&body='.$encodedShareText.'%20'.$shareUrl) ?>" aria-label="Share by email" title="Email"><i class="bi bi-envelope"></i><span>Email</span></a>
      </div>
      <span class="small text-success mt-1 d-none" data-copy-confirmation>Link copied.</span>
    </div>
    <a class="customer-store-preview-link" href="<?= e($storeUrl) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Preview store</a>
  </section>

  <section class="dash-panel customer-store-catalog">
    <div class="customer-store-catalog-heading">
      <div>
        <h2>Choose products</h2>
        <p>Search by product, SKU or vendor, or narrow the list by category. Choose up to 100 products.</p>
      </div>
      <span class="customer-store-results-count"><?= count($products) ?> products</span>
    </div>
    <form class="customer-store-filters" method="get" action="<?= e(url('/customer/store')) ?>">
      <label class="customer-store-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products or vendors" aria-label="Search products or vendors">
      </label>
      <label class="customer-store-category">
        <span class="visually-hidden">Filter by category</span>
        <select name="category" aria-label="Filter by category">
          <option value="0">All categories</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int)$category['id'] ?>" <?= $categoryId===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="customer-store-filter-button" type="submit"><i class="bi bi-funnel"></i> Filter</button>
      <?php if ($search!=='' || $categoryId): ?><a class="customer-store-clear-filter" href="<?= e(url('/customer/store')) ?>">Clear</a><?php endif; ?>
    </form>

    <form method="post" action="<?= e(url('/customer/store')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="store_search" value="<?= e($search) ?>">
    <input type="hidden" name="store_category" value="<?= (int)$categoryId ?>">
    <?php $visibleProductIds=array_map(static fn(array $product): int=>(int)$product['id'],$products); ?>
    <?php foreach ($selectedProductIds as $selectedId): if(!in_array((int)$selectedId,$visibleProductIds,true)): ?>
      <input type="hidden" name="product_ids[]" value="<?= (int)$selectedId ?>">
    <?php endif; endforeach; ?>
      <?php if (!$products): ?>
        <div class="customer-store-empty">
          <i class="bi bi-search"></i>
          <strong>No matching products</strong>
          <span>Try a different search or category.</span>
        </div>
      <?php else: ?>
        <div class="customer-store-grid">
          <?php foreach ($products as $product): ?>
            <?php $productId=(int)$product['id']; $price=(float)$product['discount_price']>0?$product['discount_price']:$product['selling_price']; ?>
            <label class="customer-store-product <?= isset($selected[$productId])?'is-selected':'' ?>">
              <input type="checkbox" name="product_ids[]" value="<?= $productId ?>" <?= isset($selected[$productId])?'checked':'' ?>>
              <span class="customer-store-product-image">
                <?php if (!empty($product['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt="" loading="lazy"><?php else: ?><i class="bi bi-image"></i><?php endif; ?>
                <i class="bi bi-check-circle-fill customer-store-check"></i>
              </span>
              <span class="customer-store-product-info">
                <strong><?= e($product['name']) ?></strong>
                <small><span><?= e($product['category_name']) ?></span><span><?= e($product['business_name']) ?></span></small>
                <b><?= money($price) ?></b>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <div class="customer-store-save-bar">
        <span data-store-selection-message>Your public page will show <strong data-store-selection-count><?= count($selectedProductIds) ?></strong> selected products.</span>
        <button class="customer-store-save-button" type="submit" data-store-save-button><i class="bi bi-check2-circle"></i> Save product list</button>
      </div>
    </form>
  </section>
</div>
