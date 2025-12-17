<?php
/**
 * Manajemen Users - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Users';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';
    
    if ($postAction === 'add') {
        $nama = escape($_POST['nama']);
        $email = escape($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = escape($_POST['role']);
        $no_telp = escape($_POST['no_telp']);
        
        $exists = getRow("SELECT id FROM users WHERE email = '$email'");
        if ($exists) {
            setFlash('error', 'Email sudah digunakan!');
        } else {
            query("INSERT INTO users (nama, email, password, role, no_telp) VALUES ('$nama', '$email', '$password', '$role', '$no_telp')");
            setFlash('success', 'User berhasil ditambahkan!');
        }
        redirect(BASE_URL . '/admin/users.php');
    }
    
    if ($postAction === 'edit') {
        $id = intval($_POST['id']);
        $nama = escape($_POST['nama']);
        $email = escape($_POST['email']);
        $role = escape($_POST['role']);
        $no_telp = escape($_POST['no_telp']);
        $status = escape($_POST['status']);
        
        $exists = getRow("SELECT id FROM users WHERE email = '$email' AND id != $id");
        if ($exists) {
            setFlash('error', 'Email sudah digunakan!');
        } else {
            $sql = "UPDATE users SET nama = '$nama', email = '$email', role = '$role', no_telp = '$no_telp', status = '$status'";
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $sql .= ", password = '$password'";
            }
            $sql .= " WHERE id = $id";
            query($sql);
            setFlash('success', 'User berhasil diupdate!');
        }
        redirect(BASE_URL . '/admin/users.php');
    }
    
    if ($postAction === 'delete') {
        $id = intval($_POST['id']);
        if ($id == $_SESSION['user_id']) {
            setFlash('error', 'Tidak bisa menghapus akun sendiri!');
        } else {
            query("DELETE FROM users WHERE id = $id");
            setFlash('success', 'User berhasil dihapus!');
        }
        redirect(BASE_URL . '/admin/users.php');
    }
}

$users = getRows("SELECT * FROM users ORDER BY created_at DESC");

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Users</h1>
            <p class="text-muted mb-0">Kelola akun pengguna sistem</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAdd">
            <i class="bi bi-plus-lg me-1"></i> Tambah User
        </button>
    </div>
    
    <?= displayFlash() ?>
    
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>No. Telp</th>
                            <th>Status</th>
                            <th width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['nama'] ?? '') ?></strong></td>
                            <td><?= htmlspecialchars($u['email'] ?? '') ?></td>
                            <td>
                                <span class="badge bg-<?= ($u['role'] ?? '') === 'admin' ? 'primary' : 'info' ?>">
                                    <?= ucfirst($u['role'] ?? 'kasir') ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($u['no_telp'] ?? '-') ?></td>
                            <td>
                                <span class="badge bg-<?= $u['status'] === 'aktif' ? 'success' : 'secondary' ?>">
                                    <?= ucfirst($u['status']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Yakin hapus user ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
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
                    <h5 class="modal-title">Tambah User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="kasir">Kasir</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control">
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
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama <span class="text-danger">*</span></label>
                        <input type="text" name="nama" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                        <input type="password" name="password" class="form-control" minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" id="edit_role" class="form-select" required>
                            <option value="kasir">Kasir</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_telp" id="edit_no_telp" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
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
function editUser(data) {
    document.getElementById('edit_id').value = data.id;
    document.getElementById('edit_nama').value = data.nama;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_role').value = data.role;
    document.getElementById('edit_no_telp').value = data.no_telp || '';
    document.getElementById('edit_status').value = data.status;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>