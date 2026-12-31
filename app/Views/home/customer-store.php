<div class="customer-storefront product-detail-storefront">
  <?php require __DIR__.'/_product-header.php'; ?>
  <main class="store-main customer-shared-store">
    <p class="alert alert-info py-2 mb-3" role="status">
      Your referral code: <strong><?= e($store['store_code']) ?></strong>
    </p>
    <?php
      $storeCategories=[];
      foreach($products as $product){
        $categoryName=trim((string)($product['category_name']??''));
        if($categoryName!==''){
          $storeCategories[$categoryName]=($storeCategories[$categoryName]??0)+1;
        }
      }
    ?>
    <section class="customer-shared-store-carousel" data-store-carousel aria-label="Store highlights" aria-roledescription="carousel">
      <div class="customer-shared-store-slides">
        <article class="customer-shared-store-slide is-active" data-store-slide role="group" aria-roledescription="slide" aria-label="1 of 3">
          <div class="customer-shared-store-slide-copy">
            <span class="customer-shared-store-kicker"><i class="bi bi-stars"></i> A customer-curated store</span>
            <h1><?= e($store['full_name']) ?>’s Picks</h1>
            <p>Thoughtful finds from trusted marketplace sellers, gathered in one place.</p>
            <a href="#store-products">Explore the collection <i class="bi bi-arrow-down-right"></i></a>
          </div>
          <div class="customer-shared-store-art customer-shared-store-art-picks" aria-hidden="true">
            <span><i class="bi bi-bag-heart-fill"></i></span><i class="bi bi-stars"></i><i class="bi bi-sparkle"></i>
          </div>
        </article>
        <article class="customer-shared-store-slide" data-store-slide role="group" aria-roledescription="slide" aria-label="2 of 3" aria-hidden="true">
          <div class="customer-shared-store-slide-copy">
            <span class="customer-shared-store-kicker"><i class="bi bi-tags-fill"></i> Great finds, selected for you</span>
            <h2>Discover something you’ll love</h2>
            <p>Explore handpicked products and current offers from local vendors.</p>
            <a href="#store-products">Shop selected products <i class="bi bi-arrow-down-right"></i></a>
          </div>
          <div class="customer-shared-store-art customer-shared-store-art-deals" aria-hidden="true">
            <span><i class="bi bi-gift-fill"></i></span><i class="bi bi-tag-fill"></i><i class="bi bi-stars"></i>
          </div>
        </article>
        <article class="customer-shared-store-slide" data-store-slide role="group" aria-roledescription="slide" aria-label="3 of 3" aria-hidden="true">
          <div class="customer-shared-store-slide-copy">
            <span class="customer-shared-store-kicker"><i class="bi bi-shop"></i> Independent local sellers</span>
            <h2>Shop with confidence</h2>
            <p>Every order is fulfilled by the vendor who sells that product.</p>
            <a href="<?= e(url('/')) ?>">Browse the marketplace <i class="bi bi-arrow-right"></i></a>
          </div>
          <div class="customer-shared-store-art customer-shared-store-art-local" aria-hidden="true">
            <span><i class="bi bi-shop-window"></i></span><i class="bi bi-box-seam-fill"></i><i class="bi bi-truck"></i>
          </div>
        </article>
      </div>
      <div class="customer-shared-store-controls">
        <button type="button" data-store-slide-prev aria-label="Previous banner"><i class="bi bi-chevron-left"></i></button>
        <div class="customer-shared-store-dots" aria-label="Choose banner">
          <button type="button" class="is-active" data-store-slide-to="0" aria-label="Show banner 1" aria-current="true"></button>
          <button type="button" data-store-slide-to="1" aria-label="Show banner 2"></button>
          <button type="button" data-store-slide-to="2" aria-label="Show banner 3"></button>
        </div>
        <button type="button" data-store-slide-next aria-label="Next banner"><i class="bi bi-chevron-right"></i></button>
      </div>
    </section>
    <?php if (!$products): ?>
      <div class="dash-panel text-center py-5">
        <i class="bi bi-bag-x fs-2 text-secondary"></i>
        <h2 class="h5 mt-2">This store has no products yet</h2>
        <a class="btn btn-outline-primary btn-sm mt-2" href="<?= e(url('/')) ?>">Browse the marketplace</a>
      </div>
    <?php else: ?>
      <div class="customer-shared-store-content" data-customer-shared-products>
        <aside class="customer-shared-store-sidebar" aria-label="Filter products">
          <div class="customer-shared-filter-heading">
            <h2><i class="bi bi-funnel"></i> Filter products</h2>
            <button type="button" data-store-filter-reset>Clear</button>
          </div>
          <label class="customer-shared-store-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" data-store-search placeholder="Search products..." aria-label="Search products">
          </label>
          <div class="customer-shared-category-heading">
            <strong>Categories</strong>
            <span><?= count($storeCategories) ?></span>
          </div>
          <nav class="customer-shared-category-list" aria-label="Product categories">
            <button type="button" class="is-active" data-store-category-filter="all" aria-pressed="true">
              <span><i class="bi bi-grid"></i> All products</span><span><?= count($products) ?></span>
            </button>
            <?php foreach ($storeCategories as $categoryName=>$categoryCount): ?>
              <button type="button" data-store-category-filter="<?= e($categoryName) ?>" aria-pressed="false">
                <span><i class="bi bi-tag"></i> <?= e($categoryName) ?></span><span><?= (int)$categoryCount ?></span>
              </button>
            <?php endforeach; ?>
          </nav>
        </aside>
        <section class="customer-shared-store-results" id="store-products">
          <div class="customer-shared-products-heading">
            <div><span>CURATED COLLECTION</span><h2>Picked for you</h2></div>
            <p><span data-store-results-count><?= count($products) ?> <?= count($products)===1?'product':'products' ?></span> · <?= e($store['full_name']) ?>’s store</p>
          </div>
          <div class="store-product-grid customer-shared-product-grid">
            <?php foreach ($products as $product): ?>
              <?php
                $price=(float)$product['discount_price']>0?$product['discount_price']:$product['selling_price'];
                $discount=(float)$product['regular_price']>$price && (float)$product['regular_price']>0
                  ?(int)round((1-(float)$price/(float)$product['regular_price'])*100):0;
                $productUrl=url('/product?id='.(int)$product['id'].'&store='.rawurlencode($store['store_code']));
                $categoryName=trim((string)($product['category_name']??''));
                $searchText=trim((string)$product['name'].' '.$categoryName.' '.(string)$product['business_name']);
              ?>
              <article class="store-product-card" data-store-product data-category="<?= e($categoryName) ?>" data-search="<?= e($searchText) ?>">
                <a class="store-product-image" href="<?= e($productUrl) ?>">
                  <?php if (!empty($product['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt="<?= e($product['name']) ?>" loading="lazy"><?php else: ?><i class="bi bi-image"></i><?php endif; ?>
                  <span class="store-product-badge">Selected</span>
                  <?php if ($discount>0): ?><span class="store-discount-badge"><?= $discount ?>% OFF</span><?php endif; ?>
                </a>
                <div class="store-product-info">
                  <span class="store-product-category"><?= e($product['category_name']) ?></span>
                  <h3><a href="<?= e($productUrl) ?>"><?= e($product['name']) ?></a></h3>
                  <span class="store-product-vendor"><i class="bi bi-shop"></i> <?= e($product['business_name']) ?></span>
                  <div class="store-product-price"><?= money($price) ?><?php if ((float)$product['regular_price']>$price): ?><del><?= money($product['regular_price']) ?></del><?php endif; ?></div>
                  <div class="store-product-actions">
                    <form method="post" action="<?= e(url('/cart/add')) ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                      <input type="hidden" name="quantity" value="1">
                      <input type="hidden" name="store_ref" value="<?= e($store['store_code']) ?>">
                      <button class="store-product-button" type="submit"><i class="bi bi-cart-plus"></i> Add to Cart</button>
                    </form>
                    <a class="store-product-details" href="<?= e($productUrl) ?>" aria-label="View <?= e($product['name']) ?>"><i class="bi bi-eye"></i></a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <div class="customer-shared-filter-empty" data-store-filter-empty hidden>
            <i class="bi bi-search"></i>
            <strong>No matching products</strong>
            <span>Try another search or choose a different category.</span>
          </div>
        </section>
      </div>
    <?php endif; ?>
    <p class="customer-store-vendor-note"><i class="bi bi-truck"></i> Each vendor processes and delivers their own products.</p>
  </main>
</div>
