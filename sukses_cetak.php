<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}

$file_path = isset($_GET['file']) ? $_GET['file'] : '';
$jenis_surat = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$nama = isset($_GET['nama']) ? $_GET['nama'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Berhasil Dibuat</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <?php include '../includes/navbar.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        <div class="flex-1 p-6">
            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-lg shadow-lg p-8 text-center">
                    <div class="mb-6">
                        <i class="fas fa-check-circle text-green-500 text-6xl mb-4"></i>
                        <h2 class="text-2xl font-bold text-gray-800 mb-2">Surat Berhasil Dibuat dan Diarsipkan!</h2>
                        <p class="text-gray-600">Surat telah disimpan di arsip dan siap dicetak</p>
                    </div>
                    
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6 text-left">
                        <h3 class="font-semibold text-green-800 mb-2">Detail Surat:</h3>
                        <p><strong>Jenis Surat:</strong> <?php echo $jenis_surat; ?></p>
                        <p><strong>Pemohon:</strong> <?php echo $nama; ?></p>
                        <p><strong>Status:</strong> <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-sm">Selesai & Diarsipkan</span></p>
                    </div>
                    
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6 text-left">
                        <h3 class="font-semibold text-blue-800 mb-2">Informasi Arsip:</h3>
                        <p><strong>File PDF:</strong> Tersimpan di folder data_arsip</p>
                        <p><strong>Lokasi:</strong> assets/arsip_files/data_arsip/</p>
                    </div>
                    
                    <div class="flex justify-center space-x-4">
                        <a href="<?php echo $file_path; ?>" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded-lg">
                            <i class="fas fa-file-pdf mr-2"></i> Lihat PDF
                        </a>
                        <a href="<?php echo $file_path; ?>" download class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded-lg">
                            <i class="fas fa-download mr-2"></i> Download PDF
                        </a>
                        <button onclick="window.print()" class="bg-purple-600 hover:bg-purple-700 text-white py-2 px-4 rounded-lg">
                            <i class="fas fa-print mr-2"></i> Cetak
                        </button>
                        <a href="/administrasi_desa/arsip/index.php" class="bg-gray-600 hover:bg-gray-700 text-white py-2 px-4 rounded-lg">
                            <i class="fas fa-archive mr-2"></i> Lihat Arsip
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Auto print confirmation
        window.onload = function() {
            if (confirm('Apakah Anda ingin mencetak surat ini sekarang?')) {
                window.print();
            }
        };
    </script>
</body>
</html>