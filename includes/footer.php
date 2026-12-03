</main>
<?php $footerPages = db_all("SELECT title, slug FROM pages WHERE status = 'published' AND show_in_footer = 1 ORDER BY sort_order, title"); ?>
<footer class="site-footer ka-footer">
  <svg class="kf-leaf" viewBox="0 0 200 260" aria-hidden="true"><path d="M150 260C60 210 40 110 150 0c90 100 80 190 0 260z" fill="currentColor"/><path d="M150 260C110 190 30 170 0 100c90 0 150 60 150 160z" fill="currentColor" opacity=".55"/></svg>
  <div class="container kf-grid">
    <div class="kf-brand">
      <?= site_logo_html() ?>
      <p><?= e(setting('footer_text', setting('site_tagline'))) ?></p>
      <div class="footer-social">
        <?php $soc = 0; foreach (['facebook_url' => 'fa-facebook-f', 'twitter_url' => 'fa-x-twitter', 'linkedin_url' => 'fa-linkedin-in', 'instagram_url' => 'fa-instagram', 'youtube_url' => 'fa-youtube'] as $k => $icon): ?>
          <?php if (setting($k)): $soc++; ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst(str_replace('_url', '', $k))) ?>"><i class="fa-brands <?= $icon ?>"></i></a><?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <div><h4>Quick Links</h4><?php foreach (menu('footer_explore') as $mi): ?><a href="<?= e(link_url($mi['url'])) ?>"><?= e($mi['label']) ?></a><?php endforeach; ?></div>
    <div><h4>For Patients</h4><?php foreach (menu('footer_patients') as $mi): ?><a href="<?= e(link_url($mi['url'])) ?>"><?= e($mi['label']) ?></a><?php endforeach; ?></div>
    <div><h4>For Providers</h4><?php foreach (menu('footer_business') as $mi): ?><a href="<?= e(link_url($mi['url'])) ?>"><?= e($mi['label']) ?></a><?php endforeach; ?></div>
  </div>
  <?php if (setting('medical_disclaimer')): ?><div class="container kf-disclaimer"><?= e(setting('medical_disclaimer')) ?> <a href="<?= url('page.php?slug=medical-disclaimer') ?>">Medical disclaimer</a></div><?php endif; ?>
  <div class="kf-bottom"><div class="container">
    <span>&copy; <?= date('Y') ?> <?= e(setting('site_name')) ?>. All Rights Reserved</span><span class="sep">|</span>
    <a href="<?= url('page.php?slug=terms-of-service') ?>">Terms of Use</a><span class="sep">|</span><a href="<?= url('page.php?slug=privacy-policy') ?>">Privacy Policy</a>
  </div></div>
  <button class="to-top" type="button" aria-label="Back to top" onclick="window.scrollTo({top:0,behavior:'smooth'})"><i class="fa-solid fa-chevron-up"></i></button>
</footer>
<script src="<?= asset('assets/js/site.js') ?>" defer></script>
<script src="<?= asset('assets/js/suggest.js') ?>" defer></script>
<script src="<?= asset('assets/js/nav.js') ?>" defer></script>
</body>
</html>
