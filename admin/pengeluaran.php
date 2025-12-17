<?php
/**
 * Pengeluaran - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Pengeluaran';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $tanggal = escape($_POST['tanggal']);
        $kategori = escape($_POST['kategori']);
        $keterangan = escape($_POST['keterangan']);
        $jumlah = floatval($_POST['jumlah']);
        
        query("INSERT INTO pengeluaran (tanggal, kategori, keterangan, jumlah, user_id) VALUES ('$tanggal', '$kategori', '$keterangan', $jumlah, {$_SESSION['user_id']})");
        setFlash('success', 'Pengeluaran berhasil ditambahkan!');
        redirect(BASE_URL . '/admin/pengeluaran.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $tanggal = escape($_POST['tanggal']);
        $kategori = escape($_POST['kategori']);
        $keterangan = escape($_POST['keterangan']);
        $jumlah = floatval($_POST['jumlah']);
        
        query("UPDATE pengeluaran SET tanggal = '$tanggal', kategori = '$kategori', keterangan = '$keterangan', jumlah = $jumlah WHERE id = $id");
        setFlash('success', 'Pengeluaran berhasil diupdate!');
        redirect(BASE_URL . '/admin/pengeluaran.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        query("DELETE FROM pengeluaran WHERE id = $id");
        setFlash('success', 'Pengeluaran berhasil dihapus!');
        redirect(BASE_URL . '/admin/pengeluaran.php');
    }
}

// Filters
$bulan = $_GET['bulan'] ?? date('Y-m');
$kategori = $_GET['kategori'] ?? '';

$whereClause = "WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan'";
if ($kategori) {
    $whereClause .= " AND kategori = '$kategori'";
}

$pengeluaranList = getRows("SELECT * FROM pengeluaran $whereClause ORDER BY tanggal DESC, created_at DESC");

// Total
$totalPengeluaran = getRow("SELECT COALESCE(SUM(jumlah), 0) as total FROM pengeluaran $whereClause");

// Categories
$kategoris = ['Operasional', 'Gaji', 'Listrik & Air', 'Perlengkapan', 'Maintenance', 'Lainnya'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Pengeluaran</h1>
            <p class="text-muted mb-0">Kelola pengeluaran usaha</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="bi bi-plus-lg me-1"></i> Tambah Pengeluaran
        </button>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="stat-card danger">
                <div class="stat-value"><?= formatRupiah($totalPengeluaran['total']) ?></div>
                <div class="stat-label">Total Pengeluaran Bulan Ini</div>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-body py-3">
            <form method="GET" class="row g-3 align-items-center">
                <div class="col-md-3">
                    <input type="month" name="bulan" class="form-control" value="<?= $bulan ?>">
                </div>
                <div class="col-md-3">
                    <select name="kategori" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategoris as $k): ?>
                        <option value="<?= $k ?>" <?= $kategori === $k ? 'selected' : '' ?>><?= $k ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Filter</button>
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
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Jumlah</th>
                            <th width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pengeluaranList)): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Tidak ada data</td></tr>
                        <?php else: ?>
                        <?php foreach ($pengeluaranList as $p): ?>
                        <tr>
                            <td><?= formatTanggal($p['tanggal']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($p['kategori'] ?? '') ?></span></td>
                            <td><?= htmlspecialchars($p['keterangan'] ?? '') ?></td>
                            <td class="fw-bold text-danger"><?= formatRupiah($p['jumlah']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editData(<?= htmlspecialchars(json_encode($p)) ?>)"><i class="bi bi-pencil"></i></button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus?')">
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
                    <h5 class="modal-title">Tambah Pengeluaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-select" required>
                            <?php foreach ($kategoris as $k): ?>
                            <option value="<?= $k ?>"><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah (Rp)</label>
                        <input type="number" name="jumlah" class="form-control" required min="0">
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
                    <h5 class="modal-title">Edit Pengeluaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" id="edit_tanggal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" id="edit_kategori" class="form-select" required>
                            <?php foreach ($kategoris as $k): ?>
                            <option value="<?= $k ?>"><?= $k ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="edit_keterangan" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah (Rp)</label>
                        <input type="number" name="jumlah" id="edit_jumlah" class="form-control" required min="0">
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
function editData(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_tanggal').value = data.tanggal;
    document.getElementById('edit_kategori').value = data.kategori;
    document.getElementById('edit_keterangan').value = data.keterangan;
    document.getElementById('edit_jumlah').value = data.jumlah;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>