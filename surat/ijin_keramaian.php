<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Fungsi untuk mengecek keberadaan tabel
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

// Fungsi untuk menambahkan kolom jika belum ada
function addColumnIfNotExists($conn, $tableName, $columnName, $columnDefinition) {
    $result = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE `$tableName` ADD COLUMN `$columnName` $columnDefinition");
        return true;
    }
    return false;
}

// Cek keberadaan tabel
if (!tableExists($conn, 'surat') || !tableExists($conn, 'penduduk') || !tableExists($conn, 'kk')) {
    $_SESSION['error'] = "Tabel yang diperlukan tidak ditemukan";
    header('Location: ../surat/surat.php');
    exit();
}

// Buat tabel untuk masing-masing jenis surat jika belum ada
if (!tableExists($conn, 'surat_ijin_keramaian')) {
    $query = "CREATE TABLE surat_ijin_keramaian (
        id_surat_keramaian INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_surat INT(11) NOT NULL,
        nama_pemohon VARCHAR(100) NOT NULL,
        alamat_pemohon TEXT NOT NULL,
        no_ktp VARCHAR(20) NOT NULL,
        atas_nama VARCHAR(100) NOT NULL,
        nama_kegiatan VARCHAR(100) NOT NULL,
        hari_kegiatan VARCHAR(20) NOT NULL,
        tanggal_kegiatan DATE NOT NULL,
        waktu_kegiatan TIME NOT NULL,
        tempat_kegiatan TEXT NOT NULL,
        FOREIGN KEY (id_surat) REFERENCES surat(id_surat) ON DELETE CASCADE
    )";
    $conn->query($query);
}

if (!tableExists($conn, 'surat_rekomendasi_keramaian')) {
    $query = "CREATE TABLE surat_rekomendasi_keramaian (
        id_surat_rekomendasi INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_surat INT(11) NOT NULL,
        nama_pemohon VARCHAR(100) NOT NULL,
        alamat_pemohon TEXT NOT NULL,
        no_ktp VARCHAR(20) NOT NULL,
        atas_nama VARCHAR(100) NOT NULL,
        nama_kegiatan VARCHAR(100) NOT NULL,
        hari_kegiatan VARCHAR(20) NOT NULL,
        tanggal_kegiatan DATE NOT NULL,
        waktu_kegiatan TIME NOT NULL,
        tempat_kegiatan TEXT NOT NULL,
        lama_kegiatan VARCHAR(50) NOT NULL,
        jumlah_undangan INT(11) NOT NULL,
        FOREIGN KEY (id_surat) REFERENCES surat(id_surat) ON DELETE CASCADE
    )";
    $conn->query($query);
}

if (!tableExists($conn, 'surat_pernyataan_tanggung_jawab')) {
    $query = "CREATE TABLE surat_pernyataan_tanggung_jawab (
        id_surat_pernyataan INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_surat INT(11) NOT NULL,
        nama_pemohon VARCHAR(100) NOT NULL,
        alamat_pemohon TEXT NOT NULL,
        no_ktp VARCHAR(20) NOT NULL,
        atas_nama VARCHAR(100) NOT NULL,
        nama_kegiatan VARCHAR(100) NOT NULL,
        hari_kegiatan VARCHAR(20) NOT NULL,
        tanggal_kegiatan DATE NOT NULL,
        waktu_kegiatan TIME NOT NULL,
        tempat_kegiatan TEXT NOT NULL,
        jenis_acara VARCHAR(50) NOT NULL,
        FOREIGN KEY (id_surat) REFERENCES surat(id_surat) ON DELETE CASCADE
    )";
    $conn->query($query);
}

 $search = '';
 $penduduk_list = [];
 $selected_jenis_surat = '';

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    if (isset($_GET['search'])) {
        $search = $_GET['search'];
        $stmt = $conn->prepare("SELECT p.*, k.no_kk, k.kepala_keluarga, k.alamat, k.rt, k.rw, k.desa, k.kecamatan, k.kabupaten, k.provinsi, k.kode_pos FROM penduduk p JOIN kk k ON p.id_kk = k.id_kk WHERE p.nama LIKE ? OR p.nik LIKE ?");
        $search_param = "%$search%";
        $stmt->bind_param("ss", $search_param, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        $penduduk_list = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    if (isset($_GET['jenis_surat'])) {
        $selected_jenis_surat = $_GET['jenis_surat'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_penduduk'])) {
    $id_penduduk = $_POST['id_penduduk'];
    $tanggal_pengajuan = date('Y-m-d');
    $jenis_surat = $_POST['jenis_surat'];
    
    // Data form umum
    $nama_pemohon = $_POST['nama_pemohon'];
    $alamat_pemohon = $_POST['alamat_pemohon'];
    $no_ktp = $_POST['no_ktp'];
    $atas_nama = $_POST['atas_nama'];
    $nama_kegiatan = $_POST['nama_kegiatan'];
    $hari_kegiatan = $_POST['hari_kegiatan'];
    $tanggal_kegiatan = $_POST['tanggal_kegiatan'];
    $waktu_kegiatan = $_POST['waktu_kegiatan'];
    $tempat_kegiatan = $_POST['tempat_kegiatan'];
    
    // Ambil data penduduk termasuk umur
    $stmt = $conn->prepare("SELECT p.*, k.no_kk, k.kepala_keluarga, k.alamat, k.rt, k.rw, k.desa, k.kecamatan, k.kabupaten, k.provinsi, k.kode_pos FROM penduduk p JOIN kk k ON p.id_kk = k.id_kk WHERE p.id_penduduk = ?");
    $stmt->bind_param("i", $id_penduduk);
    $stmt->execute();
    $result = $stmt->get_result();
    $penduduk = $result->fetch_assoc();
    
    // Buat nama file yang bersih dari karakter khusus
    $nama_bersih = preg_replace('/[^a-zA-Z0-9\s]/', '', $nama_pemohon);
    $nama_bersih = str_replace(' ', '_', $nama_bersih);
    
    // Mulai transaksi
    $conn->begin_transaction();
    
    try {
        // Simpan ke tabel surat dengan nama file
        $stmt = $conn->prepare("INSERT INTO surat (jenis_surat, id_penduduk, tanggal_pengajuan, status, file_surat) VALUES (?, ?, ?, 'selesai', ?)");
        $stmt->bind_param("siss", $jenis_surat, $id_penduduk, $tanggal_pengajuan, $nama_file);
        $stmt->execute();
        $id_surat = $stmt->insert_id;
        
        // Data untuk session dan halaman cetak
        $session_data = [
            'penduduk' => $penduduk,
            'tanggal' => date('d-m-Y'),
            'id_surat' => $id_surat,
            'nama_pemohon' => $nama_pemohon,
            'alamat_pemohon' => $alamat_pemohon,
            'no_ktp' => $no_ktp,
            'atas_nama' => $atas_nama,
            'nama_kegiatan' => $nama_kegiatan,
            'hari_kegiatan' => $hari_kegiatan,
            'tanggal_kegiatan' => $tanggal_kegiatan,
            'waktu_kegiatan' => $waktu_kegiatan,
            'tempat_kegiatan' => $tempat_kegiatan
        ];
        
        // Proses berdasarkan jenis surat
        switch ($jenis_surat) {
            case 'izin_keramaian':
                $nama_file = 'Surat_Ijin_Keramaian_' . $nama_bersih . '_' . date('YmdHis') . '.pdf';
                
                // Simpan ke tabel surat_ijin_keramaian
                $stmt = $conn->prepare("INSERT INTO surat_ijin_keramaian (id_surat, nama_pemohon, alamat_pemohon, no_ktp, atas_nama, nama_kegiatan, hari_kegiatan, tanggal_kegiatan, waktu_kegiatan, tempat_kegiatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssssssss", $id_surat, $nama_pemohon, $alamat_pemohon, $no_ktp, $atas_nama, $nama_kegiatan, $hari_kegiatan, $tanggal_kegiatan, $waktu_kegiatan, $tempat_kegiatan);
                $stmt->execute();
                
                $session_data['jenis_surat'] = 'Surat Ijin Keramaian';
                $session_data['nama_file'] = $nama_file;
                
                $_SESSION['surat_data'] = $session_data;
                $_SESSION['success'] = "Surat ijin keramaian berhasil dibuat";
                $redirect = 'cetak_surat_keramaian.php';
                break;
                
            case 'rekomendasi_keramaian':
                $lama_kegiatan = $_POST['lama_kegiatan'];
                $jumlah_undangan = $_POST['jumlah_undangan'];
                $nama_file = 'Surat_Rekomendasi_Keramaian_' . $nama_bersih . '_' . date('YmdHis') . '.pdf';
                
                // Simpan ke tabel surat_rekomendasi_keramaian
                $stmt = $conn->prepare("INSERT INTO surat_rekomendasi_keramaian (id_surat, nama_pemohon, alamat_pemohon, no_ktp, atas_nama, nama_kegiatan, hari_kegiatan, tanggal_kegiatan, waktu_kegiatan, tempat_kegiatan, lama_kegiatan, jumlah_undangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssssssssi", $id_surat, $nama_pemohon, $alamat_pemohon, $no_ktp, $atas_nama, $nama_kegiatan, $hari_kegiatan, $tanggal_kegiatan, $waktu_kegiatan, $tempat_kegiatan, $lama_kegiatan, $jumlah_undangan);
                $stmt->execute();
                
                $session_data['jenis_surat'] = 'Surat Rekomendasi Izin Keramaian';
                $session_data['nama_file'] = $nama_file;
                $session_data['lama_kegiatan'] = $lama_kegiatan;
                $session_data['jumlah_undangan'] = $jumlah_undangan;
                
                $_SESSION['surat_data'] = $session_data;
                $_SESSION['success'] = "Surat rekomendasi keramaian berhasil dibuat";
                $redirect = 'cetak_rekomendasi_keramaian.php';
                break;
                
            case 'pernyataan_tanggung_jawab':
                $jenis_acara = $_POST['jenis_acara'];
                $nama_file = 'Surat_Pernyataan_Tanggung_Jawab_' . $nama_bersih . '_' . date('YmdHis') . '.pdf';
                
                // Simpan ke tabel surat_pernyataan_tanggung_jawab
                $stmt = $conn->prepare("INSERT INTO surat_pernyataan_tanggung_jawab (id_surat, nama_pemohon, alamat_pemohon, no_ktp, atas_nama, nama_kegiatan, hari_kegiatan, tanggal_kegiatan, waktu_kegiatan, tempat_kegiatan, jenis_acara) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssssssss", $id_surat, $nama_pemohon, $alamat_pemohon, $no_ktp, $atas_nama, $nama_kegiatan, $hari_kegiatan, $tanggal_kegiatan, $waktu_kegiatan, $tempat_kegiatan, $jenis_acara);
                $stmt->execute();
                
                $session_data['jenis_surat'] = 'Surat Pernyataan Tanggung Jawab';
                $session_data['nama_file'] = $nama_file;
                $session_data['jenis_acara'] = $jenis_acara;
                
                $_SESSION['surat_data'] = $session_data;
                $_SESSION['success'] = "Surat pernyataan tanggung jawab berhasil dibuat";
                $redirect = 'cetak_pernyataan_tanggung_jawab.php';
                break;
        }
        
        // Update nama file di tabel surat
        $stmt = $conn->prepare("UPDATE surat SET file_surat = ? WHERE id_surat = ?");
        $stmt->bind_param("si", $nama_file, $id_surat);
        $stmt->execute();
        
        // Commit transaksi
        $conn->commit();
        
        header('Location: ' . $redirect);
        exit();
    } catch (Exception $e) {
        // Rollback transaksi jika ada error
        $conn->rollback();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Tampilkan pesan error atau sukses jika ada
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
} elseif (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Ijin Keramaian</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-6">
            <!-- Header -->
            <div class="mb-6">
                <div class="flex items-center mb-2">
                    <div class="bg-blue-100 p-3 rounded-lg mr-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">Surat Ijin Keramaian</h1>
                        <p class="text-gray-500">Buat dan cetak surat ijin keramaian untuk penduduk</p>
                    </div>
                </div>
            </div>
            
            <!-- Notifikasi -->
            <?php if (isset($error_message)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-red-700"><?php echo htmlspecialchars($error_message); ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success_message)): ?>
                <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-green-700"><?php echo htmlspecialchars($success_message); ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Breadcrumb -->
            <nav class="flex mb-6" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3">
                    <li class="inline-flex items-center">
                        <a href="/administrasi_desa/surat/surat.php" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            Surat Keterangan
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                            <span class="ml-1 text-sm font-medium text-gray-500">Surat Ijin Keramaian</span>
                        </div>
                    </li>
                </ol>
            </nav>
            
            <!-- Pilihan Jenis Surat -->
            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Pilih Jenis Surat Keramaian</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <a href="?jenis_surat=izin_keramaian" class="block p-4 border border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition duration-300 <?php echo $selected_jenis_surat == 'izin_keramaian' ? 'border-blue-500 bg-blue-50' : ''; ?>">
                        <div class="text-center">
                            <div class="bg-blue-100 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <h3 class="font-medium text-gray-900">Surat Ijin Keramaian</h3>
                            <p class="text-sm text-gray-500 mt-1">Permohonan ijin untuk melaksanakan keramaian</p>
                        </div>
                    </a>
                    
                    <a href="?jenis_surat=rekomendasi_keramaian" class="block p-4 border border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition duration-300 <?php echo $selected_jenis_surat == 'rekomendasi_keramaian' ? 'border-blue-500 bg-blue-50' : ''; ?>">
                        <div class="text-center">
                            <div class="bg-green-100 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="font-medium text-gray-900">Rekomendasi Ijin Keramaian</h3>
                            <p class="text-sm text-gray-500 mt-1">Surat rekomendasi untuk kegiatan keramaian</p>
                        </div>
                    </a>
                    
                    <a href="?jenis_surat=pernyataan_tanggung_jawab" class="block p-4 border border-gray-200 rounded-lg hover:border-blue-500 hover:bg-blue-50 transition duration-300 <?php echo $selected_jenis_surat == 'pernyataan_tanggung_jawab' ? 'border-blue-500 bg-blue-50' : ''; ?>">
                        <div class="text-center">
                            <div class="bg-yellow-100 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v7h8z" />
                                </svg>
                            </div>
                            <h3 class="font-medium text-gray-900">Pernyataan Tanggung Jawab</h3>
                            <p class="text-sm text-gray-500 mt-1">Surat pernyataan bertanggung jawab kegiatan</p>
                        </div>
                    </a>
                </div>
            </div>
            
            <!-- Card Pencarian -->
            <?php if (!empty($selected_jenis_surat)): ?>
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Cari Data Penduduk</h2>
                    <form method="GET" action="">
                        <input type="hidden" name="jenis_surat" value="<?php echo htmlspecialchars($selected_jenis_surat); ?>">
                        <div class="flex flex-col md:flex-row md:items-center gap-4">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                </div>
                                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari berdasarkan nama atau NIK" class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                            </div>
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition duration-300 flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                Cari
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Hasil Pencarian -->
                <?php if (!empty($penduduk_list)): ?>
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden border border-gray-100">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h2 class="text-lg font-semibold text-gray-800">Hasil Pencarian</h2>
                            <p class="text-sm text-gray-500">Menampilkan <?php echo count($penduduk_list); ?> hasil pencarian untuk "<?php echo htmlspecialchars($search); ?>"</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIK</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alamat</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No KK</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kepala Keluarga</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($penduduk_list as $penduduk): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                                        </svg>
                                                    </div>
                                                    <span class="font-medium"><?php echo htmlspecialchars($penduduk['nik']); ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($penduduk['nama']); ?></div>
                                                    <div class="text-sm text-gray-500">
                                                        <?php echo $penduduk['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900 max-w-xs">
                                                    <?php echo htmlspecialchars($penduduk['alamat']); ?>, 
                                                    RT <?php echo htmlspecialchars($penduduk['rt']); ?>/RW <?php echo htmlspecialchars($penduduk['rw']); ?>, 
                                                    <?php echo htmlspecialchars($penduduk['desa']); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                                                        </svg>
                                                    </div>
                                                    <span class="font-medium"><?php echo htmlspecialchars($penduduk['no_kk']); ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900 max-w-xs"><?php echo htmlspecialchars($penduduk['kepala_keluarga']); ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <button type="button" onclick="document.getElementById('form-<?php echo $penduduk['id_penduduk']; ?>').classList.toggle('hidden')" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg transition duration-300 flex items-center">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                                    </svg>
                                                    Buat & Cetak Surat
                                                </button>
                                                <form id="form-<?php echo $penduduk['id_penduduk']; ?>" method="POST" action="" class="hidden mt-2 p-4 bg-gray-50 rounded-lg border border-gray-200" onsubmit="return confirm('Buat dan cetak surat untuk penduduk ini?')">
                                                    <input type="hidden" name="id_penduduk" value="<?php echo $penduduk['id_penduduk']; ?>">
                                                    <input type="hidden" name="jenis_surat" value="<?php echo htmlspecialchars($selected_jenis_surat); ?>">
                                                    
                                                    <div class="mb-4">
                                                        <h3 class="text-lg font-medium text-gray-800 mb-2">
                                                            <?php 
                                                            switch ($selected_jenis_surat) {
                                                                case 'izin_keramaian':
                                                                    echo 'Form Surat Ijin Keramaian';
                                                                    break;
                                                                case 'rekomendasi_keramaian':
                                                                    echo 'Form Surat Rekomendasi Izin Keramaian';
                                                                    break;
                                                                case 'pernyataan_tanggung_jawab':
                                                                    echo 'Form Surat Pernyataan Tanggung Jawab';
                                                                    break;
                                                            }
                                                            ?>
                                                        </h3>
                                                        <p class="text-sm text-gray-500">Isi data dibawah ini dengan lengkap</p>
                                                    </div>
                                                    
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Pemohon</label>
                                                            <input type="text" name="nama_pemohon" value="<?php echo htmlspecialchars($penduduk['nama']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Nomor KTP</label>
                                                            <input type="text" name="no_ktp" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Masukkan nomor KTP" required>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-4">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Pemohon</label>
                                                        <textarea name="alamat_pemohon" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" rows="2" required><?php echo htmlspecialchars($penduduk['alamat']); ?>, RT <?php echo htmlspecialchars($penduduk['rt']); ?>/RW <?php echo htmlspecialchars($penduduk['rw']); ?>, <?php echo htmlspecialchars($penduduk['desa']); ?></textarea>
                                                    </div>
                                                    
                                                    <div class="mb-4">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Bertindak Atas Nama</label>
                                                        <input type="text" name="atas_nama" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Contoh: Ketua Panitia, Pribadi, dll" required>
                                                    </div>
                                                    
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kegiatan</label>
                                                            <input type="text" name="nama_kegiatan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Contoh: Resepsi Pernikahan, Khitanan, dll" required>
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Hari Kegiatan</label>
                                                            <select name="hari_kegiatan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                                <option value="">-- Pilih Hari --</option>
                                                                <option value="Senin">Senin</option>
                                                                <option value="Selasa">Selasa</option>
                                                                <option value="Rabu">Rabu</option>
                                                                <option value="Kamis">Kamis</option>
                                                                <option value="Jumat">Jumat</option>
                                                                <option value="Sabtu">Sabtu</option>
                                                                <option value="Minggu">Minggu</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Kegiatan</label>
                                                            <input type="date" name="tanggal_kegiatan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Waktu Kegiatan</label>
                                                            <input type="time" name="waktu_kegiatan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                        </div>
                                                    </div>
                                                    
                                                    <div class="mb-4">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Tempat Kegiatan</label>
                                                        <textarea name="tempat_kegiatan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" rows="2" placeholder="Lokasi/tempat pelaksanaan kegiatan" required></textarea>
                                                    </div>
                                                    
                                                    <!-- Field tambahan berdasarkan jenis surat -->
                                                    <?php if ($selected_jenis_surat == 'rekomendasi_keramaian'): ?>
                                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                                            <div>
                                                                <label class="block text-sm font-medium text-gray-700 mb-1">Lama Kegiatan</label>
                                                                <input type="text" name="lama_kegiatan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Contoh: 2 jam, 3 jam, dll" required>
                                                            </div>
                                                            <div>
                                                                <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Undangan</label>
                                                                <input type="number" name="jumlah_undangan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Jumlah tamu/undangan" required>
                                                            </div>
                                                        </div>
                                                    <?php elseif ($selected_jenis_surat == 'pernyataan_tanggung_jawab'): ?>
                                                        <div class="mb-4">
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Acara</label>
                                                            <select name="jenis_acara" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                                <option value="">-- Pilih Jenis Acara --</option>
                                                                <option value="Pernikahan">Pernikahan</option>
                                                                <option value="Khitanan">Khitanan</option>
                                                                <option value="Sunatan">Sunatan</option>
                                                                <option value="Ulang Tahun">Ulang Tahun</option>
                                                                <option value="Syukuran">Syukuran</option>
                                                                <option value="Lainnya">Lainnya</option>
                                                            </select>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="flex justify-end mt-4 space-x-2">
                                                        <button type="button" onclick="document.getElementById('form-<?php echo $penduduk['id_penduduk']; ?>').classList.add('hidden')" class="bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 px-4 rounded-lg transition duration-300">
                                                            Batal
                                                        </button>
                                                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg transition duration-300">
                                                            Buat Surat
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php elseif ($search != ''): ?>
                    <!-- Tidak ada hasil -->
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-yellow-800">Data tidak ditemukan</h3>
                                <div class="mt-2 text-sm text-yellow-700">
                                    <p>Tidak ada data penduduk yang cocok dengan pencarian "<?php echo htmlspecialchars($search); ?>". Silakan coba dengan kata kunci lain.</p>
                                </div>
                                <div class="mt-4">
                                    <button onclick="window.history.back()" class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-yellow-800 bg-yellow-100 hover:bg-yellow-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                        Kembali
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Belum melakukan pencarian -->
                    <div class="bg-blue-50 rounded-xl p-8 text-center border border-blue-100">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-blue-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <h3 class="text-lg font-medium text-blue-800 mb-2">Cari Data Penduduk</h3>
                        <p class="text-blue-600 mb-4">Masukkan nama atau NIK penduduk untuk membuat surat keramaian</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Pilih jenis surat dulu -->
                <div class="bg-blue-50 rounded-xl p-8 text-center border border-blue-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-blue-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-1.586a1 1 0 01-.707-.293l-1.121-1.121A2 2 0 0011.172 5z" />
                    </svg>
                    <h3 class="text-lg font-medium text-blue-800 mb-2">Pilih Jenis Surat Keramaian</h3>
                    <p class="text-blue-600 mb-4">Silakan pilih jenis surat keramaian yang ingin dibuat</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>