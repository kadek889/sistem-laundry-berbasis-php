<?php
/**
 * Cetak Nota - Sistem Laundry
 */

require_once __DIR__ . '/config/config.php';

if (!isLoggedIn()) {
    redirect(BASE_URL . '/login.php');
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$id) {
    die('ID transaksi tidak valid');
}

$transaksi = getRow("
    SELECT t.*, p.nama as pelanggan_nama, p.no_telp as pelanggan_telp, p.alamat as pelanggan_alamat, u.nama as kasir_nama
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    LEFT JOIN users u ON t.user_id = u.id
    WHERE t.id = $id
");

if (!$transaksi) {
    die('Transaksi tidak ditemukan');
}

$details = getRows("
    SELECT dt.*, l.nama as layanan_nama, l.satuan
    FROM detail_transaksi dt
    LEFT JOIN layanan l ON dt.layanan_id = l.id
    WHERE dt.transaksi_id = $id
");

$namaUsaha = getSetting('nama_usaha') ?? 'Laundry';
$alamatUsaha = getSetting('alamat') ?? '';
$teleponUsaha = getSetting('telepon') ?? '';
$footerNota = getSetting('footer_nota') ?? 'Terima kasih!';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota #<?= $transaksi['no_nota'] ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.4;
            padding: 10px;
            max-width: 300px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .header h1 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 10px;
        }
        
        .info {
            margin-bottom: 10px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
        }
        
        .divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
        
        .items table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .items th, .items td {
            text-align: left;
            padding: 3px 0;
        }
        
        .items th:last-child, .items td:last-child {
            text-align: right;
        }
        
        .totals {
            margin-top: 10px;
        }
        
        .totals .row {
            display: flex;
            justify-content: space-between;
            padding: 2px 0;
        }
        
        .totals .total-row {
            font-weight: bold;
            font-size: 14px;
            border-top: 1px dashed #000;
            padding-top: 5px;
            margin-top: 5px;
        }
        
        .footer {
            text-align: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px dashed #000;
        }
        
        .footer p {
            margin-bottom: 5px;
        }
        
        .status {
            display: inline-block;
            padding: 2px 8px;
            border: 1px solid #000;
            margin: 5px 0;
            font-weight: bold;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 10px 30px; font-size: 14px; cursor: pointer;">
            🖨️ Cetak Nota
        </button>
        <button onclick="window.close()" style="padding: 10px 30px; font-size: 14px; cursor: pointer; margin-left: 10px;">
            ✕ Tutup
        </button>
    </div>
    
    <div class="header">
        <h1><?= strtoupper(htmlspecialchars($namaUsaha)) ?></h1>
        <p><?= htmlspecialchars($alamatUsaha) ?></p>
        <p>Telp: <?= htmlspecialchars($teleponUsaha) ?></p>
    </div>
    
    <div class="info">
        <div class="info-row">
            <span>No. Nota</span>
            <span><strong><?= $transaksi['no_nota'] ?></strong></span>
        </div>
        <div class="info-row">
            <span>Tanggal</span>
            <span><?= formatTanggal($transaksi['tanggal_masuk'], 'short') ?></span>
        </div>
        <div class="info-row">
            <span>Pelanggan</span>
            <span><?= htmlspecialchars($transaksi['pelanggan_nama'] ?? 'Umum') ?></span>
        </div>
        <?php if ($transaksi['pelanggan_telp']): ?>
        <div class="info-row">
            <span>Telp</span>
            <span><?= htmlspecialchars($transaksi['pelanggan_telp']) ?></span>
        </div>
        <?php endif; ?>
        <div class="info-row">
            <span>Kasir</span>
            <span><?= htmlspecialchars($transaksi['kasir_nama']) ?></span>
        </div>
    </div>
    
    <div class="divider"></div>
    
    <div class="items">
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['layanan_nama']) ?></td>
                    <td><?= $d['jumlah'] ?> <?= $d['satuan'] ?></td>
                    <td><?= number_format($d['subtotal'], 0, ',', '.') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="totals">
        <div class="row">
            <span>Subtotal</span>
            <span>Rp <?= number_format($transaksi['total_harga'], 0, ',', '.') ?></span>
        </div>
        <?php if ($transaksi['diskon'] > 0): ?>
        <div class="row">
            <span>Diskon</span>
            <span>- Rp <?= number_format($transaksi['diskon'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>
        <div class="row total-row">
            <span>TOTAL</span>
            <span>Rp <?= number_format($transaksi['total_bayar'], 0, ',', '.') ?></span>
        </div>
        <?php if ($transaksi['uang_bayar'] > 0): ?>
        <div class="row">
            <span>Bayar</span>
            <span>Rp <?= number_format($transaksi['uang_bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="row">
            <span>Kembali</span>
            <span>Rp <?= number_format($transaksi['kembalian'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="divider"></div>
    
    <div style="text-align: center;">
        <div class="status">
            <?= strtoupper($transaksi['status_cucian']) ?>
        </div>
        <div class="status">
            <?= strtoupper(str_replace('_', ' ', $transaksi['status_pembayaran'])) ?>
        </div>
    </div>
    
    <div class="info" style="margin-top: 10px;">
        <div class="info-row">
            <span>Est. Selesai</span>
            <span><?= formatTanggal($transaksi['tanggal_selesai'], 'short') ?></span>
        </div>
    </div>
    
    <?php if ($transaksi['catatan']): ?>
    <div class="divider"></div>
    <p><strong>Catatan:</strong> <?= htmlspecialchars($transaksi['catatan']) ?></p>
    <?php endif; ?>
    
    <div class="footer">
        <p><?= htmlspecialchars($footerNota) ?></p>
        <p style="font-size: 10px; margin-top: 10px;">
            Dicetak: <?= date('d/m/Y H:i') ?>
        </p>
    </div>
    
    <script>
        // Auto print on load (optional)
        // window.onload = function() { window.print(); }
    </script>
</body>
</html>
