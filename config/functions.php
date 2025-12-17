<?php
/**
 * Helper Functions
 * Sistem Informasi Manajemen Laundry
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check user role
 */
function checkRole($allowedRoles) {
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/login.php');
    }
    
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        $_SESSION['error'] = 'Akses ditolak!';
        redirect(BASE_URL . '/index.php');
    }
}

/**
 * Redirect
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function displayFlash() {
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $message = $_SESSION['flash']['message'];
        unset($_SESSION['flash']);
        
        $alertClass = $type == 'success' ? 'alert-success' : ($type == 'error' ? 'alert-danger' : 'alert-info');
        
        return '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                    ' . htmlspecialchars($message) . '
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
    }
    return '';
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Format date Indonesian
 */
function formatTanggal($date, $format = 'long') {
    if (empty($date)) return '-';
    
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $hari = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
             'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
    
    $timestamp = strtotime($date);
    
    if ($format == 'long') {
        return date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    } elseif ($format == 'full') {
        return $hari[date('l', $timestamp)] . ', ' . date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    } elseif ($format == 'datetime') {
        return date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp) . ' ' . date('H:i', $timestamp);
    } else {
        return date('d/m/Y', $timestamp);
    }
}

/**
 * Format currency
 */
function formatRupiah($amount, $prefix = true) {
    $formatted = number_format($amount, 0, ',', '.');
    return $prefix ? 'Rp ' . $formatted : $formatted;
}

/**
 * Generate Invoice Number
 */
function generateInvoice($prefix = 'INV') {
    $date = date('Ymd');
    $random = strtoupper(substr(uniqid(), -4));
    return $prefix . $date . $random;
}

/**
 * Generate Customer Code
 */
function generateCustomerCode() {
    $last = getRow("SELECT code FROM customers ORDER BY id DESC LIMIT 1");
    if ($last) {
        $num = intval(substr($last['code'], 3)) + 1;
    } else {
        $num = 1;
    }
    return 'CST' . str_pad($num, 3, '0', STR_PAD_LEFT);
}

/**
 * Get setting value
 */
function getSetting($key) {
    $result = getRow("SELECT setting_value FROM settings WHERE setting_key = '" . escape($key) . "'");
    return $result ? $result['setting_value'] : null;
}

/**
 * Update setting
 */
function updateSetting($key, $value) {
    $key = escape($key);
    $value = escape($value);
    $existing = getRow("SELECT id FROM settings WHERE setting_key = '$key'");
    
    if ($existing) {
        return query("UPDATE settings SET setting_value = '$value' WHERE setting_key = '$key'");
    } else {
        return query("INSERT INTO settings (setting_key, setting_value) VALUES ('$key', '$value')");
    }
}

/**
 * Get user info
 */
function getUserInfo($userId = null) {
    if ($userId === null) {
        $userId = $_SESSION['user_id'] ?? 0;
    }
    return getRow("SELECT * FROM users WHERE id = " . intval($userId));
}

/**
 * Pagination helper
 */
function paginate($totalRows, $currentPage, $perPage = 10) {
    $totalPages = ceil($totalRows / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;
    
    return [
        'total_rows' => $totalRows,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'per_page' => $perPage,
        'offset' => $offset
    ];
}

/**
 * Render pagination HTML
 */
function renderPagination($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) return '';
    
    $html = '<nav><ul class="pagination justify-content-center mb-0">';
    
    // Previous
    if ($pagination['current_page'] > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . ($pagination['current_page'] - 1) . '">«</a></li>';
    }
    
    // Pages
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i == $pagination['current_page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . '&page=' . $i . '">' . $i . '</a></li>';
    }
    
    // Next
    if ($pagination['current_page'] < $pagination['total_pages']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . ($pagination['current_page'] + 1) . '">»</a></li>';
    }
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Get status badge class
 */
function getStatusBadge($status) {
    $badges = [
        'diterima' => 'secondary',
        'dicuci' => 'info',
        'dikeringkan' => 'primary',
        'disetrika' => 'warning',
        'dikemas' => 'success',
        'siap_diambil' => 'success',
        'diambil' => 'dark',
        'batal' => 'danger',
        'belum_bayar' => 'danger',
        'dp' => 'warning',
        'lunas' => 'success',
        'aktif' => 'success',
        'nonaktif' => 'secondary'
    ];
    return $badges[$status] ?? 'secondary';
}

/**
 * Get status label
 */
function getStatusLabel($status) {
    $labels = [
        'diterima' => 'Diterima',
        'dicuci' => 'Sedang Dicuci',
        'dikeringkan' => 'Dikeringkan',
        'disetrika' => 'Disetrika',
        'dikemas' => 'Dikemas',
        'siap_diambil' => 'Siap Diambil',
        'diambil' => 'Sudah Diambil',
        'batal' => 'Dibatalkan',
        'belum_bayar' => 'Belum Bayar',
        'dp' => 'DP',
        'lunas' => 'Lunas'
    ];
    return $labels[$status] ?? ucfirst($status);
}

/**
 * Calculate estimated done date
 */
function calculateEstimatedDone($hours, $isExpress = false) {
    $hours = $isExpress ? ceil($hours / 2) : $hours;
    return date('Y-m-d H:i:s', strtotime("+{$hours} hours"));
}

/**
 * Get today stats
 */
function getTodayStats() {
    $today = date('Y-m-d');
    
    return [
        'transactions' => getRow("SELECT COUNT(*) as total FROM transactions WHERE DATE(transaction_date) = '$today'")['total'] ?? 0,
        'income' => getRow("SELECT COALESCE(SUM(paid_amount), 0) as total FROM transactions WHERE DATE(transaction_date) = '$today' AND payment_status IN ('dp', 'lunas')")['total'] ?? 0,
        'pending' => getRow("SELECT COUNT(*) as total FROM transactions WHERE laundry_status NOT IN ('diambil', 'batal')")['total'] ?? 0,
        'ready' => getRow("SELECT COUNT(*) as total FROM transactions WHERE laundry_status = 'siap_diambil'")['total'] ?? 0
    ];
}

/**
 * Log laundry status change
 */
function logStatusChange($transactionId, $status, $notes = '', $userId = null) {
    $transactionId = intval($transactionId);
    $status = escape($status);
    $notes = escape($notes);
    $userId = $userId ?? ($_SESSION['user_id'] ?? 'NULL');
    
    return query("INSERT INTO laundry_status_log (transaction_id, status, notes, updated_by) 
                  VALUES ($transactionId, '$status', '$notes', $userId)");
}
?>
