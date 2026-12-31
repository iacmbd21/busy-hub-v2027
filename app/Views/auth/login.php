<div class="login-portal">
  <header class="login-portal-header">
    <a class="login-portal-brand" href="<?= e(url('/')) ?>"><span class="login-portal-brand-icon"><i class="bi bi-briefcase-fill"></i></span><span>Business <strong>Hub</strong></span></a>
    <nav class="login-portal-nav" aria-label="Main navigation">
      <a href="<?= e(url('/')) ?>"><i class="bi bi-house-fill"></i><span>Home</span></a>
      <a href="<?= e(url('/vendor/register')) ?>"><i class="bi bi-bag-check-fill"></i><span>Become a Seller</span></a>
      <a href="<?= e(url('/register')) ?>"><i class="bi bi-people-fill"></i><span>Register</span></a>
      <a class="active" href="<?= e(url('/login')) ?>" aria-current="page"><i class="bi bi-box-arrow-in-right"></i><span>Login</span></a>
    </nav>
  </header>

  <section class="login-portal-scene" aria-label="Sign in">
    <div class="login-cityscape" aria-hidden="true">
      <span class="login-glass-tower"></span>
      <span class="login-building" style="--x:20%;--w:4%;--h:24%"></span>
      <span class="login-building" style="--x:25%;--w:3%;--h:35%"></span>
      <span class="login-building" style="--x:30%;--w:5%;--h:28%"></span>
      <span class="login-building" style="--x:36%;--w:3%;--h:44%"></span>
      <span class="login-building" style="--x:42%;--w:5%;--h:31%"></span>
      <span class="login-building" style="--x:49%;--w:4%;--h:47%"></span>
      <span class="login-building" style="--x:55%;--w:6%;--h:34%"></span>
      <span class="login-building" style="--x:63%;--w:4%;--h:51%"></span>
      <span class="login-building" style="--x:69%;--w:5%;--h:37%"></span>
      <span class="login-building" style="--x:76%;--w:4%;--h:56%"></span>
      <span class="login-building" style="--x:82%;--w:5%;--h:43%"></span>
      <span class="login-growth-arrow"><i class="bi bi-graph-up-arrow"></i></span>
    </div>
    <div class="login-wave login-wave-back" aria-hidden="true"></div>
    <div class="login-wave login-wave-front" aria-hidden="true"></div>

    <section class="login-portal-card" aria-labelledby="login-title">
      <div class="login-portal-emblem"><span><i class="bi bi-briefcase-fill"></i></span></div>
      <div class="login-portal-intro">
        <h1 id="login-title">Welcome <span>Back</span></h1>
        <p>Sign in to Business Hub</p>
      </div>
      <div class="login-divider"><span></span></div>

      <form method="post" class="login-portal-form">
        <?= csrf_field() ?>
        <div class="login-input-wrap">
          <label class="visually-hidden" for="login-identifier">Email or Mobile</label>
          <i class="bi bi-envelope-fill" aria-hidden="true"></i>
          <input id="login-identifier" class="form-control" name="identifier" placeholder="Email or Mobile" required autocomplete="username">
        </div>
        <div class="login-input-wrap">
          <label class="visually-hidden" for="login-password">Password</label>
          <i class="bi bi-lock-fill" aria-hidden="true"></i>
          <input id="login-password" class="form-control" type="password" name="password" placeholder="Password" required autocomplete="current-password">
          <button class="login-password-toggle" type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><i class="bi bi-eye-slash-fill" aria-hidden="true"></i></button>
        </div>
        <button class="login-submit" type="submit"><i class="bi bi-box-arrow-in-right"></i> Login</button>
      </form>

      <div class="login-portal-or"><span></span>or<span></span></div>
      <a class="login-create-account" href="<?= e(url('/register')) ?>"><i class="bi bi-person-plus-fill"></i> Create an Account</a>
      <a class="login-vendor-link" href="<?= e(url('/vendor/register')) ?>">Want to sell? Become a Seller</a>
    </section>
  </section>
</div>
