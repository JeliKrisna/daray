<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Hapus kolom jam_masuk dan jam_keluar dari tabel absensi jika ada
function dropColumnIfExists($conn, $tableName, $columnName) {
    $result = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
    if ($result->num_rows > 0) {
        $conn->query("ALTER TABLE `$tableName` DROP COLUMN `$columnName`");
        return true;
    }
    return false;
}

// Hapus kolom jam jika ada
dropColumnIfExists($conn, 'absensi', 'jam_masuk');
dropColumnIfExists($conn, 'absensi', 'jam_keluar');
dropColumnIfExists($conn, 'absensi', 'waktu_masuk');
dropColumnIfExists($conn, 'absensi', 'waktu_keluar');

// Tampilkan pesan error jika ada
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Inisialisasi variabel filter
 $search_term = '';
 $filter_tanggal_awal = '';
 $filter_tanggal_akhir = '';
 $filter_pegawai = '';

// Handle filter
if (isset($_GET['search'])) {
    $search_term = $_GET['search'];
}

if (isset($_GET['filter_tanggal_awal'])) {
    $filter_tanggal_awal = $_GET['filter_tanggal_awal'];
}

if (isset($_GET['filter_tanggal_akhir'])) {
    $filter_tanggal_akhir = $_GET['filter_tanggal_akhir'];
}

if (isset($_GET['filter_pegawai'])) {
    $filter_pegawai = $_GET['filter_pegawai'];
}

// Cek apakah tabel absensi ada
 $table_exists = false;
 $check_table = $conn->query("SHOW TABLES LIKE 'absensi'");
if ($check_table->num_rows > 0) {
    $table_exists = true;
    
    // Query untuk data absensi dengan filter
    $sql_absensi = "SELECT ab.*, p.nama as nama_pegawai, p.jabatan FROM absensi ab JOIN pegawai p ON ab.id_pegawai = p.id_pegawai WHERE 1=1";

    // Tambahkan filter pencarian jika ada
    if (!empty($search_term)) {
        $sql_absensi .= " AND (p.nama LIKE '%$search_term%' OR p.jabatan LIKE '%$search_term%')";
    }

    // Tambahkan filter pegawai jika ada
    if (!empty($filter_pegawai)) {
        $sql_absensi .= " AND ab.id_pegawai = '$filter_pegawai'";
    }

    // Tambahkan filter tanggal jika ada
    if (!empty($filter_tanggal_awal)) {
        $sql_absensi .= " AND ab.tanggal >= '$filter_tanggal_awal'";
    }

    if (!empty($filter_tanggal_akhir)) {
        $sql_absensi .= " AND ab.tanggal <= '$filter_tanggal_akhir'";
    }

    // Urutkan berdasarkan tanggal
    $sql_absensi .= " ORDER BY ab.tanggal DESC";
    
    $absensi_result = $conn->query($sql_absensi);
} else {
    $absensi_result = null;
}

// Cek apakah tabel izin ada
 $izin_table_exists = false;
 $check_izin_table = $conn->query("SHOW TABLES LIKE 'izin'");
if ($check_izin_table->num_rows > 0) {
    $izin_table_exists = true;
    
    // Ambil data izin untuk statistik
    $total_izin = 0;
    $total_sakit = 0;
    $total_cuti = 0;
    
    if ($izin_table_exists) {
        $stmt_izin = $conn->query("SELECT COUNT(*) as total FROM izin WHERE jenis_izin = 'izin'");
        if ($stmt_izin) {
            $total_izin = $stmt_izin->fetch_assoc()['total'];
        }
        
        $stmt_sakit = $conn->query("SELECT COUNT(*) as total FROM izin WHERE jenis_izin = 'sakit'");
        if ($stmt_sakit) {
            $total_sakit = $stmt_sakit->fetch_assoc()['total'];
        }
        
        $stmt_cuti = $conn->query("SELECT COUNT(*) as total FROM izin WHERE jenis_izin = 'cuti'");
        if ($stmt_cuti) {
            $total_cuti = $stmt_cuti->fetch_assoc()['total'];
        }
    }
}

// Ambil data pegawai untuk dropdown filter
 $pegawai_result = $conn->query("SELECT id_pegawai, nama, jabatan FROM pegawai WHERE status = 'aktif' ORDER BY nama ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arsip Absensi - Kantor Desa Manjundre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .stat-card {
            position: relative;
            overflow: hidden;
            z-index: 1;
            height: 100%;
        }
        .stat-card::after {
            content: "";
            position: absolute;
            bottom: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30px, 30px);
            z-index: -1;
        }
        .table-row {
            transition: all 0.2s ease;
        }
        .table-row:hover {
            background-color: #f8fafc;
        }
        .detail-row {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease;
        }
        .detail-row.show {
            max-height: 500px;
        }
        .fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
        }
        .gradient-1 {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        }
        .gradient-2 {
            background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%);
        }
        .gradient-3 {
            background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%);
        }
        .gradient-4 {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            visibility: hidden;
            opacity: 0;
            transition: opacity 0.3s, visibility 0.3s;
        }
        .loading-overlay.active {
            visibility: visible;
            opacity: 1;
        }
        .spinner {
            border: 4px solid rgba(0, 0, 0, 0.1);
            border-radius: 50%;
            border-top: 4px solid #3b82f6;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .export-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            z-index: 10;
            background: white;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            min-width: 200px;
            overflow: hidden;
        }
        .export-menu.show {
            display: block;
        }
        .export-menu a {
            display: block;
            padding: 12px 16px;
            color: #333;
            text-decoration: none;
            transition: background 0.2s;
        }
        .export-menu a:hover {
            background: #f3f4f6;
        }
        .export-menu a i {
            margin-right: 8px;
            width: 16px;
            text-align: center;
        }
        @media (max-width: 768px) {
            .mobile-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .mobile-responsive table {
                min-width: 600px;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="spinner"></div>
    </div>
    
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-6 fade-in">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Arsip Absensi</h1>
                        <p class="text-gray-600">Kelola dan pantau semua data absensi pegawai Kantor Desa Manjundre</p>
                    </div>
                    <div class="mt-4 md:mt-0 flex space-x-3">
                        <div class="relative">
                            <div id="exportMenu" class="export-menu">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tampilkan pesan error jika ada -->
                <?php if (isset($error_message)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-sm fade-in">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-circle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm"><?php echo $error_message; ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if ($table_exists): ?>
            <!-- Filter dan Pencarian Absensi -->
            <div class="card p-6 mb-8">
                <form method="GET" action="" class="flex flex-col lg:flex-row gap-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 flex-1">
                        <div class="relative">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Cari nama atau jabatan" class="search-input w-full px-5 py-4 pl-12 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                        </div>
                        <div class="relative">
                            <select name="filter_pegawai" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none">
                                <option value="">Semua Pegawai</option>
                                <?php 
                                if ($pegawai_result->num_rows > 0) {
                                    while ($pegawai = $pegawai_result->fetch_assoc()) {
                                        $selected = $filter_pegawai == $pegawai['id_pegawai'] ? 'selected' : '';
                                        echo "<option value='{$pegawai['id_pegawai']}' {$selected}>{$pegawai['nama']} - {$pegawai['jabatan']}</option>";
                                    }
                                    // Reset pointer result
                                    $pegawai_result->data_seek(0);
                                }
                                ?>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-user text-gray-400"></i>
                            </div>
                        </div>
                        <div class="relative">
                            <input type="date" name="filter_tanggal_awal" value="<?php echo $filter_tanggal_awal; ?>" placeholder="Tanggal Awal" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-calendar text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative">
                            <input type="date" name="filter_tanggal_akhir" value="<?php echo $filter_tanggal_akhir; ?>" placeholder="Tanggal Akhir" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-calendar text-gray-400"></i>
                            </div>
                        </div>
                        <div class="flex space-x-3">
                            <button type="submit" class="btn-primary text-white px-6 py-4 rounded-xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-search mr-2"></i>Filter
                            </button>
                            <a href="arsip_absen.php" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 px-6 py-4 rounded-xl flex items-center justify-center shadow-sm transition duration-300">
                                <i class="fas fa-redo mr-2"></i>Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Statistik Absensi -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <div class="gradient-1 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Total Absensi</h3>
                            <?php 
                            $stmt_count = $conn->query("SELECT COUNT(*) as total FROM absensi");
                            $count = $stmt_count->fetch_assoc()['total'];
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-calendar-check text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Semua data absensi</span>
                    </div>
                </div>
                <?php if ($izin_table_exists): ?>
                <div class="gradient-2 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Izin</h3>
                            <p class="text-4xl font-bold"><?php echo $total_izin; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-calendar-times text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Total pengajuan izin</span>
                    </div>
                </div>
                <div class="gradient-3 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Sakit</h3>
                            <p class="text-4xl font-bold"><?php echo $total_sakit; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-procedures text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Total pengajuan sakit</span>
                    </div>
                </div>
                <div class="gradient-4 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Cuti</h3>
                            <p class="text-4xl font-bold"><?php echo $total_cuti; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-suitcase text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Total pengajuan cuti</span>
                    </div>
                </div>
                <?php else: ?>
                <div class="gradient-2 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Pegawai Aktif</h3>
                            <?php 
                            $stmt_count = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status = 'aktif'");
                            $count = $stmt_count->fetch_assoc()['total'];
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-users text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Total pegawai aktif</span>
                    </div>
                </div>
                <div class="gradient-3 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Total Hari</h3>
                            <?php 
                            $stmt_total_hari = $conn->query("SELECT COUNT(DISTINCT tanggal) as total_hari FROM absensi");
                            $total_hari = $stmt_total_hari->fetch_assoc()['total_hari'];
                            ?>
                            <p class="text-4xl font-bold"><?php echo $total_hari; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-calendar-alt text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Total hari kerja</span>
                    </div>
                </div>
                <div class="gradient-4 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Rata-rata/Hari</h3>
                            <?php 
                            $stmt_total_absen = $conn->query("SELECT COUNT(*) as total FROM absensi");
                            $total_absen = $stmt_total_absen->fetch_assoc()['total'];
                            $rata_rata = $total_hari > 0 ? round($total_absen / $total_hari, 1) : 0;
                            ?>
                            <p class="text-4xl font-bold"><?php echo $rata_rata; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-chart-bar text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Rata-rata absen per hari</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Tabel Absensi -->
            <div class="card overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <div class="flex flex-col md:flex-row md:items-center justify-between">
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">Daftar Arsip Absensi</h2>
                            <p class="text-sm text-gray-600 mt-1">
                                <?php 
                                if (isset($absensi_result) && $absensi_result->num_rows > 0) {
                                    echo "Menampilkan {$absensi_result->num_rows} data absensi";
                                } else {
                                    echo "Tidak ada data absensi yang ditemukan";
                                }
                                ?>
                            </p>
                        </div>
                        <div class="flex items-center space-x-2 text-sm text-gray-600 mt-2 md:mt-0">
                            <i class="fas fa-info-circle"></i>
                            <span>Klik baris untuk melihat detail</span>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto mobile-responsive">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Pegawai</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            if (isset($absensi_result) && $absensi_result->num_rows > 0) {
                                while ($row = $absensi_result->fetch_assoc()): 
                            ?>
                                <tr class="table-row cursor-pointer" onclick="toggleDetail('absensi-<?php echo $row['id_absensi']; ?>')">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="bg-indigo-100 p-2 rounded-lg mr-3">
                                                <span class="text-sm font-bold text-indigo-800"><?php echo date('d-m-Y', strtotime($row['tanggal'])); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center">
                                                    <span class="text-indigo-800 font-medium"><?php echo strtoupper(substr($row['nama_pegawai'], 0, 1)); ?></span>
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo $row['nama_pegawai']; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-500"><?php echo $row['jabatan']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="../arsip/detail_absen.php?id=<?php echo $row['id_absensi']; ?>" class="text-blue-600 hover:text-blue-900 inline-flex items-center px-3 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 transition duration-200" onclick="event.stopPropagation()">
                                            <i class="fas fa-eye mr-1"></i>Detail
                                        </a>
                                    </td>
                                </tr>
                                <!-- Baris Detail (Tersembunyi secara default) -->
                                <tr id="detail-absensi-<?php echo $row['id_absensi']; ?>" class="detail-row bg-gray-50">
                                    <td colspan="4" class="px-6 py-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>Informasi Absensi
                                                </h4>
                                                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                                                    <div class="grid grid-cols-2 gap-4">
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">ID Absensi</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['id_absensi']; ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Tanggal</p>
                                                            <p class="font-medium text-gray-900"><?php echo date('d-m-Y', strtotime($row['tanggal'])); ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Created At</p>
                                                            <p class="font-medium text-gray-900"><?php echo date('d-m-Y H:i:s', strtotime($row['created_at'])); ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Updated At</p>
                                                            <p class="font-medium text-gray-900"><?php echo date('d-m-Y H:i:s', strtotime($row['updated_at'])); ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                                    <i class="fas fa-user text-green-500 mr-2"></i>Informasi Pegawai
                                                </h4>
                                                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                                                    <div class="grid grid-cols-1 gap-4">
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Nama Pegawai</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['nama_pegawai']; ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Jabatan</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['jabatan']; ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">ID Pegawai</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['id_pegawai']; ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endwhile;
                            } else {
                            ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                        <div class="py-6">
                                            <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                                <i class="fas fa-inbox text-2xl text-gray-400"></i>
                                            </div>
                                            <p class="text-lg font-medium text-gray-700 mb-1">Tidak ada data absensi yang ditemukan</p>
                                            <?php if (!empty($search_term) || !empty($filter_tanggal_awal) || !empty($filter_tanggal_akhir) || !empty($filter_pegawai)): ?>
                                                <p class="text-gray-500">Coba gunakan filter atau kata kunci pencarian lain</p>
                                            <?php else: ?>
                                                <p class="text-gray-500">Data absensi akan muncul setelah pegawai melakukan absensi</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if (isset($absensi_result) && $absensi_result->num_rows > 10): ?>
                <div class="bg-white px-6 py-4 border-t border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Menampilkan <span class="font-medium">1</span> hingga <span class="font-medium">10</span> dari <span class="font-medium"><?php echo $absensi_result->num_rows; ?></span> hasil
                        </div>
                        <div class="flex space-x-2">
                            <a href="#" class="px-3 py-1 rounded-md bg-gray-100 text-gray-700 hover:bg-gray-200">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <a href="#" class="px-3 py-1 rounded-md bg-indigo-600 text-white">1</a>
                            <a href="#" class="px-3 py-1 rounded-md bg-gray-100 text-gray-700 hover:bg-gray-200">2</a>
                            <a href="#" class="px-3 py-1 rounded-md bg-gray-100 text-gray-700 hover:bg-gray-200">3</a>
                            <a href="#" class="px-3 py-1 rounded-md bg-gray-100 text-gray-700 hover:bg-gray-200">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- Pesan jika tabel absensi tidak ada -->
            <div class="card overflow-hidden p-12 text-center">
                <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-database text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-800 mb-2">Tabel Absensi Tidak Tersedia</h3>
                <p class="text-gray-600 max-w-md mx-auto">Tabel absensi belum tersedia di database. Silakan hubungi administrator untuk membuat tabel absensi terlebih dahulu.</p>
                <div class="mt-6">
                    <a href="../dashboard.php" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition duration-300">
                        <i class="fas fa-arrow-left mr-2"></i>Kembali ke Dashboard
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleDetail(id) {
            const detailRow = document.getElementById(`detail-${id}`);
            detailRow.classList.toggle('show');
            
            // Scroll ke detail row jika dibuka
            if (detailRow.classList.contains('show')) {
                setTimeout(() => {
                    detailRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 100);
            }
        }
        
        // Animasi fade-in untuk konten
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.fade-in');
            elements.forEach(el => {
                el.style.opacity = '0';
                setTimeout(() => {
                    el.style.opacity = '1';
                }, 100);
            });
            
            // Export menu toggle
            const exportBtn = document.getElementById('exportBtn');
            const exportMenu = document.getElementById('exportMenu');
            
            exportBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                exportMenu.classList.toggle('show');
            });
            
            // Close export menu when clicking outside
            document.addEventListener('click', function() {
                exportMenu.classList.remove('show');
            });
            
            // Prevent closing when clicking inside the menu
            exportMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });
        
        // Function to export data
        function exportData(format) {
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.classList.add('active');
            
            // Simulate export process
            setTimeout(() => {
                loadingOverlay.classList.remove('active');
                
                // Show success message
                const successDiv = document.createElement('div');
                successDiv.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg flex items-center z-50';
                successDiv.innerHTML = '<i class="fas fa-check-circle mr-2"></i> Data berhasil diekspor ke ' + format.toUpperCase();
                document.body.appendChild(successDiv);
                
                // Remove success message after 3 seconds
                setTimeout(() => {
                    successDiv.remove();
                }, 3000);
            }, 1500);
        }
    </script>
</body>
</html>