<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

 $id_penduduk = $_GET['id'];
// Pastikan query mengambil semua kolom termasuk yang baru
 $stmt = $conn->prepare("SELECT * FROM penduduk WHERE id_penduduk = ?");
 $stmt->bind_param("i", $id_penduduk);
 $stmt->execute();
 $result = $stmt->get_result();
 $penduduk = $result->fetch_assoc();

 $kk_result = $conn->query("SELECT * FROM kk ORDER BY no_kk");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kk = $_POST['id_kk'];
    $nik = $_POST['nik'];
    $nama = $_POST['nama'];
    $tempat_lahir = $_POST['tempat_lahir'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $umur = $_POST['umur'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $agama = $_POST['agama'];
    $status_perkawinan = $_POST['status_perkawinan'];
    $warga_negara = $_POST['warga_negara']; // Tambahkan ini
    $pekerjaan = $_POST['pekerjaan'];
    $pendidikan = $_POST['pendidikan']; // Tambahkan ini
    $hubungan_keluarga = $_POST['hubungan_keluarga'];
    
    // Update query untuk menyertakan semua field termasuk yang baru
    $stmt = $conn->prepare("UPDATE penduduk SET id_kk=?, nik=?, nama=?, tempat_lahir=?, tanggal_lahir=?, umur=?, jenis_kelamin=?, agama=?, status_perkawinan=?, warga_negara=?, pekerjaan=?, pendidikan=?, hubungan_keluarga=? WHERE id_penduduk=?");
    $stmt->bind_param("issssisssssssi", $id_kk, $nik, $nama, $tempat_lahir, $tanggal_lahir, $umur, $jenis_kelamin, $agama, $status_perkawinan, $warga_negara, $pekerjaan, $pendidikan, $hubungan_keluarga, $id_penduduk);
    
    if ($stmt->execute()) {
        header('Location: /administrasi_desa/penduduk/penduduk.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Penduduk - Sistem Administrasi Desa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Inter', sans-serif;
        }
        .form-card {
            background: white;
            border: 1px solid #e5e7eb;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .input-group {
            transition: all 0.3s ease;
        }
        .input-group:hover {
            transform: translateY(-2px);
        }
        .btn-primary {
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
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
                        <a href="/administrasi_desa/penduduk/penduduk.php" class="text-gray-600 hover:text-blue-600 transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> Data Penduduk
                        </a>
                    </li>
                    <li class="text-gray-400">/</li>
                    <li class="text-gray-500 font-medium">Edit Penduduk</li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="form-card rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div class="flex items-center mb-4 md:mb-0">
                        <div class="bg-gradient-to-r from-yellow-500 to-amber-600 p-3 rounded-xl mr-4">
                            <i class="fas fa-user-edit text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-800">Edit Penduduk</h1>
                            <p class="text-gray-600">Perbarui data penduduk</p>
                        </div>
                    </div>
                </div>
                
                <!-- Info Card -->
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-700">
                                Anda sedang mengedit data penduduk dengan NIK <span class="font-semibold"><?php echo $penduduk['nik']; ?></span> atas nama <span class="font-semibold"><?php echo $penduduk['nama']; ?></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form -->
            <form method="POST" class="form-card rounded-lg p-6">
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-user text-blue-500 mr-2"></i> Informasi Penduduk
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="id_kk">Kartu Keluarga</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-id-card text-gray-400"></i>
                                </div>
                                <select id="id_kk" name="id_kk" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" required>
                                    <?php 
                                    // Reset pointer to beginning of result set
                                    $kk_result->data_seek(0);
                                    while ($kk = $kk_result->fetch_assoc()): ?>
                                        <option value="<?php echo $kk['id_kk']; ?>" <?php echo ($penduduk['id_kk'] == $kk['id_kk']) ? 'selected' : ''; ?>>
                                            <?php echo $kk['no_kk'] . ' - ' . $kk['kepala_keluarga']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="nik">NIK</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-fingerprint text-gray-400"></i>
                                </div>
                                <input type="text" id="nik" name="nik" value="<?php echo $penduduk['nik']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan NIK" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="nama">Nama Lengkap</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-user text-gray-400"></i>
                                </div>
                                <input type="text" id="nama" name="nama" value="<?php echo $penduduk['nama']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan nama lengkap" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="tempat_lahir">Tempat Lahir</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-map-marker-alt text-gray-400"></i>
                                </div>
                                <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?php echo $penduduk['tempat_lahir']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan tempat lahir" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="tanggal_lahir">Tanggal Lahir</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-calendar-alt text-gray-400"></i>
                                </div>
                                <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?php echo $penduduk['tanggal_lahir']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="umur">Umur</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-clock text-gray-400"></i>
                                </div>
                                <div class="flex items-center">
                                    <input type="number" id="umur" name="umur" value="<?php echo isset($penduduk['umur']) ? htmlspecialchars($penduduk['umur']) : '0'; ?>" class="w-full pl-10 pr-16 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Umur (tahun)" min="0" max="150" required>
                                    <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 text-sm">tahun</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="jenis_kelamin">Jenis Kelamin</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-venus-mars text-gray-400"></i>
                                </div>
                                <select id="jenis_kelamin" name="jenis_kelamin" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" required>
                                    <option value="L" <?php echo ($penduduk['jenis_kelamin'] == 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo ($penduduk['jenis_kelamin'] == 'P') ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="agama">Agama</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-pray text-gray-400"></i>
                                </div>
                                <input type="text" id="agama" name="agama" value="<?php echo $penduduk['agama']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan agama" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="status_perkawinan">Status Perkawinan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-heart text-gray-400"></i>
                                </div>
                                <input type="text" id="status_perkawinan" name="status_perkawinan" value="<?php echo $penduduk['status_perkawinan']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan status perkawinan" required>
                            </div>
                        </div>
                        
                        <!-- Field baru: Warga Negara -->
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="warga_negara">Warga Negara</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-flag text-gray-400"></i>
                                </div>
                                <select id="warga_negara" name="warga_negara" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" required>
                                    <option value="WNI" <?php echo ($penduduk['warga_negara'] == 'WNI') ? 'selected' : ''; ?>>Warga Negara Indonesia (WNI)</option>
                                    <option value="WNA" <?php echo ($penduduk['warga_negara'] == 'WNA') ? 'selected' : ''; ?>>Warga Negara Asing (WNA)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="pekerjaan">Pekerjaan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-briefcase text-gray-400"></i>
                                </div>
                                <input type="text" id="pekerjaan" name="pekerjaan" value="<?php echo $penduduk['pekerjaan']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan pekerjaan" required>
                            </div>
                        </div>
                        
                        <!-- Field baru: Pendidikan -->
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="pendidikan">Pendidikan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-graduation-cap text-gray-400"></i>
                                </div>
                                <select id="pendidikan" name="pendidikan" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" required>
                                    <option value="Tidak Sekolah" <?php echo ($penduduk['pendidikan'] == 'Tidak Sekolah') ? 'selected' : ''; ?>>Tidak Sekolah</option>
                                    <option value="SD" <?php echo ($penduduk['pendidikan'] == 'SD') ? 'selected' : ''; ?>>SD</option>
                                    <option value="SMP" <?php echo ($penduduk['pendidikan'] == 'SMP') ? 'selected' : ''; ?>>SMP</option>
                                    <option value="SMA" <?php echo ($penduduk['pendidikan'] == 'SMA') ? 'selected' : ''; ?>>SMA</option>
                                    <option value="D1" <?php echo ($penduduk['pendidikan'] == 'D1') ? 'selected' : ''; ?>>D1</option>
                                    <option value="D2" <?php echo ($penduduk['pendidikan'] == 'D2') ? 'selected' : ''; ?>>D2</option>
                                    <option value="D3" <?php echo ($penduduk['pendidikan'] == 'D3') ? 'selected' : ''; ?>>D3</option>
                                    <option value="D4/S1" <?php echo ($penduduk['pendidikan'] == 'S1') ? 'selected' : ''; ?>>S1</option>
                                    <option value="S2" <?php echo ($penduduk['pendidikan'] == 'S2') ? 'selected' : ''; ?>>S2</option>
                                    <option value="S3" <?php echo ($penduduk['pendidikan'] == 'S3') ? 'selected' : ''; ?>>S3</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="hubungan_keluarga">Hubungan Keluarga</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-users text-gray-400"></i>
                                </div>
                                <input type="text" id="hubungan_keluarga" name="hubungan_keluarga" value="<?php echo $penduduk['hubungan_keluarga']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan hubungan keluarga" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                    <a href="/administrasi_desa/penduduk/penduduk.php" class="px-4 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-300 flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Batal
                    </a>
                    <button type="submit" class="btn-primary bg-gradient-to-r from-yellow-500 to-amber-600 hover:from-yellow-600 hover:to-amber-700 text-white px-4 py-3 rounded-lg flex items-center">
                        <i class="fas fa-save mr-2"></i> Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>