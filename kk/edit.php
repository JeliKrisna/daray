<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

 $id_kk = $_GET['id'];
 $stmt = $conn->prepare("SELECT * FROM kk WHERE id_kk = ?");
 $stmt->bind_param("i", $id_kk);
 $stmt->execute();
 $result = $stmt->get_result();
 $kk = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $no_kk = $_POST['no_kk'];
    $kepala_keluarga = $_POST['kepala_keluarga'];
    $alamat = $_POST['alamat'];
    $rt = $_POST['rt'];
    $rw = $_POST['rw'];
    $desa = $_POST['desa'];
    $kecamatan = $_POST['kecamatan'];
    $kabupaten = $_POST['kabupaten'];
    $provinsi = $_POST['provinsi'];
    $kode_pos = $_POST['kode_pos'];
    
    $stmt = $conn->prepare("UPDATE kk SET no_kk=?, kepala_keluarga=?, alamat=?, rt=?, rw=?, desa=?, kecamatan=?, kabupaten=?, provinsi=?, kode_pos=? WHERE id_kk=?");
    $stmt->bind_param("ssssssssssi", $no_kk, $kepala_keluarga, $alamat, $rt, $rw, $desa, $kecamatan, $kabupaten, $provinsi, $kode_pos, $id_kk);
    
    if ($stmt->execute()) {
        header('Location: /administrasi_desa/kk/kk.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kartu Keluarga - Sistem Administrasi Desa</title>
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
                        <a href="/administrasi_desa/kk/kk.php" class="text-gray-600 hover:text-blue-600 transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> Data KK
                        </a>
                    </li>
                    <li class="text-gray-400">/</li>
                    <li class="text-gray-500 font-medium">Edit Kartu Keluarga</li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="form-card rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div class="flex items-center mb-4 md:mb-0">
                        <div class="bg-gradient-to-r from-yellow-500 to-amber-600 p-3 rounded-xl mr-4">
                            <i class="fas fa-id-card text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-800">Edit Kartu Keluarga</h1>
                            <p class="text-gray-600">Perbarui data kartu keluarga</p>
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
                                Anda sedang mengedit data KK dengan nomor <span class="font-semibold"><?php echo $kk['no_kk']; ?></span> atas nama <span class="font-semibold"><?php echo $kk['kepala_keluarga']; ?></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form -->
            <form method="POST" class="form-card rounded-lg p-6">
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-home text-blue-500 mr-2"></i> Informasi Kartu Keluarga
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="no_kk">No KK</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-hashtag text-gray-400"></i>
                                </div>
                                <input type="text" id="no_kk" name="no_kk" value="<?php echo $kk['no_kk']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan nomor KK" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="kepala_keluarga">Kepala Keluarga</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-user-tie text-gray-400"></i>
                                </div>
                                <input type="text" id="kepala_keluarga" name="kepala_keluarga" value="<?php echo $kk['kepala_keluarga']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan nama kepala keluarga" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-map-marker-alt text-blue-500 mr-2"></i> Alamat
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="input-group md:col-span-2">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="alamat">Alamat Lengkap</label>
                            <div class="relative">
                                <div class="absolute top-3 left-3 flex items-start pointer-events-none">
                                    <i class="fas fa-map-marker-alt text-gray-400"></i>
                                </div>
                                <textarea id="alamat" name="alamat" rows="3" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Masukkan alamat lengkap" required><?php echo $kk['alamat']; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="rt">RT</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-home text-gray-400"></i>
                                </div>
                                <input type="text" id="rt" name="rt" value="<?php echo $kk['rt']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="RT" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="rw">RW</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-home text-gray-400"></i>
                                </div>
                                <input type="text" id="rw" name="rw" value="<?php echo $kk['rw']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="RW" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="desa">Desa</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-city text-gray-400"></i>
                                </div>
                                <input type="text" id="desa" name="desa" value="<?php echo $kk['desa']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Desa" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="kecamatan">Kecamatan</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-map-marker-alt text-gray-400"></i>
                                </div>
                                <input type="text" id="kecamatan" name="kecamatan" value="<?php echo $kk['kecamatan']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Kecamatan" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="kabupaten">Kabupaten</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-landmark text-gray-400"></i>
                                </div>
                                <input type="text" id="kabupaten" name="kabupaten" value="<?php echo $kk['kabupaten']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Kabupaten" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="provinsi">Provinsi</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-flag text-gray-400"></i>
                                </div>
                                <input type="text" id="provinsi" name="provinsi" value="<?php echo $kk['provinsi']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Provinsi" required>
                            </div>
                        </div>
                        
                        <div class="input-group">
                            <label class="block text-gray-700 text-sm font-medium mb-2" for="kode_pos">Kode Pos</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-mail-bulk text-gray-400"></i>
                                </div>
                                <input type="text" id="kode_pos" name="kode_pos" value="<?php echo $kk['kode_pos']; ?>" class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-transparent" placeholder="Kode pos" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                    <a href="/administrasi_desa/kk/kk.php" class="px-4 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition duration-300 flex items-center">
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