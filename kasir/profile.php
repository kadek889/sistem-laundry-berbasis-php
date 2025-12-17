<?php
/**
 * Profil - Kasir
 */

require_once __DIR__ . '/../config/config.php';
checkRole('kasir');

$pageTitle = 'Profil Saya';
$userId = $_SESSION['user_id'];
$user = getRow("SELECT * FROM users WHERE id = $userId");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'update_profile') {
        $nama = escape($_POST['nama']);
        $no_telp = escape($_POST['no_telp']);
        
        query("UPDATE users SET nama = '$nama', no_telp = '$no_telp' WHERE id = $userId");
        $_SESSION['nama'] = $nama;
        setFlash('success', 'Profil berhasil diupdate!');
        redirect(BASE_URL . '/kasir/profile.php');
    }
    
    if ($postAction === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['password'])) {
            setFlash('error', 'Password lama salah!');
        } elseif (strlen($new) < 6) {
            setFlash('error', 'Password baru minimal 6 karakter!');
        } elseif ($new !== $confirm) {
            setFlash('error', 'Konfirmasi password tidak cocok!');
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            query("UPDATE users SET password = '$hashed' WHERE id = $userId");
            setFlash('success', 'Password berhasil diubah!');
        }
        redirect(BASE_URL . '/kasir/profile.php');
    }
}

// Stats
$totalTransaksi = countRows("SELECT id FROM transaksi WHERE user_id = $userId");
$transaksiHariIni = countRows("SELECT id FROM transaksi WHERE user_id = $userId AND DATE(tanggal_masuk) = CURDATE()");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_kasir.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Profil Saya</h1>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?= BASE_URL ?>/assets/uploads/<?= $user['foto'] ?? 'default.png' ?>" class="rounded-circle mb-3" style="width: 120px; height: 120px; object-fit: cover;">
                    <h4><?= htmlspecialchars($user['nama']) ?></h4>
                    <p class="text-muted"><?= htmlspecialchars($user['email']) ?></p>
                    <span class="badge bg-info fs-6">Kasir</span>
                    
                    <hr class="my-4">
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="fs-4 fw-bold text-primary"><?= $totalTransaksi ?></div>
                            <small class="text-muted">Total Transaksi</small>
                        </div>
                        <div class="col-6">
                            <div class="fs-4 fw-bold text-success"><?= $transaksiHariIni ?></div>
                            <small class="text-muted">Hari Ini</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Edit Profil</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama</label>
                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Telepon</label>
                                <input type="text" name="no_telp" class="form-control" value="<?= htmlspecialchars($user['no_telp'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Ubah Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Password Lama</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Konfirmasi</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-warning">Ubah Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
