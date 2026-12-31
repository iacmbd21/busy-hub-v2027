<?php
$viewer=current_user();
$accountUrl=$viewer?match($viewer['user_type']){'system_admin'=>'/system-admin','admin'=>'/admin','vendor'=>'/vendor',default=>'/#featured'}:'/login';
$categoryIcon=static function(string $name): string {
    $name=strtolower($name);
    foreach([
        'electronic'=>'display','gadget'=>'display','fashion'=>'shirt','apparel'=>'shirt','cloth'=>'shirt',
        'home'=>'house-door','living'=>'house-door','sport'=>'dribbble','beauty'=>'stars','personal'=>'stars',
        'book'=>'book-half','stationery'=>'book-half','vehicle'=>'car-front','accessor'=>'car-front',
        'machinery'=>'gear','tool'=>'wrench-adjustable',
    ] as $match=>$icon){if(strpos($name,$match)!==false){return $icon;}}
    return 'grid';
};
$dealPrice=$deal?((float)$deal['discount_price']>0?$deal['discount_price']:$deal['selling_price']):0;
$dealDiscount=$deal && (float)$deal['regular_price']>0?(int)round((1-(float)$dealPrice/(float)$deal['regular_price'])*100):0;
?>
<div class="customer-storefront">
  <?php require __DIR__.'/_contact-bar.php'; ?>

  <header class="store-header">
    <a class="store-logo" href="<?= e(url('/')) ?>"><span class="store-logo-mark"><i class="bi bi-bag-check-fill"></i></span><span class="store-logo-copy"><strong>Business <em>Hub</em></strong><small>Shop · Deal · Grow</small></span></a>
    <form class="store-search" action="<?= e(url('/')) ?>" method="get">
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products, categories or vendors..." aria-label="Search products">
      <select name="category" aria-label="Filter by category">
        <option value="">All Categories</option>
        <?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $selectedCategory && (int)$selectedCategory['id']===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?>
      </select>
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
      <a class="store-cart-link" href="<?= e(url('/cart')) ?>" aria-label="Shopping cart, <?= (int)$cartCount ?> items"><i class="bi bi-bag"></i><span>Cart</span><?php if($cartCount>0): ?><b><?= (int)$cartCount ?></b><?php endif; ?></a>
    </div>
  </header>

  <main class="store-main">
    <section class="store-hero-layout" aria-label="Marketplace highlights">
      <aside class="store-category-sidebar">
        <div class="store-category-heading"><i class="bi bi-list"></i> All Categories <i class="bi bi-chevron-down"></i></div>
        <nav>
          <?php foreach(array_slice($categories,0,8) as $category): ?>
            <a href="<?= e(url('/?category='.(int)$category['id'].'#featured')) ?>" class="<?= $selectedCategory && (int)$selectedCategory['id']===(int)$category['id']?'selected':'' ?>">
              <i class="bi bi-<?= e($categoryIcon($category['name'])) ?>"></i><span><?= e($category['name']) ?></span><i class="bi bi-chevron-right"></i>
            </a>
          <?php endforeach; ?>
          <?php if(!$categories): ?><span class="store-no-categories">Categories coming soon</span><?php endif; ?>
          <?php if(count($categories)>8): ?>
            <details class="store-more-categories">
              <summary><i class="bi bi-grid"></i><span>More Categories</span><i class="bi bi-chevron-down"></i></summary>
              <div class="store-extra-category-links">
                <?php foreach(array_slice($categories,8) as $category): ?>
                  <a href="<?= e(url('/?category='.(int)$category['id'].'#featured')) ?>"><i class="bi bi-<?= e($categoryIcon($category['name'])) ?>"></i><?= e($category['name']) ?></a>
                <?php endforeach; ?>
              </div>
            </details>
          <?php endif; ?>
        </nav>
      </aside>

      <div class="store-hero-column">
        <section class="store-hero">
          <div class="store-hero-glow"></div>
          <div class="store-hero-copy">
            <span class="store-eyebrow">BUY SMART <i></i> SELL BETTER</span>
            <h1>Business <span>Hub</span></h1>
            <h2>Your Ultimate Marketplace</h2>
            <p>Discover great finds from trusted local sellers.</p>
            <a href="#featured" class="store-shop-button">Shop Now <i class="bi bi-arrow-right"></i></a>
          </div>
          <div class="store-hero-art" aria-hidden="true">
            <span class="store-hero-orbit orbit-one"></span><span class="store-hero-orbit orbit-two"></span>
            <i class="bi bi-cart4 store-hero-cart"></i>
            <?php foreach(array_slice($products,0,3) as $index=>$product): ?>
              <div class="store-hero-product hero-product-<?= $index+1 ?>"><?php if(!empty($product['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt=""><?php else: ?><i class="bi bi-box-seam"></i><?php endif; ?></div>
            <?php endforeach; ?>
            <?php if(!$products): ?><div class="store-hero-product hero-product-1"><i class="bi bi-bag-heart"></i></div><div class="store-hero-product hero-product-2"><i class="bi bi-box-seam"></i></div><?php endif; ?>
            <span class="store-hero-sale">Great<br>finds</span>
          </div>
          <div class="store-hero-dots"><i class="active"></i><i></i><i></i><i></i></div>
        </section>

        <div class="store-trust-strip" aria-label="Shopping benefits">
          <div><i class="bi bi-shield-check"></i><span>Reviewed<br>Listings</span></div>
          <div><i class="bi bi-cash-coin"></i><span>Cash on<br>Delivery</span></div>
          <div><i class="bi bi-shop"></i><span>Local<br>Sellers</span></div>
          <div><i class="bi bi-arrow-repeat"></i><span>Seller Return<br>Policies</span></div>
        </div>
      </div>

      <aside class="store-deal-card">
        <div class="store-deal-heading"><i class="bi bi-trophy-fill"></i> Deal of the Day</div>
        <?php if($deal): ?>
          <a href="<?= e(url('/product?id='.(int)$deal['id'])) ?>" class="store-deal-product">
            <div class="store-deal-image"><?php if(!empty($deal['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$deal['image_path'])) ?>" alt="<?= e($deal['name']) ?>"><?php else: ?><i class="bi bi-image"></i><?php endif; ?><span><?= $dealDiscount ?>% OFF</span></div>
            <strong><?= e($deal['name']) ?></strong>
            <span class="store-deal-price"><?= money($dealPrice) ?> <del><?= money($deal['regular_price']) ?></del></span>
          </a>
          <a href="<?= e(url('/product?id='.(int)$deal['id'])) ?>" class="store-deal-button">View Deal <i class="bi bi-arrow-right"></i></a>
        <?php else: ?>
          <div class="store-deal-empty"><i class="bi bi-stars"></i><strong>Fresh finds are on the way</strong><span>Our sellers are preparing new offers. Explore the marketplace while you wait.</span></div>
          <a href="#featured" class="store-deal-button">Explore Products <i class="bi bi-arrow-right"></i></a>
        <?php endif; ?>
      </aside>
    </section>

    <section class="store-featured-section" id="featured">
      <div class="store-section-heading">
        <div><span class="store-section-kicker">HANDPICKED FOR YOU</span><h2><i class="bi bi-star-fill"></i><?= $search!==''?'Search Results':($selectedCategory?e($selectedCategory['name']):'Featured Products') ?></h2></div>
        <?php if($search!==''||$selectedCategory): ?><a href="<?= e(url('/')) ?>" class="store-clear-filters">Clear filters <i class="bi bi-x-circle"></i></a><?php else: ?><span>Explore marketplace picks</span><?php endif; ?>
      </div>
      <?php if($search!==''): ?><p class="store-result-caption">Results for “<?= e($search) ?>”</p><?php endif; ?>
      <div class="store-shopping-grid">
        <div class="store-product-grid">
          <?php if(!$products): ?><div class="store-empty-products"><span class="store-empty-icon"><i class="bi bi-box-seam"></i></span><strong><?= $search!==''||$selectedCategory?'No matching products yet':'Our marketplace is getting stocked' ?></strong><span><?= $search!==''||$selectedCategory?'Try another search or clear your filters to explore all products.':'New products will appear here as soon as vendors publish approved listings.' ?></span><?php if($search!==''||$selectedCategory): ?><a href="<?= e(url('/')) ?>">Browse all products</a><?php else: ?><a href="<?= e(url('/vendor/register')) ?>">Become a Seller</a><?php endif; ?></div><?php endif; ?>
          <?php foreach($products as $product):
            $price=(float)$product['discount_price']>0?$product['discount_price']:$product['selling_price'];
            $discount=(float)$product['regular_price']>0 && (float)$product['regular_price']>(float)$price?(int)round((1-(float)$price/(float)$product['regular_price'])*100):0;
            $badge=!empty($product['is_gift_package'])?'Gift Package':($product['type_name']?:($discount>0?'Deal':'Featured'));
          ?>
            <article class="store-product-card">
              <a class="store-product-image" href="<?= e(url('/product?id='.(int)$product['id'])) ?>">
                <?php if(!empty($product['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt="<?= e($product['name']) ?>"><?php else: ?><i class="bi bi-image"></i><?php endif; ?>
                <span class="store-product-badge"><?= e($badge) ?></span><?php if($discount>0): ?><span class="store-discount-badge"><?= $discount ?>% OFF</span><?php endif; ?>
              </a>
              <div class="store-product-info"><span class="store-product-category"><?= e($product['category_name']) ?></span><h3><a href="<?= e(url('/product?id='.(int)$product['id'])) ?>"><?= e($product['name']) ?></a></h3><span class="store-product-vendor"><i class="bi bi-shop"></i> <?= e($product['business_name']) ?></span>
                <div class="store-product-rating"><i class="bi bi-patch-check-fill"></i><span>Reviewed listing</span></div>
                <div class="store-product-price"><?= money($price) ?><?php if((float)$product['regular_price']>(float)$price): ?><del><?= money($product['regular_price']) ?></del><?php endif; ?></div>
                <div class="store-product-actions">
                  <form method="post" action="<?= e(url('/cart/add')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                    <input type="hidden" name="quantity" value="1">
                    <button class="store-product-button" type="submit"><i class="bi bi-cart-plus"></i> Add to Cart</button>
                  </form>
                  <a class="store-product-details" href="<?= e(url('/product?id='.(int)$product['id'])) ?>" aria-label="View <?= e($product['name']) ?>" title="View product"><i class="bi bi-eye"></i></a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <aside class="store-seller-promo">
          <div class="store-seller-promo-heading"><i class="bi bi-shop"></i> Grow with Business Hub</div>
          <div class="store-seller-promo-art"><i class="bi bi-box-seam"></i><i class="bi bi-graph-up-arrow"></i></div>
          <span class="store-seller-label">FOR LOCAL BUSINESSES</span>
          <h3>Bring your products to more customers.</h3>
          <p>Open a vendor account and showcase your products in our marketplace.</p>
          <a href="<?= e(url('/vendor/register')) ?>">Become a Seller <i class="bi bi-arrow-right"></i></a>
          <div class="store-seller-promo-foot"><i class="bi bi-shield-check"></i> Seller applications are reviewed</div>
        </aside>
      </div>
    </section>

    <section class="store-benefits" id="store-benefits">
      <div><i class="bi bi-shield-check"></i><span><strong>Reviewed listings</strong><small>Products checked by our team</small></span></div>
      <div><i class="bi bi-tags"></i><span><strong>Great finds</strong><small>Explore offers from sellers</small></span></div>
      <div><i class="bi bi-shop"></i><span><strong>Multiple vendors</strong><small>More stores to discover</small></span></div>
      <div><i class="bi bi-search"></i><span><strong>Easy discovery</strong><small>Search by product or category</small></span></div>
    </section>
  </main>
</div>
