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

 $stmt = $conn->prepare("SELECT * FROM penduduk WHERE id_kk = ?");
 $stmt->bind_param("i", $id_kk);
 $stmt->execute();
 $penduduk_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Kartu Keluarga - Sistem Administrasi Desa</title>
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
        .official-badge {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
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
                    <li class="text-gray-500 font-medium">Detail Kartu Keluarga</li>
                </ol>
            </nav>

            <!-- Document Header -->
            <div class="official-card rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">DATA KARTU KELUARGA DESA MAJUNDRE</h2>
                        <div class="flex items-center">
                            <span class="text-sm text-gray-500">Tanggal: <?php echo date('d F Y'); ?></span>
                        </div>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <div class="flex space-x-2">
                            <a href="edit.php?id=<?php echo $id_kk; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center">
                                <i class="fas fa-edit mr-2"></i> Edit
                            </a>
                            <a href="hapus.php?id=<?php echo $id_kk; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                <i class="fas fa-trash-alt mr-2"></i> Hapus
                            </a>
                        </div>
                    </div>
                </div>
                    
                    <!-- Data Kartu Keluarga -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div class="space-y-4">
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">No. KK</span>
                                <span class="text-gray-800">: <?php echo $kk['no_kk']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Kepala Keluarga</span>
                                <span class="text-gray-800">: <?php echo $kk['kepala_keluarga']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">RT/RW</span>
                                <span class="text-gray-800">: <?php echo $kk['rt'] . '/' . $kk['rw']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Desa</span>
                                <span class="text-gray-800">: <?php echo $kk['desa']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Kecamatan</span>
                                <span class="text-gray-800">: <?php echo $kk['kecamatan']; ?></span>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Kabupaten</span>
                                <span class="text-gray-800">: <?php echo $kk['kabupaten']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Provinsi</span>
                                <span class="text-gray-800">: <?php echo $kk['provinsi']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Kode Pos</span>
                                <span class="text-gray-800">: <?php echo $kk['kode_pos']; ?></span>
                            </div>
                            <div class="flex">
                                <span class="font-medium text-gray-700 w-32">Jumlah Anggota</span>
                                <span class="text-gray-800">: <?php echo $penduduk_result->num_rows; ?> orang</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Alamat -->
                    <div class="mb-8">
                        <p class="font-medium text-gray-700 mb-2">Alamat Lengkap:</p>
                        <p class="text-gray-800 bg-gray-50 p-4 rounded-lg">
                            <?php echo $kk['alamat']; ?>, RT <?php echo $kk['rt']; ?>/RW <?php echo $kk['rw']; ?>, 
                            Desa <?php echo $kk['desa']; ?>, Kecamatan <?php echo $kk['kecamatan']; ?>, 
                            Kabupaten <?php echo $kk['kabupaten']; ?>, Provinsi <?php echo $kk['provinsi']; ?>, 
                            Kode Pos <?php echo $kk['kode_pos']; ?>
                        </p>
                    </div>
            </div>
            
            <!-- Card Anggota Keluarga -->
            <div class="official-card rounded-lg p-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-lg font-semibold text-gray-800">Daftar Anggota Keluarga</h3>
                    <a href="../penduduk/tambah.php?id_kk=<?php echo $id_kk; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center">
                        <i class="fas fa-plus mr-2"></i> Tambah Anggota
                    </a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIK</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Kelamin</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hubungan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php while ($penduduk = $penduduk_result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo $penduduk['nik']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900"><?php echo $penduduk['nama']; ?></div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo $penduduk['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $penduduk['jenis_kelamin'] == 'L' ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800'; ?>">
                                            <?php echo $penduduk['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo $penduduk['hubungan_keluarga']; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <a href="../penduduk/detail.php?id=<?php echo $penduduk['id_penduduk']; ?>" class="text-blue-600 hover:text-blue-900 bg-blue-50 hover:bg-blue-100 px-3 py-1 rounded-lg transition-colors duration-200 flex items-center">
                                                <i class="fas fa-eye mr-1"></i> Detail
                                            </a>
                                            <a href="../penduduk/edit.php?id=<?php echo $penduduk['id_penduduk']; ?>" class="text-yellow-600 hover:text-yellow-900 bg-yellow-50 hover:bg-yellow-100 px-3 py-1 rounded-lg transition-colors duration-200 flex items-center">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </a>
                                            <a href="../penduduk/hapus.php?id=<?php echo $penduduk['id_penduduk']; ?>" class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-3 py-1 rounded-lg transition-colors duration-200 flex items-center" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                                <i class="fas fa-trash-alt mr-1"></i> Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($penduduk_result->num_rows == 0): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-1">Belum ada anggota keluarga</h3>
                        <p class="text-gray-500 mb-4">Tambahkan anggota keluarga untuk melengkapi data KK</p>
                        <a href="../penduduk/tambah.php?id_kk=<?php echo $id_kk; ?>" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                            <i class="fas fa-plus mr-2"></i> Tambah Anggota
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>