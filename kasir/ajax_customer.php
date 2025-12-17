<?php
/**
 * AJAX Customer Handler
 */

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $name = escape($_POST['name'] ?? '');
    $phone = escape($_POST['phone'] ?? '');
    $address = escape($_POST['address'] ?? '');
    
    if (empty($name) || empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Nama dan telepon wajib diisi']);
        exit;
    }
    
    $code = generateCustomerCode();
    
    $sql = "INSERT INTO customers (code, name, phone, address) VALUES ('$code', '$name', '$phone', '$address')";
    if (query($sql)) {
        echo json_encode(['success' => true, 'id' => lastInsertId(), 'code' => $code]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
