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

// Buat tabel surat_tidak_mampu jika belum ada
if (!tableExists($conn, 'surat_tidak_mampu')) {
    $query = "CREATE TABLE surat_tidak_mampu (
        id_surat_tidak_mampu INT(11) PRIMARY KEY AUTO_INCREMENT,
        id_surat INT(11) NOT NULL,
        id_suami INT(11) NULL,
        id_istri INT(11) NULL,
        keperluan TEXT NOT NULL,
        FOREIGN KEY (id_surat) REFERENCES surat(id_surat) ON DELETE CASCADE,
        FOREIGN KEY (id_suami) REFERENCES penduduk(id_penduduk) ON DELETE SET NULL,
        FOREIGN KEY (id_istri) REFERENCES penduduk(id_penduduk) ON DELETE SET NULL
    )";
    $conn->query($query);
}

 $search = '';
 $penduduk_list = [];

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['search'])) {
    $search = $_GET['search'];
    $stmt = $conn->prepare("SELECT p.*, k.no_kk, k.kepala_keluarga, k.alamat, k.rt, k.rw, k.desa, k.kecamatan, k.kabupaten, k.provinsi, k.kode_pos FROM penduduk p JOIN kk k ON p.id_kk = k.id_kk WHERE p.nama LIKE ? OR p.nik LIKE ?");
    $search_param = "%$search%";
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $penduduk_list = $result->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_penduduk'])) {
    $id_penduduk = $_POST['id_penduduk'];
    $tanggal_pengajuan = date('Y-m-d');
    $keperluan = $_POST['keperluan'];
    
    // Data orang tua
    $id_suami = !empty($_POST['id_suami']) ? $_POST['id_suami'] : null;
    $id_istri = !empty($_POST['id_istri']) ? $_POST['id_istri'] : null;
    
    // Jenis surat yang akan disimpan
    $jenis_surat = 'tidak_mampu';
    
    // Ambil data penduduk termasuk umur
    $stmt = $conn->prepare("SELECT p.*, k.no_kk, k.kepala_keluarga, k.alamat, k.rt, k.rw, k.desa, k.kecamatan, k.kabupaten, k.provinsi, k.kode_pos FROM penduduk p JOIN kk k ON p.id_kk = k.id_kk WHERE p.id_penduduk = ?");
    $stmt->bind_param("i", $id_penduduk);
    $stmt->execute();
    $result = $stmt->get_result();
    $penduduk = $result->fetch_assoc();
    
    // Ambil data suami jika ada
    $suami = null;
    if ($id_suami) {
        $stmt = $conn->prepare("SELECT * FROM penduduk WHERE id_penduduk = ?");
        $stmt->bind_param("i", $id_suami);
        $stmt->execute();
        $result = $stmt->get_result();
        $suami = $result->fetch_assoc();
    }
    
    // Ambil data istri jika ada
    $istri = null;
    if ($id_istri) {
        $stmt = $conn->prepare("SELECT * FROM penduduk WHERE id_penduduk = ?");
        $stmt->bind_param("i", $id_istri);
        $stmt->execute();
        $result = $stmt->get_result();
        $istri = $result->fetch_assoc();
    }
    
    // Buat nama file yang bersih dari karakter khusus
    $nama_bersih = preg_replace('/[^a-zA-Z0-9\s]/', '', $penduduk['nama']);
    $nama_bersih = str_replace(' ', '_', $nama_bersih);
    $nama_file = 'Surat_Keterangan_Tidak_Mampu_' . $nama_bersih . '_' . date('YmdHis') . '.pdf';
    
    // Mulai transaksi
    $conn->begin_transaction();
    
    try {
        // Simpan ke tabel surat dengan nama file
        $stmt = $conn->prepare("INSERT INTO surat (jenis_surat, id_penduduk, tanggal_pengajuan, status, file_surat) VALUES (?, ?, ?, 'selesai', ?)");
        $stmt->bind_param("siss", $jenis_surat, $id_penduduk, $tanggal_pengajuan, $nama_file);
        $stmt->execute();
        $id_surat = $stmt->insert_id;
        
        // Simpan ke tabel surat_tidak_mampu
        $stmt = $conn->prepare("INSERT INTO surat_tidak_mampu (id_surat, id_suami, id_istri, keperluan) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $id_surat, $id_suami, $id_istri, $keperluan);
        $stmt->execute();
        
        // Simpan data ke session untuk dicetak
        $_SESSION['surat_data'] = [
            'jenis_surat' => 'Surat Keterangan Tidak Mampu',
            'jenis_surat_value' => $jenis_surat,
            'penduduk' => $penduduk,
            'tanggal' => date('d-m-Y'),
            'id_surat' => $id_surat,
            'nama_file' => $nama_file,
            'keperluan' => $keperluan,
            'suami' => $suami,
            'istri' => $istri
        ];
        
        // Commit transaksi
        $conn->commit();
        
        $_SESSION['success'] = "Surat keterangan tidak mampu berhasil dibuat";
        header('Location: cetak_surat_tidak_mampu.php');
        exit();
    } catch (Exception $e) {
        // Rollback transaksi jika ada error
        $conn->rollback();
        $_SESSION['error'] = "Error: " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Fungsi untuk mendapatkan anggota keluarga berdasarkan id_kk
function getAnggotaKeluarga($conn, $id_kk, $exclude_id = null) {
    $query = "SELECT * FROM penduduk WHERE id_kk = ?";
    if ($exclude_id) {
        $query .= " AND id_penduduk != ?";
    }
    $stmt = $conn->prepare($query);
    if ($exclude_id) {
        $stmt->bind_param("ii", $id_kk, $exclude_id);
    } else {
        $stmt->bind_param("i", $id_kk);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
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
    <title>Surat Keterangan Tidak Mampu</title>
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
                        <h1 class="text-2xl font-bold text-gray-800">Surat Keterangan Tidak Mampu</h1>
                        <p class="text-gray-500">Buat dan cetak surat keterangan tidak mampu untuk penduduk</p>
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
                            <span class="ml-1 text-sm font-medium text-gray-500">Surat Tidak Mampu</span>
                        </div>
                    </li>
                </ol>
            </nav>
            
            <!-- Card Pencarian -->
            <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Cari Data Penduduk</h2>
                <form method="GET" action="">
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
                                    <?php 
                                    // Ambil anggota keluarga lainnya
                                    $anggota_keluarga = getAnggotaKeluarga($conn, $penduduk['id_kk'], $penduduk['id_penduduk']);
                                    ?>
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
                                                <div class="mb-4">
                                                    <h3 class="text-lg font-medium text-gray-800 mb-2">Form Surat Keterangan Tidak Mampu</h3>
                                                    <p class="text-sm text-gray-500">Isi data dibawah ini dengan lengkap</p>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Pemohon</label>
                                                    <input type="text" name="nama_pemohon" value="<?php echo htmlspecialchars($penduduk['nama']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor KTP</label>
                                                    <input type="text" name="no_ktp" value="<?php echo htmlspecialchars($penduduk['nik']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Alamat Pemohon</label>
                                                    <textarea name="alamat_pemohon" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" rows="2" required><?php echo htmlspecialchars($penduduk['alamat']); ?>, RT <?php echo htmlspecialchars($penduduk['rt']); ?>/RW <?php echo htmlspecialchars($penduduk['rw']); ?>, <?php echo htmlspecialchars($penduduk['desa']); ?></textarea>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Bertindak Atas Nama</label>
                                                    <input type="text" name="atas_nama" value="Diri Sendiri" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" required>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Keperluan</label>
                                                    <input type="text" name="keperluan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent" placeholder="Contoh: Pengajuan Beasiswa, Bantuan Sosial, dll" required>
                                                </div>
                                                <div class="mb-4">
                                                    <h4 class="text-md font-medium text-gray-800 mb-2">Data Orang Tua</h4>
                                                    <?php if (count($anggota_keluarga) > 0): ?>
                                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                            <div>
                                                                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Suami/Ayah</label>
                                                                <select name="id_suami" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                                                    <option value="">-- Pilih Suami/Ayah --</option>
                                                                    <?php foreach ($anggota_keluarga as $anggota): ?>
                                                                        <?php if ($anggota['jenis_kelamin'] == 'L'): ?>
                                                                            <option value="<?php echo $anggota['id_penduduk']; ?>"><?php echo htmlspecialchars($anggota['nama']); ?> (<?php echo $anggota['umur']; ?> tahun)</option>
                                                                        <?php endif; ?>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Istri/Ibu</label>
                                                                <select name="id_istri" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                                                    <option value="">-- Pilih Istri/Ibu --</option>
                                                                    <?php foreach ($anggota_keluarga as $anggota): ?>
                                                                        <?php if ($anggota['jenis_kelamin'] == 'P'): ?>
                                                                            <option value="<?php echo $anggota['id_penduduk']; ?>"><?php echo htmlspecialchars($anggota['nama']); ?> (<?php echo $anggota['umur']; ?> tahun)</option>
                                                                        <?php endif; ?>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
                                                            <div class="flex">
                                                                <div class="flex-shrink-0">
                                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                                                    </svg>
                                                                </div>
                                                                <div class="ml-3">
                                                                    <p class="text-sm text-yellow-700">Tidak ada data anggota keluarga lain dalam KK ini. Silakan tambahkan data anggota keluarga terlebih dahulu.</p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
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
                    <p class="text-blue-600 mb-4">Masukkan nama atau NIK penduduk untuk membuat surat keterangan tidak mampu</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>