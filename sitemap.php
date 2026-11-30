<?php
// SEO sitemap: /sitemap.php (Google Search Console mein submit karein)
require 'includes/init.php';

$base = (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'];
$urls = [url('index.php'), url('search.php'), url('plans.php'), url('contact.php'), url('quote.php')];
foreach (array_keys(post_types()) as $t) $urls[] = url('posts.php?type=' . $t);
foreach (db_all("SELECT id FROM categories") as $r) $urls[] = url('search.php?category=' . $r['id']);
foreach (db_all("SELECT id FROM cities") as $r) $urls[] = url('search.php?city=' . $r['id']);
foreach (db_all("SELECT p.slug FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE u.status = 'active' AND u.role = 'member'") as $r) $urls[] = url('profile.php?slug=' . urlencode($r['slug']));
foreach (db_all("SELECT p.id FROM posts p JOIN users u ON u.id = p.user_id WHERE p.status = 'published' AND u.status = 'active'") as $r) $urls[] = url('post.php?id=' . $r['id']);
foreach (db_all("SELECT slug FROM pages WHERE status = 'published'") as $r) $urls[] = url('page.php?slug=' . urlencode($r['slug']));

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) echo '  <url><loc>' . htmlspecialchars($base . $u, ENT_XML1) . "</loc></url>\n";
echo '</urlset>';
