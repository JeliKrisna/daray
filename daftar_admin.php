<?php
session_start();
include 'config/database.php';

// Cek apakah admin sudah login dan memiliki role utama
if (!isset($_SESSION['admin']) || $_SESSION['admin']['role'] != 'utama') {
    header('Location: index.php');
    exit();
}

// Proses tambah admin cadangan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_admin'])) {
    $nama = $_POST['nama'];
    $pangkat = $_POST['pangkat'];
    
    // Validasi input
    if (empty($nama) || empty($pangkat)) {
        $create_error = "Nama dan pangkat harus diisi!";
    } else {
        // Generate username otomatis
        $username_base = strtolower(str_replace(' ', '', $nama));
        $username = $username_base;
        $counter = 1;
        
        // Cek apakah username sudah ada, jika ya tambahkan angka
        while (true) {
            $stmt = $conn->prepare("SELECT id FROM admins WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 0) {
                break;
            }
            
            $username = $username_base . $counter;
            $counter++;
        }
        
        // Generate password otomatis
        $password = generateRandomPassword(8);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Simpan admin cadangan ke database
        $stmt = $conn->prepare("INSERT INTO admins (username, password, nama, role, pangkat) VALUES (?, ?, ?, 'cadangan', ?)");
        $stmt->bind_param("ssss", $username, $hashed_password, $nama, $pangkat);
        
        if ($stmt->execute()) {
            $create_success = "Admin cadangan berhasil dibuat!";
            $new_admin = [
                'username' => $username,
                'password' => $password,
                'nama' => $nama,
                'pangkat' => $pangkat
            ];
            
            // Tambahkan aktivitas
            $aktivitas = "Membuat admin cadangan dengan nama: " . $nama;
            tambahAktivitas($conn, $_SESSION['admin']['id'], 'tambah', $aktivitas);
        } else {
            $create_error = "Gagal membuat admin cadangan: " . $conn->error;
        }
    }
}

// Proses hapus admin cadangan
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $admin_id = $_GET['id'];
    
    // Cek apakah admin yang akan dihapus adalah admin cadangan
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ? AND role = 'cadangan'");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        
        // Mulai transaksi
        $conn->begin_transaction();
        
        try {
            // Hapus data aktivitas yang terkait dengan admin ini
            $stmt = $conn->prepare("DELETE FROM aktivitas WHERE admin_id = ?");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            
            // Hapus data log aktivitas lainnya jika ada
            // Cek apakah tabel admin_activity_logs ada
            $check_table = $conn->query("SHOW TABLES LIKE 'admin_activity_logs'");
            if ($check_table->num_rows > 0) {
                $stmt = $conn->prepare("DELETE FROM admin_activity_logs WHERE admin_id = ?");
                $stmt->bind_param("i", $admin_id);
                $stmt->execute();
            }
            
            // Hapus admin
            $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            
            // Commit transaksi
            $conn->commit();
            
            $success = "Admin cadangan berhasil dihapus!";
            
            // Tambahkan aktivitas
            $aktivitas = "Menghapus admin cadangan dengan nama: " . $admin['nama'];
            tambahAktivitas($conn, $_SESSION['admin']['id'], 'hapus', $aktivitas);
        } catch (Exception $e) {
            // Rollback transaksi jika ada error
            $conn->rollback();
            $error = "Gagal menghapus admin cadangan: " . $e->getMessage();
        }
    } else {
        $error = "Admin cadangan tidak ditemukan!";
    }
}

// Proses reset password admin cadangan
if (isset($_GET['action']) && $_GET['action'] == 'reset_password' && isset($_GET['id'])) {
    $admin_id = $_GET['id'];
    
    // Cek apakah admin yang akan direset passwordnya adalah admin cadangan
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ? AND role = 'cadangan'");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        
        // Generate password baru
        $new_password = generateRandomPassword(8);
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Update password
        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $admin_id);
        
        if ($stmt->execute()) {
            $reset_success = "Password admin cadangan berhasil direset!";
            $reset_info = [
                'nama' => $admin['nama'],
                'username' => $admin['username'],
                'password' => $new_password
            ];
            
            // Tambahkan aktivitas
            $aktivitas = "Meriset password admin cadangan dengan nama: " . $admin['nama'];
            tambahAktivitas($conn, $_SESSION['admin']['id'], 'edit', $aktivitas);
        } else {
            $reset_error = "Gagal mereset password: " . $conn->error;
        }
    } else {
        $reset_error = "Admin cadangan tidak ditemukan!";
    }
}

// Ambil semua admin cadangan
 $stmt = $conn->prepare("SELECT * FROM admins WHERE role = 'cadangan' ORDER BY nama ASC");
 $stmt->execute();
 $result = $stmt->get_result();
 $admin_cadangan = $result->fetch_all(MYSQLI_ASSOC);

// Fungsi untuk generate password acak
function generateRandomPassword($length = 8) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomPassword = '';
    for ($i = 0; $i < $length; $i++) {
        $randomPassword .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomPassword;
}

// Fungsi untuk menambah aktivitas
function tambahAktivitas($conn, $admin_id, $jenis_aktivitas, $aktivitas) {
    $waktu = date('Y-m-d H:i:s');
    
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
    <title>Daftar Admin Cadangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/navbar.php'; ?>
    <div class="flex">
        <?php include 'includes/sidebar.php'; ?>
        <div class="flex-1 p-6 fade-in">
            <div class="max-w-6xl mx-auto">
                <!-- Header -->
                <div class="mb-8">
                    <div class="flex flex-col md:flex-row md:items-center justify-between">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-800">Daftar Admin Cadangan</h1>
                            <p class="text-gray-600 mt-1">Kelola semua akun admin cadangan yang telah Anda buat</p>
                        </div>
                        <div class="mt-4 md:mt-0">
                            <button onclick="toggleAddForm()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 inline-flex items-center shadow-md">
                                <i class="fas fa-user-plus mr-2"></i>Buat Admin Cadangan Baru
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Alert Messages -->
                <?php if (isset($error)): ?>
                    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-md shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700"><?php echo $error; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-md shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700"><?php echo $success; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($reset_error)): ?>
                    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-md shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700"><?php echo $reset_error; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($create_error)): ?>
                    <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-md shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700"><?php echo $create_error; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($create_success) && isset($new_admin)): ?>
                    <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-md shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700"><?php echo $create_success; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                            </div>
                            <h3 class="ml-3 text-lg font-medium text-blue-800">Informasi Akun Admin Cadangan</h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Nama:</span>
                                <span class="text-gray-900 font-medium"><?php echo $new_admin['nama']; ?></span>
                            </div>
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Pangkat:</span>
                                <span class="text-gray-900 font-medium"><?php echo $new_admin['pangkat']; ?></span>
                            </div>
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Username:</span>
                                <span class="text-gray-900 font-mono bg-gray-100 px-3 py-1 rounded-md text-sm"><?php echo $new_admin['username']; ?></span>
                            </div>
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Password:</span>
                                <span class="text-gray-900 font-mono bg-gray-100 px-3 py-1 rounded-md text-sm"><?php echo $new_admin['password']; ?></span>
                            </div>
                        </div>
                        <div class="mt-4 p-3 bg-yellow-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-yellow-700">
                                        Simpan informasi ini dengan aman. Berikan username dan password ini kepada admin cadangan.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($reset_success) && isset($reset_info)): ?>
                    <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-md shadow-sm">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700"><?php echo $reset_success; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-6 shadow-sm">
                        <div class="flex items-center mb-4">
                            <div class="flex-shrink-0">
                                <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                            </div>
                            <h3 class="ml-3 text-lg font-medium text-blue-800">Informasi Akun Admin Cadangan</h3>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Nama:</span>
                                <span class="text-gray-900 font-medium"><?php echo $reset_info['nama']; ?></span>
                            </div>
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Username:</span>
                                <span class="text-gray-900 font-mono bg-gray-100 px-3 py-1 rounded-md text-sm"><?php echo $reset_info['username']; ?></span>
                            </div>
                            <div class="flex items-center">
                                <span class="font-medium text-gray-700 w-32">Password Baru:</span>
                                <span class="text-gray-900 font-mono bg-gray-100 px-3 py-1 rounded-md text-sm"><?php echo $reset_info['password']; ?></span>
                            </div>
                        </div>
                        <div class="mt-4 p-3 bg-yellow-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-yellow-700">
                                        Simpan informasi ini dengan aman. Berikan username dan password baru ini kepada admin cadangan.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Form Tambah Admin -->
                <div id="addForm" class="hidden mb-6 bg-white rounded-xl shadow-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-800">Buat Admin Cadangan Baru</h3>
                    </div>
                    <form method="POST" class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div>
                                <label for="nama" class="block text-sm font-medium text-gray-700 mb-2">Nama Admin</label>
                                <input type="text" id="nama" name="nama" 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition duration-200" 
                                       placeholder="Masukkan nama admin" required>
                            </div>
                            
                            <div>
                                <label for="pangkat" class="block text-sm font-medium text-gray-700 mb-2">Pangkat di Kantor Desa</label>
                                <select id="pangkat" name="pangkat" 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition duration-200" required>
                                    <option value="">-- Pilih Pangkat --</option>
                                    <option value="Kepala Desa">Kepala Desa</option>
                                    <option value="Sekretaris Desa">Sekretaris Desa</option>
                                    <option value="Kepala Urusan Pemerintahan">Kepala Urusan Pemerintahan</option>
                                    <option value="Kepala Urusan Pembangunan">Kepala Urusan Pembangunan</option>
                                    <option value="Kepala Urusan Keuangan">Kepala Urusan Keuangan</option>
                                    <option value="Kepala Urusan Umum">Kepala Urusan Umum</option>
                                    <option value="Kepala Dusun">Kepala Dusun</option>
                                    <option value="Staff Administrasi">Staff Administrasi</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-info-circle text-blue-500"></i>
                                </div>
                                <div class="ml-3">
                                    <h4 class="text-sm font-medium text-blue-800 mb-1">Informasi:</h4>
                                    <p class="text-sm text-blue-700">
                                        Sistem akan otomatis membuat username dan password untuk admin cadangan setelah Anda mengirimkan formulir ini. 
                                        Username akan dibuat berdasarkan nama admin yang Anda masukkan.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="toggleAddForm()" class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition duration-300">
                                Batal
                            </button>
                            <button type="submit" name="create_admin" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-6 rounded-lg transition duration-300 shadow-md">
                                <i class="fas fa-user-plus mr-2"></i>Buat Admin Cadangan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Data Table -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    <?php if (count($admin_cadangan) > 0): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pangkat</th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Dibuat</th>
                                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($admin_cadangan as $admin): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-150">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-cyan-100 flex items-center justify-center">
                                                            <i class="fas fa-user text-cyan-600"></i>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo $admin['nama']; ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900 font-mono"><?php echo $admin['username']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900"><?php echo $admin['pangkat']; ?></div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('d M Y', strtotime($admin['created_at'] ?? date('Y-m-d'))); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <div class="flex justify-end space-x-2">
                                                    <button onclick="confirmResetPassword(<?php echo $admin['id']; ?>, '<?php echo $admin['nama']; ?>')" class="text-indigo-600 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-3 py-1 rounded-md transition-colors duration-200">
                                                        <i class="fas fa-key mr-1"></i> Reset Password
                                                    </button>
                                                    <button onclick="confirmDelete(<?php echo $admin['id']; ?>, '<?php echo $admin['nama']; ?>')" class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-3 py-1 rounded-md transition-colors duration-200">
                                                        <i class="fas fa-trash mr-1"></i> Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <div class="mx-auto h-16 w-16 flex items-center justify-center rounded-full bg-gray-100">
                                <i class="fas fa-users text-gray-400 text-2xl"></i>
                            </div>
                            <h3 class="mt-4 text-lg font-medium text-gray-900">Belum ada admin cadangan</h3>
                            <p class="mt-1 text-sm text-gray-500">Buat admin cadangan untuk mengelola sistem saat Anda tidak dapat masuk kerja.</p>
                            <div class="mt-6">
                                <button onclick="toggleAddForm()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg transition duration-300 inline-flex items-center shadow-md">
                                    <i class="fas fa-user-plus mr-2"></i>Buat Admin Cadangan
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Info Card -->
                <div class="mt-6 bg-white rounded-xl shadow-md p-6">
                    <div class="flex items-center mb-4">
                        <div class="flex-shrink-0">
                            <i class="fas fa-info-circle text-blue-500 text-xl"></i>
                        </div>
                        <h3 class="ml-3 text-lg font-medium text-gray-800">Informasi Penting</h3>
                    </div>
                    <div class="space-y-3 text-gray-600">
                        <div class="flex items-start">
                            <div class="flex-shrink-0 mt-1">
                                <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                            </div>
                            <p class="text-sm">
                                Admin cadangan dapat mengakses semua fitur yang sama dengan admin utama, kecuali membuat admin cadangan baru.
                            </p>
                        </div>
                        <div class="flex items-start">
                            <div class="flex-shrink-0 mt-1">
                                <i class="fas fa-shield-alt text-green-500 mr-2"></i>
                            </div>
                            <p class="text-sm">
                                Pastikan Anda memilih orang yang dapat dipercaya sebagai admin cadangan.
                            </p>
                        </div>
                        <div class="flex items-start">
                            <div class="flex-shrink-0 mt-1">
                                <i class="fas fa-key text-yellow-500 mr-2"></i>
                            </div>
                            <p class="text-sm">
                                Jika admin cadangan lupa password, Anda dapat mereset passwordnya melalui tombol "Reset Password".
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-lg bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Hapus Admin Cadangan</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">
                        Apakah Anda yakin ingin menghapus admin cadangan <span id="deleteName" class="font-semibold"></span>? Tindakan ini tidak dapat dibatalkan dan semua data terkait akan dihapus.
                    </p>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="cancelDelete" class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-24 mr-2 hover:bg-gray-600 transition duration-300">Batal</button>
                    <a id="confirmDelete" class="px-4 py-2 bg-red-600 text-white text-base font-medium rounded-md w-24 hover:bg-red-700 transition duration-300">Hapus</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Reset Password Modal -->
    <div id="resetModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-lg bg-white">
            <div class="mt-3 text-center">
                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100">
                    <i class="fas fa-key text-indigo-600 text-xl"></i>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Reset Password</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500">
                        Apakah Anda yakin ingin mereset password untuk admin cadangan <span id="resetName" class="font-semibold"></span>? Password baru akan dibuat secara otomatis.
                    </p>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="cancelReset" class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-24 mr-2 hover:bg-gray-600 transition duration-300">Batal</button>
                    <a id="confirmReset" class="px-4 py-2 bg-indigo-600 text-white text-base font-medium rounded-md w-24 hover:bg-indigo-700 transition duration-300">Reset</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Toggle add form
        function toggleAddForm() {
            const addForm = document.getElementById('addForm');
            if (addForm.classList.contains('hidden')) {
                addForm.classList.remove('hidden');
                // Scroll to form
                addForm.scrollIntoView({ behavior: 'smooth' });
            } else {
                addForm.classList.add('hidden');
            }
        }
        
        // Delete confirmation
        function confirmDelete(id, name) {
            document.getElementById('deleteName').textContent = name;
            document.getElementById('confirmDelete').href = `daftar_admin.php?action=hapus&id=${id}`;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        document.getElementById('cancelDelete').onclick = function() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // Reset password confirmation
        function confirmResetPassword(id, name) {
            document.getElementById('resetName').textContent = name;
            document.getElementById('confirmReset').href = `daftar_admin.php?action=reset_password&id=${id}`;
            document.getElementById('resetModal').classList.remove('hidden');
        }
        
        document.getElementById('cancelReset').onclick = function() {
            document.getElementById('resetModal').classList.add('hidden');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target == document.getElementById('deleteModal')) {
                document.getElementById('deleteModal').classList.add('hidden');
            }
            if (event.target == document.getElementById('resetModal')) {
                document.getElementById('resetModal').classList.add('hidden');
            }
        }
    </script>
</body>
</html>