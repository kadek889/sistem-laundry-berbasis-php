<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="sidebar">
    <div class="logo">
        <h4><i class="bi bi-droplet-fill"></i> LAUNDRY</h4>
        <span><?= getSetting('nama_usaha') ?? 'Laundry System' ?></span>
    </div>
    
    <div class="user-panel">
        <img src="<?= BASE_URL ?>/assets/uploads/<?= $_SESSION['foto'] ?? 'default.png' ?>" alt="User">
        <div class="info">
            <span class="name"><?= $_SESSION['nama'] ?? 'Admin' ?></span>
            <span class="role">Administrator</span>
        </div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-section">Menu Utama</div>
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="nav-link <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <div class="nav-section">Transaksi</div>
        <a href="<?= BASE_URL ?>/admin/transaksi.php" class="nav-link <?= $currentPage == 'transaksi.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> Transaksi
        </a>
        <a href="<?= BASE_URL ?>/admin/transaksi_baru.php" class="nav-link <?= $currentPage == 'transaksi_baru.php' ? 'active' : '' ?>">
            <i class="bi bi-plus-circle"></i> Transaksi Baru
        </a>
        
        <div class="nav-section">Master Data</div>
        <a href="<?= BASE_URL ?>/admin/pelanggan.php" class="nav-link <?= $currentPage == 'pelanggan.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Pelanggan
        </a>
        <a href="<?= BASE_URL ?>/admin/layanan.php" class="nav-link <?= $currentPage == 'layanan.php' ? 'active' : '' ?>">
            <i class="bi bi-tags"></i> Layanan
        </a>
        <a href="<?= BASE_URL ?>/admin/users.php" class="nav-link <?= $currentPage == 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i> Users
        </a>
        
        <div class="nav-section">Keuangan</div>
        <a href="<?= BASE_URL ?>/admin/pengeluaran.php" class="nav-link <?= $currentPage == 'pengeluaran.php' ? 'active' : '' ?>">
            <i class="bi bi-cash-stack"></i> Pengeluaran
        </a>
        <a href="<?= BASE_URL ?>/admin/laporan.php" class="nav-link <?= $currentPage == 'laporan.php' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i> Laporan
        </a>
        
        <div class="nav-section">Pengaturan</div>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="nav-link <?= $currentPage == 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> Pengaturan
        </a>
        <a href="<?= BASE_URL ?>/admin/profile.php" class="nav-link <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> Profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </nav>
</div>
