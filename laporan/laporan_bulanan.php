<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Inisialisasi filter bulan dan tahun
 $bulan_filter = date('m'); // Bulan saat ini
 $tahun_filter = date('Y'); // Tahun saat ini

if (isset($_GET['bulan']) && !empty($_GET['bulan'])) {
    $bulan_filter = $_GET['bulan'];
}

if (isset($_GET['tahun']) && !empty($_GET['tahun'])) {
    $tahun_filter = $_GET['tahun'];
}

// Proses hapus data
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $id_surat = $_GET['id'];
    
    // Mulai transaksi
    $conn->begin_transaction();
    
    try {
        // Cek apakah surat ada di tabel arsip
        $stmt = $conn->prepare("SELECT file_path FROM arsip WHERE id_surat = ?");
        $stmt->bind_param("i", $id_surat);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Hapus file fisik jika ada
            $row = $result->fetch_assoc();
            $file_path = $row['file_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Hapus dari tabel arsip
            $stmt = $conn->prepare("DELETE FROM arsip WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat_tidak_mampu jika ada
            $stmt = $conn->prepare("DELETE FROM surat_tidak_mampu WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat_domisili jika ada
            $stmt = $conn->prepare("DELETE FROM surat_domisili WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat_ijin_keramaian jika ada
            $stmt = $conn->prepare("DELETE FROM surat_ijin_keramaian WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat_ijin_usaha jika ada
            $stmt = $conn->prepare("DELETE FROM surat_ijin_usaha WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat_pernyataan_tanggung_jawab jika ada
            $stmt = $conn->prepare("DELETE FROM surat_pernyataan_tanggung_jawab WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat_rekomendasi_keramaian jika ada
            $stmt = $conn->prepare("DELETE FROM surat_rekomendasi_keramaian WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Hapus dari tabel surat
            $stmt = $conn->prepare("DELETE FROM surat WHERE id_surat = ?");
            $stmt->bind_param("i", $id_surat);
            $stmt->execute();
            
            // Commit transaksi
            $conn->commit();
            
            $_SESSION['success'] = "Data surat berhasil dihapus";
        } else {
            throw new Exception("Data surat tidak ditemukan");
        }
    } catch (Exception $e) {
        // Rollback transaksi jika ada error
        $conn->rollback();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    
    header('Location: ' . $_SERVER['PHP_SELF'] . '?bulan=' . $bulan_filter . '&tahun=' . $tahun_filter);
    exit();
}

// Fungsi untuk mengubah format jenis surat menjadi lebih mudah dibaca
function formatJenisSurat($jenis_surat) {
    switch ($jenis_surat) {
        case 'pindah_penduduk':
            return 'Pengantar Pindah Penduduk';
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
        case 'ijin_keramaian':
            return 'Surat Ijin Keramaian';
        case 'ijin_usaha':
            return 'Surat Ijin Usaha';
        case 'ijin_mendirikan_bangunan':
            return 'Surat Ijin Mendirikan Bangunan';
        case 'keterangan_beda_nama':
            return 'Surat Keterangan Beda Nama';
        case 'keterangan_belum_menikah':
            return 'Surat Keterangan Belum Menikah';
        case 'keterangan_jamkesos':
            return 'Surat Keterangan Jamkesos';
        case 'keterangan_pindah_sekolah':
            return 'Surat Keterangan Pindah Sekolah';
        case 'keterangan_penghasilan':
            return 'Surat Keterangan Penghasilan';
        case 'keterangan_ktp_dalam_proses':
            return 'Surat Keterangan KTP Dalam Proses';
        case 'keterangan_ktp_belum ADA':
            return 'Surat Keterangan KTP Belum Ada';
        case 'keterangan_ahli_waris':
            return 'Surat Keterangan Ahli Waris';
        case 'keterangan_pergi':
            return 'Surat Keterangan Pergi';
        case 'keterangan_ktp':
            return 'Surat Keterangan KTP';
        case 'pernyataan_tanggung_jawab':
            return 'Surat Pernyataan Tanggung Jawab';
        case 'rekomendasi_keramaian':
            return 'Surat Rekomendasi Keramaian';
        default:
            // Jika jenis surat tidak dikenali, ubah underscore menjadi spasi dan kapitalisasi
            return ucwords(str_replace('_', ' ', $jenis_surat));
    }
}

// Fungsi untuk menentukan kelas warna badge berdasarkan jenis surat
function getBadgeClass($jenis_surat) {
    switch ($jenis_surat) {
        case 'pindah_penduduk':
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
        case 'ijin_keramaian':
            return 'bg-orange-100 text-orange-800';
        case 'ijin_usaha':
            return 'bg-teal-100 text-teal-800';
        case 'ijin_mendirikan_bangunan':
            return 'bg-cyan-100 text-cyan-800';
        case 'keterangan_beda_nama':
            return 'bg-amber-100 text-amber-800';
        case 'keterangan_belum_menikah':
            return 'bg-lime-100 text-lime-800';
        case 'keterangan_jamkesos':
            return 'bg-emerald-100 text-emerald-800';
        case 'keterangan_pindah_sekolah':
            return 'bg-violet-100 text-violet-800';
        case 'keterangan_penghasilan':
            return 'bg-fuchsia-100 text-fuchsia-800';
        case 'keterangan_ktp_dalam_proses':
            return 'bg-rose-100 text-rose-800';
        case 'keterangan_ktp_belum ADA':
            return 'bg-sky-100 text-sky-800';
        case 'keterangan_ahli_waris':
            return 'bg-stone-100 text-stone-800';
        case 'keterangan_pergi':
            return 'bg-neutral-100 text-neutral-800';
        case 'keterangan_ktp':
            return 'bg-zinc-100 text-zinc-800';
        case 'pernyataan_tanggung_jawab':
            return 'bg-amber-100 text-amber-800';
        case 'rekomendasi_keramaian':
            return 'bg-lime-100 text-lime-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}

// Fungsi untuk mendapatkan ikon berdasarkan jenis surat
function getSuratIcon($jenis_surat) {
    switch ($jenis_surat) {
        case 'pindah_penduduk':
            return 'fa-truck-moving';
        case 'tidak_mampu':
            return 'fa-hand-holding-heart';
        case 'kelakuan_baik':
            return 'fa-award';
        case 'pengantar':
            return 'fa-file-signature';
        case 'usaha':
            return 'fa-briefcase';
        case 'kematian':
            return 'fa-book-dead';
        case 'kelahiran':
            return 'fa-baby';
        case 'pindah':
            return 'fa-truck-moving';
        case 'ijin_keramaian':
            return 'fa-music';
        case 'ijin_usaha':
            return 'fa-store';
        case 'ijin_mendirikan_bangunan':
            return 'fa-building';
        case 'keterangan_beda_nama':
            return 'fa-id-card';
        case 'keterangan_belum_menikah':
            return 'fa-ring';
        case 'keterangan_jamkesos':
            return 'fa-heartbeat';
        case 'keterangan_pindah_sekolah':
            return 'fa-school';
        case 'keterangan_penghasilan':
            return 'fa-money-bill-wave';
        case 'keterangan_ktp_dalam_proses':
            return 'fa-id-card-alt';
        case 'keterangan_ktp_belum ADA':
            return 'fa-id-card';
        case 'keterangan_ahli_waris':
            return 'fa-users';
        case 'keterangan_pergi':
            return 'fa-plane-departure';
        case 'keterangan_ktp':
            return 'fa-address-card';
        case 'pernyataan_tanggung_jawab':
            return 'fa-file-contract';
        case 'rekomendasi_keramaian':
            return 'fa-file-signature';
        default:
            return 'fa-file';
    }
}

// Pagination settings
 $limit = 5; // Jumlah data per halaman
 $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
 $offset = ($page - 1) * $limit;

// Query untuk mendapatkan total data
 $count_query = "SELECT COUNT(*) as total FROM surat s 
              JOIN penduduk p ON s.id_penduduk = p.id_penduduk 
              JOIN kk k ON p.id_kk = k.id_kk
              WHERE MONTH(s.tanggal_pengajuan) = ? AND YEAR(s.tanggal_pengajuan) = ?";
 $count_stmt = $conn->prepare($count_query);
 $count_stmt->bind_param("ii", $bulan_filter, $tahun_filter);
 $count_stmt->execute();
 $count_result = $count_stmt->get_result();
 $total_data = $count_result->fetch_assoc()['total'];
 $total_pages = ceil($total_data / $limit);

// Query untuk mendapatkan data surat berdasarkan bulan dan tahun dengan pagination
 $query = "SELECT s.*, p.nama as nama_penduduk, p.nik, k.no_kk, k.kepala_keluarga 
         FROM surat s 
         JOIN penduduk p ON s.id_penduduk = p.id_penduduk 
         JOIN kk k ON p.id_kk = k.id_kk
         WHERE MONTH(s.tanggal_pengajuan) = ? AND YEAR(s.tanggal_pengajuan) = ?
         ORDER BY s.tanggal_pengajuan DESC
         LIMIT ? OFFSET ?";

 $stmt = $conn->prepare($query);
 $stmt->bind_param("iiii", $bulan_filter, $tahun_filter, $limit, $offset);
 $stmt->execute();
 $result = $stmt->get_result();

// Query untuk statistik bulanan
 $total_surat_bulanan = $total_data;

// Array untuk menyimpan semua jenis surat yang akan ditampilkan
 $jenis_surat_list = [
    'pindah_penduduk' => 'Pengantar Pindah Penduduk',
    'ijin_keramaian' => 'Ijin Keramaian',
    'ijin_usaha' => 'Ijin Usaha',
    'tidak_mampu' => 'Tidak Mampu',
    'pernyataan_tanggung_jawab' => 'Pernyataan Tanggung Jawab',
    'rekomendasi_keramaian' => 'Rekomendasi Keramaian'
];

// Array untuk menyimpan hasil query
 $statistik_surat = [];

// Query untuk statistik berdasarkan jenis surat
foreach ($jenis_surat_list as $jenis => $nama) {
    $query_jenis = "SELECT COUNT(*) as total FROM surat 
                 WHERE MONTH(tanggal_pengajuan) = ? AND YEAR(tanggal_pengajuan) = ? AND jenis_surat = ?";
    $stmt_jenis = $conn->prepare($query_jenis);
    $stmt_jenis->bind_param("iis", $bulan_filter, $tahun_filter, $jenis);
    $stmt_jenis->execute();
    $result_jenis = $stmt_jenis->get_result();
    $statistik_surat[$jenis] = $result_jenis->fetch_assoc()['total'];
}

// Nama bulan dalam bahasa Indonesia
 $nama_bulan = array(
    '01' => 'Januari',
    '02' => 'Februari',
    '03' => 'Maret',
    '04' => 'April',
    '05' => 'Mei',
    '06' => 'Juni',
    '07' => 'Juli',
    '08' => 'Agustus',
    '09' => 'September',
    '10' => 'Oktober',
    '11' => 'November',
    '12' => 'Desember'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8;
        }
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .stat-card {
            position: relative;
            overflow: hidden;
            z-index: 1;
            height: 100%;
            min-height: 160px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .stat-card::after {
            content: "";
            position: absolute;
            bottom: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            transform: translate(30px, 30px);
            z-index: -1;
        }
        .stat-card-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .table-row {
            transition: all 0.2s ease;
        }
        .table-row:hover {
            background-color: #f8fafc;
        }
        .fade-in {
            animation: fadeIn 0.6s ease-out forwards;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);
        }
        .gradient-1 {
            background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
        }
        .gradient-2 {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .gradient-3 {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }
        .gradient-4 {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }
        .gradient-5 {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        .gradient-6 {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .gradient-7 {
            background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
        }
        .gradient-8 {
            background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
        }
        .gradient-9 {
            background: linear-gradient(135deg, #14b8a6 0%, #0d9488 100%);
        }
        .gradient-10 {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }
        .gradient-11 {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }
        .gradient-12 {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .search-input:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
        }
        .print-only {
            display: none;
        }
        /* Mobile Responsiveness */
        @media (max-width: 640px) {
            .mobile-card {
                padding: 1rem;
            }
            .mobile-stat-card {
                padding: 1.25rem;
            }
            .mobile-text-sm {
                font-size: 0.75rem;
            }
            .mobile-text-base {
                font-size: 1rem;
            }
            .mobile-text-lg {
                font-size: 1.125rem;
            }
            .mobile-text-xl {
                font-size: 1.25rem;
            }
            .mobile-text-2xl {
                font-size: 1.5rem;
            }
            .mobile-text-3xl {
                font-size: 1.875rem;
            }
            .mobile-p-2 {
                padding: 0.5rem;
            }
            .mobile-p-3 {
                padding: 0.75rem;
            }
            .mobile-p-4 {
                padding: 1rem;
            }
            .mobile-mb-2 {
                margin-bottom: 0.5rem;
            }
            .mobile-mb-4 {
                margin-bottom: 1rem;
            }
            .mobile-mb-6 {
                margin-bottom: 1.5rem;
            }
            .mobile-grid-cols-1 {
                grid-template-columns: repeat(1, minmax(0, 1fr));
            }
            .mobile-grid-cols-2 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .mobile-gap-2 {
                gap: 0.5rem;
            }
            .mobile-gap-4 {
                gap: 1rem;
            }
            .mobile-flex-col {
                flex-direction: column;
            }
            .mobile-w-full {
                width: 100%;
            }
            .mobile-text-center {
                text-align: center;
            }
            .mobile-overflow-x-auto {
                overflow-x: auto;
            }
            .mobile-min-w-full {
                min-width: 100%;
            }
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
        
        /* Badge untuk jenis surat */
        .surat-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        /* Stat Card Improvements */
        .stat-card-value {
            font-size: 2.25rem;
            line-height: 1;
            font-weight: 700;
            margin: 0.5rem 0;
        }
        
        .stat-card-icon {
            width: 3rem;
            height: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.2);
        }
        
        .stat-card-icon i {
            font-size: 1.5rem;
        }
        
        /* Equal height cards */
        .equal-height {
            display: flex;
            flex-direction: column;
        }
        
        .equal-height-content {
            flex: 1;
        }
        
        /* Grid layout untuk card statistik */
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
        }
        
        @media (max-width: 1024px) {
            .stat-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 640px) {
            .stat-grid {
                grid-template-columns: repeat(1, 1fr);
            }
        }
        
        /* Perbaikan tata letak card */
        .stat-card-wrapper {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .stat-card-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        @media (max-width: 1024px) {
            .stat-card-row {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 640px) {
            .stat-card-row {
                grid-template-columns: repeat(1, 1fr);
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-3 sm:p-4 md:p-6 fade-in">
            <!-- Header -->
            <div class="mb-6 sm:mb-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between mb-4 sm:mb-6">
                    <div class="mb-4 md:mb-0">
                        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800 mb-1 sm:mb-2">Laporan Bulanan</h1>
                        <p class="text-gray-600 text-sm sm:text-base">Lihat laporan surat berdasarkan bulan dan tahun</p>
                    </div>
                </div>
                
                <!-- Notifikasi -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 p-3 sm:p-4 mb-4 sm:mb-6 rounded-lg shadow-sm fade-in">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-exclamation-circle text-red-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-red-700"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-50 border-l-4 border-green-500 p-3 sm:p-4 mb-4 sm:mb-6 rounded-lg shadow-sm fade-in">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <i class="fas fa-check-circle text-green-500"></i>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-green-700"><?php echo htmlspecialchars($_SESSION['success']); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <!-- Filter Bulan dan Tahun -->
                <div class="card p-4 sm:p-6 mb-6 sm:mb-8 mobile-card">
                    <form method="GET" action="" class="flex flex-col lg:flex-row gap-3 sm:gap-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 flex-1">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1 sm:mb-2">Bulan</label>
                                <select name="bulan" class="w-full px-4 sm:px-5 py-2 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none text-sm">
                                    <?php foreach ($nama_bulan as $key => $value): ?>
                                        <option value="<?php echo $key; ?>" <?php echo ($bulan_filter == $key) ? 'selected' : ''; ?>><?php echo $value; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1 sm:mb-2">Tahun</label>
                                <select name="tahun" class="w-full px-4 sm:px-5 py-2 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent appearance-none text-sm">
                                    <?php 
                                    $tahun_saat_ini = date('Y');
                                    for ($i = $tahun_saat_ini; $i >= $tahun_saat_ini - 5; $i--): ?>
                                        <option value="<?php echo $i; ?>" <?php echo ($tahun_filter == $i) ? 'selected' : ''; ?>><?php echo $i; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-3">
                            <button type="submit" class="btn-primary text-white px-4 sm:px-6 py-2 sm:py-3 rounded-lg flex items-center justify-center shadow-lg text-sm">
                                <i class="fas fa-filter mr-2"></i>Filter
                            </button>
                            <a href="cetak_laporan_bulanan.php?bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&session_id=<?php echo session_id(); ?>" target="_blank" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 px-4 sm:px-6 py-2 sm:py-3 rounded-lg flex items-center justify-center shadow-sm transition duration-300 text-sm">
                                <i class="fas fa-print mr-2"></i>Cetak
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Kartu Statistik Utama -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
                    <div class="gradient-1 rounded-2xl shadow-lg p-4 sm:p-5 text-white stat-card card mobile-stat-card equal-height">
                        <div class="stat-card-content equal-height-content">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="text-sm sm:text-base font-medium opacity-80">Periode</h3>
                                    <p class="stat-card-value"><?php echo $nama_bulan[$bulan_filter] . ' ' . $tahun_filter; ?></p>
                                </div>
                                <div class="stat-card-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                            </div>
                            <div class="flex items-center text-xs opacity-80 mt-2">
                                <i class="fas fa-chart-line mr-1"></i>
                                <span>Laporan bulanan</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="gradient-2 rounded-2xl shadow-lg p-4 sm:p-5 text-white stat-card card mobile-stat-card equal-height">
                        <div class="stat-card-content equal-height-content">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="text-sm sm:text-base font-medium opacity-80">Total Surat</h3>
                                    <p class="stat-card-value"><?php echo $total_surat_bulanan; ?></p>
                                </div>
                                <div class="stat-card-icon">
                                    <i class="fas fa-file-alt"></i>
                                </div>
                            </div>
                            <div class="flex items-center text-xs opacity-80 mt-2">
                                <i class="fas fa-chart-line mr-1"></i>
                                <span>Semua jenis surat</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Kartu Statistik Jenis Surat -->
                <div class="mb-6 sm:mb-8">
                    <h2 class="text-lg sm:text-xl font-semibold text-gray-800 mb-4 sm:mb-6">Statistik Jenis Surat</h2>
                    
                    <!-- Baris Pertama - 4 Kartu -->
                    <div class="stat-card-row">
                        <?php 
                        $counter = 3;
                        $row_items = 0;
                        foreach ($jenis_surat_list as $jenis => $nama): 
                            $gradient_class = 'gradient-' . $counter;
                            $icon_class = getSuratIcon($jenis);
                        ?>
                            <div class="<?php echo $gradient_class; ?> rounded-2xl shadow-lg p-4 sm:p-5 text-white stat-card card mobile-stat-card equal-height">
                                <div class="stat-card-content equal-height-content">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="text-sm sm:text-base font-medium opacity-80"><?php echo $nama; ?></h3>
                                            <p class="stat-card-value"><?php echo $statistik_surat[$jenis]; ?></p>
                                        </div>
                                        <div class="stat-card-icon">
                                            <i class="fas <?php echo $icon_class; ?>"></i>
                                        </div>
                                    </div>
                                    <div class="flex items-center text-xs opacity-80 mt-2">
                                        <i class="fas fa-chart-line mr-1"></i>
                                        <span>Surat <?php echo strtolower($nama); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php 
                            $counter++;
                            $row_items++;
                            if ($counter > 12) $counter = 3;
                            
                            // Jika sudah 4 item, reset counter untuk baris berikutnya
                            if ($row_items == 4) {
                                $row_items = 0;
                            }
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Tabel Data -->
            <div class="card overflow-hidden">
                <div class="px-4 sm:px-6 py-3 sm:py-5 border-b border-gray-200">
                    <div class="flex flex-col md:flex-row md:items-center justify-between">
                        <div class="mb-2 md:mb-0">
                            <h2 class="text-lg sm:text-xl font-semibold text-gray-800">Data Surat</h2>
                            <p class="text-xs sm:text-sm text-gray-600 mt-1">
                                <?php 
                                if ($result->num_rows > 0) {
                                    echo "Menampilkan " . $result->num_rows . " dari total " . $total_data . " data surat";
                                } else {
                                    echo "Tidak ada data surat yang ditemukan";
                                }
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto mobile-overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 mobile-min-w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                <th class="px-4 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Surat</th>
                                <th class="px-4 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pemohon</th>
                                <th class="px-4 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden sm:table-cell">NIK</th>
                                <th class="px-4 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Tanggal</th>
                                <th class="px-4 sm:px-6 py-2 sm:py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php 
                            $no = ($page - 1) * $limit + 1;
                            while ($row = $result->fetch_assoc()): ?>
                                <tr class="table-row">
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 whitespace-nowrap">
                                        <span class="text-sm font-medium text-gray-900"><?php echo $no++; ?></span>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 sm:h-10 sm:w-10 flex items-center justify-center rounded-lg mr-2 sm:mr-3 <?php echo getBadgeClass($row['jenis_surat']); ?>">
                                                <i class="fas <?php echo getSuratIcon($row['jenis_surat']); ?> text-sm"></i>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?php echo formatJenisSurat($row['jenis_surat']); ?></div>
                                                <span class="surat-badge <?php echo getBadgeClass($row['jenis_surat']); ?>">
                                                    <?php echo $row['jenis_surat']; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 whitespace-nowrap">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900"><?php echo $row['nama_penduduk']; ?></div>
                                            <div class="text-xs sm:text-sm text-gray-500 hidden sm:block">KK: <?php echo $row['no_kk']; ?></div>
                                            <div class="text-xs sm:text-sm text-gray-500 hidden sm:block">Kepala Keluarga: <?php echo $row['kepala_keluarga']; ?></div>
                                        </div>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 whitespace-nowrap hidden sm:table-cell">
                                        <div class="text-sm text-gray-900 font-mono"><?php echo $row['nik']; ?></div>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 whitespace-nowrap hidden md:table-cell">
                                        <div class="flex items-center">
                                            <i class="far fa-calendar-alt text-gray-400 mr-2"></i>
                                            <span class="text-sm text-gray-900"><?php echo date('d-m-Y', strtotime($row['tanggal_pengajuan'])); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 sm:px-6 py-3 sm:py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="?bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&action=hapus&id=<?php echo $row['id_surat']; ?>" class="action-btn action-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                            <i class="fas fa-trash-alt action-icon"></i>
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Empty State -->
                <?php if ($result->num_rows == 0): ?>
                    <div class="text-center py-12 sm:py-16">
                        <div class="bg-gray-100 w-12 h-12 sm:w-16 sm:h-16 rounded-full flex items-center justify-center mx-auto mb-3 sm:mb-4">
                            <i class="fas fa-inbox text-xl sm:text-2xl text-gray-400"></i>
                        </div>
                        <h3 class="text-base sm:text-lg font-medium text-gray-900 mb-1">Tidak ada data surat</h3>
                        <p class="text-sm text-gray-500">Tidak ada surat yang dibuat pada bulan <?php echo $nama_bulan[$bulan_filter] . ' ' . $tahun_filter; ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="bg-white px-3 sm:px-4 py-2 sm:py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs sm:text-sm text-gray-700">
                                    Menampilkan <span class="font-medium"><?php echo ($page - 1) * $limit + 1; ?></span> sampai <span class="font-medium"><?php echo min($page * $limit, $total_data); ?></span> dari <span class="font-medium"><?php echo $total_data; ?></span> hasil
                                </p>
                            </div>
                            <div>
                                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                    <?php if ($page > 1): ?>
                                        <a href="?bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&page=<?php echo $page - 1; ?>" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                            <span class="sr-only">Previous</span>
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    // Tampilkan maksimal 5 halaman pada mobile
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $start_page + 4);
                                    
                                    if ($end_page - $start_page < 4) {
                                        $start_page = max(1, $end_page - 4);
                                    }
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <?php if ($i == $page): ?>
                                            <span class="relative inline-flex items-center px-3 sm:px-4 py-2 border border-gray-300 bg-indigo-50 text-sm font-medium text-indigo-600">
                                                <?php echo $i; ?>
                                            </span>
                                        <?php else: ?>
                                            <a href="?bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&page=<?php echo $i; ?>" class="relative inline-flex items-center px-3 sm:px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                                <?php echo $i; ?>
                                            </a>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <a href="?bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&page=<?php echo $page + 1; ?>" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                            <span class="sr-only">Next</span>
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    <?php endif; ?>
                                </nav>
                            </div>
                        </div>
                        
                        <!-- Mobile Pagination Info -->
                        <div class="sm:hidden text-xs text-gray-700 text-center">
                            Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Footer Laporan -->
            <div class="mt-4 sm:mt-6 text-right text-xs sm:text-sm text-gray-500 no-print">
                <p>Laporan dicetak pada: <?php echo date('d-m-Y H:i:s'); ?></p>
            </div>
        </div>
    </div>
    
    <script>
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