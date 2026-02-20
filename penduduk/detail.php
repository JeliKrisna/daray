<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

 $id_penduduk = $_GET['id'];
 $stmt = $conn->prepare("SELECT p.*, k.no_kk, k.kepala_keluarga, k.alamat, k.rt, k.rw, k.desa, k.kecamatan, k.kabupaten, k.provinsi, k.kode_pos FROM penduduk p JOIN kk k ON p.id_kk = k.id_kk WHERE p.id_penduduk = ?");
 $stmt->bind_param("i", $id_penduduk);
 $stmt->execute();
 $result = $stmt->get_result();
 $penduduk = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penduduk - Sistem Administrasi Desa</title>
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
        .info-item {
            transition: all 0.2s ease;
        }
        .info-item:hover {
            background-color: #f9fafb;
            border-radius: 0.375rem;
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
                    <li class="text-gray-500 font-medium">Detail Penduduk</li>
                </ol>
            </nav>

            <!-- Document Header -->
            <div class="official-card rounded-lg p-6 mb-6">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">DATA PENDUDUK DESA MAJUNDRE</h2>
                        <div class="flex items-center">
                            <span class="text-sm text-gray-500">Tanggal: <?php echo date('d F Y'); ?></span>
                        </div>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <div class="flex space-x-2">
                            <a href="edit.php?id=<?php echo $id_penduduk; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center">
                                <i class="fas fa-edit mr-2"></i> Edit
                            </a>
                            <a href="hapus.php?id=<?php echo $id_penduduk; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 flex items-center" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                <i class="fas fa-trash-alt mr-2"></i> Hapus
                            </a>
                        </div>
                    </div>
                </div>
                    
                    <!-- Data Penduduk -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div class="space-y-4">
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">NIK</span>
                                <span class="text-gray-800">: <?php echo $penduduk['nik']; ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Nama Lengkap</span>
                                <span class="text-gray-800">: <?php echo $penduduk['nama']; ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Tempat, Tgl Lahir</span>
                                <span class="text-gray-800">: <?php echo $penduduk['tempat_lahir'] . ', ' . date('d-m-Y', strtotime($penduduk['tanggal_lahir'])); ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Umur</span>
                                <span class="text-gray-800">: <?php echo $penduduk['umur']; ?> Tahun</span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Jenis Kelamin</span>
                                <span class="text-gray-800">: <?php echo $penduduk['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Agama</span>
                                <span class="text-gray-800">: <?php echo $penduduk['agama']; ?></span>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Status Perkawinan</span>
                                <span class="text-gray-800">: <?php echo $penduduk['status_perkawinan']; ?></span>
                            </div>
                            <!-- Field baru: Warga Negara -->
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Warga Negara</span>
                                <span class="text-gray-800">: <?php echo $penduduk['warga_negara'] == 'WNI' ? 'Warga Negara Indonesia (WNI)' : 'Warga Negara Asing (WNA)'; ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Pekerjaan</span>
                                <span class="text-gray-800">: <?php echo $penduduk['pekerjaan']; ?></span>
                            </div>
                            <!-- Field baru: Pendidikan -->
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Pendidikan</span>
                                <span class="text-gray-800">: <?php echo $penduduk['pendidikan']; ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">Hubungan Keluarga</span>
                                <span class="text-gray-800">: <?php echo $penduduk['hubungan_keluarga']; ?></span>
                            </div>
                            <div class="info-item flex p-2">
                                <span class="font-medium text-gray-700 w-32">No. KK</span>
                                <span class="text-gray-800">: <?php echo $penduduk['no_kk']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Alamat -->
                    <div class="mb-8">
                        <p class="font-medium text-gray-700 mb-2">Alamat Lengkap:</p>
                        <p class="text-gray-800 bg-gray-50 p-4 rounded-lg">
                            <?php echo $penduduk['alamat']; ?>, RT <?php echo $penduduk['rt']; ?>/RW <?php echo $penduduk['rw']; ?>, 
                            Desa <?php echo $penduduk['desa']; ?>, Kecamatan <?php echo $penduduk['kecamatan']; ?>, 
                            Kabupaten <?php echo $penduduk['kabupaten']; ?>, Provinsi <?php echo $penduduk['provinsi']; ?>, 
                            Kode Pos <?php echo $penduduk['kode_pos']; ?>
                        </p>
                    </div>

                    <!-- Info Tambahan -->
                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-lg">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-blue-700">
                                    Data penduduk ini terdaftar dalam sistem administrasi desa dengan NIK <span class="font-semibold"><?php echo $penduduk['nik']; ?></span> 
                                    dan tercatat sebagai <?php echo $penduduk['hubungan_keluarga']; ?> dari kepala keluarga <?php echo $penduduk['kepala_keluarga']; ?>.
                                </p>
                            </div>
                        </div>
                    </div>
            </div>
        </div>
    </div>
</body>
</html>