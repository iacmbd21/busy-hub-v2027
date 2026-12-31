<div class="vendor-portal">
  <?php $vendorActivePage='products'; require __DIR__.'/../_navigation.php'; ?>
  <main class="vendor-main vendor-product-form-page">
    <div class="vendor-heading">
      <div>
        <div class="vendor-eyebrow">COMERCIO <span>/</span> PRODUCTOS</div>
        <h1><?= e($title) ?></h1>
        <p>New products need admin approval. Price-only edits also need approval; other edits do not.</p>
      </div>
      <div class="vendor-heading-actions">
        <a class="vendor-secondary-button" href="<?= e(url('/vendor/products')) ?>"><i class="bi bi-arrow-left"></i> My Products</a>
      </div>
    </div>
    <section class="vendor-panel vendor-product-form-panel">
      <form method="post" enctype="multipart/form-data" action="<?= e(url($product?'/vendor/products/edit?id='.$product['id']:'/vendor/products/create')) ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-8"><label class="form-label">Product name *</label><input class="form-control" name="name" required value="<?= e($product['name']??'') ?>"></div>
          <div class="col-md-4"><label class="form-label">SKU *</label><input class="form-control" name="sku" required value="<?= e($product['sku']??'') ?>"></div>
          <div class="col-md-4"><label class="form-label">Main category *</label><select class="form-select" name="category_id" required><option value="">Select</option><?php foreach($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($product['category_id']??0)===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label">Product Type *</label><select class="form-select" name="product_type_id" required><?php foreach($types as $t): ?><option value="<?= $t['id'] ?>" <?= (int)($product['product_type_id']??0)===(int)$t['id']?'selected':'' ?>><?= e($t['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label">Product Category *</label><select class="form-select" name="product_category_id" required><?php foreach($productCategories as $pc): ?><option value="<?= $pc['id'] ?>" <?= (int)($product['product_category_id']??0)===(int)$pc['id']?'selected':'' ?>><?= e($pc['name']) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label">Brand</label><input class="form-control" name="brand" value="<?= e($product['brand']??'') ?>"></div>
          <div class="col-md-4"><label class="form-label">Regular price *</label><input type="number" step="0.01" min="0" class="form-control" name="regular_price" required value="<?= e($product['regular_price']??'0.00') ?>"></div>
          <div class="col-md-4"><label class="form-label">Selling price *</label><input type="number" step="0.01" min="0" class="form-control" name="selling_price" required value="<?= e($product['selling_price']??'') ?>"></div>
          <div class="col-md-4"><label class="form-label">Discount price</label><input type="number" step="0.01" min="0" class="form-control" name="discount_price" value="<?= e($product['discount_price']??'') ?>"></div>
          <div class="col-md-4"><label class="form-label">Wholesale price</label><input type="number" step="0.01" min="0" class="form-control" name="wholesale_price" value="<?= e($product['wholesale_price']??'') ?>"></div>
          <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="is_in_stock" value="1" id="productInStock" <?= (int)($product['is_in_stock']??1)===1?'checked':'' ?>><label class="form-check-label" for="productInStock">In stock — available for sale</label></div></div>
          <div class="col-md-6"><label class="form-label">Product image (JPG, PNG, WEBP · max 5 MB)</label><input type="file" class="form-control" name="product_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></div>
          <div class="col-12"><label class="form-label">Short description</label><input class="form-control" name="short_description" maxlength="500" value="<?= e($product['short_description']??'') ?>"></div>
          <div class="col-12"><label class="form-label">Full description</label><textarea class="form-control" name="description" rows="5"><?= e($product['description']??'') ?></textarea></div>
          <div class="col-12"><button class="vendor-primary-button" type="submit"><i class="bi bi-check2"></i> <?= $product?'Save product':'Save &amp; Submit for Review' ?></button></div>
        </div>
      </form>
    </section>
  </main>
</div>
