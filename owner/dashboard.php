<?php
/**
 * Owner Dashboard
 * Sistem Informasi Manajemen Laundry
 */

require_once __DIR__ . '/../config/config.php';
checkRole('owner');

$pageTitle = 'Dashboard Owner';

// Date filters
$startDate = $_GET['start'] ?? date('Y-m-01');
$endDate = $_GET['end'] ?? date('Y-m-d');

// Income statistics
$todayIncome = getRow("SELECT COALESCE(SUM(paid_amount), 0) as total FROM transactions WHERE DATE(transaction_date) = CURDATE() AND payment_status IN ('dp', 'lunas')")['total'];

$monthIncome = getRow("SELECT COALESCE(SUM(paid_amount), 0) as total FROM transactions WHERE DATE_FORMAT(transaction_date, '%Y-%m') = '" . date('Y-m') . "' AND payment_status IN ('dp', 'lunas')")['total'];

$periodIncome = getRow("SELECT COALESCE(SUM(paid_amount), 0) as total FROM transactions WHERE DATE(transaction_date) BETWEEN '$startDate' AND '$endDate' AND payment_status IN ('dp', 'lunas')")['total'];

$totalTransactions = countRows("SELECT id FROM transactions WHERE DATE(transaction_date) BETWEEN '$startDate' AND '$endDate'");

// Daily income for chart (last 7 days)
$dailyIncome = getRows("
    SELECT DATE(transaction_date) as date, COALESCE(SUM(paid_amount), 0) as total
    FROM transactions 
    WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    AND payment_status IN ('dp', 'lunas')
    GROUP BY DATE(transaction_date)
    ORDER BY date
");

// Top services
$topServices = getRows("
    SELECT td.service_name, SUM(td.quantity) as qty, SUM(td.subtotal) as total
    FROM transaction_details td
    JOIN transactions t ON td.transaction_id = t.id
    WHERE DATE(t.transaction_date) BETWEEN '$startDate' AND '$endDate'
    GROUP BY td.service_name
    ORDER BY total DESC
    LIMIT 5
");

// Recent large transactions
$largeTransactions = getRows("
    SELECT t.*, c.name as customer_name
    FROM transactions t
    JOIN customers c ON t.customer_id = c.id
    WHERE DATE(t.transaction_date) BETWEEN '$startDate' AND '$endDate'
    ORDER BY t.total DESC
    LIMIT 10
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_owner.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Dashboard Owner</h1>
        </div>
        <span class="text-muted"><?= formatTanggal(date('Y-m-d'), 'full') ?></span>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Date Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" class="form-control" name="start" value="<?= $startDate ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" class="form-control" name="end" value="<?= $endDate ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card success">
                <div class="stat-value"><?= formatRupiah($todayIncome, false) ?></div>
                <div class="stat-label">Pendapatan Hari Ini</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card primary">
                <div class="stat-value"><?= formatRupiah($monthIncome, false) ?></div>
                <div class="stat-label">Pendapatan Bulan Ini</div>
                <i class="bi bi-graph-up stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card info">
                <div class="stat-value"><?= formatRupiah($periodIncome, false) ?></div>
                <div class="stat-label">Periode Dipilih</div>
                <i class="bi bi-calendar-check stat-icon"></i>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card warning">
                <div class="stat-value"><?= $totalTransactions ?></div>
                <div class="stat-label">Total Transaksi</div>
                <i class="bi bi-receipt stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Income Chart -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Pendapatan 7 Hari Terakhir</h5>
                </div>
                <div class="card-body">
                    <canvas id="incomeChart" height="100"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Top Services -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-trophy me-2"></i>Layanan Terlaris</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($topServices)): ?>
                    <div class="text-center py-4 text-muted">Tidak ada data</div>
                    <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($topServices as $i => $ts): ?>
                        <div class="list-group-item d-flex justify-content-between">
                            <div>
                                <span class="badge bg-primary me-2"><?= $i + 1 ?></span>
                                <?= htmlspecialchars($ts['service_name']) ?>
                            </div>
                            <strong><?= formatRupiah($ts['total']) ?></strong>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Large Transactions -->
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between">
            <h5 class="mb-0"><i class="bi bi-currency-dollar me-2"></i>Transaksi Terbesar</h5>
            <a href="<?= BASE_URL ?>/owner/transactions.php" class="btn btn-sm btn-primary">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Invoice</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($largeTransactions as $trx): ?>
                        <tr>
                            <td class="fw-semibold"><?= $trx['invoice_number'] ?></td>
                            <td><?= formatTanggal($trx['transaction_date'], 'short') ?></td>
                            <td><?= htmlspecialchars($trx['customer_name']) ?></td>
                            <td class="fw-semibold"><?= formatRupiah($trx['total']) ?></td>
                            <td>
                                <span class="badge bg-<?= getStatusBadge($trx['payment_status']) ?>">
                                    <?= getStatusLabel($trx['payment_status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('incomeChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: [<?php foreach ($dailyIncome as $d) echo "'" . date('d/m', strtotime($d['date'])) . "',"; ?>],
        datasets: [{
            label: 'Pendapatan',
            data: [<?php foreach ($dailyIncome as $d) echo $d['total'] . ','; ?>],
            backgroundColor: 'rgba(102, 126, 234, 0.8)',
            borderRadius: 5
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
