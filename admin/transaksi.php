<?php
/**
 * Daftar Transaksi - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Transaksi';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'update_status') {
        $id = intval($_POST['id']);
        $status_cucian = escape($_POST['status_cucian']);
        
        $updateSql = "UPDATE transaksi SET status_cucian = '$status_cucian'";
        if ($status_cucian === 'selesai') {
            $updateSql .= ", tanggal_selesai = CURDATE()";
        } elseif ($status_cucian === 'diambil') {
            $updateSql .= ", tanggal_diambil = CURDATE()";
        }
        $updateSql .= " WHERE id = $id";
        query($updateSql);
        
        setFlash('success', 'Status cucian berhasil diupdate!');
        redirect(BASE_URL . '/admin/transaksi.php?action=view&id=' . $id);
    }
    
    if ($postAction === 'bayar') {
        $id = intval($_POST['id']);
        $uang_bayar = floatval($_POST['uang_bayar']);
        $status_pembayaran = escape($_POST['status_pembayaran']);
        
        $trx = getRow("SELECT total_bayar FROM transaksi WHERE id = $id");
        $kembalian = $uang_bayar - $trx['total_bayar'];
        if ($kembalian < 0) $kembalian = 0;
        
        query("UPDATE transaksi SET uang_bayar = $uang_bayar, kembalian = $kembalian, status_pembayaran = '$status_pembayaran' WHERE id = $id");
        
        setFlash('success', 'Pembayaran berhasil diupdate!');
        redirect(BASE_URL . '/admin/transaksi.php?action=view&id=' . $id);
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        query("DELETE FROM transaksi WHERE id = $id");
        setFlash('success', 'Transaksi berhasil dihapus!');
        redirect(BASE_URL . '/admin/transaksi.php');
    }
}

// View single transaction
if ($action === 'view' && $id > 0) {
    $transaksi = getRow("
        SELECT t.*, p.nama as pelanggan_nama, p.no_telp as pelanggan_telp, p.alamat as pelanggan_alamat, u.nama as kasir_nama
        FROM transaksi t
        LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
        LEFT JOIN users u ON t.user_id = u.id
        WHERE t.id = $id
    ");
    
    if (!$transaksi) {
        setFlash('error', 'Transaksi tidak ditemukan!');
        redirect(BASE_URL . '/admin/transaksi.php');
    }
    
    $details = getRows("
        SELECT dt.*, l.nama as layanan_nama, l.satuan
        FROM detail_transaksi dt
        LEFT JOIN layanan l ON dt.layanan_id = l.id
        WHERE dt.transaksi_id = $id
    ");
}

// Filters
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$tanggal = $_GET['tanggal'] ?? '';

$whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (t.no_nota LIKE '%$search%' OR p.nama LIKE '%$search%')";
}
if ($status) {
    $whereClause .= " AND t.status_cucian = '$status'";
}
if ($tanggal) {
    $whereClause .= " AND t.tanggal_masuk = '$tanggal'";
}

// Get transactions
$transaksiList = getRows("
    SELECT t.*, p.nama as pelanggan_nama
    FROM transaksi t
    LEFT JOIN pelanggan p ON t.pelanggan_id = p.id
    $whereClause
    ORDER BY t.created_at DESC
");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <?php if ($action === 'list'): ?>
    
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Transaksi</h1>
            <p class="text-muted mb-0">Kelola semua transaksi laundry</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/transaksi_baru.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Transaksi Baru
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Filters -->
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
                <div class="col-md-2">
                    <input type="date" name="tanggal" class="form-control" value="<?= $tanggal ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Filter</button>
                    <?php if ($search || $status || $tanggal): ?>
                    <a href="?" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Table -->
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
                            <th>Status Cucian</th>
                            <th>Pembayaran</th>
                            <th width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transaksiList)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Tidak ada data transaksi</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($transaksiList as $t): ?>
                        <tr>
                            <td><strong><?= $t['no_nota'] ?></strong></td>
                            <td><?= formatTanggal($t['tanggal_masuk'], 'short') ?></td>
                            <td><?= htmlspecialchars($t['pelanggan_nama'] ?? 'Umum') ?></td>
                            <td class="fw-bold"><?= formatRupiah($t['total_bayar']) ?></td>
                            <td>
                                <span class="badge bg-<?= getStatusBadge($t['status_cucian']) ?>">
                                    <?= ucfirst($t['status_cucian']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= getStatusBadge($t['status_pembayaran']) ?>">
                                    <?= ucfirst(str_replace('_', ' ', $t['status_pembayaran'])) ?>
                                </span>
                            </td>
                            <td>
                                <a href="?action=view&id=<?= $t['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus transaksi ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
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
            <a href="<?= BASE_URL ?>/admin/transaksi.php" class="btn btn-outline-secondary me-2">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <a href="<?= BASE_URL ?>/nota.php?id=<?= $transaksi['id'] ?>" class="btn btn-success me-2" target="_blank">
                <i class="bi bi-receipt me-1"></i> Cetak Nota
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer me-1"></i> Print
            </button>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Transaction Info -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Informasi Transaksi</h5>
                    <div>
                        <span class="badge bg-<?= getStatusBadge($transaksi['status_cucian']) ?> fs-6">
                            <?= ucfirst($transaksi['status_cucian']) ?>
                        </span>
                        <span class="badge bg-<?= getStatusBadge($transaksi['status_pembayaran']) ?> fs-6">
                            <?= ucfirst(str_replace('_', ' ', $transaksi['status_pembayaran'])) ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="text-muted" width="40%">No. Nota</td>
                                    <td><strong><?= $transaksi['no_nota'] ?></strong></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Pelanggan</td>
                                    <td><?= htmlspecialchars($transaksi['pelanggan_nama'] ?? 'Umum') ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">No. Telp</td>
                                    <td>
                                        <?php if ($transaksi['pelanggan_telp']): ?>
                                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $transaksi['pelanggan_telp']) ?>" target="_blank" class="text-success">
                                            <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($transaksi['pelanggan_telp']) ?>
                                        </a>
                                        <?php else: ?>
                                        -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Kasir</td>
                                    <td><?= htmlspecialchars($transaksi['kasir_nama']) ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td class="text-muted" width="40%">Tanggal Masuk</td>
                                    <td><?= formatTanggal($transaksi['tanggal_masuk']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Est. Selesai</td>
                                    <td><?= formatTanggal($transaksi['tanggal_selesai']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tanggal Diambil</td>
                                    <td><?= $transaksi['tanggal_diambil'] ? formatTanggal($transaksi['tanggal_diambil']) : '-' ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Detail Items -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Detail Layanan</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($details as $d): ?>
                            <tr>
                                <td><?= htmlspecialchars($d['layanan_nama'] ?? 'Layanan dihapus') ?></td>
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
                                <td colspan="3" class="text-end fw-bold">Total Bayar</td>
                                <td class="text-end fw-bold fs-5"><?= formatRupiah($transaksi['total_bayar']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Right Column - Actions -->
        <div class="col-lg-4">
            <!-- Update Status -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Update Status Cucian</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="id" value="<?= $transaksi['id'] ?>">
                        <div class="mb-3">
                            <select name="status_cucian" class="form-select">
                                <option value="antrian" <?= $transaksi['status_cucian'] === 'antrian' ? 'selected' : '' ?>>Antrian</option>
                                <option value="proses" <?= $transaksi['status_cucian'] === 'proses' ? 'selected' : '' ?>>Proses</option>
                                <option value="selesai" <?= $transaksi['status_cucian'] === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                                <option value="diambil" <?= $transaksi['status_cucian'] === 'diambil' ? 'selected' : '' ?>>Diambil</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Update Status</button>
                    </form>
                </div>
            </div>
            
            <!-- Payment -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Pembayaran</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-3">
                        <tr>
                            <td>Total Bayar</td>
                            <td class="text-end fw-bold"><?= formatRupiah($transaksi['total_bayar']) ?></td>
                        </tr>
                        <tr>
                            <td>Uang Diterima</td>
                            <td class="text-end"><?= formatRupiah($transaksi['uang_bayar']) ?></td>
                        </tr>
                        <tr>
                            <td>Kembalian</td>
                            <td class="text-end text-success"><?= formatRupiah($transaksi['kembalian']) ?></td>
                        </tr>
                    </table>
                    
                    <?php if ($transaksi['status_pembayaran'] !== 'lunas'): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="bayar">
                        <input type="hidden" name="id" value="<?= $transaksi['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Uang Diterima</label>
                            <input type="number" name="uang_bayar" class="form-control" value="<?= $transaksi['total_bayar'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status_pembayaran" class="form-select">
                                <option value="dp">DP</option>
                                <option value="lunas" selected>Lunas</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Proses Pembayaran</button>
                    </form>
                    <?php else: ?>
                    <div class="alert alert-success mb-0">
                        <i class="bi bi-check-circle me-2"></i>Pembayaran Lunas
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- WhatsApp Notification -->
            <?php if ($transaksi['pelanggan_telp']): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Notifikasi WhatsApp</h5>
                </div>
                <div class="card-body">
                    <?php
                    $waMessage = "Halo " . ($transaksi['pelanggan_nama'] ?? 'Pelanggan') . ",\n\n";
                    $waMessage .= "Cucian Anda dengan nota *" . $transaksi['no_nota'] . "* ";
                    if ($transaksi['status_cucian'] === 'selesai') {
                        $waMessage .= "sudah *SELESAI* dan siap diambil.\n\n";
                    } else {
                        $waMessage .= "sedang dalam status *" . strtoupper($transaksi['status_cucian']) . "*.\n\n";
                    }
                    $waMessage .= "Total: " . formatRupiah($transaksi['total_bayar']) . "\n";
                    $waMessage .= "Status Bayar: " . ucfirst(str_replace('_', ' ', $transaksi['status_pembayaran'])) . "\n\n";
                    $waMessage .= "Terima kasih,\n" . getSetting('nama_usaha');
                    ?>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $transaksi['pelanggan_telp']) ?>?text=<?= urlencode($waMessage) ?>" 
                       class="btn btn-success w-100" target="_blank">
                        <i class="bi bi-whatsapp me-2"></i>Kirim Notifikasi
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
