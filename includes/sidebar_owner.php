<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="sidebar">
    <div class="logo">
        <h4><i class="bi bi-droplet-fill"></i> LAUNDRY</h4>
        <span><?= getSetting('nama_usaha') ?></span>
    </div>
    
    <div class="user-panel">
        <img src="<?= BASE_URL ?>/assets/uploads/<?= $_SESSION['photo'] ?? 'default.png' ?>" alt="User">
        <div class="info">
            <span class="name"><?= $_SESSION['name'] ?? 'Owner' ?></span>
            <span class="role">Owner</span>
        </div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-section">Menu Utama</div>
        <a href="<?= BASE_URL ?>/owner/dashboard.php" class="nav-link <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <div class="nav-section">Laporan</div>
        <a href="<?= BASE_URL ?>/owner/reports.php" class="nav-link <?= $currentPage == 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i> Laporan Keuangan
        </a>
        <a href="<?= BASE_URL ?>/owner/transactions.php" class="nav-link <?= $currentPage == 'transactions.php' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> Riwayat Transaksi
        </a>
        <a href="<?= BASE_URL ?>/owner/performance.php" class="nav-link <?= $currentPage == 'performance.php' ? 'active' : '' ?>">
            <i class="bi bi-graph-up"></i> Performa Karyawan
        </a>
        
        <div class="nav-section">Akun</div>
        <a href="<?= BASE_URL ?>/owner/profile.php" class="nav-link <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> Profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </nav>
</div>
