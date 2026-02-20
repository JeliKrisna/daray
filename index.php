<?php
session_start();
if (isset($_SESSION['admin'])) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEM INFRORMASI PELAYANAN ADMINISTRASI DESA MAJUNDRE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/index.css">
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo-section">
                    <div class="logo">
                        <i class="fas fa-landmark"></i>
                    </div>
                    <div class="brand-text">
                        <h1>KANTOR DESA MANJUNDRE</h1>
                        <p>Sistem Informasi Administrasi Desa</p>
                    </div>
                </div>
                <div class="village-info">
                    <p>DESA MAJUNDRE</p>
                    <p>Kec. Dusun Utara, Kab. Barito Selatan</p>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main>
        <div class="container">
            <div class="welcome-section">
                <h2>SELAMAT DATANG DI SISTEM INFRORMASI PELAYANAN ADMINISTRASI DESA MAJUNDRE</h2>
            </div>
            
            <div class="access-card card">
                <div class="access-content">
                    <div class="access-text">
                        <h3>Akses Sistem Administrasi</h3>
                        <p>Kelola data administrasi desa dengan mudah melalui sistem kami</p>
                        
                        <div class="btn-group">
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i>
                                Masuk
                            </a>
                            <a href="register.php" class="btn btn-outline">
                                <i class="fas fa-user-plus"></i>
                                Daftar
                            </a>
                        </div>
                    </div>
                    
                    <div class="visual-section">
                        <div class="logo-circle">
                            <div class="inner-circle">
                                <i class="fas fa-city"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="features-section">
                <div class="feature-card">
                    <div class="feature-icon blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <h4>Data Penduduk</h4>
                    <p>Kelola data penduduk desa secara digital</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon green">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h4>Administrasi</h4>
                    <p>Pengelolaan surat dan dokumen desa</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon purple">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Laporan</h4>
                    <p>Pembuatan laporan desa yang akurat</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>© 2023 Pemerintah Desa Majundre. Desa Manjundre.</p>
        </div>
    </footer>
</body>
</html>