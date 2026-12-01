<?php
// Homepage Builder: the hero and every section are controlled from admin
require '_init.php';

$cfg = homepage_config();
$names = homepage_section_names();

if (is_post()) {
    csrf_check();

    if (post('action') === 'reset') {
        save_setting('homepage', '');
        flash('success', 'Homepage reset to default settings.');
        redirect('admin/homepage.php');
    }

    $h = $_POST['hero'] ?? [];
    $hero = [];
    foreach (homepage_defaults()['hero'] as $k => $def) {
        $hero[$k] = is_int($def) ? (int)!empty($h[$k]) : trim((string)($h[$k] ?? ''));
    }
    $hero['overlay'] = max(0, min(100, (int)($h['overlay'] ?? 70)));
    try {
        $img = upload_image('hero_bg', 'site');
        if ($img) $hero['bg_image'] = $img;
        $img = upload_image('hero_side', 'site');
        if ($img) $hero['side_image'] = $img;
        $img = upload_image('providers_img', 'site');
        if ($img) $_POST['sec']['providers']['image'] = $img;
    } catch (Exception $ex) {
        flash('error', $ex->getMessage());
        redirect('admin/homepage.php');
    }

    $sections = [];
    foreach (homepage_defaults()['sections'] as $k => $def) {
        $in = $_POST['sec'][$k] ?? [];
        $sec = [
            'enabled'  => (int)!empty($in['enabled']),
            'order'    => (int)($in['order'] ?? $def['order']),
            'eyebrow'  => trim((string)($in['eyebrow'] ?? '')),
            'title'    => trim((string)($in['title'] ?? '')),
            'subtitle' => trim((string)($in['subtitle'] ?? '')),
        ];
        if (isset($def['limit'])) $sec['limit'] = max(1, min(24, (int)($in['limit'] ?? $def['limit'])));
        if ($k === 'how') {
            $sec['steps'] = [];
            foreach (($in['steps'] ?? []) as $st) {
                if (trim($st['title'] ?? '') === '') continue;
                $sec['steps'][] = ['icon' => trim($st['icon'] ?? 'fa-solid fa-circle'), 'title' => trim($st['title']), 'text' => trim($st['text'] ?? '')];
            }
        }
        if ($k === 'trust') {
            $sec['items'] = [];
            foreach (($in['items'] ?? []) as $st) {
                if (trim($st['title'] ?? '') === '') continue;
                $sec['items'][] = ['icon' => trim($st['icon'] ?? 'fa-solid fa-check'), 'title' => trim($st['title']), 'text' => trim($st['text'] ?? '')];
            }
        }
        if ($k === 'providers') {
            foreach (['bullets', 'btn_text', 'btn_link', 'image'] as $b) $sec[$b] = trim((string)($in[$b] ?? ''));
        }
        if ($k === 'cta') {
            foreach (['btn1_text', 'btn1_link', 'btn2_text', 'btn2_link'] as $b) $sec[$b] = trim((string)($in[$b] ?? ''));
        }
        $sections[$k] = $sec;
    }

    save_setting('homepage', json_encode(['hero' => $hero, 'sections' => $sections], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flash('success', 'Homepage saved. Your changes are now live.');
    redirect('admin/homepage.php');
}

$hero = $cfg['hero'];
$pageTitle = 'Homepage Builder';
require '../includes/dash_header.php';
?>
<form method="post" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>
  <div class="card welcome">
    <div><h2>Homepage Builder</h2><p>Control the hero and each section's title, visibility and order here.</p></div>
    <div class="actions">
      <a class="btn btn-light" href="<?= url('index.php') ?>" target="_blank"><i class="fa-solid fa-eye"></i> Preview</a>
      <button class="btn btn-light" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Homepage</button>
    </div>
  </div>

  <details class="acc" open>
    <summary><i class="fa-solid fa-panorama" style="color:var(--primary)"></i> Hero Section
      <label class="switch" style="margin-left:auto" onclick="event.stopPropagation()"><input type="checkbox" name="hero[enabled]" value="1" <?= $hero['enabled'] ? 'checked' : '' ?>><span></span></label>
    </summary>
    <div class="acc-body">
      <div class="grid grid-2">
        <div>
          <label>Hero layout</label>
          <select name="hero[layout]">
            <option value="clinic" <?= $hero['layout'] === 'clinic' ? 'selected' : '' ?>>Clinic: photo hero with search bar (recommended)</option>
            <option value="studio" <?= $hero['layout'] === 'studio' ? 'selected' : '' ?>>Studio: animated map + live provider card</option>
            <option value="split" <?= $hero['layout'] === 'split' ? 'selected' : '' ?>>Split: text left, photo right</option>
            <option value="background" <?= $hero['layout'] === 'background' ? 'selected' : '' ?>>Full background image</option>
          </select>
          <label>Badge text <span class="muted small">({count} = total businesses)</span></label>
          <input type="text" name="hero[badge]" value="<?= e($hero['badge']) ?>">
          <label>Main heading</label>
          <input type="text" name="hero[title]" value="<?= e($hero['title']) ?>">
          <label>Highlighted words <span class="muted small">(part of the heading shown in the accent colour)</span></label>
          <input type="text" name="hero[highlight]" value="<?= e($hero['highlight']) ?>">
          <label>Sub heading</label>
          <textarea name="hero[subtitle]" rows="3"><?= e($hero['subtitle']) ?></textarea>
          <div class="form-row">
            <div><label>Button 1 text</label><input type="text" name="hero[btn1_text]" value="<?= e($hero['btn1_text']) ?>" placeholder="(optional)"></div>
            <div><label>Button 1 link</label><input type="text" name="hero[btn1_link]" value="<?= e($hero['btn1_link']) ?>" placeholder="plans.php"></div>
          </div>
          <div class="form-row">
            <div><label>Button 2 text</label><input type="text" name="hero[btn2_text]" value="<?= e($hero['btn2_text']) ?>" placeholder="(optional)"></div>
            <div><label>Button 2 link</label><input type="text" name="hero[btn2_link]" value="<?= e($hero['btn2_link']) ?>"></div>
          </div>
        </div>
        <div>
          <label>Hero photo <span class="muted small">(clinic and split layouts)</span></label>
          <?php if ($hero['side_image']): ?><img class="thumb-wide" src="<?= img_url($hero['side_image']) ?>" alt=""><?php endif; ?>
          <input type="file" name="hero_side" accept="image/*">
          <input type="text" name="hero[side_image]" value="<?= e($hero['side_image']) ?>" placeholder="or image URL" style="margin-top:6px">
          <label>Background image</label>
          <?php if ($hero['bg_image']): ?><img class="thumb-wide" src="<?= img_url($hero['bg_image']) ?>" alt=""><?php endif; ?>
          <input type="file" name="hero_bg" accept="image/*">
          <label>Ya image URL</label>
          <input type="text" name="hero[bg_image]" value="<?= e($hero['bg_image']) ?>">
          <label>Dark overlay: <b id="ovv"><?= (int)$hero['overlay'] ?>%</b></label>
          <input type="range" name="hero[overlay]" min="0" max="100" value="<?= (int)$hero['overlay'] ?>" oninput="document.getElementById('ovv').textContent=this.value+'%'" style="width:100%">
          <div class="checks" style="margin-top:16px">
            <label class="check"><input type="checkbox" name="hero[show_search]" value="1" <?= $hero['show_search'] ? 'checked' : '' ?>> Show search box</label>
            <label class="check"><input type="checkbox" name="hero[show_popular]" value="1" <?= $hero['show_popular'] ? 'checked' : '' ?>> Show popular searches</label>
            <label class="check"><input type="checkbox" name="hero[show_stats]" value="1" <?= $hero['show_stats'] ? 'checked' : '' ?>> Show stats (providers, reviews...)</label>
          </div>
        </div>
      </div>
    </div>
  </details>

  <h3 style="margin:28px 0 12px">Homepage Sections <span class="muted small" style="font-weight:400">· lower order number = higher on the page</span></h3>
  <?php foreach ($cfg['sections'] as $k => $sec): ?>
    <details class="acc">
      <summary>
        <span class="muted small" style="width:28px">#<?= (int)$sec['order'] ?></span>
        <?= e($names[$k] ?? $k) ?>
        <?php if (!$sec['enabled']): ?><span class="status s-hidden">hidden</span><?php endif; ?>
        <label class="switch" style="margin-left:auto" onclick="event.stopPropagation()"><input type="checkbox" name="sec[<?= $k ?>][enabled]" value="1" <?= $sec['enabled'] ? 'checked' : '' ?>><span></span></label>
      </summary>
      <div class="acc-body">
        <div class="form-row">
          <div><label>Order</label><input type="number" name="sec[<?= $k ?>][order]" value="<?= (int)$sec['order'] ?>"></div>
          <?php if (isset($sec['limit'])): ?><div><label>Number of items</label><input type="number" min="1" max="24" name="sec[<?= $k ?>][limit]" value="<?= (int)$sec['limit'] ?>"></div><?php endif; ?>
          <div><label>Small label (eyebrow)</label><input type="text" name="sec[<?= $k ?>][eyebrow]" value="<?= e($sec['eyebrow']) ?>"></div>
        </div>
        <?php if ($k === 'ad'): ?>
          <p class="muted small" style="margin-top:12px">This section shows the active ad from "Banner Ads" with position <b>home_middle</b>.</p>
        <?php endif; ?>
        <label>Title</label><input type="text" name="sec[<?= $k ?>][title]" value="<?= e($sec['title']) ?>">
        <label>Subtitle</label><input type="text" name="sec[<?= $k ?>][subtitle]" value="<?= e($sec['subtitle']) ?>">
        <?php if ($k === 'how'): ?>
          <label>Steps</label>
          <?php $steps = $sec['steps']; while (count($steps) < 4) $steps[] = ['icon' => '', 'title' => '', 'text' => '']; ?>
          <?php foreach ($steps as $i => $st): ?>
            <div class="form-row" style="margin-bottom:8px">
              <input type="text" name="sec[how][steps][<?= $i ?>][icon]" value="<?= e($st['icon']) ?>" placeholder="Icon (fa-solid fa-star)">
              <input type="text" name="sec[how][steps][<?= $i ?>][title]" value="<?= e($st['title']) ?>" placeholder="Step title">
              <input type="text" name="sec[how][steps][<?= $i ?>][text]" value="<?= e($st['text']) ?>" placeholder="Short description">
            </div>
          <?php endforeach; ?>
          <p class="help">Steps with an empty title are hidden. Icons: fontawesome.com/icons</p>
        <?php endif; ?>
        <?php if ($k === 'trust'): ?>
          <label>Points <span class="muted small">({count} = total businesses)</span></label>
          <?php $items = $sec['items']; while (count($items) < 5) $items[] = ['icon' => '', 'title' => '', 'text' => '']; ?>
          <?php foreach ($items as $i => $st): ?>
            <div class="form-row" style="margin-bottom:8px">
              <input type="text" name="sec[trust][items][<?= $i ?>][icon]" value="<?= e($st['icon']) ?>" placeholder="Icon (fa-solid fa-shield)">
              <input type="text" name="sec[trust][items][<?= $i ?>][title]" value="<?= e($st['title']) ?>" placeholder="Title">
              <input type="text" name="sec[trust][items][<?= $i ?>][text]" value="<?= e($st['text']) ?>" placeholder="Short text">
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($k === 'providers'): ?>
          <label>Bullet points <span class="muted small">(har line = ek point)</span></label>
          <textarea name="sec[providers][bullets]" rows="4"><?= e($sec['bullets']) ?></textarea>
          <div class="form-row">
            <div><label>Button text</label><input type="text" name="sec[providers][btn_text]" value="<?= e($sec['btn_text']) ?>"></div>
            <div><label>Button link</label><input type="text" name="sec[providers][btn_link]" value="<?= e($sec['btn_link']) ?>"></div>
          </div>
          <label>Image</label>
          <?php if ($sec['image']): ?><img class="thumb-wide" src="<?= img_url($sec['image']) ?>" alt=""><?php endif; ?>
          <input type="file" name="providers_img" accept="image/*">
          <input type="text" name="sec[providers][image]" value="<?= e($sec['image']) ?>" placeholder="or image URL" style="margin-top:6px">
        <?php endif; ?>
        <?php if ($k === 'cta'): ?>
          <div class="form-row">
            <div><label>Button 1 text</label><input type="text" name="sec[cta][btn1_text]" value="<?= e($sec['btn1_text']) ?>"></div>
            <div><label>Button 1 link</label><input type="text" name="sec[cta][btn1_link]" value="<?= e($sec['btn1_link']) ?>"></div>
            <div><label>Button 2 text</label><input type="text" name="sec[cta][btn2_text]" value="<?= e($sec['btn2_text']) ?>"></div>
            <div><label>Button 2 link</label><input type="text" name="sec[cta][btn2_link]" value="<?= e($sec['btn2_link']) ?>"></div>
          </div>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>

  <div class="actions" style="margin-top:20px">
    <button class="btn btn-lg" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Homepage</button>
  </div>
</form>
<form method="post" onsubmit="return confirm('Reset all homepage settings to default?')" style="margin-top:14px">
  <?= csrf_field() ?><input type="hidden" name="action" value="reset">
  <button class="btn btn-sm btn-light" type="submit"><i class="fa-solid fa-rotate-left"></i> Reset to default</button>
</form>
<?php require '../includes/dash_footer.php'; ?>
