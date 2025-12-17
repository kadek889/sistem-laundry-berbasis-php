<?php
/**
 * Cek Status Cucian - Publik
 */

require_once __DIR__ . '/config/config.php';

$namaUsaha = getSetting('nama_usaha') ?? 'Laundry';
$result = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['nota'])) {
    $nota = escape($_POST['nota'] ?? $_GET['nota'] ?? '');
    
    if (empty($nota)) {
        $error = 'Masukkan nomor nota!';
    } else {
        $result = getRow("
            SELECT t.*, p.nama as pelanggan_nama
            FROM transaksi t
            LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
            WHERE t.no_nota = '$nota'
        ");
        
        if (!$result) {
            $error = 'Nota tidak ditemukan!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Status - <?= htmlspecialchars($namaUsaha) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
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
        
        .container {
            max-width: 500px;
        }
        
        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 20px 20px 0 0 !important;
            padding: 30px;
            text-align: center;
        }
        
        .card-header h4 {
            margin: 0;
            font-weight: 700;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 15px;
            font-size: 1.1rem;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        
        .btn-check-status {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            border-radius: 10px;
            padding: 15px;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .status-badge {
            display: inline-block;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .status-antrian { background: #e2e8f0; color: #475569; }
        .status-proses { background: #fef3c7; color: #92400e; }
        .status-selesai { background: #d1fae5; color: #065f46; }
        .status-diambil { background: #dbeafe; color: #1e40af; }
        
        .result-card {
            background: #f8fafc;
            border-radius: 15px;
            padding: 25px;
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .back-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-search fs-1 mb-2 d-block"></i>
                <h4>Cek Status Cucian</h4>
                <p class="mb-0 opacity-75"><?= htmlspecialchars($namaUsaha) ?></p>
            </div>
            <div class="card-body">
                <?php if (!$result): ?>
                
                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label">Masukkan Nomor Nota</label>
                        <input type="text" name="nota" class="form-control" placeholder="NT20241217XXXX" required autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary btn-check-status w-100">
                        <i class="bi bi-search me-2"></i>Cek Status
                    </button>
                </form>
                
                <?php else: ?>
                
                <div class="text-center mb-4">
                    <p class="text-muted mb-2">Status Cucian Anda:</p>
                    <div class="status-badge status-<?= $result['status_cucian'] ?>">
                        <?php
                        $statusText = [
                            'antrian' => '📋 ANTRIAN',
                            'proses' => '🔄 SEDANG DIPROSES',
                            'selesai' => '✅ SELESAI',
                            'diambil' => '📦 SUDAH DIAMBIL'
                        ];
                        echo $statusText[$result['status_cucian']] ?? strtoupper($result['status_cucian']);
                        ?>
                    </div>
                </div>
                
                <div class="result-card">
                    <div class="info-item">
                        <span class="text-muted">No. Nota</span>
                        <strong><?= $result['no_nota'] ?></strong>
                    </div>
                    <div class="info-item">
                        <span class="text-muted">Pelanggan</span>
                        <span><?= htmlspecialchars($result['pelanggan_nama'] ?? 'Umum') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="text-muted">Tanggal Masuk</span>
                        <span><?= formatTanggal($result['tanggal_masuk']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="text-muted">Est. Selesai</span>
                        <span><?= formatTanggal($result['tanggal_selesai']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="text-muted">Total</span>
                        <strong class="text-primary"><?= formatRupiah($result['total_bayar']) ?></strong>
                    </div>
                    <div class="info-item">
                        <span class="text-muted">Pembayaran</span>
                        <span class="badge bg-<?= getStatusBadge($result['status_pembayaran']) ?>">
                            <?= ucfirst(str_replace('_', ' ', $result['status_pembayaran'])) ?>
                        </span>
                    </div>
                </div>
                
                <?php if ($result['status_cucian'] === 'selesai'): ?>
                <div class="alert alert-success mt-4 mb-0">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Cucian Anda sudah selesai!</strong><br>
                    Silakan ambil di outlet kami.
                </div>
                <?php endif; ?>
                
                <div class="text-center mt-4">
                    <a href="<?= BASE_URL ?>/cek-status.php" class="back-link">
                        <i class="bi bi-arrow-left me-1"></i>Cek Nota Lain
                    </a>
                </div>
                
                <?php endif; ?>
            </div>
        </div>
        
        <p class="text-center mt-4">
            <a href="<?= BASE_URL ?>/" class="back-link">
                <i class="bi bi-house me-1"></i>Kembali ke Beranda
            </a>
        </p>
    </div>
</body>
</html>
