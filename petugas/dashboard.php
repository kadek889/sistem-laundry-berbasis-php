<?php
/**
 * Petugas Dashboard
 * Sistem Informasi Manajemen Laundry
 */

require_once __DIR__ . '/../config/config.php';
checkRole('petugas');

$pageTitle = 'Dashboard Petugas';

// Status counts
$statusCounts = [
    'diterima' => countRows("SELECT id FROM transactions WHERE laundry_status = 'diterima'"),
    'dicuci' => countRows("SELECT id FROM transactions WHERE laundry_status = 'dicuci'"),
    'dikeringkan' => countRows("SELECT id FROM transactions WHERE laundry_status = 'dikeringkan'"),
    'disetrika' => countRows("SELECT id FROM transactions WHERE laundry_status = 'disetrika'"),
    'dikemas' => countRows("SELECT id FROM transactions WHERE laundry_status = 'dikemas'"),
    'siap_diambil' => countRows("SELECT id FROM transactions WHERE laundry_status = 'siap_diambil'"),
];

// Queue (diterima)
$queue = getRows("
    SELECT t.*, c.name as customer_name 
    FROM transactions t 
    JOIN customers c ON t.customer_id = c.id 
    WHERE t.laundry_status = 'diterima'
    ORDER BY t.transaction_date
    LIMIT 10
");

// In process
$inProcess = getRows("
    SELECT t.*, c.name as customer_name 
    FROM transactions t 
    JOIN customers c ON t.customer_id = c.id 
    WHERE t.laundry_status IN ('dicuci', 'dikeringkan', 'disetrika', 'dikemas')
    ORDER BY t.transaction_date
    LIMIT 10
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_petugas.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard Petugas</h1>
        </div>
        <span class="text-muted"><?= formatTanggal(date('Y-m-d'), 'full') ?></span>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Status Overview -->
    <div class="row g-3 mb-4">
        <?php 
        $statusColors = ['diterima' => 'secondary', 'dicuci' => 'info', 'dikeringkan' => 'primary', 
                         'disetrika' => 'warning', 'dikemas' => 'success', 'siap_diambil' => 'dark'];
        $statusIcons = ['diterima' => 'inbox', 'dicuci' => 'droplet', 'dikeringkan' => 'wind', 
                        'disetrika' => 'thermometer-half', 'dikemas' => 'box', 'siap_diambil' => 'check-circle'];
        ?>
        <?php foreach ($statusCounts as $status => $count): ?>
        <div class="col-md-4 col-lg-2">
            <div class="card text-center">
                <div class="card-body py-3">
                    <i class="bi bi-<?= $statusIcons[$status] ?> fs-3 text-<?= $statusColors[$status] ?> mb-2"></i>
                    <h3 class="mb-1"><?= $count ?></h3>
                    <small class="text-muted"><?= getStatusLabel($status) ?></small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="row g-4">
        <!-- Queue -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-inbox me-2"></i>Antrian Masuk</h5>
                    <a href="<?= BASE_URL ?>/petugas/queue.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($queue)): ?>
                    <div class="text-center py-4 text-muted">Tidak ada antrian</div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($queue as $q): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= $q['invoice_number'] ?></strong>
                                    <br><small><?= htmlspecialchars($q['customer_name']) ?></small>
                                    <br><small class="text-muted"><?= $q['total_weight'] ?> kg | <?= $q['total_items'] ?> item</small>
                                </div>
                                <a href="<?= BASE_URL ?>/petugas/process.php?id=<?= $q['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-play-fill"></i> Proses
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- In Process -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="mb-0"><i class="bi bi-arrow-repeat me-2"></i>Sedang Diproses</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($inProcess)): ?>
                    <div class="text-center py-4 text-muted">Tidak ada yang diproses</div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($inProcess as $ip): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= $ip['invoice_number'] ?></strong>
                                    <span class="badge bg-<?= getStatusBadge($ip['laundry_status']) ?> ms-2">
                                        <?= getStatusLabel($ip['laundry_status']) ?>
                                    </span>
                                    <br><small><?= htmlspecialchars($ip['customer_name']) ?></small>
                                </div>
                                <a href="<?= BASE_URL ?>/petugas/update_status.php?id=<?= $ip['id'] ?>" class="btn btn-sm btn-success">
                                    <i class="bi bi-arrow-right"></i> Update
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
