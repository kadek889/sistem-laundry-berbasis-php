<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>

<div class="sidebar">
    <div class="logo">
        <h4><i class="bi bi-droplet-fill"></i> LAUNDRY</h4>
        <span><?= getSetting('nama_usaha') ?></span>
    </div>
    
    <div class="user-panel">
        <img src="<?= BASE_URL ?>/assets/uploads/<?= $_SESSION['photo'] ?? 'default.png' ?>" alt="User">
        <div class="info">
            <span class="name"><?= $_SESSION['name'] ?? 'Petugas' ?></span>
            <span class="role">Petugas Laundry</span>
        </div>
    </div>
    
    <nav class="nav-menu">
        <div class="nav-section">Menu Utama</div>
        <a href="<?= BASE_URL ?>/petugas/dashboard.php" class="nav-link <?= $currentPage == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        
        <div class="nav-section">Pekerjaan</div>
        <a href="<?= BASE_URL ?>/petugas/queue.php" class="nav-link <?= $currentPage == 'queue.php' ? 'active' : '' ?>">
            <i class="bi bi-list-check"></i> Antrian Cucian
        </a>
        <a href="<?= BASE_URL ?>/petugas/process.php" class="nav-link <?= $currentPage == 'process.php' ? 'active' : '' ?>">
            <i class="bi bi-arrow-repeat"></i> Sedang Diproses
        </a>
        <a href="<?= BASE_URL ?>/petugas/completed.php" class="nav-link <?= $currentPage == 'completed.php' ? 'active' : '' ?>">
            <i class="bi bi-check-circle"></i> Selesai
        </a>
        
        <div class="nav-section">Akun</div>
        <a href="<?= BASE_URL ?>/petugas/profile.php" class="nav-link <?= $currentPage == 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i> Profil
        </a>
        <a href="<?= BASE_URL ?>/logout.php" class="nav-link text-danger">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </nav>
</div>
