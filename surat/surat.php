<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Query untuk mendapatkan total arsip dari tabel arsip
 $totalArsip = 0;
 $stmtArsip = $conn->query("SELECT COUNT(*) as total FROM arsip");
if ($stmtArsip) {
    $result = $stmtArsip->fetch_assoc();
    $totalArsip = $result['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .surat-card {
            transition: all 0.3s ease;
            border-radius: 1rem;
            overflow: hidden;
        }
        .surat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .btn-surat {
            transition: all 0.3s ease;
        }
        .btn-surat:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.2), 0 4px 6px -2px rgba(0, 0, 0, 0.1);
        }
        .gradient-bg-1 {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
        .gradient-bg-2 {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .gradient-bg-3 {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .gradient-bg-4 {
            background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-6 fade-in">
            <!-- Header dengan kartu statistik -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <div class="mb-4 md:mb-0">
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Surat Keterangan</h1>
                        <p class="text-gray-600">Kelola dan buat surat keterangan desa</p>
                    </div>
                        <div>
                        </div>
                    </div>
                </div>
            
            <!-- Kartu Pilihan Surat -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="surat-card bg-white shadow-lg">
                    <div class="gradient-bg-1 p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-bold text-white">Surat Keterangan Tidak Mampu</h2>
                            <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-white text-opacity-90 mt-2">Buat surat keterangan tidak mampu untuk penduduk yang membutuhkan bantuan</p>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center text-sm text-gray-500 mb-4">
                            <i class="fas fa-clock mr-2"></i>
                            <span>Estimasi waktu: 5 menit</span>
                        </div>
                        <a href="/administrasi_desa/surat/surat_tidak_mampu.php" class="btn-surat gradient-bg-1 text-white py-3 px-4 rounded-lg inline-flex items-center justify-center w-full">
                            <i class="fas fa-plus mr-2"></i>
                            Buat Surat
                        </a>
                    </div>
                    <div class="bg-gray-50 px-5 py-3 text-sm text-gray-500 border-t border-gray-100">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            <span>Diperlukan: Data penduduk dan KK</span>
                        </div>
                    </div>
                </div>
                
                <div class="surat-card bg-white shadow-lg">
                    <div class="gradient-bg-2 p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-bold text-white">Surat Keterangan Pindah Penduduk</h2>
                            <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-white text-opacity-90 mt-2">Buat surat keterangan pindah penduduk untuk keperluan administrasi penduduk</p>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center text-sm text-gray-500 mb-4">
                            <i class="fas fa-clock mr-2"></i>
                            <span>Estimasi waktu: 5 menit</span>
                        </div>
                        <a href="/administrasi_desa/surat/surat_pindah_penduduk.php" class="btn-surat gradient-bg-2 text-white py-3 px-4 rounded-lg inline-flex items-center justify-center w-full">
                            <i class="fas fa-plus mr-2"></i>
                            Buat Surat
                        </a>
                    </div>
                    <div class="bg-gray-50 px-5 py-3 text-sm text-gray-500 border-t border-gray-100">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            <span>Diperlukan: Data penduduk dan KK</span>
                        </div>
                    </div>
                </div>
                
                <div class="surat-card bg-white shadow-lg">
                    <div class="gradient-bg-3 p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-bold text-white">Surat Keterangan Ijin Usaha</h2>
                            <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-white text-opacity-90 mt-2">Buat surat keterangan ijin usaha untuk penduduk yang ingin memulai usaha</p>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center text-sm text-gray-500 mb-4">
                            <i class="fas fa-clock mr-2"></i>
                            <span>Estimasi waktu: 10 menit</span>
                        </div>
                        <a href="/administrasi_desa/surat/ijin_usaha.php" class="btn-surat gradient-bg-3 text-white py-3 px-4 rounded-lg inline-flex items-center justify-center w-full">
                            <i class="fas fa-plus mr-2"></i>
                            Buat Surat
                        </a>
                    </div>
                    <div class="bg-gray-50 px-5 py-3 text-sm text-gray-500 border-t border-gray-100">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            <span>Diperlukan: Data penduduk, KK, dan detail usaha</span>
                        </div>
                    </div>
                </div>
                
                <div class="surat-card bg-white shadow-lg">
                    <div class="gradient-bg-4 p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-bold text-white">Surat Ijin Keramaian</h2>
                            <div class="bg-white bg-opacity-20 p-2 rounded-lg">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-white text-opacity-90 mt-2">Buat surat ijin keramaian untuk kegiatan yang melibatkan banyak orang</p>
                    </div>
                    <div class="p-5">
                        <div class="flex items-center text-sm text-gray-500 mb-4">
                            <i class="fas fa-clock mr-2"></i>
                            <span>Estimasi waktu: 10 menit</span>
                        </div>
                        <a href="/administrasi_desa/surat/ijin_keramaian.php" class="btn-surat gradient-bg-4 text-white py-3 px-4 rounded-lg inline-flex items-center justify-center w-full">
                            <i class="fas fa-plus mr-2"></i>
                            Buat Surat
                        </a>
                    </div>
                    <div class="bg-gray-50 px-5 py-3 text-sm text-gray-500 border-t border-gray-100">
                        <div class="flex items-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            <span>Diperlukan: Data penyelenggara, detail acara, dan lokasi</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Panduan Penggunaan -->
            <div class="mt-8 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-6 border border-blue-100 shadow-md">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <div class="gradient-bg-1 p-3 rounded-lg">
                            <i class="fas fa-info-circle text-white text-xl"></i>
                        </div>
                    </div>
                    <div class="ml-4">
                        <h3 class="text-lg font-bold text-blue-800 mb-3">Panduan Penggunaan</h3>
                        <div class="text-blue-700">
                            <ul class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <li class="flex items-start">
                                    <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                                    <span>Pastikan data penduduk dan KK sudah terinput dengan benar sebelum membuat surat</span>
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                                    <span>Surat yang dibuat akan tersimpan di arsip dan dapat diunduh kapan saja</span>
                                </li>
                                <li class="flex items-start">
                                    <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                                    <span>Untuk surat ijin keramaian, pastikan estimasi jumlah peserta sudah sesuai</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>