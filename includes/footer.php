</main>
<?php $footerPages = db_all("SELECT title, slug FROM pages WHERE status = 'published' AND show_in_footer = 1 ORDER BY sort_order, title"); ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <?= site_logo_html() ?>
      <p><?= e(setting('footer_text', setting('site_tagline'))) ?></p>
      <div class="footer-social">
        <?php foreach (['facebook_url' => 'fa-facebook-f', 'instagram_url' => 'fa-instagram', 'linkedin_url' => 'fa-linkedin-in', 'twitter_url' => 'fa-x-twitter', 'youtube_url' => 'fa-youtube'] as $k => $icon): ?>
          <?php if (setting($k)): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener" aria-label="<?= e($k) ?>"><i class="fa-brands <?= $icon ?>"></i></a><?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <h4>Explore</h4>
      <?php foreach (menu('footer_explore') as $mi): ?><a href="<?= e(link_url($mi['url'])) ?>"><?= e($mi['label']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <h4>For Providers</h4>
      <?php foreach (menu('footer_business') as $mi): ?><a href="<?= e(link_url($mi['url'])) ?>"><?= e($mi['label']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <h4>Company</h4>
      <?php foreach ($footerPages as $fp): ?><a href="<?= url('page.php?slug=' . urlencode($fp['slug'])) ?>"><?= e($fp['title']) ?></a><?php endforeach; ?>
      <a href="<?= url('contact.php') ?>">Contact</a>
      <p class="small" style="margin-top:14px"><i class="fa-regular fa-envelope"></i> <?= e(setting('contact_email')) ?></p>
    </div>
  </div>
  <?php if (setting('medical_disclaimer')): ?><div class="container footer-disclaimer"><i class="fa-solid fa-circle-info"></i> <?= e(setting('medical_disclaimer')) ?> <a href="<?= url('page.php?slug=medical-disclaimer') ?>">Read the full medical disclaimer</a>.</div><?php endif; ?>
  <div class="container copyright">
    <span>&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?>. All rights reserved.</span>
    <span><a href="<?= url('page.php?slug=privacy-policy') ?>">Privacy</a><a href="<?= url('page.php?slug=terms-of-service') ?>">Terms</a><a href="<?= url('page.php?slug=medical-disclaimer') ?>">Medical Disclaimer</a><a href="<?= url('sitemap.php') ?>">Sitemap</a></span>
  </div>
</footer>
<script src="<?= url('assets/js/site.js') ?>?v=1" defer></script>
<script src="<?= url('assets/js/suggest.js') ?>?v=2" defer></script>
</body>
</html>
