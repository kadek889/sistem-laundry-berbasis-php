<?php
/**
 * Database Configuration
 * Sistem Informasi Manajemen Laundry
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_laundry');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
mysqli_query($conn, $sql);

// Select database
mysqli_select_db($conn, DB_NAME);
mysqli_set_charset($conn, "utf8mb4");

/**
 * Query helper
 */
function query($sql) {
    global $conn;
    return mysqli_query($conn, $sql);
}

function escape($string) {
    global $conn;
    return mysqli_real_escape_string($conn, $string);
}

function getRow($sql) {
    $result = query($sql);
    return mysqli_fetch_assoc($result);
}

function getRows($sql) {
    $result = query($sql);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

function countRows($sql) {
    $result = query($sql);
    return mysqli_num_rows($result);
}

function lastInsertId() {
    global $conn;
    return mysqli_insert_id($conn);
}

function affectedRows() {
    global $conn;
    return mysqli_affected_rows($conn);
}
?>
