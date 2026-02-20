<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Validasi ID absensi
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: arsip_absen.php');
    exit();
}

 $id_absensi = $_GET['id'];

// Ambil data absensi dengan join ke tabel pegawai
 $stmt = $conn->prepare("SELECT ab.*, p.nama as nama_pegawai, p.jabatan, p.nip, p.alamat, p.no_telepon FROM absensi ab JOIN pegawai p ON ab.id_pegawai = p.id_pegawai WHERE ab.id_absensi = ?");
 $stmt->bind_param("i", $id_absensi);
 $stmt->execute();
 $result = $stmt->get_result();

// Cek jika absensi tidak ditemukan
if ($result->num_rows == 0) {
    header('Location: arsip_absen.php?error=notfound');
    exit();
}

 $absensi = $result->fetch_assoc();

// Cek struktur tabel absensi untuk mengetahui nama kolom yang benar
 $table_structure = $conn->query("DESCRIBE absensi");
 $columns = [];
while ($column = $table_structure->fetch_assoc()) {
    $columns[] = $column['Field'];
}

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
    <title>Detail Absensi - <?php echo $absensi['nama_pegawai']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .official-card {
            background: white;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .info-card {
            transition: all 0.3s ease;
        }
        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .btn-primary {
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .table-row-hover:hover {
            background-color: rgba(249, 250, 251, 0.8);
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navbar asli tetap dipertahankan -->
    <?php include '../includes/navbar.php'; ?>

    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-5">
            <!-- Breadcrumb -->
            <nav class="flex mb-6" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-2 text-sm">
                    <li>
                        <a href="arsip_absen.php" class="text-gray-600 hover:text-blue-600 transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> Daftar Absensi
                        </a>
                    </li>
                    <li class="text-gray-400">/</li>
                    <li class="text-gray-500 font-medium">Detail Absensi</li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="official-card rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div class="flex items-center mb-4 md:mb-0">
                        <div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-3 rounded-xl mr-4">
                            <i class="fas fa-calendar-check text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-800">Detail Absensi</h1>
                            <p class="text-gray-600">Informasi lengkap absensi untuk <?php echo $absensi['nama_pegawai']; ?></p>
                        </div>
                    </div>
                    <div class="bg-blue-50 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                <i class="fas fa-hashtag text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-blue-600">ID Absensi</p>
                                <p class="font-semibold text-gray-800">#<?php echo $absensi['id_absensi']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Informasi Absensi -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-info-circle text-blue-500 mr-2"></i> Informasi Absensi
                            </h2>
                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs font-semibold">
                                ID: <?php echo $absensi['id_absensi']; ?>
                            </span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-calendar-alt text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Tanggal</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo date('d-m-Y', strtotime($absensi['tanggal'])); ?></p>
                            </div>
                            
                            <?php if (!empty($status_col)): ?>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-user-check text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Status Kehadiran</span>
                                </div>
                                <p>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo getAbsensiBadgeColor($absensi[$status_col]); ?>">
                                        <i class="fas <?php echo getAbsensiIcon($absensi[$status_col]); ?> mr-1"></i>
                                        <?php echo ucfirst($absensi[$status_col]); ?>
                                    </span>
                                </p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($jam_masuk_col)): ?>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-sign-in-alt text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Waktu Masuk</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi[$jam_masuk_col] ? date('H:i:s', strtotime($absensi[$jam_masuk_col])) : '-'; ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($jam_keluar_col)): ?>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-sign-out-alt text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Waktu Keluar</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi[$jam_keluar_col] ? date('H:i:s', strtotime($absensi[$jam_keluar_col])) : '-'; ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($keterangan_col)): ?>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100 md:col-span-2">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-sticky-note text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Keterangan</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi[$keterangan_col] ?: '-'; ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Data Pegawai -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user text-blue-500 mr-2"></i> Data Pegawai
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-user text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Nama Lengkap</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi['nama_pegawai']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-id-badge text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">NIP</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800 font-mono"><?php echo $absensi['nip'] ?: '-'; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-briefcase text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Jabatan</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi['jabatan']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-phone text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">No. Telepon</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi['no_telepon'] ?: '-'; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100 md:col-span-2">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-map-marker-alt text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Alamat</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $absensi['alamat'] ?: '-'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Informasi Tambahan -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-info text-blue-500 mr-2"></i> Informasi Tambahan
                        </h2>
                        <div class="space-y-3">
                            <div class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                                <div class="flex items-center mb-1">
                                    <i class="fas fa-clock text-gray-600 mr-2 text-sm"></i>
                                    <span class="text-xs font-medium text-gray-600">Created At</span>
                                </div>
                                <p class="text-sm font-medium text-gray-800"><?php echo date('d-m-Y H:i:s', strtotime($absensi['created_at'])); ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                                <div class="flex items-center mb-1">
                                    <i class="fas fa-edit text-gray-600 mr-2 text-sm"></i>
                                    <span class="text-xs font-medium text-gray-600">Updated At</span>
                                </div>
                                <p class="text-sm font-medium text-gray-800"><?php echo date('d-m-Y H:i:s', strtotime($absensi['updated_at'])); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>