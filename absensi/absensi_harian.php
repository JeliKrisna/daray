<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Ambil tanggal hari ini
 $tanggal_hari_ini = date('Y-m-d');

// Hapus kolom jam jika masih ada
function dropColumnIfExists($conn, $tableName, $columnName) {
    $result = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
    if ($result->num_rows > 0) {
        $conn->query("ALTER TABLE `$tableName` DROP COLUMN `$columnName`");
        return true;
    }
    return false;
}



// Proses absensi masuk
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['absen_masuk'])) {
    $id_pegawai = $_POST['id_pegawai'];
    
    // Cek apakah sudah absen masuk hari ini
    $cek = $conn->query("SELECT * FROM absensi WHERE id_pegawai = $id_pegawai AND tanggal = '$tanggal_hari_ini'");
    if ($cek->num_rows == 0) {
        // Menggunakan kolom yang ada di tabel
        $sql = "INSERT INTO absensi (id_pegawai, tanggal, status_kehadiran) 
                VALUES (?, ?, 'hadir')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $id_pegawai, $tanggal_hari_ini);
        $stmt->execute();
        
        header("Location: absensi_harian.php?success=1");
        exit();
    } else {
        header("Location: absensi_harian.php?error=1");
        exit();
    }
}

// Proses absensi keluar
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['absen_keluar'])) {
    $id_pegawai = $_POST['id_pegawai'];
    
    // Cek apakah sudah absen masuk hari ini
    $cek = $conn->query("SELECT * FROM absensi WHERE id_pegawai = $id_pegawai AND tanggal = '$tanggal_hari_ini'");
    if ($cek->num_rows > 0) {
        // Menggunakan kolom yang ada di tabel
        $sql = "UPDATE absensi SET status_kehadiran = 'keluar' 
                WHERE id_pegawai = ? AND tanggal = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $id_pegawai, $tanggal_hari_ini);
        $stmt->execute();
        
        header("Location: absensi_harian.php?success=2");
        exit();
    } else {
        header("Location: absensi_harian.php?error=2");
        exit();
    }
}

// Ambil data pegawai yang sudah absen masuk hari ini
 $pegawai_absen_masuk = [];
 $stmt = $conn->query("SELECT a.*, p.nama, p.jabatan 
                      FROM absensi a 
                      JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
                      WHERE a.tanggal = '$tanggal_hari_ini' 
                      ORDER BY a.created_at ASC");
if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        $pegawai_absen_masuk[] = $row;
    }
}

// Ambil data pegawai yang sudah absen keluar hari ini
 $pegawai_absen_keluar = [];
 $stmt = $conn->query("SELECT a.*, p.nama, p.jabatan 
                      FROM absensi a 
                      JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
                      WHERE a.tanggal = '$tanggal_hari_ini' AND a.status_kehadiran = 'keluar'
                      ORDER BY a.updated_at ASC");
if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        $pegawai_absen_keluar[] = $row;
    }
}

// Ambil data pegawai yang belum absen masuk hari ini
 $pegawai_belum_absen = [];
 $stmt = $conn->query("SELECT p.* FROM pegawai p 
                      LEFT JOIN absensi a ON p.id_pegawai = a.id_pegawai AND a.tanggal = '$tanggal_hari_ini' 
                      WHERE p.status = 'aktif' AND a.id_absensi IS NULL 
                      ORDER BY p.nama ASC");
if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        $pegawai_belum_absen[] = $row;
    }
}

// Ambil data pegawai yang sudah absen masuk tapi belum keluar
 $pegawai_masuk_saja = [];
 $stmt = $conn->query("SELECT a.*, p.nama, p.jabatan 
                      FROM absensi a 
                      JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
                      WHERE a.tanggal = '$tanggal_hari_ini' AND a.status_kehadiran = 'hadir'
                      ORDER BY a.created_at ASC");
if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        $pegawai_masuk_saja[] = $row;
    }
}

// Hitung total pegawai aktif
 $total_pegawai_aktif = count($pegawai_absen_masuk) + count($pegawai_belum_absen);
 $persentase_kehadiran = ($total_pegawai_aktif > 0) ? round((count($pegawai_absen_masuk) / $total_pegawai_aktif) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Harian - Kantor Desa Manjundre</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
        }
        .gradient-bg-1 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .gradient-bg-2 {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }
        .gradient-bg-3 {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .gradient-bg-4 {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }
        .card-shadow {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .hover-scale {
            transition: all 0.3s ease;
        }
        .hover-scale:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .table-row:hover {
            background-color: #f8fafc;
            transform: scale(1.005);
            transition: all 0.2s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.4);
        }
        .fade-in {
            animation: fadeIn 0.5s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(102, 126, 234, 0); }
            100% { box-shadow: 0 0 0 0 rgba(102, 126, 234, 0); }
        }
        .stat-card {
            overflow: hidden;
            position: relative;
            z-index: 1;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.1);
            z-index: -1;
            transition: all 0.3s ease;
        }
        .stat-card:hover::before {
            background: rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-6 fade-in">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center">
                        <div class="gradient-bg-1 p-4 rounded-2xl mr-5">
                            <i class="fas fa-clock text-white text-2xl"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Absensi Harian</h1>
                            <p class="text-gray-600">Catat absensi pegawai Kantor Desa Manjundre</p>
                        </div>
                    </div>
                    <div class="hidden md:flex items-center space-x-4">
                        <div class="text-center">
                            <p class="text-xs text-gray-500">Tanggal</p>
                            <p class="text-lg font-semibold"><?php echo date('d F Y', strtotime($tanggal_hari_ini)); ?></p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-gray-500">Hari</p>
                            <p class="text-lg font-semibold"><?php echo date('l', strtotime($tanggal_hari_ini)); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Notifikasi -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 fade-in">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                            </div>
                            <div class="ml-3">
                                <p class="font-medium">
                                    <?php 
                                    if ($_GET['success'] == 1) echo "Absensi masuk berhasil dicatat!";
                                    else echo "Absensi keluar berhasil dicatat!";
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['error'])): ?>
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 fade-in">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                            </div>
                            <div class="ml-3">
                                <p class="font-medium">
                                    <?php 
                                    if ($_GET['error'] == 1) echo "Anda sudah melakukan absensi masuk hari ini!";
                                    else echo "Anda belum melakukan absensi masuk hari ini!";
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Kartu Statistik -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="stat-card gradient-bg-1 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Total Pegawai</p>
                                <p class="text-3xl font-bold mt-2"><?php echo $total_pegawai_aktif; ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-users text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span>100% aktif hari ini</span>
                        </div>
                    </div>
                    
                    <div class="stat-card gradient-bg-2 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Sudah Absen Masuk</p>
                                <p class="text-3xl font-bold mt-2"><?php echo count($pegawai_absen_masuk); ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-sign-in-alt text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span><?php echo $persentase_kehadiran; ?>% kehadiran</span>
                        </div>
                    </div>
                    
                    <div class="stat-card gradient-bg-3 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Belum Absen Keluar</p>
                                <p class="text-3xl font-bold mt-2"><?php echo count($pegawai_masuk_saja); ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-user-clock text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-clock mr-1"></i>
                            <span>Masih di kantor</span>
                        </div>
                    </div>
                    
                    <div class="stat-card gradient-bg-4 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Belum Absen Masuk</p>
                                <p class="text-3xl font-bold mt-2"><?php echo count($pegawai_belum_absen); ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-user-times text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <span>Perlu dihubungi</span>
                        </div>
                    </div>
                </div>
                
                <!-- Form Absensi -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Form Absensi Masuk -->
                    <div class="bg-white rounded-2xl card-shadow overflow-hidden">
                        <div class="gradient-bg-1 px-6 py-4">
                            <h2 class="text-xl font-semibold text-white flex items-center">
                                <i class="fas fa-sign-in-alt mr-2"></i>
                                Absensi Masuk
                            </h2>
                        </div>
                        <div class="p-6">
                            <form action="absensi_harian.php" method="post">
                                <input type="hidden" name="absen_masuk" value="1">
                                <div class="space-y-4">
                                    <div>
                                        <label for="id_pegawai_masuk" class="block text-sm font-medium text-gray-700 mb-1">Pilih Pegawai</label>
                                        <select name="id_pegawai" id="id_pegawai_masuk" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition">
                                            <option value="">Pilih Pegawai</option>
                                            <?php
                                            $pegawai = $conn->query("SELECT * FROM pegawai WHERE status = 'aktif' ORDER BY nama ASC");
                                            while ($row = $pegawai->fetch_assoc()) {
                                                // Cek apakah sudah absen masuk
                                                $cek_absen = $conn->query("SELECT * FROM absensi WHERE id_pegawai = " . $row['id_pegawai'] . " AND tanggal = '$tanggal_hari_ini'");
                                                if ($cek_absen->num_rows == 0) {
                                                    echo '<option value="' . $row['id_pegawai'] . '">' . $row['nama'] . ' - ' . $row['jabatan'] . '</option>';
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div>
                                        <button type="submit" class="btn-primary w-full py-3 px-4 rounded-xl text-white font-medium flex items-center justify-center">
                                            <i class="fas fa-check mr-2"></i>
                                            Absen Masuk
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Form Absensi Keluar -->
                    <div class="bg-white rounded-2xl card-shadow overflow-hidden">
                        <div class="gradient-bg-2 px-6 py-4">
                            <h2 class="text-xl font-semibold text-white flex items-center">
                                <i class="fas fa-sign-out-alt mr-2"></i>
                                Absensi Keluar
                            </h2>
                        </div>
                        <div class="p-6">
                            <form action="absensi_harian.php" method="post">
                                <input type="hidden" name="absen_keluar" value="1">
                                <div class="space-y-4">
                                    <div>
                                        <label for="id_pegawai_keluar" class="block text-sm font-medium text-gray-700 mb-1">Pilih Pegawai</label>
                                        <select name="id_pegawai" id="id_pegawai_keluar" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent transition">
                                            <option value="">Pilih Pegawai</option>
                                            <?php
                                            foreach ($pegawai_masuk_saja as $row) {
                                                echo '<option value="' . $row['id_pegawai'] . '">' . $row['nama'] . ' - ' . $row['jabatan'] . '</option>';
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <div>
                                        <button type="submit" class="btn-primary w-full py-3 px-4 rounded-xl text-white font-medium flex items-center justify-center">
                                            <i class="fas fa-check mr-2"></i>
                                            Absen Keluar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Daftar Pegawai yang Sudah Absen Masuk -->
                <div class="bg-white rounded-2xl card-shadow overflow-hidden mb-8">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-list-alt mr-2 text-purple-600"></i>
                            Daftar Pegawai yang Sudah Absen Masuk
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (count($pegawai_absen_masuk) > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($pegawai_absen_masuk as $row): ?>
                                        <tr class="table-row">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $no++; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $row['nama']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $row['jabatan']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <?php if (isset($row['status_kehadiran']) && $row['status_kehadiran'] == 'hadir'): ?>
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                        <i class="fas fa-check-circle mr-1"></i> Hadir
                                                    </span>
                                                <?php elseif (isset($row['status_kehadiran']) && $row['status_kehadiran'] == 'keluar'): ?>
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                                        <i class="fas fa-sign-out-alt mr-1"></i> Keluar
                                                    </span>
                                                <?php else: ?>
                                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                        <i class="fas fa-check-circle mr-1"></i> Hadir
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-sm text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <i class="fas fa-inbox text-gray-300 text-4xl mb-3"></i>
                                                <p>Belum ada pegawai yang absen masuk</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Daftar Pegawai yang Belum Absen Masuk -->
                <div class="bg-white rounded-2xl card-shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-exclamation-triangle mr-2 text-red-500"></i>
                            Daftar Pegawai yang Belum Absen Masuk
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jabatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Telepon</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (count($pegawai_belum_absen) > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($pegawai_belum_absen as $row): ?>
                                        <tr class="table-row">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $no++; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo $row['nama']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo $row['jabatan']; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <div class="flex items-center">
                                                    <i class="fas fa-phone text-blue-500 mr-2"></i>
                                                    <?php echo $row['no_telepon']; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                    <i class="fas fa-user-times mr-1"></i>
                                                    Belum Absen
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <i class="fas fa-check-circle text-green-300 text-4xl mb-3"></i>
                                                <p>Semua pegawai sudah absen masuk</p>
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
</body>
</html>