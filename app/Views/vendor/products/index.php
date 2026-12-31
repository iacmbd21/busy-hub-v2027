<div class="vendor-portal">
  <?php $vendorActivePage='products'; require __DIR__.'/../_navigation.php'; ?>
  <main class="vendor-main vendor-products-page">
    <div class="vendor-heading">
      <div>
        <div class="vendor-eyebrow">COMERCIO <span>/</span> PRODUCTOS</div>
        <h1>My Products</h1>
        <p>Manage your product catalogue.</p>
      </div>
      <div class="vendor-heading-actions">
        <a class="vendor-primary-button" href="<?= e(url('/vendor/products/create')) ?>"><i class="bi bi-plus-lg"></i> Add Product</a>
      </div>
    </div>

    <section class="vendor-panel vendor-products-panel" aria-label="My products">
      <div class="table-responsive">
        <table class="vendor-products-table">
          <thead>
            <tr><th>Product</th><th>Type</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th class="vendor-actions-heading">Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach($products as $p): ?>
              <tr>
                <td>
                  <div class="vendor-product-cell">
                    <span class="vendor-product-thumb">
                      <?php if(!empty($p['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$p['image_path'])) ?>" alt="">
                      <?php else: ?><i class="bi bi-box-seam"></i><?php endif; ?>
                    </span>
                    <span><strong><?= e($p['name']) ?></strong><small><?= e($p['sku']) ?></small></span>
                  </div>
                </td>
                <td><?= !empty($p['is_gift_package'])?'<span class="vendor-product-list-status status-approved">Gift Package</span>':e($p['type_name']??'—') ?></td>
                <td><?= e($p['product_category_name']??'—') ?></td>
                <td class="vendor-product-list-price"><?= money($p['selling_price']??0) ?></td>
                <td><?= (int)($p['is_in_stock']??1)===1?'Yes':'No' ?></td>
                <td><span class="vendor-product-list-status status-<?= e(preg_replace('/[^a-z0-9_-]/i','',strtolower($p['status']))) ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                <td>
                  <div class="vendor-product-row-actions">
                    <a class="vendor-row-action action-view" href="<?= e(url('/product?id='.(int)$p['id'])) ?>" aria-label="View <?= e($p['name']) ?>" title="View product"><i class="bi bi-eye"></i></a>
                    <a class="vendor-row-action action-edit" href="<?= e(url('/vendor/products/edit?id='.(int)$p['id'])) ?>" aria-label="Edit <?= e($p['name']) ?>" title="Edit product"><i class="bi bi-pencil-square"></i></a>
                    <form method="post" action="<?= e(url('/vendor/products/delete')) ?>" onsubmit="return confirm('Delete this product from your catalogue?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                      <button class="vendor-row-action action-delete" type="submit" aria-label="Delete <?= e($p['name']) ?>" title="Delete product"><i class="bi bi-trash3"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if(!$products): ?>
              <tr><td colspan="7" class="vendor-products-empty"><i class="bi bi-box-seam"></i><strong>No products yet</strong><span>Add your first product to start building your catalogue.</span></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</div>
