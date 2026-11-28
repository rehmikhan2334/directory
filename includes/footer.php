</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="logo" href="<?= url('index.php') ?>"><span class="logo-mark"><i class="fa-solid fa-location-dot"></i></span> <?= e(setting('site_name')) ?></a>
      <p><?= e(setting('site_tagline')) ?>. Find trusted professionals, read genuine reviews and connect directly.</p>
      <div class="footer-social">
        <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
        <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
        <a href="#" aria-label="X"><i class="fa-brands fa-x-twitter"></i></a>
      </div>
    </div>
    <div>
      <h4>Explore</h4>
      <a href="<?= url('search.php') ?>">All Listings</a>
      <a href="<?= url('posts.php?type=event') ?>">Events</a>
      <a href="<?= url('posts.php?type=coupon') ?>">Deals & Coupons</a>
      <a href="<?= url('posts.php?type=job') ?>">Jobs</a>
      <a href="<?= url('posts.php?type=blog') ?>">Blog</a>
    </div>
    <div>
      <h4>For Business</h4>
      <a href="<?= url('plans.php') ?>">Pricing</a>
      <a href="<?= url('plans.php') ?>">List Your Business</a>
      <a href="<?= url('login.php') ?>">Member Login</a>
      <a href="<?= url('quote.php') ?>">Get Quotes</a>
    </div>
    <div>
      <h4>Stay Updated</h4>
      <p class="small">New businesses, events and deals in your inbox.</p>
      <form class="newsletter" onsubmit="this.innerHTML='<p class=small>Thanks for subscribing!</p>';return false;">
        <input type="email" placeholder="Your email" required>
        <button class="btn btn-sm" type="submit">Join</button>
      </form>
      <p class="small" style="margin-top:14px"><i class="fa-regular fa-envelope"></i> <?= e(setting('contact_email')) ?></p>
    </div>
  </div>
  <div class="container copyright">
    <span>&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?>. All rights reserved.</span>
    <span><a href="<?= url('plans.php') ?>">Pricing</a><a href="mailto:<?= e(setting('contact_email')) ?>">Contact</a></span>
  </div>
</footer>
</body>
</html>
