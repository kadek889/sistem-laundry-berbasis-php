<?php
/**
 * Setup Wizard - Sistem Laundry
 */

// Check if already configured
$configFile = __DIR__ . '/config/config.php';

// Try to connect to MySQL
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'db_laundry';

$step = isset($_GET['step']) ? intval($_GET['step']) : 1;
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'install':
                try {
                    // Connect to MySQL
                    $conn = new mysqli($dbHost, $dbUser, $dbPass);
                    if ($conn->connect_error) {
                        throw new Exception("Koneksi gagal: " . $conn->connect_error);
                    }
                    
                    // Create database
                    $conn->query("CREATE DATABASE IF NOT EXISTS $dbName");
                    $conn->select_db($dbName);
                    $conn->set_charset("utf8mb4");
                    
                    // Read and execute SQL
                    $sqlFile = __DIR__ . '/config/database.sql';
                    if (file_exists($sqlFile)) {
                        $sql = file_get_contents($sqlFile);
                        $conn->multi_query($sql);
                        while ($conn->next_result()) {;}
                    } else {
                        // Create tables inline if SQL file doesn't exist
                        require_once $configFile;
                    }
                    
                    $success = "Instalasi berhasil! Database dan tabel telah dibuat.";
                    $step = 3;
                    
                } catch (Exception $e) {
                    $error = $e->getMessage();
                }
                break;
        }
    }
}

// Check database status
$dbExists = false;
$tablesExist = false;
try {
    $conn = @new mysqli($dbHost, $dbUser, $dbPass);
    if (!$conn->connect_error) {
        $result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbName'");
        $dbExists = ($result && $result->num_rows > 0);
        
        if ($dbExists) {
            $conn->select_db($dbName);
            $result = $conn->query("SHOW TABLES LIKE 'users'");
            $tablesExist = ($result && $result->num_rows > 0);
        }
    }
} catch (Exception $e) {}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Sistem Laundry</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #06b6d4;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .setup-container {
            max-width: 600px;
            width: 100%;
        }
        
        .setup-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .setup-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .setup-header h1 {
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .setup-header p {
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        .setup-body {
            padding: 40px;
        }
        
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin: 0 10px;
            position: relative;
        }
        
        .step.active {
            background: var(--primary);
            color: white;
        }
        
        .step.completed {
            background: #10b981;
            color: white;
        }
        
        .step-line {
            width: 50px;
            height: 3px;
            background: #e2e8f0;
            margin-top: 18px;
        }
        
        .step-line.completed {
            background: #10b981;
        }
        
        .check-item {
            display: flex;
            align-items: center;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        
        .check-item i {
            font-size: 1.5rem;
            margin-right: 15px;
        }
        
        .check-item.success i { color: #10b981; }
        .check-item.error i { color: #ef4444; }
        .check-item.warning i { color: #f59e0b; }
        
        .btn-install {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            padding: 15px 40px;
            font-weight: 600;
            border-radius: 50px;
        }
        
        .btn-install:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
        }
        
        .info-box {
            background: #eff6ff;
            border-left: 4px solid var(--primary);
            padding: 15px 20px;
            border-radius: 0 10px 10px 0;
            margin-bottom: 20px;
        }
        
        .credentials-box {
            background: #f0fdf4;
            border: 1px solid #86efac;
            border-radius: 10px;
            padding: 20px;
        }
        
        .credentials-box h6 {
            color: #166534;
            font-weight: 600;
        }
        
        .credential-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #86efac;
        }
        
        .credential-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-card">
            <div class="setup-header">
                <h1><i class="bi bi-droplet-fill me-2"></i>Laundry System</h1>
                <p>Setup Wizard - Instalasi Sistem</p>
            </div>
            
            <div class="setup-body">
                <!-- Step Indicator -->
                <div class="step-indicator">
                    <div class="step <?= $step >= 1 ? ($step > 1 ? 'completed' : 'active') : '' ?>">
                        <?= $step > 1 ? '<i class="bi bi-check"></i>' : '1' ?>
                    </div>
                    <div class="step-line <?= $step > 1 ? 'completed' : '' ?>"></div>
                    <div class="step <?= $step >= 2 ? ($step > 2 ? 'completed' : 'active') : '' ?>">
                        <?= $step > 2 ? '<i class="bi bi-check"></i>' : '2' ?>
                    </div>
                    <div class="step-line <?= $step > 2 ? 'completed' : '' ?>"></div>
                    <div class="step <?= $step >= 3 ? 'active' : '' ?>">3</div>
                </div>
                
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                </div>
                <?php endif; ?>
                
                <?php if ($step == 1): ?>
                <!-- Step 1: System Check -->
                <h4 class="mb-4">Pengecekan Sistem</h4>
                
                <div class="check-item success">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>
                        <strong>PHP Version</strong>
                        <br><small class="text-muted">PHP <?= phpversion() ?> (minimal 7.4)</small>
                    </div>
                </div>
                
                <div class="check-item <?= extension_loaded('mysqli') ? 'success' : 'error' ?>">
                    <i class="bi bi-<?= extension_loaded('mysqli') ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                    <div>
                        <strong>MySQLi Extension</strong>
                        <br><small class="text-muted"><?= extension_loaded('mysqli') ? 'Terinstall' : 'Tidak ditemukan' ?></small>
                    </div>
                </div>
                
                <div class="check-item <?= is_writable(__DIR__) ? 'success' : 'warning' ?>">
                    <i class="bi bi-<?= is_writable(__DIR__) ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                    <div>
                        <strong>Directory Permission</strong>
                        <br><small class="text-muted"><?= is_writable(__DIR__) ? 'Writable' : 'Perlu permission write' ?></small>
                    </div>
                </div>
                
                <div class="info-box mt-4">
                    <i class="bi bi-info-circle me-2"></i>
                    Pastikan MySQL/MariaDB sudah berjalan di komputer Anda (XAMPP/Laragon).
                </div>
                
                <div class="text-center mt-4">
                    <a href="?step=2" class="btn btn-primary btn-install">
                        Lanjutkan <i class="bi bi-arrow-right ms-2"></i>
                    </a>
                </div>
                
                <?php elseif ($step == 2): ?>
                <!-- Step 2: Database Setup -->
                <h4 class="mb-4">Konfigurasi Database</h4>
                
                <div class="info-box">
                    <strong>Konfigurasi Default:</strong><br>
                    Host: <code>localhost</code><br>
                    Username: <code>root</code><br>
                    Password: <code>(kosong)</code><br>
                    Database: <code>db_laundry</code>
                </div>
                
                <div class="check-item <?= $dbExists ? 'success' : 'warning' ?>">
                    <i class="bi bi-<?= $dbExists ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                    <div>
                        <strong>Database</strong>
                        <br><small class="text-muted"><?= $dbExists ? 'Database sudah ada' : 'Database akan dibuat otomatis' ?></small>
                    </div>
                </div>
                
                <div class="check-item <?= $tablesExist ? 'success' : 'warning' ?>">
                    <i class="bi bi-<?= $tablesExist ? 'check-circle-fill' : 'exclamation-triangle-fill' ?>"></i>
                    <div>
                        <strong>Tables</strong>
                        <br><small class="text-muted"><?= $tablesExist ? 'Tabel sudah ada' : 'Tabel akan dibuat otomatis' ?></small>
                    </div>
                </div>
                
                <form method="POST" class="mt-4">
                    <input type="hidden" name="action" value="install">
                    <div class="text-center">
                        <a href="?step=1" class="btn btn-outline-secondary me-2">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary btn-install">
                            <i class="bi bi-database me-2"></i>Install Database
                        </button>
                    </div>
                </form>
                
                <?php elseif ($step == 3): ?>
                <!-- Step 3: Complete -->
                <div class="text-center mb-4">
                    <div class="display-1 text-success mb-3">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h4>Instalasi Selesai!</h4>
                    <p class="text-muted">Sistem laundry siap digunakan.</p>
                </div>
                
                <div class="credentials-box">
                    <h6><i class="bi bi-key me-2"></i>Login Credentials</h6>
                    
                    <p class="mb-2"><strong>Admin:</strong></p>
                    <div class="credential-item">
                        <span>Email</span>
                        <code>admin@laundry.com</code>
                    </div>
                    <div class="credential-item">
                        <span>Password</span>
                        <code>admin123</code>
                    </div>
                    
                    <hr>
                    
                    <p class="mb-2"><strong>Kasir:</strong></p>
                    <div class="credential-item">
                        <span>Email</span>
                        <code>kasir@laundry.com</code>
                    </div>
                    <div class="credential-item">
                        <span>Password</span>
                        <code>kasir123</code>
                    </div>
                </div>
                
                <div class="alert alert-warning mt-4">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Penting!</strong> Segera ubah password setelah login pertama.
                </div>
                
                <div class="text-center mt-4">
                    <a href="login.php" class="btn btn-primary btn-install">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Sistem
                    </a>
                </div>
                
                <?php endif; ?>
            </div>
        </div>
        
        <p class="text-center mt-4 text-muted">
            <small>&copy; <?= date('Y') ?> Laundry Management System</small>
        </p>
    </div>
</body>
</html>
