<main class="customer-register-portal">
  <section class="customer-register-brand-panel" aria-label="Business Hub customer registration">
    <a class="customer-register-brand" href="<?= e(url('/')) ?>">
      <span class="customer-register-brand-mark" aria-hidden="true">
        <i class="bi bi-person-arms-up"></i>
        <i class="bi bi-leaf-fill"></i>
      </span>
      <span><strong>Business <em>Hub</em></strong><small>Grow Together, Prosper Together</small></span>
    </a>

    <div class="customer-register-intro">
      <h1>Create Your<br><span>Customer Account</span></h1>
      <p>Join Business Hub and your binary<br>commission network.</p>
      <div class="customer-register-accent"></div>
    </div>

    <div class="customer-register-network" aria-hidden="true">
      <div class="network-map"></div>
      <span class="network-line line-left-top"></span>
      <span class="network-line line-right-top"></span>
      <span class="network-line line-left-mid"></span>
      <span class="network-line line-right-mid"></span>
      <span class="network-node network-node-root"><i class="bi bi-person-fill"></i></span>
      <span class="network-node network-node-left"><i class="bi bi-person-fill"></i></span>
      <span class="network-node network-node-right"><i class="bi bi-person-fill"></i></span>
      <span class="network-node network-node-a"><i class="bi bi-person-fill"></i></span>
      <span class="network-node network-node-b"><i class="bi bi-person-fill"></i></span>
      <span class="network-node network-node-c"><i class="bi bi-person-fill"></i></span>
      <span class="network-node network-node-d"><i class="bi bi-person-fill"></i></span>
    </div>

    <div class="customer-register-benefits" aria-label="Account benefits">
      <div><span><i class="bi bi-bar-chart-line-fill"></i></span><strong>Grow Your<br>Business</strong></div>
      <div><span><i class="bi bi-people-fill"></i></span><strong>Earn Binary<br>Commission</strong></div>
      <div><span><i class="bi bi-shield-check"></i></span><strong>Secure &amp;<br>Reliable</strong></div>
      <div><span><i class="bi bi-handshake-fill"></i></span><strong>Build a<br>Stronger Network</strong></div>
    </div>
  </section>

  <section class="customer-register-form-side" aria-label="Registration form" data-registration-form-side hidden>
    <form method="post" class="customer-register-card">
      <?= csrf_field() ?>
      <input type="hidden" name="accepted_sales_partner_terms" value="0">
      <div class="customer-register-form-heading"><i class="bi bi-person-plus-fill"></i><h2>Registration Form</h2></div>

      <div class="customer-register-fields">
        <div class="customer-register-field">
          <label for="customer-full-name"><i class="bi bi-person-fill"></i><strong>Full name</strong></label>
          <input id="customer-full-name" class="form-control" name="full_name" placeholder="Enter your full name" required autocomplete="name">
        </div>
        <div class="customer-register-field">
          <label for="customer-email"><i class="bi bi-envelope-fill"></i><strong>Email</strong></label>
          <input id="customer-email" class="form-control" type="email" name="email" placeholder="Enter your email address" autocomplete="email">
        </div>
        <div class="customer-register-field">
          <label for="customer-mobile"><i class="bi bi-telephone-fill"></i><strong>Mobile</strong></label>
          <input id="customer-mobile" class="form-control" name="mobile" placeholder="Enter your mobile number" autocomplete="tel">
        </div>
        <div class="customer-register-field">
          <label for="customer-password"><i class="bi bi-lock-fill"></i><strong>Password (minimum 8 characters)</strong></label>
          <input id="customer-password" class="form-control" type="password" name="password" minlength="8" placeholder="Create a strong password" required autocomplete="new-password">
          <button type="button" class="customer-register-password-toggle" data-password-toggle aria-label="Show password" aria-pressed="false"><i class="bi bi-eye-slash-fill"></i></button>
        </div>
        <div class="customer-register-field">
          <label for="customer-referral"><i class="bi bi-gift-fill"></i><strong>Referral code (optional)</strong></label>
          <input id="customer-referral" class="form-control" name="referral_code" value="<?= e($referralCode ?? '') ?>" placeholder="Enter sponsor referral code">
        </div>
        <div class="customer-register-field">
          <label for="customer-placement"><i class="bi bi-diagram-3-fill"></i><strong>Preferred placement</strong></label>
          <select id="customer-placement" class="form-select" name="placement_position">
            <option value="">Auto (first open slot)</option>
            <option value="left">Left</option>
            <option value="right">Right</option>
          </select>
        </div>
      </div>

      <button class="customer-register-submit" type="submit"><i class="bi bi-person-plus-fill"></i><span>Create Account</span><i class="bi bi-chevron-right"></i></button>
      <p class="customer-register-login">Already have an account? <a href="<?= e(url('/login')) ?>">Login here</a></p>
    </form>
  </section>
  <dialog class="sales-partner-terms-dialog" id="sales-partner-terms-dialog" aria-labelledby="sales-partner-terms-title">
      <div class="sales-partner-terms-card">
        <div class="sales-partner-terms-header">
          <span><i class="bi bi-shield-check"></i></span>
          <div>
            <small>সেবা গ্রহণের আগে</small>
            <h2 id="sales-partner-terms-title">আমাদের Sales Partner কার্যক্রমের নিয়মাবলি</h2>
          </div>
        </div>
        <ol class="sales-partner-terms-list">
          <li>কোনো Joining Fee নেই।</li>
          <li>কোনো বাধ্যতামূলক Product Stock Purchase নেই।</li>
          <li>শুধু Member যোগ করলেই কোনো কমিশন দেওয়া হবে না।</li>
          <li>Partner নিজের পরিচিত ক্রেতাদের Referral Link বা QR Code দিতে পারবেন।</li>
          <li>Vendor সরাসরি পণ্য সরবরাহ করবেন। Partner-কে Stock রাখতে হবে না।</li>
          <li>কমিশন কেবল যাচাইকৃত ও সফল পণ্য বিক্রির ভিত্তিতে হিসাব করা হবে।</li>
          <li>Vendor-এর অনুমোদিত Profit/Commission Pool থেকে প্রযোজ্য Sales Incentive দেওয়া হবে।</li>
          <li>ভুয়া অর্ডার, Self-purchase manipulation বা প্রতারণামূলক বিক্রি গ্রহণযোগ্য নয়।</li>
          <li>ক্রেতার পণ্য, মূল্য, ডেলিভারি, রিটার্ন ও রিফান্ড সংক্রান্ত অধিকার সংরক্ষিত থাকবে।</li>
          <li>কোনো নির্দিষ্ট আয় বা লাভের নিশ্চয়তা দেওয়া হয় না।</li>
        </ol>
        <label class="sales-partner-terms-consent">
          <input type="checkbox" data-sales-partner-consent>
          <span>আমি নিয়মাবলি পড়েছি এবং এতে সম্মতি দিচ্ছি।</span>
        </label>
        <div class="sales-partner-terms-actions">
          <a class="sales-partner-terms-cancel" href="<?= e(url('/')) ?>">সম্মত নই</a>
          <button type="button" class="sales-partner-terms-confirm" data-sales-partner-confirm disabled><i class="bi bi-check-circle-fill"></i> হ্যাঁ, সম্মত এবং ফর্ম খুলুন</button>
        </div>
      </div>
  </dialog>
</main>
