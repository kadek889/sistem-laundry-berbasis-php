<?php
/**
 * New Transaction - Kasir
 * Sistem Informasi Manajemen Laundry
 */

require_once __DIR__ . '/../config/config.php';
checkRole('kasir');

$pageTitle = 'Transaksi Baru';

// Get services
$services = getRows("SELECT * FROM services WHERE status = 'aktif' ORDER BY category_id, name");

// Get customers
$customers = getRows("SELECT * FROM customers ORDER BY name LIMIT 100");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = intval($_POST['customer_id']);
    $is_express = isset($_POST['is_express']) ? 1 : 0;
    $special_notes = escape($_POST['special_notes'] ?? '');
    $payment_method = escape($_POST['payment_method'] ?? 'cash');
    $paid_amount = floatval($_POST['paid_amount'] ?? 0);
    $items = $_POST['items'] ?? [];
    
    if (empty($customer_id) || empty($items)) {
        setFlash('error', 'Pelanggan dan item harus diisi!');
        redirect(BASE_URL . '/kasir/transaction_new.php');
    }
    
    // Generate invoice
    $invoice = generateInvoice('INV');
    
    // Calculate totals
    $subtotal = 0;
    $total_weight = 0;
    $total_items = 0;
    $max_duration = 0;
    $details = [];
    
    foreach ($items as $item) {
        if (empty($item['service_id']) || empty($item['qty'])) continue;
        
        $service = getRow("SELECT * FROM services WHERE id = " . intval($item['service_id']));
        if (!$service) continue;
        
        $qty = floatval($item['qty']);
        $price = $service['price'];
        if ($is_express) $price = $price * ($service['express_multiplier'] ?? 1.5);
        
        $item_subtotal = $qty * $price;
        $subtotal += $item_subtotal;
        
        if ($service['unit'] === 'kg') $total_weight += $qty;
        $total_items++;
        
        if ($service['duration_hours'] > $max_duration) {
            $max_duration = $service['duration_hours'];
        }
        
        $details[] = [
            'service_id' => $service['id'],
            'service_name' => $service['name'],
            'quantity' => $qty,
            'unit' => $service['unit'],
            'price' => $price,
            'subtotal' => $item_subtotal,
            'notes' => escape($item['notes'] ?? '')
        ];
    }
    
    $discount = floatval($_POST['discount'] ?? 0);
    $total = $subtotal - $discount;
    
    // Determine payment status
    $payment_status = 'belum_bayar';
    if ($paid_amount >= $total) {
        $payment_status = 'lunas';
    } elseif ($paid_amount > 0) {
        $payment_status = 'dp';
    }
    
    $change = max(0, $paid_amount - $total);
    $estimated_done = calculateEstimatedDone($max_duration, $is_express);
    
    // Insert transaction
    $sql = "INSERT INTO transactions (invoice_number, customer_id, user_id, transaction_date, estimated_done, 
            total_weight, total_items, subtotal, discount, total, paid_amount, change_amount, 
            payment_status, payment_method, special_notes, is_express, laundry_status)
            VALUES ('$invoice', $customer_id, {$_SESSION['user_id']}, NOW(), '$estimated_done',
            $total_weight, $total_items, $subtotal, $discount, $total, $paid_amount, $change,
            '$payment_status', '$payment_method', '$special_notes', $is_express, 'diterima')";
    
    if (query($sql)) {
        $transaction_id = lastInsertId();
        
        // Insert details
        foreach ($details as $det) {
            $sql2 = "INSERT INTO transaction_details (transaction_id, service_id, service_name, quantity, unit, price, subtotal, notes)
                     VALUES ($transaction_id, {$det['service_id']}, '{$det['service_name']}', {$det['quantity']}, 
                     '{$det['unit']}', {$det['price']}, {$det['subtotal']}, '{$det['notes']}')";
            query($sql2);
        }
        
        // Log status
        logStatusChange($transaction_id, 'diterima', 'Transaksi baru dibuat');
        
        // Log payment if any
        if ($paid_amount > 0) {
            query("INSERT INTO payment_history (transaction_id, amount, payment_method, payment_date, received_by)
                   VALUES ($transaction_id, $paid_amount, '$payment_method', NOW(), {$_SESSION['user_id']})");
        }
        
        // Update customer stats
        query("UPDATE customers SET total_transactions = total_transactions + 1 WHERE id = $customer_id");
        
        setFlash('success', 'Transaksi berhasil dibuat! Invoice: ' . $invoice);
        redirect(BASE_URL . '/kasir/transaction_detail.php?id=' . $transaction_id);
    } else {
        setFlash('error', 'Gagal membuat transaksi!');
        redirect(BASE_URL . '/kasir/transaction_new.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar_kasir.php';
?>

<div class="main-content">
    <div class="top-navbar">
        <div>
            <h1 class="page-title">Transaksi Baru</h1>
        </div>
    </div>
    
    <?= displayFlash() ?>
    
    <form method="POST" id="transactionForm">
        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Customer Selection -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-person me-2"></i>Pelanggan</h5>
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#newCustomerModal">
                            <i class="bi bi-plus"></i> Baru
                        </button>
                    </div>
                    <div class="card-body">
                        <select class="form-select form-select-lg" name="customer_id" id="customer_id" required>
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($customers as $cust): ?>
                            <option value="<?= $cust['id'] ?>" data-phone="<?= $cust['phone'] ?>">
                                <?= htmlspecialchars($cust['name']) ?> - <?= $cust['phone'] ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <!-- Services -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-basket me-2"></i>Layanan</h5>
                        <button type="button" class="btn btn-sm btn-primary" onclick="addItem()">
                            <i class="bi bi-plus"></i> Tambah Item
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="items-container">
                            <div class="item-row row g-2 mb-2">
                                <div class="col-md-5">
                                    <select class="form-select service-select" name="items[0][service_id]" onchange="updatePrice(this)" required>
                                        <option value="">-- Pilih Layanan --</option>
                                        <?php foreach ($services as $svc): ?>
                                        <option value="<?= $svc['id'] ?>" data-price="<?= $svc['price'] ?>" data-unit="<?= $svc['unit'] ?>">
                                            <?= htmlspecialchars($svc['name']) ?> - <?= formatRupiah($svc['price']) ?>/<?= $svc['unit'] ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" class="form-control qty-input" name="items[0][qty]" placeholder="Qty" step="0.1" min="0.1" onchange="calculateTotal()" required>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control" name="items[0][notes]" placeholder="Catatan">
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger w-100" onclick="removeItem(this)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Notes -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-sticky me-2"></i>Catatan Khusus</h5>
                    </div>
                    <div class="card-body">
                        <textarea class="form-control" name="special_notes" rows="2" placeholder="Catatan khusus (noda, rusak, dll)"></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Summary -->
            <div class="col-lg-4">
                <div class="card sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-calculator me-2"></i>Ringkasan</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="is_express" id="is_express" onchange="calculateTotal()">
                            <label class="form-check-label" for="is_express">
                                <i class="bi bi-lightning-fill text-warning"></i> Layanan Express (1.5x harga)
                            </label>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span id="subtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Diskon</span>
                            <input type="number" class="form-control form-control-sm w-50 text-end" name="discount" id="discount" value="0" onchange="calculateTotal()">
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong class="fs-5">Total</strong>
                            <strong class="fs-5 text-primary" id="total">Rp 0</strong>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Metode Pembayaran</label>
                            <select class="form-select" name="payment_method">
                                <option value="cash">Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="ewallet">E-Wallet</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Jumlah Bayar</label>
                            <input type="number" class="form-control" name="paid_amount" id="paid_amount" value="0" onchange="calculateChange()">
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <span>Kembalian</span>
                            <span id="change">Rp 0</span>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-check-circle me-2"></i>Simpan Transaksi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- New Customer Modal -->
<div class="modal fade" id="newCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pelanggan Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Nama <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="new_name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">No. Telepon <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="new_phone" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" id="new_address"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="saveNewCustomer()">Simpan</button>
            </div>
        </div>
    </div>
</div>

<script>
let itemIndex = 1;
let totalAmount = 0;

function addItem() {
    const container = document.getElementById('items-container');
    const html = `
        <div class="item-row row g-2 mb-2">
            <div class="col-md-5">
                <select class="form-select service-select" name="items[${itemIndex}][service_id]" onchange="updatePrice(this)" required>
                    <option value="">-- Pilih Layanan --</option>
                    <?php foreach ($services as $svc): ?>
                    <option value="<?= $svc['id'] ?>" data-price="<?= $svc['price'] ?>" data-unit="<?= $svc['unit'] ?>">
                        <?= htmlspecialchars($svc['name']) ?> - <?= formatRupiah($svc['price']) ?>/<?= $svc['unit'] ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="number" class="form-control qty-input" name="items[${itemIndex}][qty]" placeholder="Qty" step="0.1" min="0.1" onchange="calculateTotal()" required>
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control" name="items[${itemIndex}][notes]" placeholder="Catatan">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger w-100" onclick="removeItem(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    itemIndex++;
}

function removeItem(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) {
        btn.closest('.item-row').remove();
        calculateTotal();
    }
}

function updatePrice(select) {
    calculateTotal();
}

function calculateTotal() {
    const isExpress = document.getElementById('is_express').checked;
    const multiplier = isExpress ? 1.5 : 1;
    let subtotal = 0;
    
    document.querySelectorAll('.item-row').forEach(row => {
        const select = row.querySelector('.service-select');
        const qtyInput = row.querySelector('.qty-input');
        
        if (select.value && qtyInput.value) {
            const price = parseFloat(select.selectedOptions[0].dataset.price);
            const qty = parseFloat(qtyInput.value);
            subtotal += price * qty * multiplier;
        }
    });
    
    const discount = parseFloat(document.getElementById('discount').value) || 0;
    totalAmount = subtotal - discount;
    
    document.getElementById('subtotal').textContent = formatRupiah(subtotal);
    document.getElementById('total').textContent = formatRupiah(totalAmount);
    
    calculateChange();
}

function calculateChange() {
    const paid = parseFloat(document.getElementById('paid_amount').value) || 0;
    const change = Math.max(0, paid - totalAmount);
    document.getElementById('change').textContent = formatRupiah(change);
}

function saveNewCustomer() {
    const name = document.getElementById('new_name').value;
    const phone = document.getElementById('new_phone').value;
    const address = document.getElementById('new_address').value;
    
    if (!name || !phone) {
        alert('Nama dan No. Telepon wajib diisi!');
        return;
    }
    
    // AJAX to save customer
    fetch('<?= BASE_URL ?>/kasir/ajax_customer.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=add&name=${encodeURIComponent(name)}&phone=${encodeURIComponent(phone)}&address=${encodeURIComponent(address)}`
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const select = document.getElementById('customer_id');
            const option = new Option(`${name} - ${phone}`, data.id, true, true);
            select.add(option);
            bootstrap.Modal.getInstance(document.getElementById('newCustomerModal')).hide();
            document.getElementById('new_name').value = '';
            document.getElementById('new_phone').value = '';
            document.getElementById('new_address').value = '';
        } else {
            alert(data.message || 'Gagal menyimpan pelanggan');
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
