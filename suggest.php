<?php
// Autocomplete JSON: ?type=q|loc&term=...
require 'includes/init.php';
header('Content-Type: application/json');
header('Cache-Control: public, max-age=60');
$term = trim(get('term'));
$out = [];
if (mb_strlen($term) >= 2) {
    $like = '%' . $term . '%';
    $start = $term . '%';
    if (get('type') === 'loc') {
        if (preg_match('/^\d{2,5}$/', $term)) {
            foreach (db_all("SELECT DISTINCT p.zip, c.name AS city, p.state_code FROM member_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' LEFT JOIN cities c ON c.id = p.city_id WHERE p.zip LIKE ? ORDER BY p.zip LIMIT 6", [$start]) as $r)
                $out[] = ['label' => $r['zip'] . ($r['city'] ? ' — ' . $r['city'] . ', ' . $r['state_code'] : ''), 'value' => $r['zip'], 'icon' => 'fa-solid fa-hashtag'];
        } else {
            foreach (db_all("SELECT s.name, s.code FROM states s WHERE s.name LIKE ? OR s.code = ? ORDER BY s.name LIMIT 4", [$start, strtoupper($term)]) as $r)
                $out[] = ['label' => $r['name'], 'value' => $r['name'], 'icon' => 'fa-solid fa-map'];
            foreach (db_all("SELECT c.name, c.state_code, (SELECT COUNT(*) FROM member_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' WHERE p.city_id = c.id) AS n FROM cities c WHERE c.name LIKE ? ORDER BY n DESC, c.name LIMIT 6", [$start]) as $r)
                $out[] = ['label' => $r['name'] . ($r['state_code'] ? ', ' . $r['state_code'] : '') . ($r['n'] ? ' (' . $r['n'] . ')' : ''), 'value' => $r['name'] . ($r['state_code'] ? ', ' . $r['state_code'] : ''), 'icon' => 'fa-solid fa-location-dot'];
        }
    } else {
        foreach (db_all("SELECT name, slug FROM treatments WHERE name LIKE ? ORDER BY sort_order LIMIT 4", [$like]) as $r)
            $out[] = ['label' => $r['name'], 'value' => $r['name'], 'url' => url('search.php?treatment=' . urlencode($r['slug'])), 'icon' => 'fa-solid fa-notes-medical', 'group' => 'Condition'];
        foreach (db_all("SELECT id, name FROM categories WHERE name LIKE ? LIMIT 3", [$like]) as $r)
            $out[] = ['label' => $r['name'], 'value' => $r['name'], 'url' => url('search.php?category=' . $r['id']), 'icon' => 'fa-solid fa-layer-group', 'group' => 'Provider type'];
        foreach (db_all("SELECT p.company, p.slug, c.name AS city, p.state_code FROM member_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member'
                         LEFT JOIN cities c ON c.id = p.city_id WHERE p.company LIKE ? ORDER BY p.company LIKE ? DESC, p.company LIMIT 6", [$like, $start]) as $r)
            $out[] = ['label' => $r['company'], 'sub' => trim(($r['city'] ?? '') . ($r['state_code'] ? ', ' . $r['state_code'] : ''), ', '), 'value' => $r['company'], 'url' => url('profile.php?slug=' . urlencode($r['slug'])), 'icon' => 'fa-regular fa-hospital', 'group' => 'Provider'];
    }
}
echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
