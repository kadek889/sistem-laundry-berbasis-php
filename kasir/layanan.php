<?php
/**
 * Daftar Layanan - Kasir
 */

require_once __DIR__ . '/../config/config.php';
checkRole('kasir');

$pageTitle = 'Daftar Layanan';
$layanan = getRows("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY nama");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_kasir.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Daftar Layanan</h1>
            <p class="text-muted mb-0">Layanan yang tersedia</p>
        </div>
    </div>
    
    <div class="row g-4">
        <?php foreach ($layanan as $l): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-primary"><?= $l['kode'] ?></span>
                        <span class="badge bg-info"><?= $l['estimasi_hari'] ?> hari</span>
                    </div>
                    <h5 class="card-title"><?= htmlspecialchars($l['nama']) ?></h5>
                    <p class="card-text text-muted"><?= htmlspecialchars($l['deskripsi'] ?? '-') ?></p>
                    <div class="fs-4 fw-bold text-primary">
                        <?= formatRupiah($l['harga']) ?>
                        <small class="text-muted fs-6">/ <?= $l['satuan'] ?></small>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
