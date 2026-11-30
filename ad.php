<?php
// Banner ad click tracking: click count barha kar advertiser ki site par bhejta hai
require 'includes/init.php';

$ad = db_one("SELECT * FROM ads WHERE id = ?", [(int)get('id')]);
if (!$ad || !preg_match('#^https?://#i', $ad['link'])) redirect('index.php');
db_exec("UPDATE ads SET clicks = clicks + 1 WHERE id = ?", [(int)$ad['id']]);
header('Location: ' . $ad['link']);
exit;
