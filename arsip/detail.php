<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Validasi ID arsip
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: index.php');
    exit();
}

 $id_arsip = $_GET['id'];

// Ambil data arsip dengan join ke tabel surat, penduduk, dan kk
 $stmt = $conn->prepare("SELECT a.*, s.jenis_surat, s.tanggal_pengajuan, s.status, p.nama as nama_penduduk, p.nik, p.tempat_lahir, p.tanggal_lahir, p.jenis_kelamin, p.agama, p.status_perkawinan, p.pekerjaan, p.hubungan_keluarga, k.no_kk, k.kepala_keluarga, k.alamat, k.rt, k.rw, k.desa, k.kecamatan, k.kabupaten, k.provinsi, k.kode_pos FROM arsip a JOIN surat s ON a.id_surat = s.id_surat JOIN penduduk p ON s.id_penduduk = p.id_penduduk JOIN kk k ON p.id_kk = k.id_kk WHERE a.id_arsip = ?");
 $stmt->bind_param("i", $id_arsip);
 $stmt->execute();
 $result = $stmt->get_result();

// Cek jika arsip tidak ditemukan
if ($result->num_rows == 0) {
    header('Location: index.php?error=notfound');
    exit();
}

 $arsip = $result->fetch_assoc();

// Ambil semua arsip untuk warga yang sama (untuk menampilkan riwayat)
 $stmt_riwayat = $conn->prepare("SELECT a.*, s.jenis_surat, s.tanggal_pengajuan FROM arsip a JOIN surat s ON a.id_surat = s.id_surat JOIN penduduk p ON s.id_penduduk = p.id_penduduk WHERE p.id_penduduk = ? ORDER BY a.created_at DESC");
 $stmt_riwayat->bind_param("i", $arsip['id_penduduk']);
 $stmt_riwayat->execute();
 $riwayat_result = $stmt_riwayat->get_result();

// Fungsi untuk mengubah format jenis surat menjadi lebih mudah dibaca
function formatJenisSurat($jenis_surat) {
    switch ($jenis_surat) {
        case 'domisili':
            return 'Surat Keterangan Domisili';
        case 'tidak_mampu':
            return 'Surat Keterangan Tidak Mampu';
        case 'kelakuan_baik':
            return 'Surat Keterangan Kelakuan Baik';
        case 'pengantar':
            return 'Surat Pengantar';
        case 'usaha':
            return 'Surat Keterangan Usaha';
        case 'kematian':
            return 'Surat Keterangan Kematian';
        case 'kelahiran':
            return 'Surat Keterangan Kelahiran';
        case 'pindah':
            return 'Surat Keterangan Pindah';
        default:
            // Jika jenis surat tidak dikenali, ubah underscore menjadi spasi dan kapitalisasi
            return ucwords(str_replace('_', ' ', $jenis_surat));
    }
}

// Fungsi untuk menentukan kelas warna badge berdasarkan jenis surat
function getBadgeClass($jenis_surat) {
    switch ($jenis_surat) {
        case 'domisili':
            return 'bg-green-100 text-green-800';
        case 'tidak_mampu':
            return 'bg-blue-100 text-blue-800';
        case 'kelakuan_baik':
            return 'bg-purple-100 text-purple-800';
        case 'pengantar':
            return 'bg-yellow-100 text-yellow-800';
        case 'usaha':
            return 'bg-indigo-100 text-indigo-800';
        case 'kematian':
            return 'bg-red-100 text-red-800';
        case 'kelahiran':
            return 'bg-pink-100 text-pink-800';
        case 'pindah':
            return 'bg-gray-100 text-gray-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Arsip - <?php echo $arsip['nama_penduduk']; ?></title>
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
                        <a href="/administrasi_desa/arsip/arsip.php" class="text-gray-600 hover:text-blue-600 transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i> Daftar Arsip
                        </a>
                    </li>
                    <li class="text-gray-400">/</li>
                    <li class="text-gray-500 font-medium">Detail Arsip</li>
                </ol>
            </nav>

            <!-- Header -->
            <div class="official-card rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div class="flex items-center mb-4 md:mb-0">
                        <div class="bg-gradient-to-r from-blue-500 to-indigo-600 p-3 rounded-xl mr-4">
                            <i class="fas fa-file-alt text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold text-gray-800">Detail Arsip</h1>
                            <p class="text-gray-600">Informasi lengkap arsip surat untuk <?php echo $arsip['nama_penduduk']; ?></p>
                        </div>
                    </div>
                    <div class="bg-blue-50 rounded-lg p-4">
                        <div class="flex items-center">
                            <div class="bg-blue-100 p-2 rounded-lg mr-3">
                                <i class="fas fa-hashtag text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-blue-600">ID Arsip</p>
                                <p class="font-semibold text-gray-800">#<?php echo $arsip['id_arsip']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Informasi Arsip -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-lg font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-info-circle text-blue-500 mr-2"></i> Informasi Arsip
                            </h2>
                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-xs font-semibold">
                                ID: <?php echo $arsip['id_arsip']; ?>
                            </span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-file-alt text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Jenis Surat</span>
                                </div>
                                <p>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo getBadgeClass($arsip['jenis_surat']); ?>">
                                        <?php echo formatJenisSurat($arsip['jenis_surat']); ?>
                                    </span>
                                </p>
                            </div>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-calendar-alt text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Tanggal Pengajuan</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo date('d-m-Y', strtotime($arsip['tanggal_pengajuan'])); ?></p>
                            </div>

                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-file-pdf text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">File PDF</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800 truncate"><?php echo basename($arsip['file_path']); ?></p>
                            </div>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-clock text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Tanggal Dibuat</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo date('d-m-Y H:i', strtotime($arsip['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <div class="mt-6 flex flex-wrap gap-3">
                            <a href="<?php echo $arsip['file_path']; ?>" target="_blank" class="btn-primary bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center">
                                <i class="fas fa-file-pdf mr-2"></i> Lihat PDF
                            </a>
                            <a href="<?php echo $arsip['file_path']; ?>" download class="btn-primary bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center" onclick="return confirm('Apakah Anda yakin ingin mengunduh file ini?')">
                                <i class="fas fa-download mr-2"></i> Download PDF
                            </a>
                        </div>
                    </div>
                    
                    <!-- Data Pemohon -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user text-blue-500 mr-2"></i> Data Pemohon
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-user text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Nama Lengkap</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['nama_penduduk']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-id-card text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">NIK</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800 font-mono"><?php echo $arsip['nik']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-birthday-cake text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Tempat/Tanggal Lahir</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['tempat_lahir'] . ', ' . date('d-m-Y', strtotime($arsip['tanggal_lahir'])); ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-venus-mars text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Jenis Kelamin</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-pray text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Agama</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['agama']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-briefcase text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Pekerjaan</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['pekerjaan']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-heart text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Status Perkawinan</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['status_perkawinan']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-users text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Hubungan Keluarga</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['hubungan_keluarga']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Alamat -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-map-marker-alt text-blue-500 mr-2"></i> Alamat
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100 md:col-span-2">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-map-marker-alt text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Alamat Lengkap</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['alamat']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-home text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">RT/RW</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['rt'] . '/' . $arsip['rw']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-city text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Desa</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['desa']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-city text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Kecamatan</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['kecamatan']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-landmark text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Kabupaten</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['kabupaten']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-flag text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Provinsi</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['provinsi']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-4 border border-gray-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-mail-bulk text-gray-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Kode Pos</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['kode_pos']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Riwayat Surat -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-history text-blue-500 mr-2"></i> Riwayat Surat
                        </h2>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Surat</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Pengajuan</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php while ($riwayat = $riwayat_result->fetch_assoc()): ?>
                                        <tr class="table-row-hover">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo getBadgeClass($riwayat['jenis_surat']); ?>">
                                                    <?php echo formatJenisSurat($riwayat['jenis_surat']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('d-m-Y', strtotime($riwayat['tanggal_pengajuan'])); ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <a href="detail.php?id=<?php echo $riwayat['id_arsip']; ?>" class="text-blue-600 hover:text-blue-900">Lihat Detail</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Sidebar -->
                <div class="space-y-6">
                    
                    <!-- Informasi KK -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-id-card text-blue-500 mr-2"></i> Informasi Kartu Keluarga
                        </h2>
                        <div class="space-y-4">
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-hashtag text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">No. KK</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800 font-mono"><?php echo $arsip['no_kk']; ?></p>
                            </div>
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-user-tie text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Kepala Keluarga</span>
                                </div>
                                <p class="text-base font-semibold text-gray-800"><?php echo $arsip['kepala_keluarga']; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Status Surat -->
                    <div class="official-card rounded-lg p-6 info-card">
                        <h2 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-blue-500 mr-2"></i> Status Surat
                        </h2>
                        <div class="space-y-4">
                            <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-check-circle text-blue-600 mr-2"></i>
                                    <span class="text-sm font-medium text-gray-600">Status</span>
                                </div>
                                <p>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo $arsip['status'] == 'selesai' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                        <?php echo $arsip['status'] == 'selesai' ? 'Selesai' : 'Dalam Proses'; ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>