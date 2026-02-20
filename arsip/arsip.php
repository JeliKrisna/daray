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

// Inisialisasi variabel pencarian
 $search_term = '';

// Handle pencarian
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = $_GET['search'];
    $stmt = $conn->prepare("SELECT a.*, s.jenis_surat, s.tanggal_pengajuan, p.nama as nama_penduduk, p.nik, k.no_kk, k.kepala_keluarga, k.rt, k.rw FROM arsip a JOIN surat s ON a.id_surat = s.id_surat JOIN penduduk p ON s.id_penduduk = p.id_penduduk JOIN kk k ON p.id_kk = k.id_kk WHERE p.nama LIKE ? OR p.nik LIKE ? ORDER BY a.created_at DESC");
    $search_param = "%$search_term%";
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    // Ambil semua data arsip jika tidak ada pencarian
    $result = $conn->query("SELECT a.*, s.jenis_surat, s.tanggal_pengajuan, p.nama as nama_penduduk, p.nik, k.no_kk, k.kepala_keluarga, k.rt, k.rw FROM arsip a JOIN surat s ON a.id_surat = s.id_surat JOIN penduduk p ON s.id_penduduk = p.id_penduduk JOIN kk k ON p.id_kk = k.id_kk ORDER BY a.created_at DESC");
}

// Fungsi untuk mendapatkan warna badge berdasarkan jenis surat
function getBadgeColor($jenis_surat) {
    switch ($jenis_surat) {
        case 'tidak_mampu':
            return 'bg-amber-100 text-amber-800';
        case 'domisili':
            return 'bg-sky-100 text-sky-800';
        case 'pindah':
            return 'bg-rose-100 text-rose-800';
        case 'ijin_usaha':
            return 'bg-indigo-100 text-indigo-800';
        case 'jual_beli_tanah':
            return 'bg-cyan-100 text-cyan-800';
        case 'ijin_keramaian':
            return 'bg-fuchsia-100 text-fuchsia-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

// Fungsi untuk mendapatkan nama jenis surat yang lebih mudah dibaca
function getJenisSuratName($jenis_surat) {
    switch ($jenis_surat) {
        case 'tidak_mampu':
            return 'Tidak Mampu';
        case 'domisili':
            return 'Domisili';
        case 'pindah':
            return 'Pindah';
        case 'ijin_usaha':
            return 'Ijin Usaha';
        case 'jual_beli_tanah':
            return 'Jual Beli Tanah';
        case 'ijin_keramaian':
            return 'Ijin Keramaian';
        default:
            return ucwords(str_replace('_', ' ', $jenis_surat));
    }
}

// Fungsi untuk menghitung data dengan penanganan error
function safeCountQuery($conn, $query, $defaultValue = 0) {
    try {
        $result = $conn->query($query);
        if ($result) {
            $row = $result->fetch_assoc();
            return $row['total'] ?? $defaultValue;
        }
        return $defaultValue;
    } catch (Exception $e) {
        // Log error jika diperlukan
        // error_log($e->getMessage());
        return $defaultValue;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arsip Surat Desa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8;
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
        .gradient-5 {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }
        .gradient-6 {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
        }
        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-6 fade-in">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Arsip Surat</h1>
                        <p class="text-gray-600">Kelola dan pantau semua arsip surat desa</p>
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
            
            <!-- Fitur Pencarian -->
            <div class="card p-6 mb-8">
                <form method="GET" action="" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <div class="relative">
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Cari berdasarkan nama atau NIK" class="search-input w-full px-5 py-4 pl-12 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                        </div>
                    </div>
                    <div class="flex space-x-3">
                        <button type="submit" class="btn-primary text-white px-6 py-4 rounded-xl flex items-center justify-center shadow-lg">
                            <i class="fas fa-search mr-2"></i>Cari
                        </button>
                        <?php if (!empty($search_term)): ?>
                            <a href="arsip.php" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 px-6 py-4 rounded-xl flex items-center justify-center shadow-sm transition duration-300">
                                <i class="fas fa-redo mr-2"></i>Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Statistik Arsip -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
                <div class="gradient-1 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Total Arsip</h3>
                            <?php 
                            $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM arsip");
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-folder text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Semua arsip surat</span>
                    </div>
                </div>
                <div class="gradient-2 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Tidak Mampu</h3>
                            <?php 
                            $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM arsip a JOIN surat s ON a.id_surat = s.id_surat WHERE s.jenis_surat = 'tidak_mampu'");
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-file-invoice-dollar text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Surat tidak mampu</span>
                    </div>
                </div>
                <div class="gradient-3 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Domisili</h3>
                            <?php 
                            $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM arsip a JOIN surat s ON a.id_surat = s.id_surat WHERE s.jenis_surat = 'domisili'");
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-home text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Surat domisili</span>
                    </div>
                </div>
                <div class="gradient-4 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Pindah</h3>
                            <?php 
                            // Mengubah query untuk mengambil data dari tabel surat_pindah
                            $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM surat_pindah");
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-exchange-alt text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Surat pindah</span>
                    </div>
                </div>
                <div class="gradient-5 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Ijin Keramaian</h3>
                            <?php 
                            // Mengambil data dari tabel surat_ijin_keramaian
                            $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM surat_ijin_keramaian");
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-music text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Surat ijin keramaian</span>
                    </div>
                </div>
                <div class="gradient-6 rounded-2xl shadow-lg p-6 text-white stat-card card">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold mb-1">Ijin Usaha</h3>
                            <?php 
                            // Mengambil data dari tabel surat_ijin_usaha
                            // Menggunakan query alternatif jika tabel tidak ada
                            $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM surat_ijin_usaha");
                            if ($count == 0) {
                                // Coba alternatif query jika tabel tidak ada
                                $count = safeCountQuery($conn, "SELECT COUNT(*) as total FROM arsip a JOIN surat s ON a.id_surat = s.id_surat WHERE s.jenis_surat = 'ijin_usaha'");
                            }
                            ?>
                            <p class="text-4xl font-bold"><?php echo $count; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-4 rounded-full">
                            <i class="fas fa-briefcase text-3xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm">
                        <i class="fas fa-chart-line mr-1"></i>
                        <span>Surat ijin usaha</span>
                    </div>
                </div>
            </div>
            
            <!-- Tabel Arsip -->
            <div class="card overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold text-gray-800">Daftar Arsip Surat</h2>
                        <div class="flex items-center space-x-2 text-sm text-gray-600">
                            <i class="fas fa-info-circle"></i>
                            <span>Klik baris untuk melihat detail</span>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID Arsip</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Surat</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pemohon</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIK</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">File</th>
                                <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            if (isset($result) && $result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()): 
                            ?>
                                <tr class="table-row cursor-pointer" onclick="toggleDetail(<?php echo $row['id_arsip']; ?>)">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                                <span class="text-sm font-bold text-blue-800">#<?php echo $row['id_arsip']; ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php 
                                        // Perbaikan untuk menampilkan jenis surat
                                        $jenis_surat_value = !empty($row['jenis_surat']) ? $row['jenis_surat'] : 'tidak_diketahui';
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo getBadgeColor($jenis_surat_value); ?>">
                                            <?php echo getJenisSuratName($jenis_surat_value); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo $row['nama_penduduk']; ?></div>
                                        <div class="text-sm text-gray-500">RT <?php echo $row['rt']; ?>/RW <?php echo $row['rw']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <span class="font-mono"><?php echo $row['nik']; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <div class="flex items-center">
                                            <i class="far fa-calendar-alt text-gray-400 mr-2"></i>
                                            <span><?php echo date('d-m-Y', strtotime($row['tanggal_pengajuan'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <div class="flex items-center">
                                            <i class="fas fa-file-pdf text-red-500 mr-2"></i>
                                            <span class="truncate max-w-xs"><?php echo basename($row['file_path']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="download.php?id=<?php echo $row['id_arsip']; ?>" class="text-green-600 hover:text-green-900 inline-flex items-center px-3 py-1 rounded-lg bg-green-50 hover:bg-green-100 transition duration-200">
                                            <i class="fas fa-download mr-1"></i> 
                                        </a>
                                    </td>
                                </tr>
                                <!-- Baris Detail (Tersembunyi secara default) -->
                                <tr id="detail-<?php echo $row['id_arsip']; ?>" class="detail-row bg-gray-50">
                                    <td colspan="7" class="px-6 py-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                                    <i class="fas fa-info-circle text-blue-500 mr-2"></i>Informasi Arsip
                                                </h4>
                                                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                                                    <div class="grid grid-cols-2 gap-4">
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">ID Surat</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['id_surat']; ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Tanggal Dibuat</p>
                                                            <p class="font-medium text-gray-900"><?php echo date('d-m-Y H:i', strtotime($row['created_at'])); ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Jenis Surat</p>
                                                            <p class="font-medium text-gray-900"><?php echo getJenisSuratName($row['jenis_surat']); ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Tanggal Pengajuan</p>
                                                            <p class="font-medium text-gray-900"><?php echo date('d-m-Y', strtotime($row['tanggal_pengajuan'])); ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                                    <i class="fas fa-users text-green-500 mr-2"></i>Informasi Keluarga
                                                </h4>
                                                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                                                    <div class="grid grid-cols-2 gap-4">
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">No. KK</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['no_kk']; ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">Kepala Keluarga</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['kepala_keluarga']; ?></p>
                                                        </div>
                                                        <div>
                                                            <p class="text-xs text-gray-500 mb-1">RT/RW</p>
                                                            <p class="font-medium text-gray-900"><?php echo $row['rt']; ?>/<?php echo $row['rw']; ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-6 flex justify-end">
                                            <a href="detail.php?id=<?php echo $row['id_arsip']; ?>" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition duration-300">
                                                Lihat Detail Lengkap <i class="fas fa-arrow-right ml-2"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php 
                                endwhile;
                            } else {
                            ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                                        <div class="py-6">
                                            <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                                <i class="fas fa-inbox text-2xl text-gray-400"></i>
                                            </div>
                                            <p class="text-lg font-medium text-gray-700 mb-1">Tidak ada data arsip yang ditemukan</p>
                                            <?php if (!empty($search_term)): ?>
                                                <p class="text-gray-500">Coba gunakan kata kunci pencarian lain</p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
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
        });
    </script>
</body>
</html>