<?php
/**
 * Pelanggan - Kasir
 */

require_once __DIR__ . '/../config/config.php';
checkRole('kasir');

$pageTitle = 'Pelanggan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $kode = generateKodePelanggan();
        $nama = escape($_POST['nama']);
        $no_telp = escape($_POST['no_telp']);
        $alamat = escape($_POST['alamat']);
        
        query("INSERT INTO pelanggan (kode, nama, no_telp, alamat) VALUES ('$kode', '$nama', '$no_telp', '$alamat')");
        setFlash('success', 'Pelanggan berhasil ditambahkan!');
        redirect(BASE_URL . '/kasir/pelanggan.php');
    }
}

$search = $_GET['search'] ?? '';
$whereClause = $search ? "WHERE nama LIKE '%$search%' OR kode LIKE '%$search%' OR no_telp LIKE '%$search%'" : "";

$pelanggan = getRows("SELECT * FROM pelanggan $whereClause ORDER BY created_at DESC");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_kasir.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Pelanggan</h1>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
        </button>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama, kode, telp..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <?php if ($search): ?>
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
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>No. Telepon</th>
                            <th>Alamat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pelanggan)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Tidak ada data</td></tr>
                        <?php else: ?>
                        <?php foreach ($pelanggan as $p): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $p['kode'] ?></span></td>
                            <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                            <td>
                                <?php if ($p['no_telp']): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_telp']) ?>" target="_blank" class="text-success">
                                    <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($p['no_telp']) ?>
                                </a>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['alamat'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
