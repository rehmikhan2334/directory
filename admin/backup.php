<?php
// Database backup: poori database ki .sql file download
require '_init.php';

if (get('download') === '1' && hash_equals(csrf_token(), get('csrf'))) {
    global $conn;
    log_activity('Backup downloaded', DB_NAME);
    $tables = array_column(db_all("SHOW TABLES"), 'Tables_in_' . DB_NAME);
    if (!$tables) $tables = array_map(fn($r) => reset($r), db_all("SHOW TABLES"));
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . DB_NAME . '-backup-' . date('Y-m-d-His') . '.sql"');
    echo "-- Brilliant Directory backup\n-- " . date('Y-m-d H:i:s') . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
    foreach ($tables as $t) {
        $create = db_one("SHOW CREATE TABLE `$t`");
        echo "DROP TABLE IF EXISTS `$t`;\n" . end($create) . ";\n\n";
        $res = mysqli_query($conn, "SELECT * FROM `$t`", MYSQLI_USE_RESULT);
        while ($row = mysqli_fetch_assoc($res)) {
            $vals = array_map(fn($v) => $v === null ? 'NULL' : "'" . mysqli_real_escape_string($conn, $v) . "'", array_values($row));
            echo "INSERT INTO `$t` VALUES (" . implode(', ', $vals) . ");\n";
        }
        mysqli_free_result($res);
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS = 1;\n";
    exit;
}

$tables = db_all("SELECT table_name AS t, table_rows AS r, ROUND((data_length + index_length) / 1024, 1) AS kb
                  FROM information_schema.tables WHERE table_schema = ? ORDER BY table_name", [DB_NAME]);
$pageTitle = 'Backup';
require '../includes/dash_header.php';
?>
<div class="card welcome">
  <div><h2>Database backup</h2><p>Poori database (saari tables aur data) ki .sql file download karein. Isay phpMyAdmin mein import karke restore kar sakte hain.</p></div>
  <a class="btn btn-light btn-lg" href="?download=1&csrf=<?= csrf_token() ?>"><i class="fa-solid fa-download"></i> Download Backup</a>
</div>
<div class="card table-wrap">
  <h2 class="card-title"><i class="fa-solid fa-database"></i> Tables (<?= count($tables) ?>)</h2>
  <table class="table"><tr><th>Table</th><th>Rows (approx)</th><th>Size</th></tr>
    <?php foreach ($tables as $t): ?><tr><td><code><?= e($t['t']) ?></code></td><td><?= number_format((int)$t['r']) ?></td><td><?= e($t['kb']) ?> KB</td></tr><?php endforeach; ?>
  </table>
  <p class="help">Tip: uploads/ folder (logos, photos) ka backup FTP / File Manager se alag lein.</p>
</div>
<?php require '../includes/dash_footer.php'; ?>
