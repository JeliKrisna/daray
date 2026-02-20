<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Tampilkan pesan error jika ada
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// Inisialisasi variabel filter
 $search_term = '';
 $filter_status_absen = '';
 $filter_tanggal_awal = '';
 $filter_tanggal_akhir = '';
 $filter_pegawai = '';

// Handle filter
if (isset($_GET['search'])) {
    $search_term = $_GET['search'];
}

if (isset($_GET['filter_status_absen'])) {
    $filter_status_absen = $_GET['filter_status_absen'];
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
    
    // Cek struktur tabel absensi untuk mengetahui nama kolom yang benar
    $table_structure = $conn->query("DESCRIBE absensi");
    $columns = [];
    while ($column = $table_structure->fetch_assoc()) {
        $columns[] = $column['Field'];
    }
    
    // Debug: Tampilkan semua kolom yang ditemukan
    // echo "<pre>"; print_r($columns); echo "</pre>";
    
    // Tentukan nama kolom berdasarkan struktur tabel
    $jam_masuk_col = in_array('jam_masuk', $columns) ? 'jam_masuk' : (in_array('waktu_masuk', $columns) ? 'waktu_masuk' : '');
    $jam_keluar_col = in_array('jam_keluar', $columns) ? 'jam_keluar' : (in_array('waktu_keluar', $columns) ? 'waktu_keluar' : '');
    
    // Cek kolom status dengan berbagai kemungkinan nama
    $status_col = '';
    if (in_array('status', $columns)) {
        $status_col = 'status';
    } elseif (in_array('kehadiran', $columns)) {
        $status_col = 'kehadiran';
    } elseif (in_array('status_kehadiran', $columns)) {
        $status_col = 'status_kehadiran';
    } elseif (in_array('absen_status', $columns)) {
        $status_col = 'absen_status';
    }
    
    $keterangan_col = in_array('keterangan', $columns) ? 'keterangan' : (in_array('alasan', $columns) ? 'alasan' : '');
    
    // Query untuk data absensi dengan filter
    $sql_absensi = "SELECT ab.*, p.nama as nama_pegawai, p.jabatan FROM absensi ab JOIN pegawai p ON ab.id_pegawai = p.id_pegawai WHERE 1=1";

    // Tambahkan filter pencarian jika ada
    if (!empty($search_term)) {
        $sql_absensi .= " AND (p.nama LIKE '%$search_term%' OR p.jabatan LIKE '%$search_term%')";
    }

    // Tambahkan filter status jika ada dan kolom status ada
    if (!empty($filter_status_absen) && !empty($status_col)) {
        $sql_absensi .= " AND ab.$status_col = '$filter_status_absen'";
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

    // Tambahkan ORDER BY jika kolom jam masuk ada
    if (!empty($jam_masuk_col)) {
        $sql_absensi .= " ORDER BY ab.tanggal DESC, ab.$jam_masuk_col DESC";
    } else {
        $sql_absensi .= " ORDER BY ab.tanggal DESC";
    }
    
    // Debug: Tampilkan query SQL
    // echo "<pre>$sql_absensi: $sql_absensi</pre>";
    
    $absensi_result = $conn->query($sql_absensi);
} else {
    $absensi_result = null;
    $jam_masuk_col = '';
    $jam_keluar_col = '';
    $status_col = '';
    $keterangan_col = '';
}

// Ambil data pegawai untuk dropdown filter
 $pegawai_result = $conn->query("SELECT id_pegawai, nama, jabatan FROM pegawai WHERE status = 'aktif' ORDER BY nama ASC");

// Fungsi untuk mendapatkan warna badge berdasarkan status absensi
function getAbsensiBadgeColor($status) {
    switch ($status) {
        case 'hadir':
            return 'bg-green-100 text-green-800';
        case 'izin':
            return 'bg-yellow-100 text-yellow-800';
        case 'sakit':
            return 'bg-blue-100 text-blue-800';
        case 'alpha':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

// Fungsi untuk mendapatkan ikon berdasarkan status absensi
function getAbsensiIcon($status) {
    switch ($status) {
        case 'hadir':
            return 'fa-user-check';
        case 'izin':
            return 'fa-user-clock';
        case 'sakit':
            return 'fa-user-injured';
        case 'alpha':
            return 'fa-user-times';
        default:
            return 'fa-user';
    }
}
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
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .stat-card {
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        .stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 100%);
            z-index: -1;
        }
        .table-row-hover:hover {
            background-color: rgba(249, 250, 251, 0.8);
        }
        .detail-row {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1);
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
        .custom-gradient-1 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .custom-gradient-2 {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .custom-gradient-3 {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .custom-gradient-4 {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .filter-dropdown {
            transition: all 0.3s ease;
        }
        .tooltip {
            position: relative;
        }
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 200px;
            background-color: #555;
            color: #fff;
            text-align: center;
            border-radius: 6px;
            padding: 5px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -100px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 12px;
        }
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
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
            border-top: 4px solid #667eea;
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
            <div class="mb-10">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Arsip Absensi</h1>
                        <p class="text-gray-600">Kelola dan pantau semua data absensi pegawai Kantor Desa Manjundre</p>
                    </div>
                    <div class="mt-4 md:mt-0 flex space-x-3">
                        <div class="relative">
                            <button id="exportBtn" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 px-4 py-2 rounded-lg flex items-center shadow-sm transition duration-300">
                                <i class="fas fa-download mr-2"></i>Export
                                <i class="fas fa-chevron-down ml-2 text-xs"></i>
                            </button>
                            <div id="exportMenu" class="export-menu">
                                <a href="#" onclick="exportData('excel'); return false;">
                                    <i class="fas fa-file-excel text-green-600"></i>Export ke Excel
                                </a>
                                <a href="#" onclick="exportData('pdf'); return false;">
                                    <i class="fas fa-file-pdf text-red-600"></i>Export ke PDF
                                </a>
                                <a href="#" onclick="exportData('csv'); return false;">
                                    <i class="fas fa-file-csv text-blue-600"></i>Export ke CSV
                                </a>
                            </div>
                        </div>
                        <a href="cetak_absen.php" target="_blank" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 px-4 py-2 rounded-lg flex items-center shadow-sm transition duration-300">
                            <i class="fas fa-print mr-2"></i>Cetak
                        </a>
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
            <div class="glass-effect rounded-xl shadow-lg p-6 mb-8 card-hover">
                <form method="GET" action="" class="flex flex-col lg:flex-row gap-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 flex-1">
                        <div class="relative">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Cari nama atau jabatan" class="w-full px-5 py-4 pl-12 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                        </div>
                        <div class="relative">
                            <select name="filter_pegawai" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm appearance-none filter-dropdown">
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
                        <?php if (!empty($status_col)): ?>
                        <div class="relative">
                            <select name="filter_status_absen" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm appearance-none filter-dropdown">
                                <option value="">Semua Status</option>
                                <option value="hadir" <?php echo $filter_status_absen == 'hadir' ? 'selected' : ''; ?>>Hadir</option>
                                <option value="izin" <?php echo $filter_status_absen == 'izin' ? 'selected' : ''; ?>>Izin</option>
                                <option value="sakit" <?php echo $filter_status_absen == 'sakit' ? 'selected' : ''; ?>>Sakit</option>
                                <option value="alpha" <?php echo $filter_status_absen == 'alpha' ? 'selected' : ''; ?>>Alpha</option>
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-filter text-gray-400"></i>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="relative">
                            <input type="text" disabled value="Filter status tidak tersedia" class="w-full px-5 py-4 border border-gray-300 rounded-xl bg-gray-100 text-gray-500 shadow-sm">
                        </div>
                        <?php endif; ?>
                        <div class="relative">
                            <input type="date" name="filter_tanggal_awal" value="<?php echo $filter_tanggal_awal; ?>" placeholder="Tanggal Awal" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-calendar text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <div class="relative">
                            <input type="date" name="filter_tanggal_akhir" value="<?php echo $filter_tanggal_akhir; ?>" placeholder="Tanggal Akhir" class="w-full px-5 py-4 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent shadow-sm">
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
                <div class="custom-gradient-1 rounded-2xl shadow-xl p-6 text-white stat-card card-hover">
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
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span>Semua data absensi</span>
                    </div>
                </div>
                <?php if (!empty($status_col)): ?>
                <div class="custom-gradient-2 rounded-2xl shadow-xl p-6 text-white stat-card card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Hadir</h3>
                            <?php 
                            $stmt_count = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE $status_col = 'hadir'");
                            $count = $stmt_count->fetch_assoc()['total'];
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-user-check text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span>Pegawai hadir</span>
                    </div>
                </div>
                <div class="custom-gradient-3 rounded-2xl shadow-xl p-6 text-white stat-card card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Izin/Sakit</h3>
                            <?php 
                            $stmt_count = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE $status_col IN ('izin', 'sakit')");
                            $count = $stmt_count->fetch_assoc()['total'];
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-user-clock text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span>Pegawai izin/sakit</span>
                    </div>
                </div>
                <div class="custom-gradient-4 rounded-2xl shadow-xl p-6 text-white stat-card card-hover">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Alpha</h3>
                            <?php 
                            $stmt_count = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE $status_col = 'alpha'");
                            $count = $stmt_count->fetch_assoc()['total'];
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-user-times text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span>Pegawai alpha</span>
                    </div>
                </div>
                <?php else: ?>
                <div class="col-span-3 text-center py-8">
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700">
                                    Kolom status tidak ditemukan dalam tabel absensi. Statistik tidak dapat ditampilkan.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Tabel Absensi -->
            <div class="glass-effect rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200 bg-white bg-opacity-70">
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
                                <?php if (!empty($jam_masuk_col)): ?>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu Masuk</th>
                                <?php endif; ?>
                                <?php if (!empty($jam_keluar_col)): ?>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu Keluar</th>
                                <?php endif; ?>
                                <?php if (!empty($status_col)): ?>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <?php endif; ?>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            if (isset($absensi_result) && $absensi_result->num_rows > 0) {
                                while ($row = $absensi_result->fetch_assoc()): 
                            ?>
                                <tr class="table-row-hover cursor-pointer transition duration-150" onclick="toggleDetail('absensi-<?php echo $row['id_absensi']; ?>')">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="bg-indigo-100 p-2 rounded-lg mr-3 tooltip">
                                                <span class="text-sm font-bold text-indigo-800"><?php echo date('d-m-Y', strtotime($row['tanggal'])); ?></span>
                                                <span class="tooltiptext">Klik untuk detail</span>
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
                                    <?php if (!empty($jam_masuk_col)): ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php if ($row[$jam_masuk_col]): ?>
                                            <div class="flex items-center">
                                                <i class="fas fa-sign-in-alt text-green-500 mr-2"></i>
                                                <?php echo date('H:i', strtotime($row[$jam_masuk_col])); ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <?php if (!empty($jam_keluar_col)): ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php if ($row[$jam_keluar_col]): ?>
                                            <div class="flex items-center">
                                                <i class="fas fa-sign-out-alt text-red-500 mr-2"></i>
                                                <?php echo date('H:i', strtotime($row[$jam_keluar_col])); ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <?php if (!empty($status_col)): ?>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo getAbsensiBadgeColor($row[$status_col]); ?>">
                                            <i class="fas <?php echo getAbsensiIcon($row[$status_col]); ?> mr-1"></i>
                                            <?php echo ucfirst($row[$status_col]); ?>
                                        </span>
                                    </td>
                                    <?php endif; ?>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="../absensi/absensi_detail.php?id=<?php echo $row['id_absensi']; ?>" class="text-blue-600 hover:text-blue-900 inline-flex items-center px-3 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 transition duration-200" onclick="event.stopPropagation()">
                                            <i class="fas fa-eye mr-1"></i>Detail
                                        </a>
                                    </td>
                                </tr>
                                <!-- Baris Detail (Tersembunyi secara default) -->
                                <tr id="detail-absensi-<?php echo $row['id_absensi']; ?>" class="detail-row bg-gray-50">
                                    <td colspan="<?php echo 3 + (!empty($jam_masuk_col) ? 1 : 0) + (!empty($jam_keluar_col) ? 1 : 0) + (!empty($status_col) ? 1 : 0) + 1; ?>" class="px-6 py-4">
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
                                                        <?php if (!empty($jam_masuk_col)): ?>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Waktu Masuk</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row[$jam_masuk_col] ? date('H:i:s', strtotime($row[$jam_masuk_col])) : '-'; ?></p>
                                                        </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($jam_keluar_col)): ?>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Waktu Keluar</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row[$jam_keluar_col] ? date('H:i:s', strtotime($row[$jam_keluar_col])) : '-'; ?></p>
                                                        </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($status_col)): ?>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Status</p>
                                                            <p class="font-medium text-gray-900 flex items-center">
                                                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo getAbsensiBadgeColor($row[$status_col]); ?> mr-2">
                                                                    <i class="fas <?php echo getAbsensiIcon($row[$status_col]); ?>"></i>
                                                                </span>
                                                                <?php echo ucfirst($row[$status_col]); ?>
                                                            </p>
                                                        </div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($keterangan_col)): ?>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Keterangan</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row[$keterangan_col] ?: '-'; ?></p>
                                                        </div>
                                                        <?php endif; ?>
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
                                    <td colspan="<?php echo 3 + (!empty($jam_masuk_col) ? 1 : 0) + (!empty($jam_keluar_col) ? 1 : 0) + (!empty($status_col) ? 1 : 0) + 1; ?>" class="px-6 py-12 text-center text-gray-500">
                                        <div class="py-6">
                                            <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                                <i class="fas fa-inbox text-2xl text-gray-400"></i>
                                            </div>
                                            <p class="text-lg font-medium text-gray-700 mb-1">Tidak ada data absensi yang ditemukan</p>
                                            <?php if (!empty($search_term) || !empty($filter_status_absen) || !empty($filter_tanggal_awal) || !empty($filter_tanggal_akhir) || !empty($filter_pegawai)): ?>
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
            <div class="glass-effect rounded-2xl shadow-xl overflow-hidden p-12 text-center">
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