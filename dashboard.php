<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit();
}
include 'config/database.php';

// Cek apakah tabel aktivitas ada, jika tidak buat tabel
 $check_aktivitas = $conn->query("SHOW TABLES LIKE 'aktivitas'");
if ($check_aktivitas->num_rows == 0) {
    // Buat tabel aktivitas
    $conn->query("CREATE TABLE aktivitas (
        id INT PRIMARY KEY AUTO_INCREMENT,
        admin_id INT NOT NULL,
        jenis_aktivitas VARCHAR(50) NOT NULL,
        aktivitas TEXT NOT NULL,
        waktu DATETIME NOT NULL,
        waktu_teks VARCHAR(50) NOT NULL,
        FOREIGN KEY (admin_id) REFERENCES admins(id)
    )");
    
    // Tambahkan beberapa aktivitas contoh untuk admin yang sedang login
    $admin_id = $_SESSION['admin']['id'];
    $sample_aktivitas = [
        ['admin_id' => $admin_id, 'jenis_aktivitas' => 'login', 'aktivitas' => 'Admin berhasil login ke sistem', 'waktu' => date('Y-m-d H:i:s', strtotime('-30 minutes')), 'waktu_teks' => '30 menit yang lalu'],
        ['admin_id' => $admin_id, 'jenis_aktivitas' => 'kk', 'aktivitas' => 'Data KK berhasil diperbarui', 'waktu' => date('Y-m-d H:i:s', strtotime('-2 hours')), 'waktu_teks' => '2 jam yang lalu'],
        ['admin_id' => $admin_id, 'jenis_aktivitas' => 'penduduk', 'aktivitas' => 'Penduduk baru ditambahkan', 'waktu' => date('Y-m-d H:i:s', strtotime('-5 hours')), 'waktu_teks' => '5 jam yang lalu'],
        ['admin_id' => $admin_id, 'jenis_aktivitas' => 'surat', 'aktivitas' => 'Surat keterangan dibuat', 'waktu' => date('Y-m-d H:i:s', strtotime('-1 day')), 'waktu_teks' => '1 hari yang lalu']
    ];
    
    foreach ($sample_aktivitas as $aktivitas) {
        $stmt = $conn->prepare("INSERT INTO aktivitas (admin_id, jenis_aktivitas, aktivitas, waktu, waktu_teks) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $aktivitas['admin_id'], $aktivitas['jenis_aktivitas'], $aktivitas['aktivitas'], $aktivitas['waktu'], $aktivitas['waktu_teks']);
        $stmt->execute();
    }
} else {
    // Cek apakah kolom waktu_teks ada di tabel aktivitas
    $check_column = $conn->query("SHOW COLUMNS FROM aktivitas LIKE 'waktu_teks'");
    if ($check_column->num_rows == 0) {
        // Tambahkan kolom waktu_teks
        $conn->query("ALTER TABLE aktivitas ADD COLUMN waktu_teks VARCHAR(50) NOT NULL DEFAULT ''");
        
        // Update data yang sudah ada dengan nilai waktu_teks
        $aktivitas_lama = $conn->query("SELECT * FROM aktivitas");
        while ($row = $aktivitas_lama->fetch_assoc()) {
            $waktu = $row['waktu'];
            $id = $row['id'];
            
            // Hitung waktu relatif
            $waktu_sekarang = time();
            $waktu_aktivitas = strtotime($waktu);
            $selisih = $waktu_sekarang - $waktu_aktivitas;
            
            if ($selisih < 60) {
                $waktu_teks = "Baru saja";
            } elseif ($selisih < 3600) {
                $menit = floor($selisih / 60);
                $waktu_teks = "$menit menit yang lalu";
            } elseif ($selisih < 86400) {
                $jam = floor($selisih / 3600);
                $waktu_teks = "$jam jam yang lalu";
            } elseif ($selisih < 604800) {
                $hari = floor($selisih / 86400);
                $waktu_teks = "$hari hari yang lalu";
            } else {
                $waktu_teks = date('d M Y', $waktu_aktivitas);
            }
            
            // Update record dengan waktu_teks
            $stmt = $conn->prepare("UPDATE aktivitas SET waktu_teks = ? WHERE id = ?");
            $stmt->bind_param("si", $waktu_teks, $id);
            $stmt->execute();
        }
    }
}

// Statistik dashboard
 $total_kk = $conn->query("SELECT COUNT(*) as total FROM kk")->fetch_assoc()['total'];
 $total_penduduk = $conn->query("SELECT COUNT(*) as total FROM penduduk")->fetch_assoc()['total'];
 $total_surat = $conn->query("SELECT COUNT(*) as total FROM surat")->fetch_assoc()['total'];
 $total_arsip = $conn->query("SELECT COUNT(*) as total FROM arsip")->fetch_assoc()['total'];
 $total_pegawai = $conn->query("SELECT COUNT(*) as total FROM pegawai")->fetch_assoc()['total'];

// Fungsi untuk mengecek keberadaan tabel dan mengambil total data
function getTotalFromTable($conn, $tableName) {
    $check_table = $conn->query("SHOW TABLES LIKE '$tableName'");
    if ($check_table->num_rows > 0) {
        return $conn->query("SELECT COUNT(*) as total FROM $tableName")->fetch_assoc()['total'];
    }
    return 0;
}

// Fungsi untuk mengecek keberadaan tabel dan mengambil data terbaru
function getLatestFromTable($conn, $tableName, $idField, $limit = 3) {
    $check_table = $conn->query("SHOW TABLES LIKE '$tableName'");
    if ($check_table->num_rows > 0) {
        return $conn->query("SELECT * FROM $tableName ORDER BY $idField DESC LIMIT $limit");
    }
    return null;
}

// Fungsi untuk mengecek keberadaan kolom di tabel
function columnExists($conn, $tableName, $columnName) {
    $check_column = $conn->query("SHOW COLUMNS FROM $tableName LIKE '$columnName'");
    return $check_column->num_rows > 0;
}

// Aktivitas terakhir admin
 $aktivitas_query = "SELECT * FROM aktivitas WHERE admin_id = ? ORDER BY waktu DESC LIMIT 5";
 $stmt = $conn->prepare($aktivitas_query);
 $stmt->bind_param("i", $_SESSION['admin']['id']);
 $stmt->execute();
 $aktivitas_result = $stmt->get_result();

// Fungsi untuk mendapatkan ikon berdasarkan jenis aktivitas
function getIconAktivitas($jenis) {
    $icons = [
        'kk' => 'fas fa-home',
        'penduduk' => 'fas fa-user-plus',
        'surat' => 'fas fa-file',
        'arsip' => 'fas fa-archive',
        'login' => 'fas fa-sign-in-alt',
        'logout' => 'fas fa-sign-out-alt',
        'edit' => 'fas fa-edit',
        'hapus' => 'fas fa-trash',
        'tambah' => 'fas fa-plus'
    ];
    
    return $icons[$jenis] ?? 'fas fa-info-circle';
}

// Fungsi untuk mendapatkan warna berdasarkan jenis aktivitas
function getWarnaAktivitas($jenis) {
    $warna = [
        'kk' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-600', 'card' => 'bg-blue-50'],
        'penduduk' => ['bg' => 'bg-green-100', 'text' => 'text-green-600', 'card' => 'bg-green-50'],
        'surat' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-600', 'card' => 'bg-purple-50'],
        'arsip' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-600', 'card' => 'bg-yellow-50'],
        'login' => ['bg' => 'bg-indigo-100', 'text' => 'text-indigo-600', 'card' => 'bg-indigo-50'],
        'logout' => ['bg' => 'bg-red-100', 'text' => 'text-red-600', 'card' => 'bg-red-50'],
        'edit' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-600', 'card' => 'bg-orange-50'],
        'hapus' => ['bg' => 'bg-red-100', 'text' => 'text-red-600', 'card' => 'bg-red-50'],
        'tambah' => ['bg' => 'bg-teal-100', 'text' => 'text-teal-600', 'card' => 'bg-teal-50']
    ];
    
    return $warna[$jenis] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-600', 'card' => 'bg-gray-50'];
}

// Fungsi untuk menambah aktivitas baru
function tambahAktivitas($conn, $admin_id, $jenis_aktivitas, $aktivitas) {
    $waktu = date('Y-m-d H:i:s');
    
    // Hitung waktu relatif sekali saja saat menyimpan
    $waktu_sekarang = time();
    $waktu_aktivitas = strtotime($waktu);
    $selisih = $waktu_sekarang - $waktu_aktivitas;
    
    if ($selisih < 60) {
        $waktu_teks = "Baru saja";
    } elseif ($selisih < 3600) {
        $menit = floor($selisih / 60);
        $waktu_teks = "$menit menit yang lalu";
    } elseif ($selisih < 86400) {
        $jam = floor($selisih / 3600);
        $waktu_teks = "$jam jam yang lalu";
    } elseif ($selisih < 604800) {
        $hari = floor($selisih / 86400);
        $waktu_teks = "$hari hari yang lalu";
    } else {
        $waktu_teks = date('d M Y', $waktu_aktivitas);
    }
    
    $stmt = $conn->prepare("INSERT INTO aktivitas (admin_id, jenis_aktivitas, aktivitas, waktu, waktu_teks) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $admin_id, $jenis_aktivitas, $aktivitas, $waktu, $waktu_teks);
    $stmt->execute();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .stat-card {
            transition: all 0.3s ease;
            border-radius: 1rem;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .mini-chart {
            height: 60px;
            width: 100%;
        }
        .gradient-bg-1 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .gradient-bg-2 {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .gradient-bg-3 {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .gradient-bg-4 {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .gradient-bg-5 {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }
        .quick-action-btn {
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .quick-action-btn:hover {
            transform: translateY(-3px);
        }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        .action-card {
            height: 120px;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/navbar.php'; ?>
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>
        <div class="flex-1 p-6 fade-in">
            <!-- Header Section -->
            <div class="mb-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800 mb-2">Dashboard Admin</h1>
                        <p class="text-gray-600">Selamat datang kembali, <?php echo $_SESSION['admin']['nama']; ?></p>
                    </div>
                    <div class="mt-4 md:mt-0 flex items-center space-x-4">
                        <div class="flex items-center space-x-2 bg-white p-3 rounded-xl shadow-sm">
                            <div class="bg-indigo-100 p-2 rounded-lg">
                                <i class="fas fa-calendar-day text-indigo-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Hari ini</p>
                                <p class="font-bold text-gray-800"><?php echo date('d F Y'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Aksi Cepat</h2>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                    <a href="kk/tambah.php" class="quick-action-btn bg-white rounded-xl shadow-sm p-4 text-center hover:shadow-md action-card">
                        <div class="bg-blue-100 p-3 rounded-full mb-2 w-16 h-16 flex items-center justify-center mx-auto">
                            <i class="fas fa-home text-blue-600 text-xl"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Tambah KK</span>
                    </a>
                    <a href="penduduk/tambah.php" class="quick-action-btn bg-white rounded-xl shadow-sm p-4 text-center hover:shadow-md action-card">
                        <div class="bg-green-100 p-3 rounded-full mb-2 w-16 h-16 flex items-center justify-center mx-auto">
                            <i class="fas fa-user-plus text-green-600 text-xl"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Tambah Penduduk</span>
                    </a>
                    <a href="pegawai/pegawai.php" class="quick-action-btn bg-white rounded-xl shadow-sm p-4 text-center hover:shadow-md action-card">
                        <div class="bg-yellow-100 p-3 rounded-full mb-2 w-16 h-16 flex items-center justify-center mx-auto">
                            <i class="fas fa-user-tie text-yellow-600 text-xl"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Tambah Pegawai</span>
                    </a>
                    <a href="kk/kk.php" class="quick-action-btn bg-white rounded-xl shadow-sm p-4 text-center hover:shadow-md action-card">
                        <div class="bg-red-100 p-3 rounded-full mb-2 w-16 h-16 flex items-center justify-center mx-auto">
                            <i class="fas fa-list text-red-600 text-xl"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Data KK</span>
                    </a>
                    <a href="penduduk/penduduk.php" class="quick-action-btn bg-white rounded-xl shadow-sm p-4 text-center hover:shadow-md action-card">
                        <div class="bg-indigo-100 p-3 rounded-full mb-2 w-16 h-16 flex items-center justify-center mx-auto">
                            <i class="fas fa-users text-indigo-600 text-xl"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-700">Data Penduduk</span>
                    </a>
                </div>
            </div>
            
            <!-- Main Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
                <!-- Total KK Card -->
                <div class="gradient-bg-1 text-white rounded-xl shadow-lg p-6 stat-card">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-white text-opacity-80 text-sm font-medium">Total KK</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_kk; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                            <i class="fas fa-home text-white text-xl"></i>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <span class="text-white text-opacity-80 text-sm font-medium flex items-center">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>12% dari bulan lalu</span>
                        </span>
                    </div>
                    <div class="mt-4">
                        <canvas id="kkChart" class="mini-chart"></canvas>
                    </div>
                </div>
                
                <!-- Total Penduduk Card -->
                <div class="gradient-bg-2 text-white rounded-xl shadow-lg p-6 stat-card">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-white text-opacity-80 text-sm font-medium">Total Penduduk</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_penduduk; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                            <i class="fas fa-users text-white text-xl"></i>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <span class="text-white text-opacity-80 text-sm font-medium flex items-center">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>8% dari bulan lalu</span>
                        </span>
                    </div>
                    <div class="mt-4">
                        <canvas id="pendudukChart" class="mini-chart"></canvas>
                    </div>
                </div>
                
                <!-- Total Surat Card -->
                <div class="gradient-bg-3 text-white rounded-xl shadow-lg p-6 stat-card">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-white text-opacity-80 text-sm font-medium">Total Surat</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_surat; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                            <i class="fas fa-file-alt text-white text-xl"></i>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <span class="text-white text-opacity-80 text-sm font-medium flex items-center">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>15% dari bulan lalu</span>
                        </span>
                    </div>
                    <div class="mt-4">
                        <canvas id="suratChart" class="mini-chart"></canvas>
                    </div>
                </div>
                
                <!-- Total Arsip Card -->
                <div class="gradient-bg-4 text-white rounded-xl shadow-lg p-6 stat-card">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-white text-opacity-80 text-sm font-medium">Total Arsip</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_arsip; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                            <i class="fas fa-archive text-white text-xl"></i>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <span class="text-white text-opacity-80 text-sm font-medium flex items-center">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>22% dari bulan lalu</span>
                        </span>
                    </div>
                    <div class="mt-4">
                        <canvas id="arsipChart" class="mini-chart"></canvas>
                    </div>
                </div>
                
                <!-- Total Pegawai Card -->
                <div class="gradient-bg-5 text-white rounded-xl shadow-lg p-6 stat-card">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-white text-opacity-80 text-sm font-medium">Total Pegawai</p>
                            <p class="text-3xl font-bold mt-1"><?php echo $total_pegawai; ?></p>
                        </div>
                        <div class="bg-white bg-opacity-20 p-3 rounded-lg">
                            <i class="fas fa-user-tie text-white text-xl"></i>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <span class="text-white text-opacity-80 text-sm font-medium flex items-center">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>5% dari bulan lalu</span>
                        </span>
                    </div>
                    <div class="mt-4">
                        <canvas id="pegawaiChart" class="mini-chart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="grid grid-cols-1 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-lg font-semibold text-gray-800">Grafik Data Sistem</h2>
                        <div class="flex space-x-2">
                            <button class="chart-type-btn px-3 py-1 text-xs font-medium rounded-lg bg-indigo-100 text-indigo-700" data-type="bar">Bar</button>
                            <button class="chart-type-btn px-3 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700" data-type="doughnut">Doughnut</button>
                            <button class="chart-type-btn px-3 py-1 text-xs font-medium rounded-lg bg-gray-100 text-gray-700" data-type="line">Line</button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="dataChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Additional Info Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Quick Info 1 -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="bg-blue-100 p-3 rounded-lg mr-4">
                            <i class="fas fa-info-circle text-blue-600 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Informasi Penting</h3>
                    </div>
                    <p class="text-gray-600">Pastikan data penduduk selalu terupdate untuk memudahkan pelayanan administrasi kependudukan.</p>
                    <a href="#" class="text-blue-600 text-sm font-medium mt-3 inline-block hover:text-blue-800">
                        Selengkapnya <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
                
                <!-- Quick Info 2 -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="bg-green-100 p-3 rounded-lg mr-4">
                            <i class="fas fa-bell text-green-600 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Pengumuman</h3>
                    </div>
                    <p class="text-gray-600">Sistem akan melakukan maintenance pada hari Sabtu, 15 Juli 2023 pukul 22.00 - 24.00 WIB.</p>
                    <a href="#" class="text-green-600 text-sm font-medium mt-3 inline-block hover:text-green-800">
                        Selengkapnya <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
                
                <!-- Quick Info 3 -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center mb-4">
                        <div class="bg-purple-100 p-3 rounded-lg mr-4">
                            <i class="fas fa-question-circle text-purple-600 text-xl"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800">Bantuan</h3>
                    </div>
                    <p class="text-gray-600">Butuh bantuan? Hubungi tim support kami melalui email atau telepon untuk bantuan teknis.</p>
                    <a href="#" class="text-purple-600 text-sm font-medium mt-3 inline-block hover:text-purple-800">
                        Selengkapnya <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Script for mini charts and chart type switcher -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mini charts for main statistics
            const miniChartOptions = {
                type: 'line',
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: false
                        }
                    },
                    scales: {
                        x: {
                            display: false
                        },
                        y: {
                            display: false
                        }
                    },
                    elements: {
                        line: {
                            borderWidth: 2,
                            tension: 0.4
                        },
                        point: {
                            radius: 0
                        }
                    }
                }
            };
            
            // KK Chart
            const kkChart = new Chart(
                document.getElementById('kkChart'),
                {
                    ...miniChartOptions,
                    data: {
                        labels: ['', '', '', '', '', ''],
                        datasets: [{
                            data: [30, 45, 60, 70, 65, <?php echo $total_kk; ?>],
                            borderColor: 'rgba(255, 255, 255, 0.8)',
                            backgroundColor: 'rgba(255, 255, 255, 0.2)',
                            fill: true
                        }]
                    }
                }
            );
            
            // Penduduk Chart
            const pendudukChart = new Chart(
                document.getElementById('pendudukChart'),
                {
                    ...miniChartOptions,
                    data: {
                        labels: ['', '', '', '', '', ''],
                        datasets: [{
                            data: [50, 65, 75, 80, 85, <?php echo $total_penduduk; ?>],
                            borderColor: 'rgba(255, 255, 255, 0.8)',
                            backgroundColor: 'rgba(255, 255, 255, 0.2)',
                            fill: true
                        }]
                    }
                }
            );
            
            // Surat Chart
            const suratChart = new Chart(
                document.getElementById('suratChart'),
                {
                    ...miniChartOptions,
                    data: {
                        labels: ['', '', '', '', '', ''],
                        datasets: [{
                            data: [20, 35, 45, 55, 60, <?php echo $total_surat; ?>],
                            borderColor: 'rgba(255, 255, 255, 0.8)',
                            backgroundColor: 'rgba(255, 255, 255, 0.2)',
                            fill: true
                        }]
                    }
                }
            );
            
            // Arsip Chart
            const arsipChart = new Chart(
                document.getElementById('arsipChart'),
                {
                    ...miniChartOptions,
                    data: {
                        labels: ['', '', '', '', '', ''],
                        datasets: [{
                            data: [10, 20, 30, 40, 45, <?php echo $total_arsip; ?>],
                            borderColor: 'rgba(255, 255, 255, 0.8)',
                            backgroundColor: 'rgba(255, 255, 255, 0.2)',
                            fill: true
                        }]
                    }
                }
            );
            
            // Pegawai Chart
            const pegawaiChart = new Chart(
                document.getElementById('pegawaiChart'),
                {
                    ...miniChartOptions,
                    data: {
                        labels: ['', '', '', '', '', ''],
                        datasets: [{
                            data: [5, 8, 12, 15, 18, <?php echo $total_pegawai; ?>],
                            borderColor: 'rgba(255, 255, 255, 0.8)',
                            backgroundColor: 'rgba(255, 255, 255, 0.2)',
                            fill: true
                        }]
                    }
                }
            );
            
            // Data Chart
            const dataChart = new Chart(
                document.getElementById('dataChart'),
                {
                    type: 'bar',
                    data: {
                        labels: ['KK', 'Penduduk', 'Surat', 'Arsip', 'Pegawai'],
                        datasets: [{
                            label: 'Jumlah Data',
                            data: [
                                <?php echo $total_kk; ?>,
                                <?php echo $total_penduduk; ?>,
                                <?php echo $total_surat; ?>,
                                <?php echo $total_arsip; ?>,
                                <?php echo $total_pegawai; ?>
                            ],
                            backgroundColor: [
                                'rgba(102, 126, 234, 0.7)',
                                'rgba(240, 147, 251, 0.7)',
                                'rgba(79, 172, 254, 0.7)',
                                'rgba(67, 233, 123, 0.7)',
                                'rgba(250, 112, 154, 0.7)'
                            ],
                            borderColor: [
                                'rgba(102, 126, 234, 1)',
                                'rgba(240, 147, 251, 1)',
                                'rgba(79, 172, 254, 1)',
                                'rgba(67, 233, 123, 1)',
                                'rgba(250, 112, 154, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            },
                            title: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                }
            );
            
            // Chart type switcher
            const chartTypeButtons = document.querySelectorAll('.chart-type-btn');
            chartTypeButtons.forEach(button => {
                button.addEventListener('click', () => {
                    const chartType = button.getAttribute('data-type');
                    
                    // Reset all button styles
                    chartTypeButtons.forEach(btn => {
                        btn.classList.remove('bg-indigo-100', 'text-indigo-700');
                        btn.classList.add('bg-gray-100', 'text-gray-700');
                    });
                    
                    // Set active button style
                    button.classList.remove('bg-gray-100', 'text-gray-700');
                    button.classList.add('bg-indigo-100', 'text-indigo-700');
                    
                    // Update chart type
                    dataChart.config.type = chartType;
                    dataChart.update();
                });
            });
        });
    </script>
</body>
</html>

<?php
// Fungsi untuk menghitung waktu relatif sebagai fallback
function waktuRelatif($waktu) {
    $waktu_sekarang = time();
    $waktu_aktivitas = strtotime($waktu);
    $selisih = $waktu_sekarang - $waktu_aktivitas;
    
    if ($selisih < 60) {
        return "Baru saja";
    } elseif ($selisih < 3600) {
        $menit = floor($selisih / 60);
        return "$menit menit yang lalu";
    } elseif ($selisih < 86400) {
        $jam = floor($selisih / 3600);
        return "$jam jam yang lalu";
    } elseif ($selisih < 604800) {
        $hari = floor($selisih / 86400);
        return "$hari hari yang lalu";
    } else {
        return date('d M Y', $waktu_aktivitas);
    }
}
?>