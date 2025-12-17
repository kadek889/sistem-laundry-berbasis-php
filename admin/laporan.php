<?php
/**
 * Laporan - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Laporan';

// Filters
$periode = $_GET['periode'] ?? 'bulan';
$bulan = $_GET['bulan'] ?? date('Y-m');
$tahun = $_GET['tahun'] ?? date('Y');

// Date range based on periode
if ($periode === 'hari') {
    $tanggal = $_GET['tanggal'] ?? date('Y-m-d');
    $whereDate = "DATE(t.tanggal_masuk) = '$tanggal'";
    $whereDatePengeluaran = "DATE(tanggal) = '$tanggal'";
    $periodeLabel = formatTanggal($tanggal, 'full');
} elseif ($periode === 'bulan') {
    $whereDate = "DATE_FORMAT(t.tanggal_masuk, '%Y-%m') = '$bulan'";
    $whereDatePengeluaran = "DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'";
    $periodeLabel = date('F Y', strtotime($bulan . '-01'));
} else {
    $whereDate = "YEAR(t.tanggal_masuk) = '$tahun'";
    $whereDatePengeluaran = "YEAR(tanggal) = '$tahun'";
    $periodeLabel = "Tahun $tahun";
}

// Revenue stats
$pendapatan = getRow("SELECT COALESCE(SUM(total_bayar), 0) as total FROM transaksi t WHERE $whereDate AND status_pembayaran = 'lunas'");
$totalTransaksi = countRows("SELECT id FROM transaksi t WHERE $whereDate");
$belumBayar = getRow("SELECT COALESCE(SUM(total_bayar), 0) as total FROM transaksi t WHERE $whereDate AND status_pembayaran != 'lunas'");

// Pengeluaran
$pengeluaran = getRow("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran WHERE $whereDatePengeluaran");

// Profit
$profit = $pendapatan['total'] - $pengeluaran['total'];

// Top services
$topLayanan = getRows("
    SELECT l.nama, l.satuan, SUM(dt.jumlah) as total_jumlah, SUM(dt.subtotal) as total_pendapatan
    FROM detail_transaksi dt
    JOIN transaksi t ON dt.transaksi_id = t.id
    JOIN layanan l ON dt.layanan_id = l.id
    WHERE $whereDate
    GROUP BY dt.layanan_id
    ORDER BY total_pendapatan DESC
    LIMIT 5
");

// Status cucian
$statusCucian = getRows("
    SELECT status_cucian, COUNT(*) as total
    FROM transaksi t
    WHERE $whereDate
    GROUP BY status_cucian
");

// Daily revenue for chart (if periode = bulan)
$dailyRevenue = [];
if ($periode === 'bulan') {
    $dailyRevenue = getRows("
        SELECT DATE(tanggal_masuk) as tanggal, SUM(total_bayar) as total
        FROM transaksi
        WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '$bulan' AND status_pembayaran = 'lunas'
        GROUP BY DATE(tanggal_masuk)
        ORDER BY tanggal
    ");
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Laporan</h1>
            <p class="text-muted mb-0">Periode: <?= $periodeLabel ?></p>
        </div>
        <button onclick="window.print()" class="btn btn-primary no-print">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4 no-print">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-auto">
                    <select name="periode" class="form-select" onchange="togglePeriode(this.value)">
                        <option value="hari" <?= $periode === 'hari' ? 'selected' : '' ?>>Harian</option>
                        <option value="bulan" <?= $periode === 'bulan' ? 'selected' : '' ?>>Bulanan</option>
                        <option value="tahun" <?= $periode === 'tahun' ? 'selected' : '' ?>>Tahunan</option>
                    </select>
                </div>
                <div class="col-auto" id="inputHari" style="<?= $periode !== 'hari' ? 'display:none' : '' ?>">
                    <input type="date" name="tanggal" class="form-control" value="<?= $_GET['tanggal'] ?? date('Y-m-d') ?>">
                </div>
                <div class="col-auto" id="inputBulan" style="<?= $periode !== 'bulan' ? 'display:none' : '' ?>">
                    <input type="month" name="bulan" class="form-control" value="<?= $bulan ?>">
                </div>
                <div class="col-auto" id="inputTahun" style="<?= $periode !== 'tahun' ? 'display:none' : '' ?>">
                    <select name="tahun" class="form-select">
                        <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                        <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= formatRupiah($pendapatan['total']) ?></div>
                <div class="stat-label">Total Pendapatan</div>
                <i class="bi bi-cash-coin stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card danger">
                <div class="stat-value"><?= formatRupiah($pengeluaran['total']) ?></div>
                <div class="stat-label">Total Pengeluaran</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card <?= $profit >= 0 ? 'success' : 'warning' ?>">
                <div class="stat-value"><?= formatRupiah($profit) ?></div>
                <div class="stat-label">Laba Bersih</div>
                <i class="bi bi-graph-up-arrow stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $totalTransaksi ?></div>
                <div class="stat-label">Total Transaksi</div>
                <i class="bi bi-receipt stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Top Layanan -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Layanan Terlaris</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($topLayanan)): ?>
                    <p class="text-muted text-center">Tidak ada data</p>
                    <?php else: ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topLayanan as $l): ?>
                            <tr>
                                <td><?= htmlspecialchars($l['nama']) ?></td>
                                <td class="text-center"><?= number_format($l['total_jumlah'], 1) ?> <?= $l['satuan'] ?></td>
                                <td class="text-end fw-bold"><?= formatRupiah($l['total_pendapatan']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Status Cucian -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Status Cucian</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($statusCucian)): ?>
                    <p class="text-muted text-center">Tidak ada data</p>
                    <?php else: ?>
                    <div class="row">
                        <?php foreach ($statusCucian as $s): ?>
                        <div class="col-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center p-3 rounded" style="background: #f8fafc;">
                                <span class="badge bg-<?= getStatusBadge($s['status_cucian']) ?>"><?= ucfirst($s['status_cucian']) ?></span>
                                <span class="fs-4 fw-bold"><?= $s['total'] ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Additional Info -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Ringkasan</h5>
                </div>
                <div class="card-body">
                    <table class="table table-bordered">
                        <tr>
                            <td width="50%">Total Pendapatan (Lunas)</td>
                            <td class="fw-bold text-success"><?= formatRupiah($pendapatan['total']) ?></td>
                        </tr>
                        <tr>
                            <td>Piutang (Belum Lunas)</td>
                            <td class="fw-bold text-warning"><?= formatRupiah($belumBayar['total']) ?></td>
                        </tr>
                        <tr>
                            <td>Total Pengeluaran</td>
                            <td class="fw-bold text-danger"><?= formatRupiah($pengeluaran['total']) ?></td>
                        </tr>
                        <tr class="table-primary">
                            <td><strong>Laba Bersih</strong></td>
                            <td class="fw-bold fs-5 <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= formatRupiah($profit) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function togglePeriode(val) {
    document.getElementById('inputHari').style.display = val === 'hari' ? '' : 'none';
    document.getElementById('inputBulan').style.display = val === 'bulan' ? '' : 'none';
    document.getElementById('inputTahun').style.display = val === 'tahun' ? '' : 'none';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
