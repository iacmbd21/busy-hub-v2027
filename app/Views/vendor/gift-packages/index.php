<div class="vendor-portal">
  <?php $vendorActivePage='gift-packages'; require __DIR__.'/../_navigation.php'; ?>
  <main class="vendor-main vendor-product-form-page">
    <div class="vendor-heading">
      <div>
        <div class="vendor-eyebrow">VENDOR <span>/</span> GIFT PACKAGES</div>
        <h1>Create Gift Package</h1>
        <p>Curate products from your approved, in-stock catalogue for a special occasion.</p>
      </div>
    </div>

    <section class="vendor-panel vendor-product-form-panel">
      <form method="post" action="<?= e(url('/vendor/gift-packages')) ?>">
        <?= csrf_field() ?>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="giftPackagePurpose">For Purpose *</label>
            <select class="form-select" name="purpose" id="giftPackagePurpose" required>
              <option value="">Select an occasion</option>
              <?php foreach($purposeLabels as $value=>$label): ?>
                <option value="<?= e($value) ?>"><?= e($purposeIcons[$value]??'🎁') ?> <?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6" id="otherPurposeField" hidden>
            <label class="form-label" for="otherPurpose">Other occasion *</label>
            <input class="form-control" type="text" name="other_purpose" id="otherPurpose" maxlength="120" disabled>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="giftPackageAgeRange">Age range</label>
            <select class="form-select" name="age_range" id="giftPackageAgeRange">
              <option value="">Any age</option>
              <?php foreach($ageRangeLabels as $value=>$label): ?>
                <option value="<?= e($value) ?>"><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="giftPackageGender">Gender</label>
            <select class="form-select" name="gender" id="giftPackageGender">
              <option value="">Any</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="both">Both</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="giftPackageLivingPlace">Living Place</label>
            <select class="form-select" name="living_place" id="giftPackageLivingPlace">
              <option value="">Any place</option>
              <option value="city">City</option>
              <option value="village">Village</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div class="col-md-6" id="otherLivingPlaceField" hidden>
            <label class="form-label" for="otherLivingPlace">Other living place *</label>
            <input class="form-control" type="text" name="other_living_place" id="otherLivingPlace" maxlength="120" disabled>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="packagePrice">Package price *</label>
            <input class="form-control" type="number" name="package_price" id="packagePrice" min="0.01" step="0.01" required>
            <small class="text-secondary">This becomes a marketplace product at this price after admin approval.</small>
          </div>
          <div class="col-12">
            <label class="form-label">Choose products * <small>(select 2–20)</small></label>
            <?php if(!$products): ?>
              <div class="vendor-empty-products">
                <i class="bi bi-box-seam"></i>
                <span>You need approved, in-stock products before creating a gift package.</span>
                <a href="<?= e(url('/vendor/products')) ?>">View your products</a>
              </div>
            <?php else: ?>
              <div class="vendor-gift-product-grid">
                <?php foreach($products as $product): ?>
                  <label class="vendor-gift-product">
                    <input type="checkbox" name="product_ids[]" value="<?= (int)$product['id'] ?>">
                    <span class="vendor-gift-product-image">
                      <?php if(!empty($product['image_path'])): ?>
                        <img src="<?= e(url('/uploads/products/'.$product['image_path'])) ?>" alt="">
                      <?php else: ?>
                        <i class="bi bi-box-seam"></i>
                      <?php endif; ?>
                    </span>
                    <span class="vendor-gift-product-info">
                      <strong><?= e($product['name']) ?></strong>
                      <small>SKU <?= e($product['sku']?:'—') ?></small>
                      <span><?= money($product['effective_price']) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
              <small class="text-secondary d-block mt-2">Only your approved products marked in stock are available to select.</small>
            <?php endif; ?>
          </div>
          <div class="col-12">
            <button class="vendor-primary-button" type="submit" <?= !$products?'disabled':'' ?>><i class="bi bi-gift"></i> Create Gift Package</button>
          </div>
        </div>
      </form>
    </section>

    <section class="vendor-panel vendor-gift-packages-panel mt-4">
      <div class="vendor-panel-heading">
        <div><h2>Your gift packages</h2><p>Approved packages appear in the marketplace and can be purchased through the normal checkout.</p></div>
      </div>
      <?php if(!$packages): ?>
        <div class="vendor-gift-packages-empty"><i class="bi bi-gift"></i><strong>Your gift packages will appear here</strong><span>Create a package from your approved, in-stock products and submit it for review.</span></div>
      <?php else: ?>
        <div class="vendor-gift-package-grid">
          <?php foreach($packages as $package): ?>
            <?php
              $purpose=$package['purpose']==='other'?$package['other_purpose']:($purposeLabels[$package['purpose']]??$package['purpose']);
              $livingPlace=$package['living_place']==='other'
                ?$package['other_living_place']
                :['city'=>'City','village'=>'Village'][$package['living_place']??'']??null;
              $genderLabel=['male'=>'Male','female'=>'Female','both'=>'Both'][$package['gender']??'']??null;
              $ageLabel=$ageRangeLabels[$package['age_range']??'']??null;
              $approved=($package['product_status']??'')==='approved'||($package['product_status']??'')==='active';
              $listingAvailable=$approved&&(int)($package['listing_in_stock']??1)===1;
              $statusLabel=$listingAvailable
                ?'Approved · In marketplace'
                :($approved
                  ?'Temporarily unavailable'
                  :(($package['product_status']??'')==='pending'
                    ?'Pending admin approval'
                    :'Listing '.ucfirst($package['product_status']??'unavailable')));
            ?>
            <article class="vendor-gift-package-card">
              <div class="vendor-gift-package-card-head">
                <span class="vendor-gift-package-icon"><?= e($purposeIcons[$package['purpose']]??'🎁') ?></span>
                <span class="vendor-gift-package-state <?= $listingAvailable?'is-approved':($approved?'is-unavailable':'is-pending') ?>">
                  <i class="bi bi-<?= $listingAvailable?'check-circle-fill':($approved?'exclamation-circle-fill':'clock-fill') ?>"></i> <?= e($statusLabel) ?>
                </span>
              </div>
              <div class="vendor-gift-package-title">
                <span><?= e($purpose) ?></span>
                <h3><?= e($package['package_name']?:($purpose.' Gift Package')) ?></h3>
              </div>
              <div class="vendor-gift-package-preferences">
                <?php if($ageLabel): ?><span><i class="bi bi-person"></i><?= e($ageLabel) ?></span><?php endif; ?>
                <?php if($genderLabel): ?><span><i class="bi bi-people"></i><?= e($genderLabel) ?></span><?php endif; ?>
                <?php if($livingPlace): ?><span><i class="bi bi-geo-alt"></i><?= e($livingPlace) ?></span><?php endif; ?>
              </div>
              <div class="vendor-gift-package-items">
                <?php foreach($package['items'] as $item): ?>
                  <div class="vendor-gift-package-item">
                    <span><?php if(!empty($item['image_path'])): ?><img src="<?= e(url('/uploads/products/'.$item['image_path'])) ?>" alt=""><?php else: ?><i class="bi bi-box-seam"></i><?php endif; ?></span>
                    <strong><?= e($item['name']) ?></strong>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="vendor-gift-package-card-footer">
                <span><small>Package price</small><strong><?= money($package['current_package_price']) ?></strong></span>
                <span><small>Created</small><strong><?= e(date('M j, Y',strtotime($package['created_at']))) ?></strong></span>
              </div>
              <div class="vendor-gift-package-actions">
                <?php if(!empty($package['listing_product_id'])): ?>
                  <a href="<?= e(url('/product?id='.(int)$package['listing_product_id'])) ?>"><i class="bi bi-eye"></i> Preview</a>
                  <a href="<?= e(url('/vendor/products/edit?id='.(int)$package['listing_product_id'])) ?>"><i class="bi bi-pencil-square"></i> Edit listing</a>
                <?php else: ?>
                  <span>This package needs at least one saved product to be listed.</span>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </main>
</div>

<script>
  (function () {
    const purpose = document.getElementById('giftPackagePurpose');
    const livingPlace = document.getElementById('giftPackageLivingPlace');
    const updateOtherField = function (select, fieldId, inputId) {
      const field = document.getElementById(fieldId);
      const input = document.getElementById(inputId);
      if (!select || !field || !input) return;
      const show = select.value === 'other';
      field.hidden = !show;
      input.disabled = !show;
      input.required = show;
    };
    const updateFields = function () {
      updateOtherField(purpose, 'otherPurposeField', 'otherPurpose');
      updateOtherField(livingPlace, 'otherLivingPlaceField', 'otherLivingPlace');
    };
    purpose.addEventListener('change', updateFields);
    livingPlace.addEventListener('change', updateFields);
    updateFields();
  }());
</script>
