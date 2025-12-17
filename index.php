<?php
/**
 * Landing Page - Fresh & Clean Laundry
 */

require_once __DIR__ . '/config/config.php';

// Redirect if logged in
if (isLoggedIn()) {
    redirect(BASE_URL . '/' . $_SESSION['role'] . '/dashboard.php');
}

$namaUsaha = getSetting('nama_usaha') ?? 'Fresh & Clean Laundry';
$alamat = getSetting('alamat') ?? 'Jl. Merdeka No. 123, Jakarta';
$telepon = getSetting('telepon') ?? '021-12345678';
$whatsapp = getSetting('whatsapp') ?? '08123456789';
$email = getSetting('email') ?? 'info@laundry.com';
$jamBuka = getSetting('jam_buka') ?? '07:00 - 21:00';

// Get layanan
$layananList = getRows("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY harga ASC LIMIT 8");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($namaUsaha) ?> - Layanan Laundry Profesional</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #06b6d4;
            --accent: #f59e0b;
            --dark: #1e293b;
            --light: #f8fafc;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: var(--dark);
            line-height: 1.6;
        }
        
        /* Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            padding: 15px 0;
            transition: all 0.3s;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--primary) !important;
        }
        
        .navbar-brand i {
            color: var(--secondary);
        }
        
        .nav-link {
            font-weight: 500;
            color: var(--dark) !important;
            margin: 0 10px;
            transition: color 0.3s;
        }
        
        .nav-link:hover {
            color: var(--primary) !important;
        }
        
        .btn-login {
            background: var(--primary);
            color: white !important;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
        }
        
        .btn-login:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 50%, #bfdbfe 100%);
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            padding-top: 80px;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 800px;
            height: 800px;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .hero::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(6, 182, 212, 0.1) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 20px;
            color: var(--dark);
        }
        
        .hero h1 span {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .hero p {
            font-size: 1.2rem;
            color: #64748b;
            margin-bottom: 30px;
        }
        
        .hero-buttons .btn {
            padding: 15px 35px;
            font-weight: 600;
            border-radius: 50px;
            margin-right: 15px;
            margin-bottom: 10px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(37, 99, 235, 0.4);
        }
        
        .btn-outline-dark {
            border: 2px solid var(--dark);
        }
        
        .hero-image {
            position: relative;
            z-index: 1;
        }
        
        .hero-image .illustration {
            width: 100%;
            max-width: 500px;
            filter: drop-shadow(0 20px 40px rgba(0,0,0,0.1));
        }
        
        .floating-card {
            position: absolute;
            background: white;
            padding: 15px 20px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            animation: float 3s ease-in-out infinite;
        }
        
        .floating-card.card-1 {
            top: 20%;
            left: -10%;
            animation-delay: 0s;
        }
        
        .floating-card.card-2 {
            bottom: 30%;
            right: -5%;
            animation-delay: 1s;
        }
        
        .floating-card i {
            font-size: 1.5rem;
            margin-right: 10px;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }
        
        /* Features */
        .features {
            padding: 100px 0;
            background: white;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 15px;
        }
        
        .section-title p {
            color: #64748b;
            font-size: 1.1rem;
        }
        
        .feature-card {
            text-align: center;
            padding: 40px 30px;
            border-radius: 20px;
            transition: all 0.3s;
            height: 100%;
            background: var(--light);
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            background: white;
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }
        
        .feature-icon i {
            font-size: 2rem;
            color: white;
        }
        
        .feature-card h4 {
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .feature-card p {
            color: #64748b;
            margin-bottom: 0;
        }
        
        /* Services */
        .services {
            padding: 100px 0;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
        }
        
        .services .section-title h2 {
            color: white;
        }
        
        .services .section-title p {
            color: #94a3b8;
        }
        
        .service-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 30px;
            transition: all 0.3s;
            height: 100%;
        }
        
        .service-card:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
        }
        
        .service-card .price {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--secondary);
        }
        
        .service-card .price span {
            font-size: 0.9rem;
            font-weight: 400;
            color: #94a3b8;
        }
        
        .service-card h5 {
            font-weight: 700;
            margin: 15px 0 10px;
        }
        
        .service-card p {
            color: #94a3b8;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }
        
        .service-card .badge {
            background: rgba(6, 182, 212, 0.2);
            color: var(--secondary);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        /* How It Works */
        .how-it-works {
            padding: 100px 0;
            background: var(--light);
        }
        
        .step-card {
            text-align: center;
            position: relative;
        }
        
        .step-number {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.5rem;
            font-weight: 800;
            color: white;
        }
        
        .step-card h5 {
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .step-card p {
            color: #64748b;
        }
        
        /* Contact */
        .contact {
            padding: 100px 0;
            background: white;
        }
        
        .contact-info {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 25px;
            padding: 50px;
            color: white;
            height: 100%;
        }
        
        .contact-info h3 {
            font-weight: 700;
            margin-bottom: 30px;
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .contact-item i {
            font-size: 1.5rem;
            margin-right: 15px;
            opacity: 0.9;
        }
        
        .contact-item h6 {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .contact-item p {
            margin-bottom: 0;
            opacity: 0.9;
        }
        
        .social-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            color: white;
            margin-right: 10px;
            transition: all 0.3s;
        }
        
        .social-links a:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-3px);
        }
        
        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 30px 0;
            text-align: center;
        }
        
        footer p {
            margin-bottom: 0;
            opacity: 0.7;
        }
        
        /* Responsive */
        @media (max-width: 991px) {
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .floating-card {
                display: none;
            }
        }
        
        @media (max-width: 767px) {
            .hero {
                text-align: center;
                padding: 120px 0 80px;
            }
            
            .hero h1 {
                font-size: 2rem;
            }
            
            .hero-image {
                margin-top: 50px;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-droplet-fill"></i> <?= htmlspecialchars($namaUsaha) ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="#home">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#features">Keunggulan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#services">Layanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Kontak</a></li>
                    <li class="nav-item ms-3">
                        <a class="btn btn-login" href="<?= BASE_URL ?>/login.php">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1>Laundry Bersih, <span>Hidup Lebih Fresh!</span></h1>
                    <p>Percayakan cucian Anda pada ahlinya. Layanan laundry profesional dengan hasil maksimal, harga terjangkau, dan pengerjaan tepat waktu.</p>
                    <div class="hero-buttons">
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>" class="btn btn-primary" target="_blank">
                            <i class="bi bi-whatsapp me-2"></i>Pesan Sekarang
                        </a>
                        <a href="<?= BASE_URL ?>/cek-status.php" class="btn btn-outline-dark">
                            <i class="bi bi-search me-2"></i>Cek Status
                        </a>
                    </div>
                    <div class="mt-4">
                        <div class="d-flex align-items-center gap-4 flex-wrap">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-2"></i>
                                <span>Gratis Antar Jemput</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-2"></i>
                                <span>Hasil Wangi Tahan Lama</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 hero-image text-center">
                    <svg class="illustration" viewBox="0 0 500 400" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- Washing Machine -->
                        <rect x="125" y="80" width="250" height="280" rx="20" fill="#e2e8f0"/>
                        <rect x="145" y="100" width="210" height="200" rx="15" fill="#f8fafc"/>
                        <circle cx="250" cy="200" r="70" fill="#2563eb" opacity="0.2"/>
                        <circle cx="250" cy="200" r="50" fill="#2563eb" opacity="0.4"/>
                        <circle cx="250" cy="200" r="30" fill="#06b6d4"/>
                        <!-- Bubbles -->
                        <circle cx="220" cy="170" r="10" fill="white" opacity="0.8"/>
                        <circle cx="280" cy="180" r="8" fill="white" opacity="0.8"/>
                        <circle cx="260" cy="220" r="12" fill="white" opacity="0.8"/>
                        <circle cx="230" cy="230" r="6" fill="white" opacity="0.8"/>
                        <!-- Control Panel -->
                        <rect x="145" y="310" width="210" height="40" rx="5" fill="#1e293b"/>
                        <circle cx="180" cy="330" r="12" fill="#06b6d4"/>
                        <circle cx="220" cy="330" r="8" fill="#f59e0b"/>
                        <rect x="260" y="322" width="80" height="16" rx="3" fill="#374151"/>
                        <!-- Clothes floating -->
                        <path d="M100 120 Q80 100 100 80 Q120 60 140 80 Q160 100 140 120 Q120 140 100 120" fill="#f59e0b" opacity="0.6"/>
                        <path d="M380 150 Q360 130 380 110 Q400 90 420 110 Q440 130 420 150 Q400 170 380 150" fill="#2563eb" opacity="0.6"/>
                        <path d="M420 260 Q400 240 420 220 Q440 200 460 220 Q480 240 460 260 Q440 280 420 260" fill="#06b6d4" opacity="0.6"/>
                        <!-- Stars/Sparkles -->
                        <path d="M90 200 L95 210 L105 210 L97 217 L100 227 L90 220 L80 227 L83 217 L75 210 L85 210 Z" fill="#f59e0b"/>
                        <path d="M400 80 L403 87 L410 87 L405 92 L407 99 L400 94 L393 99 L395 92 L390 87 L397 87 Z" fill="#f59e0b"/>
                    </svg>
                    
                    <div class="floating-card card-1">
                        <i class="bi bi-clock text-primary"></i>
                        <span class="fw-semibold">Express 1 Hari</span>
                    </div>
                    
                    <div class="floating-card card-2">
                        <i class="bi bi-star-fill text-warning"></i>
                        <span class="fw-semibold">Rating 4.9</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Features -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-title">
                <h2>Kenapa Pilih Kami?</h2>
                <p>Layanan terbaik untuk pakaian kesayangan Anda</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-droplet-half"></i>
                        </div>
                        <h4>Deterjen Premium</h4>
                        <p>Menggunakan deterjen berkualitas tinggi yang aman untuk semua jenis kain</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <h4>Tepat Waktu</h4>
                        <p>Jaminan pengerjaan sesuai estimasi, ada layanan express 1 hari</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-truck"></i>
                        </div>
                        <h4>Antar Jemput</h4>
                        <p>Layanan antar jemput gratis untuk area tertentu</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h4>Garansi Cucian</h4>
                        <p>Garansi cuci ulang jika tidak sesuai standar kebersihan</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Services -->
    <section class="services" id="services">
        <div class="container">
            <div class="section-title">
                <h2>Layanan Kami</h2>
                <p>Berbagai pilihan layanan sesuai kebutuhan Anda</p>
            </div>
            
            <div class="row g-4">
                <?php foreach ($layananList as $layanan): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="service-card">
                        <div class="price">
                            <?= formatRupiah($layanan['harga']) ?>
                            <span>/ <?= $layanan['satuan'] ?></span>
                        </div>
                        <h5><?= htmlspecialchars($layanan['nama']) ?></h5>
                        <p><?= htmlspecialchars($layanan['deskripsi'] ?? '-') ?></p>
                        <span class="badge">
                            <i class="bi bi-clock me-1"></i><?= $layanan['estimasi_hari'] ?> hari
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    
    <!-- How It Works -->
    <section class="how-it-works">
        <div class="container">
            <div class="section-title">
                <h2>Cara Pemesanan</h2>
                <p>Proses mudah dan cepat</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="step-card">
                        <div class="step-number">1</div>
                        <h5>Hubungi Kami</h5>
                        <p>Via WhatsApp atau datang langsung ke outlet kami</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step-card">
                        <div class="step-number">2</div>
                        <h5>Serahkan Cucian</h5>
                        <p>Kami akan menimbang dan mencatat pesanan Anda</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step-card">
                        <div class="step-number">3</div>
                        <h5>Proses Laundry</h5>
                        <p>Cucian diproses dengan standar kualitas terbaik</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="step-card">
                        <div class="step-number">4</div>
                        <h5>Ambil/Diantar</h5>
                        <p>Cucian siap diambil atau diantar ke lokasi Anda</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Contact -->
    <section class="contact" id="contact">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="contact-info">
                        <h3><i class="bi bi-geo-alt me-2"></i>Hubungi Kami</h3>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="contact-item">
                                    <i class="bi bi-building"></i>
                                    <div>
                                        <h6>Alamat</h6>
                                        <p><?= htmlspecialchars($alamat) ?></p>
                                    </div>
                                </div>
                                <div class="contact-item">
                                    <i class="bi bi-telephone"></i>
                                    <div>
                                        <h6>Telepon</h6>
                                        <p><?= htmlspecialchars($telepon) ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="contact-item">
                                    <i class="bi bi-whatsapp"></i>
                                    <div>
                                        <h6>WhatsApp</h6>
                                        <p><?= htmlspecialchars($whatsapp) ?></p>
                                    </div>
                                </div>
                                <div class="contact-item">
                                    <i class="bi bi-clock"></i>
                                    <div>
                                        <h6>Jam Operasional</h6>
                                        <p>Setiap Hari: <?= htmlspecialchars($jamBuka) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <hr class="my-4 opacity-25">
                        
                        <div class="social-links">
                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $whatsapp) ?>" target="_blank"><i class="bi bi-whatsapp"></i></a>
                            <a href="#"><i class="bi bi-instagram"></i></a>
                            <a href="#"><i class="bi bi-facebook"></i></a>
                            <a href="mailto:<?= htmlspecialchars($email) ?>"><i class="bi bi-envelope"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($namaUsaha) ?>. All rights reserved.</p>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
        
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.padding = '10px 0';
                navbar.style.boxShadow = '0 5px 30px rgba(0,0,0,0.15)';
            } else {
                navbar.style.padding = '15px 0';
                navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.1)';
            }
        });
    </script>
</body>
</html>
