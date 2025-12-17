# Sistem Informasi Manajemen Laundry

Aplikasi web untuk manajemen usaha laundry dengan sistem multi-role.

## 📌 Fitur Utama

### 👑 Admin
- Dashboard statistik lengkap
- Manajemen User (Kasir, Petugas, Owner)
- Manajemen Layanan & Kategori
- Manajemen Pelanggan
- Manajemen Outlet
- Pengaturan Sistem

### 💼 Kasir
- Input transaksi baru
- Pencarian & daftar transaksi
- Update status pembayaran
- Cetak struk transaksi
- Manajemen pelanggan

### 🧺 Petugas Laundry
- Melihat antrian cucian
- Update status laundry (Dicuci → Dikeringkan → Disetrika → Selesai)
- Catatan khusus per cucian
- Dashboard pekerjaan

### 👔 Owner
- Dashboard laporan usaha
- Grafik pendapatan
- Laporan transaksi
- Monitoring performa
- Export laporan

## 🛠️ Teknologi

- **Backend:** PHP Native
- **Frontend:** HTML, CSS, Bootstrap 5
- **Database:** MySQL
- **Server:** XAMPP / Laragon
- **Chart:** Chart.js

## 📦 Instalasi

1. **Extract** ke folder `htdocs` atau `www`:
   ```
   /xampp/htdocs/laundry/
   atau
   /laragon/www/laundry/
   ```

2. **Import Database:**
   - Buka phpMyAdmin
   - Buat database: `db_laundry`
   - Import file: `config/database.sql`

3. **Konfigurasi:**
   - Edit `config/config.php`
   - Sesuaikan `BASE_URL`

4. **Akses:**
   ```
   http://localhost/laundry/
   ```

## 🔐 Login Default

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |
| Kasir | kasir | admin123 |
| Petugas | petugas | admin123 |
| Owner | owner | admin123 |

## 📁 Struktur Folder

```
laundry/
├── admin/              # Halaman admin
├── kasir/              # Halaman kasir
├── petugas/            # Halaman petugas
├── owner/              # Halaman owner
├── pelanggan/          # Halaman pelanggan (optional)
├── assets/
│   ├── css/
│   └── uploads/
├── config/
│   ├── config.php
│   ├── database.php
│   ├── database.sql
│   └── functions.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   └── sidebar_*.php
├── index.php
├── login.php
├── logout.php
└── README.md
```

## 🔄 Alur Status Laundry

```
Diterima → Dicuci → Dikeringkan → Disetrika → Dikemas → Siap Diambil → Diambil
```

## 💰 Status Pembayaran

- **Belum Bayar:** Transaksi baru, belum ada pembayaran
- **DP:** Sudah bayar sebagian
- **Lunas:** Pembayaran lengkap

## 🔒 Keamanan

- Password hash dengan `password_hash()`
- Session-based authentication
- Role-based access control
- Input sanitization

## 📝 Catatan

- Folder `assets/uploads/` harus writable
- Untuk production, set `display_errors = 0`
- Backup database secara berkala

---

Dibuat untuk kemudahan pengelolaan usaha laundry
