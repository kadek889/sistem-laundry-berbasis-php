<?php
/**
 * Admin Dashboard - Sistem Laundry
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Dashboard Admin';

// Get statistics
$totalTransaksi = countRows("SELECT id FROM transaksi");
$transaksiHariIni = countRows("SELECT id FROM transaksi WHERE DATE(tanggal_masuk) = CURDATE()");
$cucianProses = countRows("SELECT id FROM transaksi WHERE status_cucian IN ('antrian', 'proses')");
$cucianSelesai = countRows("SELECT id FROM transaksi WHERE status_cucian = 'selesai'");

// Revenue
$pendapatanHariIni = getRow("SELECT COALESCE(SUM(total_bayar), 0) as total FROM transaksi WHERE DATE(tanggal_masuk) = CURDATE() AND status_pembayaran = 'lunas'");
$pendapatanBulanIni = getRow("SELECT COALESCE(SUM(total_bayar), 0) as total FROM transaksi WHERE MONTH(tanggal_masuk) = MONTH(CURDATE()) AND YEAR(tanggal_masuk) = YEAR(CURDATE()) AND status_pembayaran = 'lunas'");
$belumBayar = getRow("SELECT COALESCE(SUM(total_bayar), 0) as total FROM transaksi WHERE status_pembayaran != 'lunas'");

// Recent transactions
$recentTransaksi = getRows("
    SELECT t.*, p.nama as pelanggan_nama
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    ORDER BY t.created_at DESC
    LIMIT 10
");

// Cucian yang perlu diambil
$siapAmbil = getRows("
    SELECT t.*, p.nama as pelanggan_nama, p.no_telp
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    WHERE t.status_cucian = 'selesai'
    ORDER BY t.tanggal_selesai ASC
    LIMIT 5
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="text-muted mb-0"><?= formatTanggal(date('Y-m-d'), 'full') ?></p>
        </div>
        <a href="<?= BASE_URL ?>/admin/transaksi_baru.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Transaksi Baru
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= formatRupiah($pendapatanHariIni['total']) ?></div>
                <div class="stat-label">Pendapatan Hari Ini</div>
                <i class="bi bi-cash-coin stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= $transaksiHariIni ?></div>
                <div class="stat-label">Transaksi Hari Ini</div>
                <i class="bi bi-receipt stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $cucianProses ?></div>
                <div class="stat-label">Cucian Dalam Proses</div>
                <i class="bi bi-clock-history stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card danger">
                <div class="stat-value"><?= $cucianSelesai ?></div>
                <div class="stat-label">Siap Diambil</div>
                <i class="bi bi-check-circle stat-icon"></i>
            </div>
        </div>
    </div>
    
    <!-- Additional Stats -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Pendapatan Bulan Ini</h6>
                    <h3 class="text-primary mb-0"><?= formatRupiah($pendapatanBulanIni['total']) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Total Transaksi</h6>
                    <h3 class="text-success mb-0"><?= $totalTransaksi ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Belum Dibayar</h6>
                    <h3 class="text-danger mb-0"><?= formatRupiah($belumBayar['total']) ?></h3>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Recent Transactions -->
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Transaksi Terbaru</h5>
                    <a href="<?= BASE_URL ?>/admin/transaksi.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentTransaksi)): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-receipt"></i>
                        <p>Belum ada transaksi</p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>No. Nota</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Bayar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentTransaksi as $trx): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>/admin/transaksi.php?action=view&id=<?= $trx['id'] ?>">
                                            <strong><?= $trx['no_nota'] ?></strong>
                                        </a>
                                        <br><small class="text-muted"><?= formatTanggal($trx['tanggal_masuk'], 'short') ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($trx['pelanggan_nama'] ?? 'Umum') ?></td>
                                    <td><?= formatRupiah($trx['total_bayar']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= getStatusBadge($trx['status_cucian']) ?>">
                                            <?= ucfirst($trx['status_cucian']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= getStatusBadge($trx['status_pembayaran']) ?>">
                                            <?= ucfirst(str_replace('_', ' ', $trx['status_pembayaran'])) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Ready for Pickup -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-bag-check me-2"></i>Siap Diambil</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($siapAmbil)): ?>
                    <div class="empty-state py-4">
                        <i class="bi bi-inbox"></i>
                        <p>Tidak ada cucian siap ambil</p>
                    </div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($siapAmbil as $item): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <strong><?= htmlspecialchars($item['pelanggan_nama'] ?? 'Umum') ?></strong>
                                    <br><small class="text-muted"><?= $item['no_nota'] ?></small>
                                </div>
                                <?php if ($item['no_telp']): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $item['no_telp']) ?>?text=Halo, cucian Anda dengan nota <?= $item['no_nota'] ?> sudah selesai dan siap diambil." 
                                   class="btn btn-sm btn-success" target="_blank">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                                <?php endif; ?>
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
