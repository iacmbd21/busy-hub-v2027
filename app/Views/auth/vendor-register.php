<div class="vendor-register-portal">
  <main class="vendor-register-scene">
    <div class="vendor-register-shape vendor-register-shape-blue" aria-hidden="true"></div>
    <div class="vendor-register-shape vendor-register-shape-green" aria-hidden="true"></div>

    <section class="vendor-register-card" aria-labelledby="vendor-register-title">
      <div class="vendor-register-hero">
        <div class="vendor-register-illustration" aria-hidden="true">
          <span class="vendor-register-bag"><i class="bi bi-bag-check-fill"></i></span>
          <span class="vendor-register-swoosh"></span>
        </div>
        <div class="vendor-register-intro">
          <span class="vendor-register-accent" aria-hidden="true"></span>
          <h1 id="vendor-register-title">Become a <strong>Business Hub Seller</strong></h1>
          <p>Submit your vendor application.<br>Admin approval is required.</p>
        </div>
        <div class="vendor-register-store-art" aria-hidden="true">
          <div class="vendor-register-store-roof"></div>
          <div class="vendor-register-store-window"></div>
          <div class="vendor-register-store-door"></div>
          <span class="vendor-register-plant left"></span>
          <span class="vendor-register-plant right"></span>
        </div>
      </div>

      <form method="post" class="vendor-register-form">
        <?= csrf_field() ?>
        <div class="vendor-register-field">
          <label class="visually-hidden" for="vendor-full-name">Contact person name</label>
          <span><i class="bi bi-person-fill"></i></span>
          <input id="vendor-full-name" class="form-control" name="full_name" placeholder="Enter contact person name" required autocomplete="name">
        </div>
        <div class="vendor-register-field">
          <label class="visually-hidden" for="vendor-business-name">Business or store name</label>
          <span><i class="bi bi-shop"></i></span>
          <input id="vendor-business-name" class="form-control" name="business_name" placeholder="Enter business or store name" required autocomplete="organization">
        </div>
        <div class="vendor-register-field">
          <label class="visually-hidden" for="vendor-email">Email address</label>
          <span><i class="bi bi-envelope-fill"></i></span>
          <input id="vendor-email" class="form-control" type="email" name="email" placeholder="Enter your email address" autocomplete="email">
        </div>
        <div class="vendor-register-field">
          <label class="visually-hidden" for="vendor-mobile">Mobile number</label>
          <span><i class="bi bi-telephone-fill"></i></span>
          <input id="vendor-mobile" class="form-control" name="mobile" placeholder="Enter mobile number" autocomplete="tel">
        </div>
        <div class="vendor-register-field">
          <label class="visually-hidden" for="vendor-password">Password</label>
          <span><i class="bi bi-lock-fill"></i></span>
          <input id="vendor-password" class="form-control" type="password" name="password" minlength="8" placeholder="Enter your password" required autocomplete="new-password">
          <button type="button" class="vendor-register-password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false"><i class="bi bi-eye-slash-fill"></i></button>
        </div>
        <button class="vendor-register-submit" type="submit"><i class="bi bi-send-fill"></i> Submit Vendor Application</button>
      </form>

      <div class="vendor-register-benefits" aria-label="Seller benefits">
        <div><span><i class="bi bi-bar-chart-line-fill"></i></span><strong>Grow Your<br>Business</strong></div>
        <div><span><i class="bi bi-shield-check"></i></span><strong>Trusted<br>Platform</strong></div>
        <div><span><i class="bi bi-people-fill"></i></span><strong>Reach More<br>Customers</strong></div>
        <div><span><i class="bi bi-headset"></i></span><strong>Dedicated<br>Support</strong></div>
      </div>
    </section>
  </main>
</div>
