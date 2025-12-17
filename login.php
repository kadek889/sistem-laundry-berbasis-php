<?php
/**
 * Login Page - Sistem Laundry
 */

require_once __DIR__ . '/config/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL . '/' . $_SESSION['role'] . '/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = escape($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Email dan password harus diisi!';
    } else {
        $user = getRow("SELECT * FROM users WHERE email = '$email' AND status = 'aktif'");
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['foto'] = $user['foto'];
            
            // Update last login
            query("UPDATE users SET updated_at = NOW() WHERE id = " . $user['id']);
            
            redirect(BASE_URL . '/' . $user['role'] . '/dashboard.php');
        } else {
            $error = 'Email atau password salah!';
        }
    }
}

$namaUsaha = getSetting('nama_usaha') ?? 'Fresh & Clean Laundry';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= htmlspecialchars($namaUsaha) ?></title>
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
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #06b6d4 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            width: 100%;
            max-width: 420px;
        }
        
        .login-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 80px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .login-header {
            background: linear-gradient(135deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
            padding: 40px;
            text-align: center;
        }
        
        .login-header .logo {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
        }
        
        .login-header .logo i {
            font-size: 2.5rem;
            color: white;
        }
        
        .login-header h4 {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .login-header p {
            color: #64748b;
            margin-bottom: 0;
        }
        
        .login-body {
            padding: 40px;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .form-floating .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            height: 58px;
            padding: 1rem 1rem 1rem 3rem;
        }
        
        .form-floating .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }
        
        .form-floating label {
            padding-left: 3rem;
            color: #64748b;
        }
        
        .form-floating .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1.2rem;
            z-index: 5;
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            height: 55px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.4);
        }
        
        .alert {
            border-radius: 12px;
            border: none;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .back-link:hover {
            color: rgba(255,255,255,0.8);
            transform: translateX(-5px);
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
        }
        
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }
        
        .divider span {
            padding: 0 15px;
            color: #94a3b8;
            font-size: 0.9rem;
        }
        
        .demo-credentials {
            background: #f8fafc;
            border-radius: 12px;
            padding: 15px;
        }
        
        .demo-credentials p {
            font-size: 0.85rem;
            margin-bottom: 5px;
        }
        
        .demo-credentials code {
            background: white;
            padding: 2px 8px;
            border-radius: 5px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="mb-4">
            <a href="<?= BASE_URL ?>/" class="back-link">
                <i class="bi bi-arrow-left me-2"></i> Kembali ke Beranda
            </a>
        </div>
        
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="bi bi-droplet-fill"></i>
                </div>
                <h4><?= htmlspecialchars($namaUsaha) ?></h4>
                <p>Masuk ke sistem</p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-floating position-relative">
                        <i class="bi bi-envelope input-icon"></i>
                        <input type="email" name="email" class="form-control" id="email" placeholder="Email" required>
                        <label for="email">Email</label>
                    </div>
                    
                    <div class="form-floating position-relative">
                        <i class="bi bi-lock input-icon"></i>
                        <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
                        <label for="password">Password</label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-login w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                    </button>
                </form>
                
                <div class="divider">
                    <span>Demo Login</span>
                </div>
                
                <div class="demo-credentials">
                    <p><strong>Admin:</strong> <code>admin@laundry.com</code> / <code>admin123</code></p>
                    <p class="mb-0"><strong>Kasir:</strong> <code>kasir@laundry.com</code> / <code>kasir123</code></p>
                </div>
            </div>
        </div>
        
        <p class="text-center mt-4 text-white-50">
            <small>&copy; <?= date('Y') ?> <?= htmlspecialchars($namaUsaha) ?></small>
        </p>
    </div>
</body>
</html>
