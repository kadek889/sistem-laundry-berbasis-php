<?php
/**
 * Manajemen Pelanggan - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Pelanggan';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $kode = generateKodePelanggan();
        $nama = escape($_POST['nama']);
        $no_telp = escape($_POST['no_telp']);
        $email = escape($_POST['email']);
        $alamat = escape($_POST['alamat']);
        
        query("INSERT INTO pelanggan (kode, nama, no_telp, email, alamat) VALUES ('$kode', '$nama', '$no_telp', '$email', '$alamat')");
        setFlash('success', 'Pelanggan berhasil ditambahkan!');
        redirect(BASE_URL . '/admin/pelanggan.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $nama = escape($_POST['nama']);
        $no_telp = escape($_POST['no_telp']);
        $email = escape($_POST['email']);
        $alamat = escape($_POST['alamat']);
        
        query("UPDATE pelanggan SET nama = '$nama', no_telp = '$no_telp', email = '$email', alamat = '$alamat' WHERE id = $id");
        setFlash('success', 'Pelanggan berhasil diupdate!');
        redirect(BASE_URL . '/admin/pelanggan.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        query("DELETE FROM pelanggan WHERE id = $id");
        setFlash('success', 'Pelanggan berhasil dihapus!');
        redirect(BASE_URL . '/admin/pelanggan.php');
    }
}

// Get data for edit
$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("SELECT * FROM pelanggan WHERE id = $id");
}

// Search & filter
$search = $_GET['search'] ?? '';
$whereClause = "WHERE 1=1";
if ($search) {
    $whereClause .= " AND (nama LIKE '%$search%' OR kode LIKE '%$search%' OR no_telp LIKE '%$search%')";
}

// Get all pelanggan
$pelanggan = getRows("SELECT * FROM pelanggan $whereClause ORDER BY created_at DESC");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Pelanggan</h1>
            <p class="text-muted mb-0">Kelola data pelanggan</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan
        </button>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Search -->
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Cari nama, kode, no telp..." value="<?= htmlspecialchars($search) ?>">
                    </div>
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
    
    <!-- Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>No. Telepon</th>
                            <th>Email</th>
                            <th>Alamat</th>
                            <th>Transaksi</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pelanggan)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data pelanggan</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($pelanggan as $p): ?>
                        <?php $totalTrx = countRows("SELECT id FROM transaksi WHERE pelanggan_id = " . $p['id']); ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $p['kode'] ?></span></td>
                            <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                            <td>
                                <?php if ($p['no_telp']): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p['no_telp']) ?>" target="_blank" class="text-success">
                                    <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($p['no_telp']) ?>
                                </a>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['email'] ?? '-') ?></td>
                            <td><?= htmlspecialchars(substr($p['alamat'] ?? '-', 0, 30)) ?><?= strlen($p['alamat'] ?? '') > 30 ? '...' : '' ?></td>
                            <td><span class="badge bg-info"><?= $totalTrx ?> transaksi</span></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editPelanggan(<?= htmlspecialchars(json_encode($p)) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus pelanggan ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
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
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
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

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telp" id="edit_no_telp" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editPelanggan(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_no_telp').value = data.no_telp || '';
    document.getElementById('edit_email').value = data.email || '';
    document.getElementById('edit_alamat').value = data.alamat || '';
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
