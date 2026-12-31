<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h3 mb-1">Delivery details</h1><p class="text-secondary mb-0">Pay cash when your order arrives.</p></div>
    <a class="btn btn-outline-secondary" href="<?= e(url('/cart')) ?>">Back to cart</a>
  </div>
  <div class="row g-3">
    <div class="col-lg-7">
      <form method="post" action="<?= e(url('/checkout')) ?>" class="dash-panel" data-global-location-form data-location-base="<?= e(asset('data/geonames/locations')) ?>">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="recipient_name">Recipient name</label><input id="recipient_name" class="form-control" name="recipient_name" required maxlength="150" value="<?= e(current_user()['full_name']??'') ?>"></div>
        <div class="mb-3"><label class="form-label" for="mobile">Mobile number</label><input id="mobile" class="form-control" name="mobile" required maxlength="30" value="<?= e(current_user()['mobile']??'') ?>"></div>
        <div class="mb-3"><label class="form-label" for="address_line1">Delivery address</label><input id="address_line1" class="form-control" name="address_line1" required maxlength="255"></div>
        <div class="mb-3">
          <label class="form-label" for="country_code">Country</label>
          <select id="country_code" class="form-select" name="country_code" required>
            <option value="">Select a country</option>
            <?php foreach ($countries as $country): ?>
              <option value="<?= e($country['code']) ?>" <?= $country['code'] === 'BD' ? 'selected' : '' ?>><?= e($country['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="district">District / region</label>
            <select id="district" class="form-select" name="district" required disabled>
              <option value="">Select a country first</option>
            </select>
            <input id="district_custom" class="form-control d-none mt-2" name="district_custom" maxlength="120" placeholder="Enter district or region">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label" for="city">City / town</label>
            <select id="city" class="form-select" name="city" required disabled>
              <option value="">Select a region first</option>
            </select>
            <input id="city_custom" class="form-control d-none mt-2" name="city_custom" maxlength="120" placeholder="Enter city or town">
          </div>
        </div>
        <div id="location_status" class="small text-danger mb-3" role="status" aria-live="polite"></div>
        <div class="mb-3"><label class="form-label" for="area">Area / address details</label><input id="area" class="form-control" name="area" maxlength="120"></div>
        <div class="mb-3"><label class="form-label" for="customer_note">Note for seller (optional)</label><textarea id="customer_note" class="form-control" name="customer_note" rows="2" maxlength="1000"></textarea></div>
        <noscript><div class="alert alert-warning">Enable JavaScript to load the location dropdowns.</div></noscript>
        <button id="checkout-submit" class="btn btn-primary w-100" disabled><i class="bi bi-bag-check"></i> Place cash-on-delivery order</button>
      </form>
    </div>
    <aside class="col-lg-5">
      <div class="dash-panel">
        <h2 class="h5">Order summary</h2>
        <?php $total=0.0; foreach($items as $item): $line=(float)$item['unit_price']*(int)$item['quantity']; $total+=$line; ?>
          <div class="d-flex justify-content-between gap-2 border-bottom py-2"><span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?><small class="d-block text-secondary">Sold by <?= e($item['business_name']) ?></small></span><strong><?= money($line) ?></strong></div>
        <?php endforeach; ?>
        <div class="d-flex justify-content-between mt-3"><strong>Total</strong><strong><?= money($total) ?></strong></div>
        <p class="small text-secondary mt-3 mb-0">The item seller and referral source are recorded with the order. Binary sales volume is counted only after delivery and the return window.</p>
      </div>
    </aside>
  </div>
</div>
