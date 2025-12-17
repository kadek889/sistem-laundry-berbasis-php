<?php
/**
 * Manajemen Layanan - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Layanan';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $kode = strtoupper(escape($_POST['kode']));
        $nama = escape($_POST['nama']);
        $harga = floatval($_POST['harga']);
        $satuan = escape($_POST['satuan']);
        $estimasi_hari = intval($_POST['estimasi_hari']);
        $deskripsi = escape($_POST['deskripsi']);
        
        // Check kode unique
        $exists = getRow("SELECT id FROM layanan WHERE kode = '$kode'");
        if ($exists) {
            setFlash('error', 'Kode layanan sudah digunakan!');
        } else {
            query("INSERT INTO layanan (kode, nama, harga, satuan, estimasi_hari, deskripsi) VALUES ('$kode', '$nama', $harga, '$satuan', $estimasi_hari, '$deskripsi')");
            setFlash('success', 'Layanan berhasil ditambahkan!');
        }
        redirect(BASE_URL . '/admin/layanan.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $kode = strtoupper(escape($_POST['kode']));
        $nama = escape($_POST['nama']);
        $harga = floatval($_POST['harga']);
        $satuan = escape($_POST['satuan']);
        $estimasi_hari = intval($_POST['estimasi_hari']);
        $deskripsi = escape($_POST['deskripsi']);
        $status = escape($_POST['status']);
        
        // Check kode unique
        $exists = getRow("SELECT id FROM layanan WHERE kode = '$kode' AND id != $id");
        if ($exists) {
            setFlash('error', 'Kode layanan sudah digunakan!');
        } else {
            query("UPDATE layanan SET kode = '$kode', nama = '$nama', harga = $harga, satuan = '$satuan', estimasi_hari = $estimasi_hari, deskripsi = '$deskripsi', status = '$status' WHERE id = $id");
            setFlash('success', 'Layanan berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/layanan.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        query("DELETE FROM layanan WHERE id = $id");
        setFlash('success', 'Layanan berhasil dihapus!');
        redirect(BASE_URL . '/admin/layanan.php');
    }
}

// Get all layanan
$layanan = getRows("SELECT * FROM layanan ORDER BY nama ASC");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Layanan</h1>
            <p class="text-muted mb-0">Kelola jenis layanan laundry</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="bi bi-plus-lg me-1"></i> Tambah Layanan
        </button>
    </div>
    
    <?= displayFlash() ?>
    
    <!-- Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Layanan</th>
                            <th>Harga</th>
                            <th>Satuan</th>
                            <th>Estimasi</th>
                            <th>Status</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($layanan)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Belum ada data layanan</td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($layanan as $l): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $l['kode'] ?></span></td>
                            <td>
                                <strong><?= htmlspecialchars($l['nama']) ?></strong>
                                <?php if ($l['deskripsi']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($l['deskripsi']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold text-primary"><?= formatRupiah($l['harga']) ?></td>
                            <td><?= $l['satuan'] ?></td>
                            <td><?= $l['estimasi_hari'] ?> hari</td>
                            <td>
                                <span class="badge bg-<?= $l['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($l['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editLayanan(<?= htmlspecialchars(json_encode($l)) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus layanan ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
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
                    <h5 class="modal-title">Tambah Layanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="kode" class="form-control" required maxlength="10" style="text-transform:uppercase">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Harga <span class="text-danger">*</span></label>
                            <input type="number" name="harga" class="form-control" required min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Satuan <span class="text-danger">*</span></label>
                            <select name="satuan" class="form-select" required>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="pcs">Pieces (pcs)</option>
                                <option value="meter">Meter</option>
                                <option value="pasang">Pasang</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estimasi (hari)</label>
                            <input type="number" name="estimasi_hari" class="form-control" value="2" min="1">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="2"></textarea>
                        </div>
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
                    <h5 class="modal-title">Edit Layanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="kode" id="edit_kode" class="form-control" required maxlength="10" style="text-transform:uppercase">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
                            <input type="text" name="nama" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Harga <span class="text-danger">*</span></label>
                            <input type="number" name="harga" id="edit_harga" class="form-control" required min="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Satuan <span class="text-danger">*</span></label>
                            <select name="satuan" id="edit_satuan" class="form-select" required>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="pcs">Pieces (pcs)</option>
                                <option value="meter">Meter</option>
                                <option value="pasang">Pasang</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estimasi (hari)</label>
                            <input type="number" name="estimasi_hari" id="edit_estimasi" class="form-control" min="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="2"></textarea>
                        </div>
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
function editLayanan(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_kode').value = data.kode;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_harga').value = data.harga;
    document.getElementById('edit_satuan').value = data.satuan;
    document.getElementById('edit_estimasi').value = data.estimasi_hari;
    document.getElementById('edit_status').value = data.status;
    document.getElementById('edit_deskripsi').value = data.deskripsi || '';
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
