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
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    die(DEBUG ? 'Database connection failed: ' . $e->getMessage() : 'Database connection failed.');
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
