<?php
/**
 * Daftar Transaksi - Kasir
 */

require_once __DIR__ . '/../config/config.php';
checkRole('kasir');

$pageTitle = 'Transaksi';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'update_status') {
        $id = intval($_POST['id']);
        $status_cucian = escape($_POST['status_cucian']);
        
        $updateSql = "UPDATE transaksi SET status_cucian = '$status_cucian'";
        if ($status_cucian === 'selesai') $updateSql .= ", tanggal_selesai = CURDATE()";
        elseif ($status_cucian === 'diambil') $updateSql .= ", tanggal_diambil = CURDATE()";
        $updateSql .= " WHERE id = $id";
        query($updateSql);
        
        setFlash('success', 'Status berhasil diupdate!');
        redirect(BASE_URL . '/kasir/transaksi.php?action=view&id=' . $id);
    }
    
    if ($postAction === 'bayar') {
        $id = intval($_POST['id']);
        $uang_bayar = floatval($_POST['uang_bayar']);
        $status_pembayaran = escape($_POST['status_pembayaran']);
        
        $trx = getRow("SELECT total_bayar FROM transaksi WHERE id = $id");
        $kembalian = max(0, $uang_bayar - $trx['total_bayar']);
        
        query("UPDATE transaksi SET uang_bayar = $uang_bayar, kembalian = $kembalian, status_pembayaran = '$status_pembayaran' WHERE id = $id");
        
        setFlash('success', 'Pembayaran berhasil!');
        redirect(BASE_URL . '/kasir/transaksi.php?action=view&id=' . $id);
    }
}

if ($action === 'view' && $id > 0) {
    $transaksi = getRow("
        SELECT t.*, p.nama as pelanggan_nama, p.no_telp as pelanggan_telp, u.nama as kasir_nama
        FROM transaksi t
        LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.id = $id
    ");
    
    if (!$transaksi) {
        setFlash('error', 'Transaksi tidak ditemukan!');
        redirect(BASE_URL . '/kasir/transaksi.php');
    }
    
    $details = getRows("
        SELECT dt.*, l.nama as layanan_nama, l.satuan
        FROM detail_transaksi dt
        LEFT JOIN layanan l ON dt.layanan_id = l.id
        WHERE dt.transaksi_id = $id
    ");
}

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$whereClause = "WHERE 1=1";
if ($search) $whereClause .= " AND (t.no_nota LIKE '%$search%' OR p.nama LIKE '%$search%')";
if ($status) $whereClause .= " AND t.status_cucian = '$status'";

$transaksiList = getRows("
    SELECT t.*, p.nama as pelanggan_nama
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    $whereClause
    ORDER BY t.created_at DESC
    LIMIT 100
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_kasir.php';
?>

<div class="main-content">
    <?php if ($action === 'list'): ?>
    
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Transaksi</h1>
        </div>
        <a href="<?= BASE_URL ?>/kasir/transaksi_baru.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Transaksi Baru
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Cari nota/pelanggan..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="antrian" <?= $status === 'antrian' ? 'selected' : '' ?>>Antrian</option>
                        <option value="proses" <?= $status === 'proses' ? 'selected' : '' ?>>Proses</option>
                        <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                        <option value="diambil" <?= $status === 'diambil' ? 'selected' : '' ?>>Diambil</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <?php if ($search || $status): ?>
                    <a href="?" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No. Nota</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Bayar</th>
                            <th width="80">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiList)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data</td></tr>
                        <?php else: ?>
                        <?php foreach ($transaksiList as $t): ?>
                        <tr>
                            <td><strong><?= $t['no_nota'] ?></strong></td>
                            <td><?= formatTanggal($t['tanggal_masuk'], 'short') ?></td>
                            <td><?= htmlspecialchars($t['pelanggan_nama'] ?? 'Umum') ?></td>
                            <td class="fw-bold"><?= formatRupiah($t['total_bayar']) ?></td>
                            <td><span class="badge bg-<?= getStatusBadge($t['status_cucian']) ?>"><?= ucfirst($t['status_cucian']) ?></span></td>
                            <td><span class="badge bg-<?= getStatusBadge($t['status_pembayaran']) ?>"><?= ucfirst(str_replace('_', ' ', $t['status_pembayaran'])) ?></span></td>
                            <td>
                                <a href="?action=view&id=<?= $t['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php elseif ($action === 'view' && $transaksi): ?>
    
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Detail Transaksi</h1>
            <p class="text-muted mb-0">No. Nota: <strong><?= $transaksi['no_nota'] ?></strong></p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/kasir/transaksi.php" class="btn btn-outline-secondary me-2"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
            <a href="<?= BASE_URL ?>/nota.php?id=<?= $transaksi['id'] ?>" class="btn btn-success me-2" target="_blank"><i class="bi bi-receipt me-1"></i> Nota</a>
            <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer me-1"></i> Print</button>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="mb-0">Informasi</h5>
                    <div>
                        <span class="badge bg-<?= getStatusBadge($transaksi['status_cucian']) ?> fs-6"><?= ucfirst($transaksi['status_cucian']) ?></span>
                        <span class="badge bg-<?= getStatusBadge($transaksi['status_pembayaran']) ?> fs-6"><?= ucfirst(str_replace('_', ' ', $transaksi['status_pembayaran'])) ?></span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Pelanggan:</strong> <?= htmlspecialchars($transaksi['pelanggan_nama'] ?? 'Umum') ?></p>
                            <p><strong>Tanggal Masuk:</strong> <?= formatTanggal($transaksi['tanggal_masuk']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Est. Selesai:</strong> <?= formatTanggal($transaksi['tanggal_selesai']) ?></p>
                            <p><strong>Kasir:</strong> <?= htmlspecialchars($transaksi['kasir_nama']) ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Detail Layanan</h5></div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                            <tr>
                                <td><?= htmlspecialchars($d['layanan_nama'] ?? '-') ?></td>
                                <td class="text-center"><?= $d['jumlah'] ?> <?= $d['satuan'] ?></td>
                                <td class="text-end"><?= formatRupiah($d['harga']) ?></td>
                                <td class="text-end"><?= formatRupiah($d['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end">Subtotal</td>
                                <td class="text-end"><?= formatRupiah($transaksi['total_harga']) ?></td>
                            </tr>
                            <?php if ($transaksi['diskon'] > 0): ?>
                            <tr>
                                <td colspan="3" class="text-end">Diskon</td>
                                <td class="text-end text-danger">-<?= formatRupiah($transaksi['diskon']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-primary">
                                <td colspan="3" class="text-end fw-bold">Total</td>
                                <td class="text-end fw-bold fs-5"><?= formatRupiah($transaksi['total_bayar']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Update Status</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $transaksi['id'] ?>">
                        <select name="status_cucian" class="form-select mb-3">
                            <option value="antrian" <?= $transaksi['status_cucian'] === 'antrian' ? 'selected' : '' ?>>Antrian</option>
                            <option value="proses" <?= $transaksi['status_cucian'] === 'proses' ? 'selected' : '' ?>>Proses</option>
                            <option value="selesai" <?= $transaksi['status_cucian'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="diambil" <?= $transaksi['status_cucian'] === 'diambil' ? 'selected' : '' ?>>Diambil</option>
                        </select>
                        <button type="submit" class="btn btn-primary w-100">Update</button>
                    </form>
                </div>
            </div>
            
            <?php if ($transaksi['status_pembayaran'] !== 'lunas'): ?>
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">Pembayaran</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="bayar">
                        <input type="hidden" name="id" value="<?= $transaksi['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Uang Diterima</label>
                            <input type="number" name="uang_bayar" class="form-control" value="<?= $transaksi['total_bayar'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <select name="status_pembayaran" class="form-select">
                                <option value="dp">DP</option>
                                <option value="lunas" selected>Lunas</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Bayar</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($transaksi['pelanggan_telp']): ?>
            <div class="card">
                <div class="card-body">
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $transaksi['pelanggan_telp']) ?>?text=Halo, cucian Anda dengan nota <?= $transaksi['no_nota'] ?> sudah <?= $transaksi['status_cucian'] ?>." class="btn btn-success w-100" target="_blank">
                        <i class="bi bi-whatsapp me-2"></i>Kirim WhatsApp
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
