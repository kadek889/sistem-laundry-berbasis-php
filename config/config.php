<?php
/**
 * Configuration - Sistem Laundry
 */

session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_laundry');

// Base URL - sesuaikan dengan folder instalasi
define('BASE_URL', '/laundry');

// Get Database Connection
function getConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
        
        // Create database if not exists
        $conn->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
        $conn->select_db(DB_NAME);
        $conn->set_charset("utf8mb4");
        
        // Check if tables exist
        $result = $conn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows == 0) {
            setupDatabase($conn);
        }
    }
    return $conn;
}

// Setup Database Tables
function setupDatabase($conn) {
    $sql = "
    -- Users Table
    CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'kasir') DEFAULT 'kasir',
        no_telp VARCHAR(20),
        alamat TEXT,
        foto VARCHAR(255) DEFAULT 'default.png',
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    );

    -- Pelanggan Table
    CREATE TABLE IF NOT EXISTS pelanggan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(20) UNIQUE NOT NULL,
        nama VARCHAR(100) NOT NULL,
        no_telp VARCHAR(20),
        alamat TEXT,
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    -- Layanan Table
    CREATE TABLE IF NOT EXISTS layanan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode VARCHAR(20) UNIQUE NOT NULL,
        nama VARCHAR(100) NOT NULL,
        harga DECIMAL(10,2) NOT NULL,
        satuan ENUM('kg', 'pcs', 'meter', 'pasang') DEFAULT 'kg',
        estimasi_hari INT DEFAULT 2,
        deskripsi TEXT,
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    -- Transaksi Table
    CREATE TABLE IF NOT EXISTS transaksi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_nota VARCHAR(30) UNIQUE NOT NULL,
        pelanggan_id INT,
        user_id INT NOT NULL,
        tanggal_masuk DATE NOT NULL,
        tanggal_selesai DATE,
        tanggal_diambil DATE,
        total_harga DECIMAL(12,2) DEFAULT 0,
        diskon DECIMAL(10,2) DEFAULT 0,
        total_bayar DECIMAL(12,2) DEFAULT 0,
        uang_bayar DECIMAL(12,2) DEFAULT 0,
        kembalian DECIMAL(12,2) DEFAULT 0,
        status_pembayaran ENUM('belum_bayar', 'dp', 'lunas') DEFAULT 'belum_bayar',
        status_cucian ENUM('antrian', 'proses', 'selesai', 'diambil') DEFAULT 'antrian',
        catatan TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE SET NULL,
        FOREIGN KEY (user_id) REFERENCES users(id)
    );

    -- Detail Transaksi Table
    CREATE TABLE IF NOT EXISTS detail_transaksi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaksi_id INT NOT NULL,
        layanan_id INT,
        jumlah DECIMAL(10,2) NOT NULL,
        harga DECIMAL(10,2) NOT NULL,
        subtotal DECIMAL(12,2) NOT NULL,
        keterangan TEXT,
        FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
        FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE SET NULL
    );

    -- Pengeluaran Table
    CREATE TABLE IF NOT EXISTS pengeluaran (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tanggal DATE NOT NULL,
        kategori VARCHAR(50),
        keterangan TEXT NOT NULL,
        jumlah DECIMAL(12,2) NOT NULL,
        user_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    );

    -- Settings Table
    CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(50) UNIQUE NOT NULL,
        setting_value TEXT
    );
    ";
    
    $conn->multi_query($sql);
    while ($conn->next_result()) {;}
    
    // Insert default admin
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT IGNORE INTO users (nama, email, password, role) VALUES ('Administrator', 'admin@laundry.com', '$adminPassword', 'admin')");
    
    // Insert default kasir
    $kasirPassword = password_hash('kasir123', PASSWORD_DEFAULT);
    $conn->query("INSERT IGNORE INTO users (nama, email, password, role) VALUES ('Kasir 1', 'kasir@laundry.com', '$kasirPassword', 'kasir')");
    
    // Insert default settings
    $conn->query("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES 
        ('nama_usaha', 'Fresh & Clean Laundry'),
        ('alamat', 'Jl. Merdeka No. 123, Jakarta'),
        ('telepon', '021-12345678'),
        ('whatsapp', '08123456789'),
        ('email', 'info@freshclean.com'),
        ('jam_buka', '07:00 - 21:00'),
        ('footer_nota', 'Terima kasih atas kepercayaan Anda!')
    ");
    
    // Insert sample layanan
    $conn->query("INSERT IGNORE INTO layanan (kode, nama, harga, satuan, estimasi_hari, deskripsi) VALUES 
        ('CK', 'Cuci Kering', 7000, 'kg', 2, 'Cuci dan keringkan'),
        ('CSK', 'Cuci Setrika Kilat', 12000, 'kg', 1, 'Cuci, kering, setrika - 1 hari selesai'),
        ('CS', 'Cuci Setrika', 10000, 'kg', 3, 'Cuci, kering, setrika reguler'),
        ('SO', 'Setrika Only', 5000, 'kg', 1, 'Setrika saja'),
        ('BED', 'Bed Cover', 35000, 'pcs', 3, 'Cuci bed cover'),
        ('SEL', 'Selimut', 25000, 'pcs', 3, 'Cuci selimut'),
        ('GOR', 'Gorden', 15000, 'meter', 4, 'Cuci gorden per meter'),
        ('SEP', 'Sepatu', 30000, 'pasang', 3, 'Cuci sepatu')
    ");
}

// Helper Functions
function query($sql) {
    $conn = getConnection();
    return $conn->query($sql);
}

function escape($string) {
    $conn = getConnection();
    return $conn->real_escape_string($string);
}

function getRow($sql) {
    $result = query($sql);
    return $result ? $result->fetch_assoc() : null;
}

function getRows($sql) {
    $result = query($sql);
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

function countRows($sql) {
    $result = query($sql);
    return $result ? $result->num_rows : 0;
}

function lastInsertId() {
    return getConnection()->insert_id;
}

// Auth Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/login.php');
    }
    
    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        redirect(BASE_URL . '/' . $_SESSION['role'] . '/dashboard.php');
    }
}

function redirect($url) {
    header("Location: $url");
    exit;
}

// Flash Messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function displayFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $alertClass = $flash['type'] === 'success' ? 'alert-success' : ($flash['type'] === 'error' ? 'alert-danger' : 'alert-' . $flash['type']);
        return "<div class='alert {$alertClass} alert-dismissible fade show'>{$flash['message']}<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
    return '';
}

// Format Functions
function formatTanggal($date, $format = 'default') {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    switch ($format) {
        case 'short': return date('d/m/Y', $timestamp);
        case 'full': return date('l, d F Y', $timestamp);
        case 'datetime': return date('d/m/Y H:i', $timestamp);
        default: return date('d M Y', $timestamp);
    }
}

function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Settings
function getSetting($key) {
    $row = getRow("SELECT setting_value FROM settings WHERE setting_key = '" . escape($key) . "'");
    return $row ? $row['setting_value'] : null;
}

function updateSetting($key, $value) {
    $key = escape($key);
    $value = escape($value);
    return query("INSERT INTO settings (setting_key, setting_value) VALUES ('$key', '$value') ON DUPLICATE KEY UPDATE setting_value = '$value'");
}

// Generate Kode
function generateKode($prefix, $table, $field) {
    $today = date('Ymd');
    $prefix = $prefix . $today;
    $last = getRow("SELECT $field FROM $table WHERE $field LIKE '$prefix%' ORDER BY $field DESC LIMIT 1");
    
    if ($last) {
        $lastNum = intval(substr($last[$field], -4));
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }
    
    return $prefix . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

function generateNota() {
    return generateKode('NT', 'transaksi', 'no_nota');
}

function generateKodePelanggan() {
    return generateKode('PL', 'pelanggan', 'kode');
}

// Status Badge
function getStatusBadge($status) {
    $badges = [
        'antrian' => 'secondary',
        'proses' => 'warning',
        'selesai' => 'success',
        'diambil' => 'primary',
        'belum_bayar' => 'danger',
        'dp' => 'warning',
        'lunas' => 'success',
        'aktif' => 'success',
        'nonaktif' => 'secondary'
    ];
    return $badges[$status] ?? 'secondary';
}

// Initialize connection
getConnection();
