</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <h4><?= e(setting('site_name')) ?></h4>
      <p><?= e(setting('site_tagline')) ?></p>
    </div>
    <div>
      <h4>Explore</h4>
      <a href="<?= url('search.php') ?>">Browse Listings</a>
      <a href="<?= url('posts.php?type=event') ?>">Events</a>
      <a href="<?= url('posts.php?type=coupon') ?>">Coupons</a>
    </div>
    <div>
      <h4>Members</h4>
      <a href="<?= url('plans.php') ?>">Pricing & Join</a>
      <a href="<?= url('login.php') ?>">Member Login</a>
    </div>
    <div>
      <h4>Contact</h4>
      <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
    </div>
  </div>
  <div class="container copyright">&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?>. All rights reserved.</div>
</footer>
</body>
</html>
