<?php
/**
 * Transaksi Baru - Admin
 */

require_once __DIR__ . '/../config/config.php';
checkRole('admin');

$pageTitle = 'Transaksi Baru';

// Get layanan aktif
$layananList = getRows("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY nama");

// Get pelanggan
$pelangganList = getRows("SELECT * FROM pelanggan ORDER BY nama");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = !empty($_POST['pelanggan_id']) ? intval($_POST['pelanggan_id']) : null;
    $tanggal_masuk = escape($_POST['tanggal_masuk']);
    $catatan = escape($_POST['catatan']);
    $status_pembayaran = escape($_POST['status_pembayaran']);
    $uang_bayar = floatval($_POST['uang_bayar'] ?? 0);
    
    $items = $_POST['items'] ?? [];
    
    if (empty($items)) {
        setFlash('error', 'Minimal satu item layanan harus diisi!');
        redirect(BASE_URL . '/admin/transaksi_baru.php');
    }
    
    // Calculate totals
    $total_harga = 0;
    foreach ($items as $item) {
        if (!empty($item['layanan_id']) && floatval($item['jumlah']) > 0) {
            $layanan = getRow("SELECT harga FROM layanan WHERE id = " . intval($item['layanan_id']));
            if ($layanan) {
                $total_harga += $layanan['harga'] * floatval($item['jumlah']);
            }
        }
    }
    
    $diskon = floatval($_POST['diskon'] ?? 0);
    $total_bayar = $total_harga - $diskon;
    $kembalian = $uang_bayar - $total_bayar;
    if ($kembalian < 0) $kembalian = 0;
    
    // Get estimasi selesai (max dari semua layanan)
    $maxEstimasi = 0;
    foreach ($items as $item) {
        if (!empty($item['layanan_id'])) {
            $layanan = getRow("SELECT estimasi_hari FROM layanan WHERE id = " . intval($item['layanan_id']));
            if ($layanan && $layanan['estimasi_hari'] > $maxEstimasi) {
                $maxEstimasi = $layanan['estimasi_hari'];
            }
        }
    }
    $tanggal_selesai = date('Y-m-d', strtotime($tanggal_masuk . " +$maxEstimasi days"));
    
    // Generate nota
    $no_nota = generateNota();
    
    // Insert transaksi
    $pelanggan_sql = $pelanggan_id ? $pelanggan_id : "NULL";
    query("INSERT INTO transaksi (no_nota, pelanggan_id, user_id, tanggal_masuk, tanggal_selesai, total_harga, diskon, total_bayar, uang_bayar, kembalian, status_pembayaran, catatan) 
           VALUES ('$no_nota', $pelanggan_sql, {$_SESSION['user_id']}, '$tanggal_masuk', '$tanggal_selesai', $total_harga, $diskon, $total_bayar, $uang_bayar, $kembalian, '$status_pembayaran', '$catatan')");
    
    $transaksi_id = lastInsertId();
    
    // Insert detail
    foreach ($items as $item) {
        if (!empty($item['layanan_id']) && floatval($item['jumlah']) > 0) {
            $layanan_id = intval($item['layanan_id']);
            $jumlah = floatval($item['jumlah']);
            $layanan = getRow("SELECT harga FROM layanan WHERE id = $layanan_id");
            $harga = $layanan['harga'];
            $subtotal = $harga * $jumlah;
            $keterangan = escape($item['keterangan'] ?? '');
            
            query("INSERT INTO detail_transaksi (transaksi_id, layanan_id, jumlah, harga, subtotal, keterangan) VALUES ($transaksi_id, $layanan_id, $jumlah, $harga, $subtotal, '$keterangan')");
        }
    }
    
    setFlash('success', "Transaksi berhasil dibuat! No. Nota: $no_nota");
    redirect(BASE_URL . '/admin/transaksi.php?action=view&id=' . $transaksi_id);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Transaksi Baru</h1>
            <p class="text-muted mb-0">Buat transaksi laundry baru</p>
        </div>
        <a href="<?= BASE_URL ?>/admin/transaksi.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <form method="POST" id="formTransaksi">
        <div class="row g-4">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Pelanggan & Tanggal -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-person me-2"></i>Data Pelanggan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Pelanggan</label>
                                <select name="pelanggan_id" id="pelanggan_id" class="form-select">
                                    <option value="">-- Pelanggan Umum --</option>
                                    <?php foreach ($pelangganList as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= $p['kode'] ?> - <?= htmlspecialchars($p['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Masuk <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_masuk" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Items -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-tags me-2"></i>Item Layanan</h5>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addItem()">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Item
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table" id="tableItems">
                                <thead>
                                    <tr>
                                        <th width="35%">Layanan</th>
                                        <th width="15%">Jumlah</th>
                                        <th width="20%">Harga</th>
                                        <th width="20%">Subtotal</th>
                                        <th width="10%"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody">
                                    <tr class="item-row">
                                        <td>
                                            <select name="items[0][layanan_id]" class="form-select layanan-select" onchange="updateHarga(this)" required>
                                                <option value="">Pilih Layanan</option>
                                                <?php foreach ($layananList as $l): ?>
                                                <option value="<?= $l['id'] ?>" data-harga="<?= $l['harga'] ?>" data-satuan="<?= $l['satuan'] ?>">
                                                    <?= htmlspecialchars($l['nama']) ?> (<?= formatRupiah($l['harga']) ?>/<?= $l['satuan'] ?>)
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <div class="input-group">
                                                <input type="number" name="items[0][jumlah]" class="form-control jumlah-input" step="0.1" min="0.1" value="1" onchange="updateSubtotal(this)" required>
                                                <span class="input-group-text satuan-label">kg</span>
                                            </div>
                                        </td>
                                        <td><span class="harga-display">Rp 0</span></td>
                                        <td><span class="subtotal-display fw-bold">Rp 0</span></td>
                                        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeItem(this)"><i class="bi bi-trash"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Catatan -->
                <div class="card">
                    <div class="card-body">
                        <label class="form-label">Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan tambahan..."></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Summary -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Ringkasan</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <td>Subtotal</td>
                                <td class="text-end" id="summarySubtotal">Rp 0</td>
                            </tr>
                            <tr>
                                <td>Diskon</td>
                                <td class="text-end">
                                    <input type="number" name="diskon" id="diskonInput" class="form-control form-control-sm text-end" value="0" min="0" onchange="updateTotal()">
                                </td>
                            </tr>
                            <tr class="border-top">
                                <td class="fw-bold fs-5">Total</td>
                                <td class="text-end fw-bold fs-5 text-primary" id="summaryTotal">Rp 0</td>
                            </tr>
                        </table>
                        
                        <hr>
                        
                        <div class="mb-3">
                            <label class="form-label">Status Pembayaran</label>
                            <select name="status_pembayaran" class="form-select" id="statusBayar" onchange="toggleBayar()">
                                <option value="belum_bayar">Belum Bayar</option>
                                <option value="dp">DP (Down Payment)</option>
                                <option value="lunas">Lunas</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="bayarSection" style="display:none;">
                            <label class="form-label">Uang Diterima</label>
                            <input type="number" name="uang_bayar" id="uangBayar" class="form-control" min="0" onchange="updateKembalian()">
                        </div>
                        
                        <div class="mb-3" id="kembalianSection" style="display:none;">
                            <label class="form-label">Kembalian</label>
                            <div class="fs-4 fw-bold text-success" id="kembalianDisplay">Rp 0</div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-check-lg me-2"></i>Simpan Transaksi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let itemIndex = 1;
const layananData = <?= json_encode($layananList) ?>;

function addItem() {
    const tbody = document.getElementById('itemsBody');
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td>
            <select name="items[${itemIndex}][layanan_id]" class="form-select layanan-select" onchange="updateHarga(this)" required>
                <option value="">Pilih Layanan</option>
                <?php foreach ($layananList as $l): ?>
                <option value="<?= $l['id'] ?>" data-harga="<?= $l['harga'] ?>" data-satuan="<?= $l['satuan'] ?>">
                    <?= htmlspecialchars($l['nama']) ?> (<?= formatRupiah($l['harga']) ?>/<?= $l['satuan'] ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <div class="input-group">
                <input type="number" name="items[${itemIndex}][jumlah]" class="form-control jumlah-input" step="0.1" min="0.1" value="1" onchange="updateSubtotal(this)" required>
                <span class="input-group-text satuan-label">kg</span>
            </div>
        </td>
        <td><span class="harga-display">Rp 0</span></td>
        <td><span class="subtotal-display fw-bold">Rp 0</span></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeItem(this)"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
    itemIndex++;
}

function removeItem(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) {
        btn.closest('tr').remove();
        updateTotal();
    }
}

function updateHarga(select) {
    const row = select.closest('tr');
    const option = select.options[select.selectedIndex];
    const harga = option.dataset.harga || 0;
    const satuan = option.dataset.satuan || 'kg';
    
    row.querySelector('.harga-display').textContent = formatRupiah(harga);
    row.querySelector('.satuan-label').textContent = satuan;
    updateSubtotal(row.querySelector('.jumlah-input'));
}

function updateSubtotal(input) {
    const row = input.closest('tr');
    const select = row.querySelector('.layanan-select');
    const option = select.options[select.selectedIndex];
    const harga = parseFloat(option.dataset.harga) || 0;
    const jumlah = parseFloat(input.value) || 0;
    const subtotal = harga * jumlah;
    
    row.querySelector('.subtotal-display').textContent = formatRupiah(subtotal);
    updateTotal();
}

function updateTotal() {
    let total = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const select = row.querySelector('.layanan-select');
        const option = select.options[select.selectedIndex];
        const harga = parseFloat(option.dataset.harga) || 0;
        const jumlah = parseFloat(row.querySelector('.jumlah-input').value) || 0;
        total += harga * jumlah;
    });
    
    document.getElementById('summarySubtotal').textContent = formatRupiah(total);
    
    const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
    const grandTotal = total - diskon;
    document.getElementById('summaryTotal').textContent = formatRupiah(grandTotal);
    
    updateKembalian();
}

function toggleBayar() {
    const status = document.getElementById('statusBayar').value;
    const bayarSection = document.getElementById('bayarSection');
    const kembalianSection = document.getElementById('kembalianSection');
    
    if (status === 'lunas' || status === 'dp') {
        bayarSection.style.display = 'block';
        kembalianSection.style.display = status === 'lunas' ? 'block' : 'none';
    } else {
        bayarSection.style.display = 'none';
        kembalianSection.style.display = 'none';
    }
}

function updateKembalian() {
    const totalText = document.getElementById('summaryTotal').textContent;
    const total = parseFloat(totalText.replace(/[^\d]/g, '')) || 0;
    const bayar = parseFloat(document.getElementById('uangBayar').value) || 0;
    const kembalian = bayar - total;
    
    document.getElementById('kembalianDisplay').textContent = formatRupiah(kembalian > 0 ? kembalian : 0);
}

function formatRupiah(angka) {
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
