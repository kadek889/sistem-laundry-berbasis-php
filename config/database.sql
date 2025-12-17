-- ========================================
-- Database Schema: Sistem Manajemen Laundry
-- ========================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS payment_history;
DROP TABLE IF EXISTS transaction_details;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS outlets;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;

SET FOREIGN_KEY_CHECKS = 1;

-- ========================================
-- TABEL USERS (Login Semua Role)
-- ========================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100),
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir', 'petugas', 'owner', 'pelanggan') NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    photo VARCHAR(255) DEFAULT 'default.png',
    outlet_id INT DEFAULT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- TABEL OUTLETS (Cabang Laundry)
-- ========================================
CREATE TABLE outlets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- TABEL CUSTOMERS (Pelanggan)
-- ========================================
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    gender ENUM('L', 'P'),
    member_type ENUM('regular', 'member', 'vip') DEFAULT 'regular',
    points INT DEFAULT 0,
    total_transactions INT DEFAULT 0,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL SERVICE_CATEGORIES (Kategori Layanan)
-- ========================================
CREATE TABLE service_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'bi-basket',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- TABEL SERVICES (Layanan Laundry)
-- ========================================
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    unit ENUM('kg', 'pcs', 'pasang', 'set', 'm2') DEFAULT 'kg',
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    duration_hours INT DEFAULT 24 COMMENT 'Estimasi waktu selesai dalam jam',
    is_express TINYINT(1) DEFAULT 0,
    express_multiplier DECIMAL(3,2) DEFAULT 1.50 COMMENT 'Pengali harga untuk express',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL TRANSACTIONS (Transaksi)
-- ========================================
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(50) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    outlet_id INT,
    user_id INT COMMENT 'Kasir yang input',
    transaction_date DATETIME NOT NULL,
    pickup_date DATETIME COMMENT 'Tanggal jemput cucian',
    estimated_done DATETIME,
    actual_done DATETIME,
    total_weight DECIMAL(10,2) DEFAULT 0,
    total_items INT DEFAULT 0,
    subtotal DECIMAL(12,2) DEFAULT 0,
    discount DECIMAL(12,2) DEFAULT 0,
    discount_percent DECIMAL(5,2) DEFAULT 0,
    tax DECIMAL(12,2) DEFAULT 0,
    total DECIMAL(12,2) DEFAULT 0,
    paid_amount DECIMAL(12,2) DEFAULT 0,
    change_amount DECIMAL(12,2) DEFAULT 0,
    payment_status ENUM('belum_bayar', 'dp', 'lunas') DEFAULT 'belum_bayar',
    laundry_status ENUM('diterima', 'dicuci', 'dikeringkan', 'disetrika', 'dikemas', 'siap_diambil', 'diambil', 'batal') DEFAULT 'diterima',
    payment_method ENUM('cash', 'transfer', 'ewallet', 'qris') DEFAULT 'cash',
    special_notes TEXT,
    is_express TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (outlet_id) REFERENCES outlets(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL TRANSACTION_DETAILS (Detail Transaksi)
-- ========================================
CREATE TABLE transaction_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    service_id INT,
    service_name VARCHAR(150) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL PAYMENT_HISTORY (Riwayat Pembayaran)
-- ========================================
CREATE TABLE payment_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash', 'transfer', 'ewallet', 'qris') DEFAULT 'cash',
    payment_date DATETIME NOT NULL,
    received_by INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL LAUNDRY_STATUS_LOG (Log Status)
-- ========================================
CREATE TABLE laundry_status_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    status ENUM('diterima', 'dicuci', 'dikeringkan', 'disetrika', 'dikemas', 'siap_diambil', 'diambil', 'batal') NOT NULL,
    notes TEXT,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ========================================
-- TABEL SETTINGS (Pengaturan)
-- ========================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ========================================
-- INSERT DATA DEFAULT
-- ========================================

-- Default Admin (password: admin123)
INSERT INTO users (name, username, email, password, role, status) VALUES
('Administrator', 'admin', 'admin@laundry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'aktif'),
('Kasir Utama', 'kasir', 'kasir@laundry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', 'aktif'),
('Petugas Laundry', 'petugas', 'petugas@laundry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas', 'aktif'),
('Owner Laundry', 'owner', 'owner@laundry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner', 'aktif');

-- Default Outlet
INSERT INTO outlets (code, name, address, phone) VALUES
('OUT001', 'Laundry Pusat', 'Jl. Raya No. 123, Jakarta', '021-1234567');

-- Default Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('nama_usaha', 'Fresh & Clean Laundry'),
('alamat', 'Jl. Raya No. 123, Jakarta'),
('telepon', '021-1234567'),
('email', 'info@laundry.com'),
('whatsapp', '081234567890'),
('pajak_persen', '0'),
('footer_struk', 'Terima kasih atas kepercayaan Anda!'),
('min_dp_persen', '50');

-- Service Categories
INSERT INTO service_categories (name, description, icon) VALUES
('Cuci Kiloan', 'Layanan cuci berdasarkan berat', 'bi-basket'),
('Cuci Satuan', 'Layanan cuci per item', 'bi-shirt'),
('Dry Cleaning', 'Cuci kering untuk pakaian khusus', 'bi-wind'),
('Setrika Saja', 'Layanan setrika tanpa cuci', 'bi-thermometer-half'),
('Cuci Sepatu', 'Layanan cuci sepatu & tas', 'bi-boot');

-- Services
INSERT INTO services (category_id, code, name, unit, price, duration_hours, is_express) VALUES
-- Cuci Kiloan
(1, 'CK001', 'Cuci Kering Reguler', 'kg', 7000, 48, 0),
(1, 'CK002', 'Cuci Kering Express', 'kg', 12000, 12, 1),
(1, 'CK003', 'Cuci Setrika Reguler', 'kg', 10000, 72, 0),
(1, 'CK004', 'Cuci Setrika Express', 'kg', 18000, 24, 1),
(1, 'CK005', 'Cuci Lipat Reguler', 'kg', 8000, 48, 0),
-- Cuci Satuan
(2, 'CS001', 'Jas / Blazer', 'pcs', 25000, 72, 0),
(2, 'CS002', 'Kemeja', 'pcs', 8000, 48, 0),
(2, 'CS003', 'Celana Panjang', 'pcs', 10000, 48, 0),
(2, 'CS004', 'Gaun / Dress', 'pcs', 30000, 72, 0),
(2, 'CS005', 'Jaket / Sweater', 'pcs', 20000, 48, 0),
-- Dry Cleaning
(3, 'DC001', 'Jas Formal', 'pcs', 50000, 96, 0),
(3, 'DC002', 'Gaun Pesta', 'pcs', 75000, 96, 0),
(3, 'DC003', 'Kebaya', 'pcs', 60000, 96, 0),
-- Setrika Saja
(4, 'ST001', 'Setrika Kiloan', 'kg', 5000, 24, 0),
(4, 'ST002', 'Setrika Satuan', 'pcs', 5000, 24, 0),
-- Cuci Sepatu
(5, 'SP001', 'Sepatu Sneakers', 'pasang', 35000, 72, 0),
(5, 'SP002', 'Sepatu Kulit', 'pasang', 50000, 96, 0),
(5, 'SP003', 'Tas', 'pcs', 45000, 72, 0);

-- Sample Customers
INSERT INTO customers (code, name, phone, address, member_type) VALUES
('CST001', 'Budi Santoso', '081234567891', 'Jl. Melati No. 10', 'member'),
('CST002', 'Ani Wijaya', '081234567892', 'Jl. Mawar No. 20', 'regular'),
('CST003', 'Dedi Kurniawan', '081234567893', 'Jl. Dahlia No. 30', 'vip');
