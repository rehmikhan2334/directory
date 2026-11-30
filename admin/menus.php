<?php
require '_init.php';

$menuNames = ['header' => 'Header Menu', 'footer_explore' => 'Footer: Explore column', 'footer_business' => 'Footer: For Business column'];

if (is_post()) {
    csrf_check();
    if (post('action') === 'reset') {
        save_setting('menus', '');
        flash('success', 'Menus default par reset ho gaye.');
        redirect('admin/menus.php');
    }
    $out = [];
    foreach ($menuNames as $key => $n) {
        $out[$key] = [];
        foreach (($_POST['menu'][$key] ?? []) as $row) {
            $label = trim($row['label'] ?? '');
            $link = trim($row['url'] ?? '');
            if ($label !== '' && $link !== '') $out[$key][] = ['label' => $label, 'url' => $link];
        }
    }
    save_setting('menus', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flash('success', 'Menus save ho gaye.');
    redirect('admin/menus.php');
}

$pagesList = db_all("SELECT title, slug FROM pages WHERE status='published' ORDER BY title");
$pageTitle = 'Menus';
require '../includes/dash_header.php';
?>
<form method="post" class="form">
  <?= csrf_field() ?>
  <div class="grid grid-2-1">
    <div>
      <?php foreach ($menuNames as $key => $name): $items = menu($key); $items[] = ['label' => '', 'url' => '']; $items[] = ['label' => '', 'url' => '']; ?>
        <div class="card">
          <h2 class="card-title"><i class="fa-solid fa-bars-staggered"></i> <?= e($name) ?></h2>
          <div class="menu-row muted small"><span>Label</span><span>Link</span><span></span></div>
          <?php foreach ($items as $i => $it): ?>
            <div class="menu-row">
              <input type="text" name="menu[<?= $key ?>][<?= $i ?>][label]" value="<?= e($it['label']) ?>" placeholder="New link label">
              <input type="text" name="menu[<?= $key ?>][<?= $i ?>][url]" value="<?= e($it['url']) ?>" placeholder="search.php ya https://...">
              <button type="button" class="btn btn-sm btn-light" onclick="this.parentNode.querySelectorAll('input').forEach(i=>i.value='')" title="Remove"><i class="fa-solid fa-xmark"></i></button>
            </div>
          <?php endforeach; ?>
          <p class="help">Link hatane ke liye label khali kar dein. Naye link ke liye khali rows bharein (save ke baad aur khali rows aa jayengi).</p>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-lg" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Menus</button>
    </div>
    <div class="card">
      <h3 class="card-title"><i class="fa-solid fa-link"></i> Useful links</h3>
      <div class="row-item"><code>index.php</code><span class="muted small">Home</span></div>
      <div class="row-item"><code>search.php</code><span class="muted small">All listings</span></div>
      <div class="row-item"><code>plans.php</code><span class="muted small">Pricing</span></div>
      <div class="row-item"><code>quote.php</code><span class="muted small">Get quotes</span></div>
      <div class="row-item"><code>contact.php</code><span class="muted small">Contact</span></div>
      <?php foreach (post_types() as $t => $l): ?><div class="row-item"><code>posts.php?type=<?= $t ?></code><span class="muted small"><?= e($l) ?></span></div><?php endforeach; ?>
      <?php foreach ($pagesList as $p): ?><div class="row-item"><code>page.php?slug=<?= e($p['slug']) ?></code><span class="muted small"><?= e($p['title']) ?></span></div><?php endforeach; ?>
      <p class="help" style="margin-top:12px">"Company" footer column khud Pages se banta hai (jin pages par "Footer mein dikhayein" on hai).</p>
    </div>
  </div>
</form>
<form method="post" onsubmit="return confirm('Saare menus default par reset karein?')" style="margin-top:14px">
  <?= csrf_field() ?><input type="hidden" name="action" value="reset"><button class="btn btn-sm btn-light"><i class="fa-solid fa-rotate-left"></i> Reset to default</button>
</form>
<?php require '../includes/dash_footer.php'; ?>
