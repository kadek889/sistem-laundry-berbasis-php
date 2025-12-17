<?php
/**
 * Pengaturan - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Pengaturan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'nama_usaha' => $_POST['nama_usaha'],
        'alamat' => $_POST['alamat'],
        'telepon' => $_POST['telepon'],
        'whatsapp' => $_POST['whatsapp'],
        'email' => $_POST['email'],
        'jam_buka' => $_POST['jam_buka'],
        'footer_nota' => $_POST['footer_nota']
    ];
    
    foreach ($settings as $key => $value) {
        updateSetting($key, $value);
    }
    
    setFlash('success', 'Pengaturan berhasil disimpan!');
    redirect(BASE_URL . '/admin/settings.php');
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Pengaturan</h1>
            <p class="text-muted mb-0">Konfigurasi sistem laundry</p>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row">
        <div class="col-lg-8">
            <form method="POST">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-building me-2"></i>Informasi Usaha</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Usaha</label>
                                <input type="text" name="nama_usaha" class="form-control" value="<?= htmlspecialchars(getSetting('nama_usaha')) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars(getSetting('email')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Alamat</label>
                                <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars(getSetting('alamat')) ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Telepon</label>
                                <input type="text" name="telepon" class="form-control" value="<?= htmlspecialchars(getSetting('telepon')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">WhatsApp</label>
                                <input type="text" name="whatsapp" class="form-control" value="<?= htmlspecialchars(getSetting('whatsapp')) ?>" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Jam Operasional</label>
                                <input type="text" name="jam_buka" class="form-control" value="<?= htmlspecialchars(getSetting('jam_buka')) ?>" placeholder="07:00 - 21:00">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Footer Nota</label>
                                <textarea name="footer_nota" class="form-control" rows="2"><?= htmlspecialchars(getSetting('footer_nota')) ?></textarea>
                                <small class="text-muted">Teks yang ditampilkan di bagian bawah nota</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Simpan Pengaturan
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informasi Sistem</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="text-muted">Versi</td>
                            <td>1.0.0</td>
                        </tr>
                        <tr>
                            <td class="text-muted">PHP Version</td>
                            <td><?= phpversion() ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Database</td>
                            <td><?= DB_NAME ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
