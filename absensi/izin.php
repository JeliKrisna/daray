<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Proses tambah/edit/hapus izin
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah'])) {
        // Proses tambah izin
        $id_pegawai = $_POST['id_pegawai'];
        $jenis_izin = $_POST['jenis_izin'];
        $tanggal_mulai = $_POST['tanggal_mulai'];
        $tanggal_selesai = $_POST['tanggal_selesai'];
        $alasan = $_POST['alasan'];
        
        $sql = "INSERT INTO izin (id_pegawai, jenis_izin, tanggal_mulai, tanggal_selesai, alasan) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issss", $id_pegawai, $jenis_izin, $tanggal_mulai, $tanggal_selesai, $alasan);
        $stmt->execute();
        
        header("Location: izin.php?success=1");
        exit();
    } elseif (isset($_POST['edit'])) {
        // Proses edit izin
        $id_izin = $_POST['id_izin'];
        $id_pegawai = $_POST['id_pegawai'];
        $jenis_izin = $_POST['jenis_izin'];
        $tanggal_mulai = $_POST['tanggal_mulai'];
        $tanggal_selesai = $_POST['tanggal_selesai'];
        $alasan = $_POST['alasan'];
        
        $sql = "UPDATE izin SET id_pegawai=?, jenis_izin=?, tanggal_mulai=?, tanggal_selesai=?, alasan=? WHERE id_izin=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issssi", $id_pegawai, $jenis_izin, $tanggal_mulai, $tanggal_selesai, $alasan, $id_izin);
        $stmt->execute();
        
        header("Location: izin.php?success=2");
        exit();
    } elseif (isset($_POST['hapus'])) {
        // Proses hapus izin
        $id_izin = $_POST['id_izin'];
        
        $sql = "DELETE FROM izin WHERE id_izin=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_izin);
        $stmt->execute();
        
        header("Location: izin.php?success=3");
        exit();
    }
}

// Ambil data izin dari database
 $izin = [];
 $search_term = '';

// Mendapatkan input pencarian jika ada
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = $_GET['search'];
    $escaped_search = $conn->real_escape_string($search_term);
    $stmt = $conn->query("SELECT i.*, p.nama, p.jabatan FROM izin i JOIN pegawai p ON i.id_pegawai = p.id_pegawai WHERE p.nama LIKE '%$escaped_search%' ORDER BY i.created_at DESC");
} else {
    $stmt = $conn->query("SELECT i.*, p.nama, p.jabatan FROM izin i JOIN pegawai p ON i.id_pegawai = p.id_pegawai ORDER BY i.created_at DESC");
}

if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        $izin[] = $row;
    }
}

// Ambil data pegawai untuk dropdown
 $pegawai = [];
 $stmt = $conn->query("SELECT * FROM pegawai WHERE status = 'aktif' ORDER BY nama ASC");
if ($stmt) {
    while ($row = $stmt->fetch_assoc()) {
        $pegawai[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Izin - Kantor Desa Manjundre</title>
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
        .gradient-bg-5 {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .gradient-bg-6 {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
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
        .modal-backdrop {
            backdrop-filter: blur(5px);
            background-color: rgba(0, 0, 0, 0.5);
        }
        .modal-content {
            animation: modalFadeIn 0.3s ease-out forwards;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-input {
            transition: all 0.3s ease;
        }
        .form-input:focus {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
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
        .notification-enter {
            animation: slideIn 0.3s ease-out forwards;
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        /* Tombol Aksi Baru */
        .action-btn {
            position: relative;
            overflow: hidden;
            z-index: 1;
            transition: all 0.3s ease;
            border-radius: 0.5rem;
            padding: 0.5rem 0.75rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-right: 0.5rem;
        }
        
        .action-btn::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            z-index: -1;
            transition: all 0.5s ease;
        }
        
        .action-btn:hover::before {
            left: 100%;
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 7px 14px rgba(0, 0, 0, 0.2);
        }
        
        .action-detail {
            background: linear-gradient(45deg, #4f46e5, #6366f1);
        }
        
        .action-edit {
            background: linear-gradient(45deg, #f59e0b, #f97316);
        }
        
        .action-delete {
            background: linear-gradient(45deg, #ef4444, #dc2626);
        }
        
        .action-icon {
            margin-right: 0.25rem;
            transition: all 0.2s ease;
        }
        
        .action-btn:hover .action-icon {
            transform: scale(1.2);
        }
        
        /* Efek Ripple */
        .ripple {
            position: absolute;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.7);
            transform: scale(0);
            animation: ripple-animation 0.6s linear;
        }
        
        @keyframes ripple-animation {
            to {
                transform: scale(4);
                opacity: 0;
            }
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
                            <i class="fas fa-file-alt text-white text-2xl"></i>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Pengajuan Izin</h1>
                            <p class="text-gray-600">Kelola pengajuan izin dan cuti pegawai Kantor Desa Manjundre</p>
                        </div>
                    </div>
                </div>
                
                <!-- Notifikasi -->
                <?php if (isset($_GET['success'])): ?>
                    <div class="mb-6 fade-in">
                        <div class="bg-white rounded-xl shadow-sm overflow-hidden border-l-4 <?php 
                        echo $_GET['success'] == 1 ? 'border-green-500' : 
                             ($_GET['success'] == 2 ? 'border-blue-500' : 
                             ($_GET['success'] == 3 ? 'border-orange-500' : 'border-gray-500'));
                        ?>">
                            <div class="p-4">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <div class="flex items-center justify-center h-10 w-10 rounded-full <?php 
                                        echo $_GET['success'] == 1 ? 'bg-green-100' : 
                                             ($_GET['success'] == 2 ? 'bg-blue-100' : 
                                             ($_GET['success'] == 3 ? 'bg-orange-100' : 'bg-gray-100'));
                                        ?>">
                                            <i class="fas <?php 
                                            echo $_GET['success'] == 1 ? 'fa-check text-green-600' : 
                                                 ($_GET['success'] == 2 ? 'fa-edit text-blue-600' : 
                                                 ($_GET['success'] == 3 ? 'fa-trash text-orange-600' : 'fa-info text-gray-600'));
                                            ?>"></i>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <h3 class="text-lg font-medium <?php 
                                        echo $_GET['success'] == 1 ? 'text-green-800' : 
                                             ($_GET['success'] == 2 ? 'text-blue-800' : 
                                             ($_GET['success'] == 3 ? 'text-orange-800' : 'text-gray-800'));
                                        ?>">
                                            <?php 
                                            if ($_GET['success'] == 1) echo "Berhasil Ditambahkan!";
                                            elseif ($_GET['success'] == 2) echo "Berhasil Diperbarui!";
                                            elseif ($_GET['success'] == 3) echo "Berhasil Dihapus!";
                                            else echo "Informasi";
                                            ?>
                                        </h3>
                                        <div class="mt-1 text-sm <?php 
                                        echo $_GET['success'] == 1 ? 'text-green-700' : 
                                             ($_GET['success'] == 2 ? 'text-blue-700' : 
                                             ($_GET['success'] == 3 ? 'text-orange-700' : 'text-gray-700'));
                                        ?>">
                                            <?php 
                                            if ($_GET['success'] == 1) echo "Pengajuan izin baru telah berhasil ditambahkan ke sistem.";
                                            elseif ($_GET['success'] == 2) echo "Data pengajuan izin telah berhasil diperbarui.";
                                            elseif ($_GET['success'] == 3) echo "Pengajuan izin telah berhasil dihapus dari sistem.";
                                            else echo "Operasi berhasil dilakukan.";
                                            ?>
                                        </div>
                                    </div>
                                    <div class="ml-auto pl-3">
                                        <div class="-mx-1.5 -my-1.5">
                                            <button onclick="this.parentElement.parentElement.parentElement.parentElement.parentElement.style.display='none'" class="inline-flex rounded-md p-1.5 <?php 
                                            echo $_GET['success'] == 1 ? 'text-green-500 hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500' : 
                                                 ($_GET['success'] == 2 ? 'text-blue-500 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500' : 
                                                 ($_GET['success'] == 3 ? 'text-orange-500 hover:bg-orange-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500' : 'text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500'));
                                            ?>">
                                                <span class="sr-only">Tutup</span>
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Kartu Statistik -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="stat-card gradient-bg-1 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Total Pengajuan</p>
                                <p class="text-3xl font-bold mt-2"><?php echo count($izin); ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-file-alt text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-chart-line mr-1"></i>
                            <span>Semua periode</span>
                        </div>
                    </div>
                    
                    <div class="stat-card gradient-bg-5 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Izin</p>
                                <p class="text-3xl font-bold mt-2"><?php 
                                $izin_count = 0;
                                foreach ($izin as $item) {
                                    if ($item['jenis_izin'] == 'izin') $izin_count++;
                                }
                                echo $izin_count;
                                ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-calendar-check text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-percentage mr-1"></i>
                            <span><?php echo count($izin) > 0 ? round(($izin_count / count($izin)) * 100, 1) : 0; ?>% dari total</span>
                        </div>
                    </div>
                    
                    <div class="stat-card gradient-bg-2 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Sakit</p>
                                <p class="text-3xl font-bold mt-2"><?php 
                                $sakit_count = 0;
                                foreach ($izin as $item) {
                                    if ($item['jenis_izin'] == 'sakit') $sakit_count++;
                                }
                                echo $sakit_count;
                                ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-heartbeat text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-percentage mr-1"></i>
                            <span><?php echo count($izin) > 0 ? round(($sakit_count / count($izin)) * 100, 1) : 0; ?>% dari total</span>
                        </div>
                    </div>
                    
                    <div class="stat-card gradient-bg-3 text-white rounded-2xl p-6 card-shadow hover-scale">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-white text-opacity-80 text-sm font-medium">Cuti</p>
                                <p class="text-3xl font-bold mt-2"><?php 
                                $cuti_count = 0;
                                foreach ($izin as $item) {
                                    if ($item['jenis_izin'] == 'cuti') $cuti_count++;
                                }
                                echo $cuti_count;
                                ?></p>
                            </div>
                            <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                                <i class="fas fa-umbrella-beach text-white text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-4 flex items-center text-white text-opacity-80 text-sm">
                            <i class="fas fa-percentage mr-1"></i>
                            <span><?php echo count($izin) > 0 ? round(($cuti_count / count($izin)) * 100, 1) : 0; ?>% dari total</span>
                        </div>
                    </div>
                </div>
                
                <!-- Pencarian dan Tombol Tambah -->
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <div class="relative mb-4 md:mb-0 md:w-2/3">
                        <input type="text" id="searchInput" value="<?php echo htmlspecialchars($search_term); ?>" placeholder="Cari berdasarkan nama pegawai..." class="search-input w-full pl-12 pr-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 absolute left-4 top-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="showTambahModal()" class="btn-primary text-white py-3 px-6 rounded-xl font-medium flex items-center">
                            <i class="fas fa-plus mr-2"></i>
                            Tambah Pengajuan Izin
                        </button>
                        <?php if (!empty($search_term)): ?>
                            <a href="izin.php" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-6 py-3 rounded-xl flex items-center transition duration-300">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                Reset
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Tabel Data Izin -->
                <div class="bg-white rounded-2xl card-shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-table mr-2 text-purple-600"></i>
                            Daftar Pengajuan Izin
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Izin</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alasan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (count($izin) > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php foreach ($izin as $row): ?>
                                        <tr class="table-row">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo $no++; ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                <div class="flex items-center">
                                                    <div class="h-8 w-8 rounded-full bg-purple-100 flex items-center justify-center mr-2">
                                                        <span class="text-purple-800 font-medium"><?php echo strtoupper(substr($row['nama'], 0, 1)); ?></span>
                                                    </div>
                                                    <?php echo $row['nama']; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <?php 
                                                if ($row['jenis_izin'] == 'izin') {
                                                    echo '<span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-medium"><i class="fas fa-calendar-check mr-1"></i> Izin</span>';
                                                } elseif ($row['jenis_izin'] == 'sakit') {
                                                    echo '<span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-medium"><i class="fas fa-heartbeat mr-1"></i> Sakit</span>';
                                                } else {
                                                    echo '<span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-medium"><i class="fas fa-umbrella-beach mr-1"></i> Cuti</span>';
                                                }
                                                ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                <div class="flex items-center">
                                                    <i class="fas fa-calendar-day text-gray-400 mr-2"></i>
                                                    <?php echo date('d/m/Y', strtotime($row['tanggal_mulai'])); ?> - 
                                                    <?php echo date('d/m/Y', strtotime($row['tanggal_selesai'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate" title="<?php echo $row['alasan']; ?>">
                                                <?php echo $row['alasan']; ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    <button onclick="showDetailModal(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="action-btn action-detail">
                                                        <i class="fas fa-eye action-icon"></i>
                                                        Detail
                                                    </button>
                                                    <button onclick="showEditModal(<?php echo htmlspecialchars(json_encode($row)); ?>)" class="action-btn action-edit">
                                                        <i class="fas fa-edit action-icon"></i>
                                                        Edit
                                                    </button>
                                                    <button onclick="confirmDelete(<?php echo $row['id_izin']; ?>)" class="action-btn action-delete">
                                                        <i class="fas fa-trash-alt action-icon"></i>
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                                                <p class="text-lg font-medium text-gray-500">Tidak ada data pengajuan izin</p>
                                                <p class="mt-1">Silakan tambahkan pengajuan izin baru</p>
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
    
    <!-- Modal Tambah Izin -->
    <div id="tambahModal" class="fixed inset-0 modal-backdrop overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-xl rounded-2xl bg-white modal-content">
            <div class="flex justify-between items-center mb-6 pb-4 border-b">
                <h3 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-plus-circle text-purple-600 mr-3"></i>
                    Tambah Pengajuan Izin Baru
                </h3>
                <button onclick="hideTambahModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form action="izin.php" method="post">
                <input type="hidden" name="tambah" value="1">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="id_pegawai" class="block text-sm font-medium text-gray-700 mb-2">Pegawai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-user text-gray-400"></i>
                            </div>
                            <select name="id_pegawai" id="id_pegawai" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <option value="">Pilih Pegawai</option>
                                <?php foreach ($pegawai as $row): ?>
                                    <option value="<?php echo $row['id_pegawai']; ?>"><?php echo $row['nama']; ?> - <?php echo $row['jabatan']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="jenis_izin" class="block text-sm font-medium text-gray-700 mb-2">Jenis Izin</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-clipboard-list text-gray-400"></i>
                            </div>
                            <select name="jenis_izin" id="jenis_izin" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <option value="">Pilih Jenis Izin</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="cuti">Cuti</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Mulai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-calendar-alt text-gray-400"></i>
                            </div>
                            <input type="date" name="tanggal_mulai" id="tanggal_mulai" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>
                    </div>
                    <div>
                        <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Selesai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-calendar-check text-gray-400"></i>
                            </div>
                            <input type="date" name="tanggal_selesai" id="tanggal_selesai" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>
                    </div>
                </div>
                <div class="mt-6">
                    <label for="alasan" class="block text-sm font-medium text-gray-700 mb-2">Alasan</label>
                    <div class="relative">
                        <div class="absolute top-3 left-3 flex items-start pointer-events-none">
                            <i class="fas fa-comment-alt text-gray-400 mt-1"></i>
                        </div>
                        <textarea name="alasan" id="alasan" rows="3" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent"></textarea>
                    </div>
                </div>
                <div class="mt-8 flex justify-end space-x-3">
                    <button type="button" onclick="hideTambahModal()" class="px-5 py-3 border border-gray-300 rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary px-5 py-3 rounded-xl text-white font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition">
                        <i class="fas fa-save mr-2"></i>
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Edit Izin -->
    <div id="editModal" class="fixed inset-0 modal-backdrop overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-xl rounded-2xl bg-white modal-content">
            <div class="flex justify-between items-center mb-6 pb-4 border-b">
                <h3 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-edit text-blue-600 mr-3"></i>
                    Edit Pengajuan Izin
                </h3>
                <button onclick="hideEditModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form action="izin.php" method="post">
                <input type="hidden" name="edit" value="1">
                <input type="hidden" name="id_izin" id="edit_id_izin">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="edit_id_pegawai" class="block text-sm font-medium text-gray-700 mb-2">Pegawai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-user text-gray-400"></i>
                            </div>
                            <select name="id_pegawai" id="edit_id_pegawai" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <option value="">Pilih Pegawai</option>
                                <?php foreach ($pegawai as $row): ?>
                                    <option value="<?php echo $row['id_pegawai']; ?>"><?php echo $row['nama']; ?> - <?php echo $row['jabatan']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="edit_jenis_izin" class="block text-sm font-medium text-gray-700 mb-2">Jenis Izin</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-clipboard-list text-gray-400"></i>
                            </div>
                            <select name="jenis_izin" id="edit_jenis_izin" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                                <option value="">Pilih Jenis Izin</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="cuti">Cuti</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="edit_tanggal_mulai" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Mulai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-calendar-alt text-gray-400"></i>
                            </div>
                            <input type="date" name="tanggal_mulai" id="edit_tanggal_mulai" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>
                    </div>
                    <div>
                        <label for="edit_tanggal_selesai" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Selesai</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-calendar-check text-gray-400"></i>
                            </div>
                            <input type="date" name="tanggal_selesai" id="edit_tanggal_selesai" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                        </div>
                    </div>
                </div>
                <div class="mt-6">
                    <label for="edit_alasan" class="block text-sm font-medium text-gray-700 mb-2">Alasan</label>
                    <div class="relative">
                        <div class="absolute top-3 left-3 flex items-start pointer-events-none">
                            <i class="fas fa-comment-alt text-gray-400 mt-1"></i>
                        </div>
                        <textarea name="alasan" id="edit_alasan" rows="3" required class="form-input block w-full pl-10 pr-3 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent"></textarea>
                    </div>
                </div>
                <div class="mt-8 flex justify-end space-x-3">
                    <button type="button" onclick="hideEditModal()" class="px-5 py-3 border border-gray-300 rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary px-5 py-3 rounded-xl text-white font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition">
                        <i class="fas fa-save mr-2"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Detail Izin -->
    <div id="detailModal" class="fixed inset-0 modal-backdrop overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-xl rounded-2xl bg-white modal-content">
            <div class="flex justify-between items-center mb-6 pb-4 border-b">
                <h3 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-info-circle text-blue-600 mr-3"></i>
                    Detail Pengajuan Izin
                </h3>
                <button onclick="hideDetailModal()" class="text-gray-400 hover:text-gray-600 transition">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="detailContent" class="space-y-4">
                <!-- Content will be filled by JavaScript -->
            </div>
            <div class="mt-8 flex justify-end">
                <button type="button" onclick="hideDetailModal()" class="px-5 py-3 border border-gray-300 rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    
    <!-- Modal Konfirmasi Hapus -->
    <div id="deleteModal" class="fixed inset-0 modal-backdrop overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-xl rounded-2xl bg-white modal-content">
            <div class="text-center py-6">
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-orange-100 mb-4">
                    <i class="fas fa-trash-alt text-orange-600 text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Hapus Pengajuan Izin</h3>
                <p class="text-gray-500 mb-6">Apakah Anda yakin ingin menghapus pengajuan izin ini? Tindakan ini tidak dapat dibatalkan.</p>
                <div class="px-4">
                    <form action="izin.php" method="post">
                        <input type="hidden" name="hapus" value="1">
                        <input type="hidden" name="id_izin" id="delete_id_izin">
                        <div class="flex flex-col space-y-3">
                            <button type="button" onclick="hideDeleteModal()" class="px-4 py-3 bg-gray-200 text-gray-800 rounded-xl hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-300 transition">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-3 bg-orange-600 text-white rounded-xl hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-300 transition">
                                <i class="fas fa-trash mr-2"></i>
                                Hapus
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showTambahModal() {
            document.getElementById('tambahModal').classList.remove('hidden');
        }
        
        function hideTambahModal() {
            document.getElementById('tambahModal').classList.add('hidden');
        }
        
        function showEditModal(izin) {
            document.getElementById('edit_id_izin').value = izin.id_izin;
            document.getElementById('edit_id_pegawai').value = izin.id_pegawai;
            document.getElementById('edit_jenis_izin').value = izin.jenis_izin;
            document.getElementById('edit_tanggal_mulai').value = izin.tanggal_mulai;
            document.getElementById('edit_tanggal_selesai').value = izin.tanggal_selesai;
            document.getElementById('edit_alasan').value = izin.alasan;
            document.getElementById('editModal').classList.remove('hidden');
        }
        
        function hideEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
        
        function showDetailModal(izin) {
            document.getElementById('detailContent').innerHTML = `
                <div class="bg-gray-50 p-4 rounded-xl">
                    <div class="flex items-center">
                        <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center mr-4">
                            <span class="text-purple-800 font-medium text-lg">${izin.nama.charAt(0).toUpperCase()}</span>
                        </div>
                        <div>
                            <h4 class="text-lg font-medium text-gray-900">${izin.nama}</h4>
                            <p class="text-gray-600">${izin.jabatan}</p>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-white border border-gray-200 p-4 rounded-xl">
                        <p class="text-sm text-gray-500 mb-1">Jenis Izin</p>
                        <p class="font-medium">
                            ${izin.jenis_izin.charAt(0).toUpperCase() + izin.jenis_izin.slice(1)}
                        </p>
                    </div>
                    <div class="bg-white border border-gray-200 p-4 rounded-xl">
                        <p class="text-sm text-gray-500 mb-1">Tanggal</p>
                        <p class="font-medium">
                            <i class="fas fa-calendar-day text-gray-400 mr-2"></i>
                            ${new Date(izin.tanggal_mulai).toLocaleDateString('id-ID')} - ${new Date(izin.tanggal_selesai).toLocaleDateString('id-ID')}
                        </p>
                    </div>
                </div>
                
                <div class="bg-white border border-gray-200 p-4 rounded-xl">
                    <p class="text-sm text-gray-500 mb-1">Alasan</p>
                    <p class="font-medium">${izin.alasan}</p>
                </div>
                
                <div class="bg-white border border-gray-200 p-4 rounded-xl">
                    <p class="text-sm text-gray-500 mb-1">Tanggal Pengajuan</p>
                    <p class="font-medium">
                        <i class="fas fa-clock text-gray-400 mr-2"></i>
                        ${new Date(izin.created_at).toLocaleString('id-ID')}
                    </p>
                </div>
            `;
            document.getElementById('detailModal').classList.remove('hidden');
        }
        
        function hideDetailModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }
        
        function confirmDelete(id) {
            document.getElementById('delete_id_izin').value = id;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function hideDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // Fungsi pencarian
        document.getElementById('searchInput').addEventListener('keyup', function(event) {
            if (event.key === 'Enter') {
                const searchTerm = this.value.trim();
                if (searchTerm) {
                    window.location.href = `izin.php?search=${encodeURIComponent(searchTerm)}`;
                } else {
                    window.location.href = 'izin.php';
                }
            }
        });
        
        // Efek Ripple untuk tombol aksi
        document.querySelectorAll('.action-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const ripple = document.createElement('span');
                ripple.classList.add('ripple');
                
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });
    </script>
</body>
</html>