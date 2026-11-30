<?php
// Media library: upload images, copy URL, delete
require '_init.php';
$dir = UPLOAD_DIR . 'media/';
if (!is_dir($dir)) @mkdir($dir, 0755, true);

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        $f = basename(post('file'));
        if ($f !== '' && is_file($dir . $f)) @unlink($dir . $f);
        flash('success', 'File deleted.');
    } else {
        $n = 0;
        $files = $_FILES['files'] ?? null;
        if ($files && is_array($files['name'])) {
            foreach ($files['name'] as $i => $nm) {
                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $_FILES['one'] = ['name' => $nm, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                try { if (upload_image('one', 'media')) $n++; } catch (Exception $ex) { flash('error', $nm . ': ' . $ex->getMessage()); }
            }
        }
        if ($n) flash('success', $n . ' file(s) uploaded.');
    }
    redirect('admin/media.php');
}

$mediaFiles = [];
foreach (glob($dir . '*.{jpg,jpeg,png,webp,gif}', GLOB_BRACE) ?: [] as $f) $mediaFiles[] = ['name' => basename($f), 'path' => 'media/' . basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
usort($mediaFiles, fn($a, $b) => $b['time'] <=> $a['time']);
$pageTitle = 'Media Library';
require '../includes/dash_header.php';
?>
<form method="post" enctype="multipart/form-data" class="card form" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap">
  <?= csrf_field() ?>
  <div style="flex:1;min-width:240px"><label>Upload images (JPG, PNG, WEBP, GIF · max <?= MAX_UPLOAD_MB ?>MB each)</label><input type="file" name="files[]" accept="image/*" multiple required></div>
  <button class="btn" type="submit"><i class="fa-solid fa-upload"></i> Upload</button>
</form>
<div class="media-grid">
  <?php foreach ($mediaFiles as $mf): $u = img_url($mf['path']); ?>
    <div class="media-item card">
      <img src="<?= $u ?>" alt="" loading="lazy">
      <div class="small" style="word-break:break-all"><?= e($mf['name']) ?><br><span class="muted"><?= round($mf['size'] / 1024) ?> KB</span></div>
      <div style="display:flex;gap:6px;margin-top:8px">
        <button class="btn btn-sm btn-light" type="button" onclick="navigator.clipboard.writeText('<?= e($mf['path']) ?>');this.textContent='Copied'">Copy path</button>
        <form method="post" onsubmit="return confirm('Delete this file? Pages using it will show a broken image.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="file" value="<?= e($mf['name']) ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$mediaFiles): ?><p class="muted">No media uploaded yet.</p><?php endif; ?>
</div>
<p class="muted small">Paste a copied path into any image field (blog featured image, homepage images) — or use the full URL inside page/blog HTML: <code><?= e(site_base_url() . UPLOAD_URL) ?>media/filename.jpg</code></p>
<?php require '../includes/dash_footer.php'; ?>
