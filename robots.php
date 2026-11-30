<?php
// robots.txt (served at /robots.txt via .htaccess / router.php)
require 'includes/init.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: /admin/\nDisallow: /account/\nDisallow: /user/\nDisallow: /checkout.php\nDisallow: /payment-\nDisallow: /suggest.php\nDisallow: /chat.php\n\n";
echo 'Sitemap: ' . site_base_url() . url('sitemap.php') . "\n";
