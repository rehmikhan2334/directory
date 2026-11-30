<?php
// =====================================================
// MySQLi database connection + simple helper functions
// Saari queries prepared statements se hoti hain (SQL injection safe)
// =====================================================

if (!function_exists('mysqli_connect')) {
    die('PHP mysqli extension install nahi hai. Server par mysqli enable karein (php.ini mein extension=mysqli).');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    try {
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
    } catch (mysqli_sql_exception $e) {
        // "No such file or directory": socket nahi mila, TCP (127.0.0.1) se dobara koshish
        if (DB_HOST === 'localhost') $conn = mysqli_connect('127.0.0.1', DB_USER, DB_PASS);
        else throw $e;
    }
    mysqli_set_charset($conn, 'utf8mb4');
    // Database na ho to banane ki koshish (agar user ko permission ho)
    try {
        mysqli_select_db($conn, DB_NAME);
    } catch (mysqli_sql_exception $e) {
        mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS `" . str_replace('`', '', DB_NAME) . "` CHARACTER SET utf8mb4");
        mysqli_select_db($conn, DB_NAME);
    }
} catch (mysqli_sql_exception $e) {
    $hint = stripos($e->getMessage(), 'No such file') !== false || stripos($e->getMessage(), 'refused') !== false
        ? '<br><br><b>MySQL server chal nahi raha.</b> Codespace terminal mein chalayein: <code>bash .devcontainer/setup.sh &amp;&amp; bash .devcontainer/start.sh</code>'
        : (stripos($e->getMessage(), 'Access denied') !== false ? '<br><br><b>config.php</b> mein DB_USER / DB_PASS check karein.' : '');
    die(DEBUG ? 'Database connection failed: ' . htmlspecialchars($e->getMessage()) . $hint : 'Database connection failed.');
}

// Auto-install: agar tables nahi hain to install.sql (tables + demo data) khud import ho jaye
if (mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'settings'")) === 0) {
    $sql = @file_get_contents(__DIR__ . '/../install.sql');
    if (!$sql) die('install.sql file nahi mili. Isay site ke root folder mein rakhein.');
    try {
        mysqli_multi_query($conn, $sql);
        do {
            if ($r = mysqli_store_result($conn)) mysqli_free_result($r);
        } while (mysqli_more_results($conn) && mysqli_next_result($conn));
    } catch (mysqli_sql_exception $e) {
        die(DEBUG ? 'Database install failed: ' . $e->getMessage() : 'Database install failed.');
    }
}

// Purani database ho to naye features ki tables/columns khud add ho jayen
require_once __DIR__ . '/migrate.php';
try {
    run_migrations();
} catch (mysqli_sql_exception $e) {
    die(DEBUG ? 'Database upgrade failed: ' . $e->getMessage() : 'Database upgrade failed.');
}

/**
 * Query chalao. $params ki values ? ki jagah lagengi.
 * Example: db_query("SELECT * FROM users WHERE id = ?", [5]);
 */
function db_query($sql, $params = [])
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            if (is_int($p)) $types .= 'i';
            elseif (is_float($p)) $types .= 'd';
            else $types .= 's';
        }
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

/** Saari rows (array of arrays) */
function db_all($sql, $params = [])
{
    $stmt = db_query($sql, $params);
    $res = mysqli_stmt_get_result($stmt);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
}

/** Sirf pehli row */
function db_one($sql, $params = [])
{
    $stmt = db_query($sql, $params);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return $row ?: null;
}

/** Sirf ek value (jaise COUNT) */
function db_val($sql, $params = [])
{
    $row = db_one($sql, $params);
    return $row ? reset($row) : null;
}

/** INSERT / UPDATE / DELETE - insert id ya affected rows wapas karta hai */
function db_exec($sql, $params = [])
{
    global $conn;
    $stmt = db_query($sql, $params);
    $id = mysqli_insert_id($conn);
    return $id ?: mysqli_stmt_affected_rows($stmt);
}
