<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="sidebar">
    <div class="logo">
        <h4><i class="bi bi-droplet-fill"></i> LAUNDRY</h4>
        <span><?= getSetting('nama_usaha') ?? 'Laundry System' ?></span>
    </div>
    
    <div class="user-panel">
        <img src="<?= BASE_URL ?>/assets/uploads/<?= $_SESSION['foto'] ?? 'default.png' ?>" alt="User">
        <div class="info">
            <span class="name"><?= $_SESSION['nama'] ?? 'Kasir' ?></span>
            <span class="role">Kasir</span>
        </div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-section">Menu Utama</div>
        <a href="<?= BASE_URL ?>/kasir/dashboard.php" class="nav-link <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <div class="nav-section">Transaksi</div>
        <a href="<?= BASE_URL ?>/kasir/transaksi.php" class="nav-link <?= $currentPage == 'transaksi.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> Daftar Transaksi
        </a>
        <a href="<?= BASE_URL ?>/kasir/transaksi_baru.php" class="nav-link <?= $currentPage == 'transaksi_baru.php' ? 'active' : '' ?>">
            <i class="bi bi-plus-circle"></i> Transaksi Baru
        </a>
        
        <div class="nav-section">Data</div>
        <a href="<?= BASE_URL ?>/kasir/pelanggan.php" class="nav-link <?= $currentPage == 'pelanggan.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> Pelanggan
        </a>
        <a href="<?= BASE_URL ?>/kasir/layanan.php" class="nav-link <?= $currentPage == 'layanan.php' ? 'active' : '' ?>">
            <i class="bi bi-tags"></i> Daftar Layanan
        </a>
        
        <div class="nav-section">Akun</div>
        <a href="<?= BASE_URL ?>/kasir/profile.php" class="nav-link <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> Profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </nav>
</div>
