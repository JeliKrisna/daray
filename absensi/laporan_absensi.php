<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Filter bulan dan tahun
 $bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
 $tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query untuk mendapatkan data absensi berdasarkan filter
 $query = "SELECT a.*, p.nama, p.jabatan 
          FROM absensi a 
          JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
          WHERE MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ?
          ORDER BY a.tanggal DESC, a.created_at ASC";

 $stmt = $conn->prepare($query);
 $stmt->bind_param("ii", $bulan, $tahun);
 $stmt->execute();
 $result = $stmt->get_result();

 $absensi = [];
while ($row = $result->fetch_assoc()) {
    $absensi[] = $row;
}

// Query untuk mendapatkan data izin berdasarkan filter
 $query_izin = "SELECT i.*, p.nama, p.jabatan 
              FROM izin i 
              JOIN pegawai p ON i.id_pegawai = p.id_pegawai 
              WHERE (MONTH(i.tanggal_mulai) = ? AND YEAR(i.tanggal_mulai) = ?) 
                 OR (MONTH(i.tanggal_selesai) = ? AND YEAR(i.tanggal_selesai) = ?)
              ORDER BY i.created_at DESC";

 $stmt_izin = $conn->prepare($query_izin);
 $stmt_izin->bind_param("iiii", $bulan, $tahun, $bulan, $tahun);
 $stmt_izin->execute();
 $result_izin = $stmt_izin->get_result();

 $izin = [];
while ($row = $result_izin->fetch_assoc()) {
    // Pastikan semua key yang diperlukan ada, termasuk 'status'
    $izin[] = $row;
}

// Hitung statistik dari tabel absensi
 $total_hadir = 0;
 $total_izin_absensi = 0;
 $total_sakit_absensi = 0;
 $total_cuti_absensi = 0;
 $total_alpha_absensi = 0;

foreach ($absensi as $row) {
    if ($row['status_kehadiran'] == 'hadir') {
        $total_hadir++;
    } elseif ($row['status_kehadiran'] == 'izin') {
        $total_izin_absensi++;
    } elseif ($row['status_kehadiran'] == 'sakit') {
        $total_sakit_absensi++;
    } elseif ($row['status_kehadiran'] == 'cuti') {
        $total_cuti_absensi++;
    } elseif ($row['status_kehadiran'] == 'alpha') {
        $total_alpha_absensi++;
    }
}

// Hitung statistik dari tabel izin
 $total_izin_izin = 0;
 $total_sakit_izin = 0;
 $total_cuti_izin = 0;
 $total_alpa_izin = 0;

foreach ($izin as $row) {
    // Hitung semua izin tanpa memperhatikan status
    if ($row['jenis_izin'] == 'izin') {
        $total_izin_izin++;
    } elseif ($row['jenis_izin'] == 'sakit') {
        $total_sakit_izin++;
    } elseif ($row['jenis_izin'] == 'cuti') {
        $total_cuti_izin++;
    } elseif ($row['jenis_izin'] == 'alpa') {
        $total_alpa_izin++;
    }
}

// Total gabungan dari absensi dan izin
 $total_pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai WHERE status = 'aktif'")->fetch_assoc()['total'];
 $total_hadir_final = $total_hadir;
 $total_izin_final = $total_izin_absensi + $total_izin_izin;
 $total_sakit_final = $total_sakit_absensi + $total_sakit_izin;
 $total_cuti_final = $total_cuti_absensi + $total_cuti_izin;
 $total_alpha_final = $total_alpha_absensi + $total_alpa_izin;

// Hitung persentase kehadiran
 $total_absensi = $total_hadir_final + $total_izin_final + $total_sakit_final + $total_cuti_final + $total_alpha_final;
 $persentase_kehadiran = $total_absensi > 0 ? round(($total_hadir_final / $total_absensi) * 100, 2) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - Kantor Desa Manjundre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .gradient-3 {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        .gradient-4 {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
        .gradient-5 {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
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
            <!-- Header -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Laporan Absensi</h1>
                        <p class="text-gray-600">Laporan absensi pegawai Kantor Desa Manjundre</p>
                    </div>
                    <div class="mt-4 md:mt-0">
 <button type="button" onclick="cetakLaporan()" class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-xl flex items-center shadow-lg transition duration-300">
                <i class="fas fa-print mr-2"></i>Cetak Laporan
            </button>
                    </div>
                </div>
                
                <!-- Filter Bulan dan Tahun -->
                <div class="card p-6 mb-8">
                    <form action="laporan_absensi.php" method="get" class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="bulan" class="block text-sm font-medium text-gray-700 mb-2">Bulan</label>
                                <select name="bulan" id="bulan" class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none">
                                    <?php
                                    for ($i = 1; $i <= 12; $i++) {
                                        $selected = ($i == $bulan) ? 'selected' : '';
                                        echo "<option value=\"$i\" $selected>" . date('F', mktime(0, 0, 0, $i, 1)) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label for="tahun" class="block text-sm font-medium text-gray-700 mb-2">Tahun</label>
                                <select name="tahun" id="tahun" class="w-full px-5 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none">
                                    <?php
                                    $current_year = date('Y');
                                    for ($i = $current_year - 5; $i <= $current_year; $i++) {
                                        $selected = ($i == $tahun) ? 'selected' : '';
                                        echo "<option value=\"$i\" $selected>$i</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="flex space-x-3">
                            <button type="submit" class="btn-primary text-white px-6 py-3 rounded-xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-filter mr-2"></i>Filter
                            </button>
                            <a href="laporan_absensi.php" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 px-6 py-3 rounded-xl flex items-center justify-center shadow-sm transition duration-300">
                                <i class="fas fa-redo mr-2"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Kartu Statistik -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-10">
                    <div class="gradient-1 rounded-2xl shadow-lg p-6 text-white stat-card card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold mb-1">Total Pegawai</h3>
                                <p class="text-4xl font-bold"><?php echo $total_pegawai; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-4 rounded-full">
                                <i class="fas fa-users text-3xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Semua pegawai aktif</span>
                        </div>
                    </div>
                    <div class="gradient-2 rounded-2xl shadow-lg p-6 text-white stat-card card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold mb-1">Hadir</h3>
                                <p class="text-4xl font-bold"><?php echo $total_hadir_final; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-4 rounded-full">
                                <i class="fas fa-user-check text-3xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Pegawai hadir</span>
                        </div>
                    </div>
                    <div class="gradient-3 rounded-2xl shadow-lg p-6 text-white stat-card card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold mb-1">Izin</h3>
                                <p class="text-4xl font-bold"><?php echo $total_izin_final; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-4 rounded-full">
                                <i class="fas fa-user-clock text-3xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Pegawai izin</span>
                        </div>
                    </div>
                    <div class="gradient-4 rounded-2xl shadow-lg p-6 text-white stat-card card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold mb-1">Sakit</h3>
                                <p class="text-4xl font-bold"><?php echo $total_sakit_final; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-4 rounded-full">
                                <i class="fas fa-procedures text-3xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Pegawai sakit</span>
                        </div>
                    </div>
                    <div class="gradient-5 rounded-2xl shadow-lg p-6 text-white stat-card card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold mb-1">Alpha</h3>
                                <p class="text-4xl font-bold"><?php echo $total_alpha_final; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-4 rounded-full">
                                <i class="fas fa-user-times text-3xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Pegawai alpha</span>
                        </div>
                    </div>
                </div>

                <!-- Kartu Statistik Cuti (Baru) -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-1 gap-6 mb-10">
                    <div class="gradient-4 rounded-2xl shadow-lg p-6 text-white stat-card card">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold mb-1">Cuti</h3>
                                <p class="text-4xl font-bold"><?php echo $total_cuti_final; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-4 rounded-full">
                                <i class="fas fa-umbrella-beach text-3xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Pegawai cuti</span>
                        </div>
                    </div>
                </div>
                
                <!-- Tabel Absensi -->
                <div class="card overflow-hidden mb-10">
                    <div class="px-6 py-5 border-b border-gray-200">
                        <div class="flex flex-col md:flex-row md:items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800">Data Absensi</h2>
                                <p class="text-sm text-gray-600 mt-1">
                                    <?php 
                                    if (count($absensi) > 0) {
                                        echo "Menampilkan " . count($absensi) . " data absensi";
                                    } else {
                                        echo "Tidak ada data absensi yang ditemukan";
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (count($absensi) > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($absensi as $row): ?>
                                        <tr class="table-row">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $no++; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center">
                                                            <span class="text-indigo-800 font-medium"><?php echo strtoupper(substr($row['nama'], 0, 1)); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo $row['nama']; ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $row['jabatan']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php 
                                                if ($row['status_kehadiran'] == 'hadir') {
                                                    echo '<span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Hadir</span>';
                                                } elseif ($row['status_kehadiran'] == 'izin') {
                                                    echo '<span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Izin</span>';
                                                } elseif ($row['status_kehadiran'] == 'sakit') {
                                                    echo '<span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">Sakit</span>';
                                                } elseif ($row['status_kehadiran'] == 'cuti') {
                                                    echo '<span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Cuti</span>';
                                                } else {
                                                    echo '<span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Alpha</span>';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                            <div class="py-6">
                                                <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                                    <i class="fas fa-inbox text-2xl text-gray-400"></i>
                                                </div>
                                                <p class="text-lg font-medium text-gray-700 mb-1">Tidak ada data absensi</p>
                                                <p class="text-gray-500">Data absensi akan muncul setelah pegawai melakukan absensi</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Tabel Izin -->
                <div class="card overflow-hidden">
                    <div class="px-6 py-5 border-b border-gray-200">
                        <div class="flex flex-col md:flex-row md:items-center justify-between">
                            <div>
                                <h2 class="text-xl font-semibold text-gray-800">Data Izin</h2>
                                <p class="text-sm text-gray-600 mt-1">
                                    <?php 
                                    if (count($izin) > 0) {
                                        echo "Menampilkan " . count($izin) . " data izin";
                                    } else {
                                        echo "Tidak ada data izin yang ditemukan";
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Izin</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (count($izin) > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($izin as $row): ?>
                                        <tr class="table-row">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $no++; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center">
                                                            <span class="text-indigo-800 font-medium"><?php echo strtoupper(substr($row['nama'], 0, 1)); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo $row['nama']; ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $row['jabatan']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php 
                                                if ($row['jenis_izin'] == 'izin') echo 'Izin';
                                                elseif ($row['jenis_izin'] == 'sakit') echo 'Sakit';
                                                elseif ($row['jenis_izin'] == 'cuti') echo 'Cuti';
                                                elseif ($row['jenis_izin'] == 'alpa') echo 'Alpa';
                                                else echo $row['jenis_izin'];
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo date('d/m/Y', strtotime($row['tanggal_mulai'])); ?> - 
                                                <?php echo date('d/m/Y', strtotime($row['tanggal_selesai'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                                            <div class="py-6">
                                                <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                                    <i class="fas fa-inbox text-2xl text-gray-400"></i>
                                                </div>
                                                <p class="text-lg font-medium text-gray-700 mb-1">Tidak ada data izin</p>
                                                <p class="text-gray-500">Data izin akan muncul setelah pegawai mengajukan izin</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Chart Persentase Kehadiran
        const kehadiranCtx = document.getElementById('kehadiranChart').getContext('2d');
        const kehadiranChart = new Chart(kehadiranCtx, {
            type: 'doughnut',
            data: {
                labels: ['Hadir', 'Izin', 'Sakit', 'Cuti', 'Alpha'],
                datasets: [{
                    data: [<?php echo $total_hadir_final; ?>, <?php echo $total_izin_final; ?>, <?php echo $total_sakit_final; ?>, <?php echo $total_cuti_final; ?>, <?php echo $total_alpha_final; ?>],
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.7)',
                        'rgba(245, 158, 11, 0.7)',
                        'rgba(139, 92, 246, 0.7)',
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(239, 68, 68, 0.7)'
                    ],
                    borderColor: [
                        'rgba(16, 185, 129, 1)',
                        'rgba(245, 158, 11, 1)',
                        'rgba(139, 92, 246, 1)',
                        'rgba(59, 130, 246, 1)',
                        'rgba(239, 68, 68, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.parsed + ' (' + Math.round((context.parsed / <?php echo $total_absensi > 0 ? $total_absensi : 1; ?>) * 100) + '%)';
                                return label;
                            }
                        }
                    }
                }
            }
        });
        
        // Chart Rekap Kehadiran
        const rekapCtx = document.getElementById('rekapChart').getContext('2d');
        const rekapChart = new Chart(rekapCtx, {
            type: 'bar',
            data: {
                labels: ['Hadir', 'Izin', 'Sakit', 'Cuti', 'Alpha'],
                datasets: [{
                    label: 'Jumlah',
                    data: [<?php echo $total_hadir_final; ?>, <?php echo $total_izin_final; ?>, <?php echo $total_sakit_final; ?>, <?php echo $total_cuti_final; ?>, <?php echo $total_alpha_final; ?>],
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.7)',
                        'rgba(245, 158, 11, 0.7)',
                        'rgba(139, 92, 246, 0.7)',
                        'rgba(59, 130, 246, 0.7)',
                        'rgba(239, 68, 68, 0.7)'
                    ],
                    borderColor: [
                        'rgba(16, 185, 129, 1)',
                        'rgba(245, 158, 11, 1)',
                        'rgba(139, 92, 246, 1)',
                        'rgba(59, 130, 246, 1)',
                        'rgba(239, 68, 68, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        
        // Fungsi export ke Excel
        function exportToExcel() {
            const bulan = document.getElementById('bulan').value;
            const tahun = document.getElementById('tahun').value;
            window.location.href = `export_absensi.php?bulan=${bulan}&tahun=${tahun}`;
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

        // Fungsi cetak laporan
function cetakLaporan() {
    const bulan = document.getElementById('bulan').value;
    const tahun = document.getElementById('tahun').value;
    window.open(`cetak_laporan_absensi.php?bulan=${bulan}&tahun=${tahun}`, '_blank');
}
    </script>
</body>
</html>