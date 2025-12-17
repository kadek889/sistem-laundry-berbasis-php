<?php
/**
 * Transaksi Baru - Kasir
 */

require_once __DIR__ . '/../config/config.php';
checkRole('kasir');

$pageTitle = 'Transaksi Baru';

$layananList = getRows("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY nama");
$pelangganList = getRows("SELECT * FROM pelanggan ORDER BY nama");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pelanggan_id = !empty($_POST['pelanggan_id']) ? intval($_POST['pelanggan_id']) : null;
    $tanggal_masuk = escape($_POST['tanggal_masuk']);
    $catatan = escape($_POST['catatan']);
    $status_pembayaran = escape($_POST['status_pembayaran']);
    $uang_bayar = floatval($_POST['uang_bayar'] ?? 0);
    
    $items = $_POST['items'] ?? [];
    
    if (empty($items)) {
        setFlash('error', 'Minimal satu item layanan harus diisi!');
        redirect(BASE_URL . '/kasir/transaksi_baru.php');
    }
    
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
    
    $no_nota = generateNota();
    
    $pelanggan_sql = $pelanggan_id ? $pelanggan_id : "NULL";
    query("INSERT INTO transaksi (no_nota, pelanggan_id, user_id, tanggal_masuk, tanggal_selesai, total_harga, diskon, total_bayar, uang_bayar, kembalian, status_pembayaran, catatan) 
           VALUES ('$no_nota', $pelanggan_sql, {$_SESSION['user_id']}, '$tanggal_masuk', '$tanggal_selesai', $total_harga, $diskon, $total_bayar, $uang_bayar, $kembalian, '$status_pembayaran', '$catatan')");
    
    $transaksi_id = lastInsertId();
    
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
    
    setFlash('success', "Transaksi berhasil! No. Nota: $no_nota");
    redirect(BASE_URL . '/kasir/transaksi.php?action=view&id=' . $transaksi_id);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_kasir.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Transaksi Baru</h1>
        </div>
        <a href="<?= BASE_URL ?>/kasir/transaksi.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>
    
    <?= displayFlash() ?>
    
    <form method="POST" id="formTransaksi">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-person me-2"></i>Data Pelanggan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Pelanggan</label>
                                <select name="pelanggan_id" class="form-select">
                                    <option value="">-- Pelanggan Umum --</option>
                                    <?php foreach ($pelangganList as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= $p['kode'] ?> - <?= htmlspecialchars($p['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Masuk</label>
                                <input type="date" name="tanggal_masuk" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-tags me-2"></i>Item Layanan</h5>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addItem()">
                            <i class="bi bi-plus-lg me-1"></i> Tambah
                        </button>
                    </div>
                    <div class="card-body">
                        <table class="table" id="tableItems">
                            <thead>
                                <tr>
                                    <th>Layanan</th>
                                    <th width="15%">Jumlah</th>
                                    <th width="20%">Subtotal</th>
                                    <th width="50"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsBody">
                                <tr class="item-row">
                                    <td>
                                        <select name="items[0][layanan_id]" class="form-select layanan-select" onchange="updateHarga(this)" required>
                                            <option value="">Pilih Layanan</option>
                                            <?php foreach ($layananList as $l): ?>
                                            <option value="<?= $l['id'] ?>" data-harga="<?= $l['harga'] ?>" data-satuan="<?= $l['satuan'] ?>">
                                                <?= htmlspecialchars($l['nama']) ?> - <?= formatRupiah($l['harga']) ?>/<?= $l['satuan'] ?>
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
                                    <td><span class="subtotal-display fw-bold">Rp 0</span></td>
                                    <td><button type="button" class="btn btn-sm btn-danger" onclick="removeItem(this)"><i class="bi bi-trash"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <label class="form-label">Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            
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
                                <td><input type="number" name="diskon" id="diskonInput" class="form-control form-control-sm text-end" value="0" onchange="updateTotal()"></td>
                            </tr>
                            <tr class="border-top">
                                <td class="fw-bold fs-5">Total</td>
                                <td class="text-end fw-bold fs-5 text-primary" id="summaryTotal">Rp 0</td>
                            </tr>
                        </table>
                        
                        <hr>
                        
                        <div class="mb-3">
                            <label class="form-label">Pembayaran</label>
                            <select name="status_pembayaran" class="form-select" id="statusBayar" onchange="toggleBayar()">
                                <option value="belum_bayar">Belum Bayar</option>
                                <option value="dp">DP</option>
                                <option value="lunas">Lunas</option>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="bayarSection" style="display:none;">
                            <label class="form-label">Uang Diterima</label>
                            <input type="number" name="uang_bayar" id="uangBayar" class="form-control" onchange="updateKembalian()">
                            <div class="mt-2">
                                <small>Kembalian: <strong id="kembalianDisplay">Rp 0</strong></small>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-check-lg me-2"></i>Simpan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let itemIndex = 1;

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
                    <?= htmlspecialchars($l['nama']) ?> - <?= formatRupiah($l['harga']) ?>/<?= $l['satuan'] ?>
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
        <td><span class="subtotal-display fw-bold">Rp 0</span></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeItem(this)"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
    itemIndex++;
}

function removeItem(btn) {
    if (document.querySelectorAll('.item-row').length > 1) {
        btn.closest('tr').remove();
        updateTotal();
    }
}

function updateHarga(select) {
    const row = select.closest('tr');
    const option = select.options[select.selectedIndex];
    const satuan = option.dataset.satuan || 'kg';
    row.querySelector('.satuan-label').textContent = satuan;
    updateSubtotal(row.querySelector('.jumlah-input'));
}

function updateSubtotal(input) {
    const row = input.closest('tr');
    const select = row.querySelector('.layanan-select');
    const option = select.options[select.selectedIndex];
    const harga = parseFloat(option.dataset.harga) || 0;
    const jumlah = parseFloat(input.value) || 0;
    row.querySelector('.subtotal-display').textContent = formatRupiah(harga * jumlah);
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
    document.getElementById('summaryTotal').textContent = formatRupiah(total - diskon);
    updateKembalian();
}

function toggleBayar() {
    const status = document.getElementById('statusBayar').value;
    document.getElementById('bayarSection').style.display = (status === 'lunas' || status === 'dp') ? 'block' : 'none';
}

function updateKembalian() {
    const totalText = document.getElementById('summaryTotal').textContent;
    const total = parseFloat(totalText.replace(/[^\d]/g, '')) || 0;
    const bayar = parseFloat(document.getElementById('uangBayar').value) || 0;
    document.getElementById('kembalianDisplay').textContent = formatRupiah(Math.max(0, bayar - total));
}

function formatRupiah(angka) {
    return 'Rp ' + parseInt(angka).toLocaleString('id-ID');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
