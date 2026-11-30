<?php
// Saved searches
require '_init.php';
if (is_post()) {
    csrf_check();
    if (post('action') === 'save') {
        parse_str(post('query'), $qs);
        $allowed = array_intersect_key($qs, array_flip(['q', 'loc', 'category', 'city', 'state', 'treatment', 'telehealth', 'insurance', 'accepting', 'rating', 'verified', 'radius', 'sort']));
        $query = http_build_query($allowed);
        if ($query === '') { flash('error', 'Add at least one filter before saving a search.'); redirect('search.php'); }
        if (db_val("SELECT COUNT(*) FROM saved_searches WHERE user_id = ?", [(int)$me['id']]) >= 30) { flash('error', 'You can save up to 30 searches.'); redirect('user/searches.php'); }
        if (!db_val("SELECT COUNT(*) FROM saved_searches WHERE user_id = ? AND query = ?", [(int)$me['id'], $query]))
            db_exec("INSERT INTO saved_searches (user_id, label, query) VALUES (?, ?, ?)", [(int)$me['id'], mb_substr(post('label') ?: 'My search', 0, 200), $query]);
        flash('success', 'Search saved. Find it any time under Saved searches.');
        redirect('search.php?' . $query);
    }
    if (post('action') === 'delete') db_exec("DELETE FROM saved_searches WHERE id = ? AND user_id = ?", [(int)post('id'), (int)$me['id']]);
    if (post('action') === 'rename') db_exec("UPDATE saved_searches SET label = ? WHERE id = ? AND user_id = ?", [mb_substr(post('label'), 0, 200), (int)post('id'), (int)$me['id']]);
    redirect('user/searches.php');
}
require_once __DIR__ . '/../includes/search_query.php';
$rows = db_all("SELECT * FROM saved_searches WHERE user_id = ? ORDER BY id DESC", [(int)$me['id']]);
$pageTitle = 'Saved Searches';
$pageIcon = 'fa-regular fa-bookmark';
require '../includes/user_header.php';
?>
<div class="panel">
  <div class="panel-head"><h2>Your saved searches</h2><a class="btn btn-sm" href="<?= url('search.php') ?>">New search</a></div>
  <div class="panel-body">
    <?php if (!$rows): ?><p class="muted">Run a search with some filters and press <b>Save this search</b> to keep it here.</p><?php endif; ?>
    <?php foreach ($rows as $r): parse_str($r['query'], $qs); ?>
      <div class="saved-row">
        <div><b><?= e($r['label']) ?></b><div class="filter-chips" style="margin-top:6px"><?php foreach ($qs as $k => $v): ?><span class="chip"><?= e(ucfirst($k)) ?>: <?= e($v) ?></span><?php endforeach; ?></div><small class="muted">Saved <?= time_ago($r['created_at']) ?></small></div>
        <div class="saved-actions">
          <a class="btn btn-sm" href="<?= url('search.php?' . $r['query']) ?>">Run search</a>
          <form method="post" onsubmit="return confirm('Delete this saved search?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-light" name="action" value="delete"><i class="fa-regular fa-trash-can"></i></button></form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<div class="panel"><div class="panel-head"><h2>Recent searches on this device</h2></div><div class="panel-body"><div id="recentSearches" class="filter-chips"><span class="muted">None yet.</span></div></div></div>
<script>
(function(){ try { var r = JSON.parse(localStorage.getItem('cc_recent_searches') || '[]'); if (!r.length) return; var box = document.getElementById('recentSearches'); box.innerHTML = '';
  r.forEach(function(x){ var a = document.createElement('a'); a.className = 'chip'; a.href = '<?= url('search.php') ?>' + x.q; a.textContent = x.t; box.appendChild(a); }); } catch (e) {} })();
</script>
<?php require '../includes/account_footer.php'; ?>
