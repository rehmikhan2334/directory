<?php
// SEO sitemap: /sitemap.php (Google Search Console mein submit karein)
require 'includes/init.php';

$base = site_base_url();
$urls = [url('index.php'), url('search.php'), url('locations.php'), url('categories.php'), url('blog.php'), url('join.php'), url('plans.php'), url('contact.php')];
foreach (db_all("SELECT s.code, s.slug FROM states s WHERE EXISTS (SELECT 1 FROM member_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' WHERE p.state_code = s.code)") as $r)
    $urls[] = pretty_urls_on() ? url('providers/' . $r['slug']) : url('search.php?state=' . $r['code']);
foreach (db_all("SELECT slug FROM treatments") as $r) $urls[] = url('search.php?treatment=' . $r['slug']);
foreach (db_all("SELECT id FROM categories") as $r) $urls[] = url('search.php?category=' . $r['id']);
foreach (db_all("SELECT id FROM cities") as $r) $urls[] = url('search.php?city=' . $r['id']);
foreach (db_all("SELECT p.slug FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE u.status = 'active' AND u.role = 'member'") as $r) $urls[] = url('profile.php?slug=' . urlencode($r['slug']));
foreach (db_all("SELECT p.slug FROM posts p JOIN users u ON u.id = p.user_id WHERE p.status = 'published' AND u.status = 'active' AND p.slug <> ''") as $r) $urls[] = url('post.php?slug=' . urlencode($r['slug']));
foreach (db_all("SELECT slug FROM pages WHERE status = 'published'") as $r) $urls[] = url('page.php?slug=' . urlencode($r['slug']));

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) echo '  <url><loc>' . htmlspecialchars($base . $u, ENT_XML1) . "</loc></url>\n";
echo '</urlset>';
