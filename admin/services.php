<?php
/**
 * Services Management - Admin
 * Sistem Informasi Manajemen Laundry
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Layanan Laundry';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$categories = getRows("SELECT * FROM service_categories WHERE status = 'aktif' ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $code = escape($_POST['code']);
        $name = escape($_POST['name']);
        $category_id = intval($_POST['category_id']) ?: 'NULL';
        $unit = escape($_POST['unit']);
        $price = floatval($_POST['price']);
        $duration = intval($_POST['duration_hours']) ?: 24;
        $is_express = isset($_POST['is_express']) ? 1 : 0;
        $description = escape($_POST['description']);
        
        $sql = "INSERT INTO services (category_id, code, name, description, unit, price, duration_hours, is_express) 
                VALUES ($category_id, '$code', '$name', '$description', '$unit', $price, $duration, $is_express)";
        if (query($sql)) {
            setFlash('success', 'Layanan berhasil ditambahkan!');
        } else {
            setFlash('error', 'Gagal menambahkan layanan!');
        }
        redirect(BASE_URL . '/admin/services.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $code = escape($_POST['code']);
        $name = escape($_POST['name']);
        $category_id = intval($_POST['category_id']) ?: 'NULL';
        $unit = escape($_POST['unit']);
        $price = floatval($_POST['price']);
        $duration = intval($_POST['duration_hours']) ?: 24;
        $is_express = isset($_POST['is_express']) ? 1 : 0;
        $description = escape($_POST['description']);
        $status = escape($_POST['status']);
        
        $sql = "UPDATE services SET category_id = $category_id, code = '$code', name = '$name', 
                description = '$description', unit = '$unit', price = $price, duration_hours = $duration, 
                is_express = $is_express, status = '$status' WHERE id = $id";
        if (query($sql)) {
            setFlash('success', 'Layanan berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/services.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        query("DELETE FROM services WHERE id = $id");
        setFlash('success', 'Layanan berhasil dihapus!');
        redirect(BASE_URL . '/admin/services.php');
    }
}

$editData = null;
if ($action === 'edit' && $id > 0) {
    $editData = getRow("SELECT * FROM services WHERE id = $id");
}

$services = getRows("SELECT s.*, c.name as category_name FROM services s LEFT JOIN service_categories c ON s.category_id = c.id ORDER BY c.name, s.name");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Layanan Laundry</h1>
        </div>
        <a href="?action=add" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Layanan</a>
    </div>
    
    <?= displayFlash() ?>
    
    <?php if ($action === 'list'): ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Layanan</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Durasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $svc): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= $svc['code'] ?></span></td>
                            <td><?= htmlspecialchars($svc['name']) ?> <?= $svc['is_express'] ? '<span class="badge bg-warning text-dark">Express</span>' : '' ?></td>
                            <td><?= htmlspecialchars($svc['category_name'] ?? '-') ?></td>
                            <td><?= formatRupiah($svc['price']) ?>/<?= $svc['unit'] ?></td>
                            <td><?= $svc['duration_hours'] ?> jam</td>
                            <td><span class="badge bg-<?= $svc['status'] === 'aktif' ? 'success' : 'secondary' ?>"><?= ucfirst($svc['status']) ?></span></td>
                            <td>
                                <a href="?action=edit&id=<?= $svc['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $svc['id'] ?>">
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <?php else: ?>
    <div class="card">
        <div class="card-header"><h5 class="mb-0"><?= $action === 'add' ? 'Tambah' : 'Edit' ?> Layanan</h5></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="<?= $action ?>">
                <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Kode <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="code" value="<?= $editData['code'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" value="<?= $editData['name'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Kategori</label>
                        <select class="form-select" name="category_id">
                            <option value="">-- Pilih --</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($editData['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= $cat['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Satuan</label>
                        <select class="form-select" name="unit">
                            <option value="kg" <?= ($editData['unit'] ?? '') === 'kg' ? 'selected' : '' ?>>Kilogram</option>
                            <option value="pcs" <?= ($editData['unit'] ?? '') === 'pcs' ? 'selected' : '' ?>>Pieces</option>
                            <option value="pasang" <?= ($editData['unit'] ?? '') === 'pasang' ? 'selected' : '' ?>>Pasang</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Harga <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="price" value="<?= $editData['price'] ?? 0 ?>" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Durasi (Jam)</label>
                        <input type="number" class="form-control" name="duration_hours" value="<?= $editData['duration_hours'] ?? 24 ?>">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">&nbsp;</label>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="is_express" <?= ($editData['is_express'] ?? 0) ? 'checked' : '' ?>>
                            <label class="form-check-label">Express</label>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="description"><?= $editData['description'] ?? '' ?></textarea>
                    </div>
                    <?php if ($editData): ?>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="aktif" <?= $editData['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $editData['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
                
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
                <a href="<?= BASE_URL ?>/admin/services.php" class="btn btn-secondary">Batal</a>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
