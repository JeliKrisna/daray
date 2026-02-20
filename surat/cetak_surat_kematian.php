<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Cek apakah data surat tersedia di session
if (!isset($_SESSION['surat_data'])) {
    $_SESSION['error'] = "Data surat tidak ditemukan";
    header('Location: surat_kematian.php');
    exit();
}

$data = $_SESSION['surat_data'];
$penduduk = $data['penduduk'];

// Buat folder arsip jika belum ada
$arsip_dir = $_SERVER['DOCUMENT_ROOT'] . '/administrasi_desa/assets/arsip_files/data_arsip';
if (!file_exists($arsip_dir)) {
    mkdir($arsip_dir, 0777, true);
}

// Periksa apakah file_path ada di session, jika tidak buat dari nama_file
if (isset($data['file_path'])) {
    $file_path = $data['file_path'];
} else {
    $file_path = '/administrasi_desa/assets/arsip_files/data_arsip/' . $data['nama_file'];
}

// Path lengkap file di server
$server_file_path = $_SERVER['DOCUMENT_ROOT'] . $file_path;

// Simpan ke tabel arsip
try {
    $stmt = $conn->prepare("INSERT INTO arsip (id_surat, file_path) VALUES (?, ?)");
    $stmt->bind_param("is", $data['id_surat'], $file_path);
    $stmt->execute();
} catch (Exception $e) {
    // Jika gagal menyimpan ke arsip, kita lanjutkan saja tanpa menampilkan error
    // karena ini bukan fungsi kritis
    error_log("Gagal menyimpan ke arsip: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Keterangan Kematian</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Link ke file CSS terpisah -->
    <link rel="stylesheet" href="/administrasi_desa/assets/css/cetak_surat.css">
    <!-- Include Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
                font-size: 12px;
                line-height: 1.4;
            }
            .container {
                width: 100%;
                max-width: 100%;
                padding: 15px;
            }
            @page {
                margin: 1cm;
                size: A4;
            }
            /* CSS khusus untuk media print */
            .kop-surat {
                height: 0.8px !important;
                background: #000 !important;
                opacity: 0.8 !important;
                margin: 15px 0 !important;
            }
            hr {
                border: none !important;
                height: 0.8px !important;
                background: #000 !important;
                opacity: 0.8 !important;
                margin: 15px 0 !important;
            }
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .header h2, .header h3, .header h4 {
            margin: 3px 0;
            font-weight: bold;
        }
        .content {
            line-height: 1.5;
        }
        .ttd {
            margin-top: 40px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table td {
            padding: 3px 5px;
            vertical-align: top;
        }
        .kop-surat {
            height: 0.8px;
            background: #000;
            margin: 15px 0;
            opacity: 0.8;
        }
        .judul-surat {
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
            text-decoration: underline;
        }
        .nomor-surat {
            text-align: center;
            margin-bottom: 15px;
            font-size: 11px;
        }
        .section-title {
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
        }
        .indent {
            margin-left: 20px;
        }
        .logo-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .logo {
            height: 80px;
            width: auto;
        }
        .header-text {
            flex-grow: 1;
            text-align: center;
        }
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #4CAF50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: none;
            z-index: 1000;
        }
        hr {
            border: none;
            height: 0.8px;
            background: #000;
            opacity: 0.8;
            margin: 15px 0;
        }
        .pihak-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .pihak-table td {
            padding: 5px;
            vertical-align: top;
            border: 1px solid #000;
        }
        .pihak-table .label {
            font-weight: bold;
            width: 150px;
        }
        .signature-container {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        .signature-box {
            width: 45%;
            text-align: center;
        }
    </style>
</head>

<body class="bg-gray-100">
    <div class="no-print bg-gray-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Cetak Surat Keterangan Kematian</h1>
            <div>
                <button onclick="printAndSavePDF()"
                    class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-print mr-2"></i>Cetak & Simpan PDF
                </button>
                <button onclick="saveAsPDF()" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-file-pdf mr-2"></i>Simpan PDF
                </button>
                <a href="/administrasi_desa/surat/surat_kematian.php"
                    class="bg-gray-600 hover:bg-gray-700 text-white py-2 px-4 rounded">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="surat-container bg-white p-8 shadow-lg" id="surat-content">
        <div class="header">
            <div class="logo-container">
                <img src="/administrasi_desa/assets/images/logo_baritoselatan.png" alt="Logo Desa" class="logo">
                <div class="header-text">
                    <div class="title">PEMERINTAH KABUPATEN <?php echo strtoupper($penduduk['kabupaten']); ?></div>
                    <div class="title">KECAMATAN <?php echo strtoupper($penduduk['kecamatan']); ?></div>
                    <div class="title">DESA <?php echo strtoupper($penduduk['desa']); ?></div>
                </div>
                <div style="width: 80px;"></div> <!-- Spacer untuk menjaga keseimbangan -->
            </div>
        </div>

        <!-- Menggunakan SVG untuk garis dengan ketebalan sedang -->
        <svg height="1" width="100%" style="margin: 15px 0;">
            <line x1="0" y1="0.5" x2="100%" y2="0.5" style="stroke:black;stroke-width:0.8" />
        </svg>

        <div class="text-center mb-6">
            <h2 class="text-xl font-bold underline">SURAT KETERANGAN KEMATIAN</h2>
            <p class="text-sm">Nomor : <?php echo sprintf("%04d/SKK/%s/%d", $data['id_surat'], "DESA", date('Y')); ?></p>
        </div>

        <div class="content">
            <p class="section-title">DATA ALMARHUM/ALMARHUMAH</p>
            <table class="pihak-table">
                <tr>
                    <td class="label">Nama</td>
                    <td>: <?php echo $penduduk['nama']; ?></td>
                </tr>
                <tr>
                    <td class="label">NIK</td>
                    <td>: <?php echo $penduduk['nik']; ?></td>
                </tr>
                <tr>
                    <td class="label">Tempat/Tgl Lahir</td>
                    <td>: <?php echo $penduduk['tempat_lahir'] . ', ' . date('d-m-Y', strtotime($penduduk['tanggal_lahir'])); ?></td>
                </tr>
                <tr>
                    <td class="label">Jenis Kelamin</td>
                    <td>: <?php echo $penduduk['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                </tr>
                <tr>
                    <td class="label">Pekerjaan</td>
                    <td>: <?php echo $penduduk['pekerjaan']; ?></td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td>: <?php
                        // Ambil alamat dari database
                        $alamat = $penduduk['alamat'];
                        
                        // Periksa apakah alamat sudah mengandung RT dan RW
                        $has_rt = (strpos($alamat, 'RT') !== false);
                        $has_rw = (strpos($alamat, 'RW') !== false);
                        
                        // Jika alamat sudah mengandung RT dan RW, tampilkan alamat saja
                        if ($has_rt && $has_rw) {
                            echo $alamat . ', Desa ' . $penduduk['desa'] . ', Kecamatan ' . $penduduk['kecamatan'] . ', Kabupaten ' . $penduduk['kabupaten'];
                        }
                        // Jika tidak, tambahkan RT dan RW
                        else {
                            echo $alamat . ' RT ' . $penduduk['rt'] . '/RW ' . $penduduk['rw'] . ', Desa ' . $penduduk['desa'] . ', Kecamatan ' . $penduduk['kecamatan'] . ', Kabupaten ' . $penduduk['kabupaten'];
                        }
                        ?></td>
                </tr>
                <tr>
                    <td class="label">Tanggal Kematian</td>
                    <td>: <?php echo date('d-m-Y', strtotime($data['tanggal_kematian'])); ?></td>
                </tr>
                <tr>
                    <td class="label">Tempat Kematian</td>
                    <td>: <?php echo $data['tempat_kematian']; ?></td>
                </tr>
                <tr>
                    <td class="label">Sebab Kematian</td>
                    <td>: <?php echo $data['sebab_kematian']; ?></td>
                </tr>
            </table>

            <p class="mb-4 mt-4">Bahwa yang bersangkutan di atas benar-benar telah meninggal dunia pada tanggal <?php echo date('d-m-Y', strtotime($data['tanggal_kematian'])); ?> di <?php echo $data['tempat_kematian']; ?> karena <?php echo $data['sebab_kematian']; ?>.</p>
            <p class="mb-4">Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>
        </div>

        <div class="signature-container">
            <div class="signature-box">
                <p>Pelapor</p>
                <p class="mb-20"></p>
                <p class="font-bold underline">(............................................)</p>
            </div>
            <div class="signature-box">
                <p>Saksi</p>
                <p class="mb-20"></p>
                <p class="font-bold underline">(............................................)</p>
            </div>
        </div>

        <div class="signature" style="margin-top: 30px;">
            <p><?php echo $penduduk['desa']; ?>, <?php echo date('d F Y'); ?></p>
            <p class="mb-20">Kepala Desa <?php echo $penduduk['desa']; ?></p>
            <p class="font-bold underline">(............................................)</p>
        </div>
    </div>

    <!-- Notification element -->
    <div id="notification" class="notification">
        <i class="fas fa-check-circle mr-2"></i> PDF berhasil disimpan di folder arsip!
    </div>

    <!-- Include html2pdf library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
        function saveAsPDF() {
            const element = document.getElementById('surat-content');
            const opt = {
                margin: 10,
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            // Generate PDF
            html2pdf().set(opt).from(element).save().then(() => {
                // Tampilkan notifikasi
                showNotification();

                // Simpan file ke server menggunakan AJAX
                savePDFToServer();
            });
        }

        function savePDFToServer() {
            const element = document.getElementById('surat-content');
            const opt = {
                margin: 10,
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            // Generate PDF dan dapatkan sebagai blob
            html2pdf().set(opt).from(element).toPdf().get('pdf').then(function (pdf) {
                const blob = pdf.output('blob');
                const formData = new FormData();
                formData.append('pdf_file', blob, '<?php echo $data['nama_file']; ?>');
                formData.append('id_surat', '<?php echo $data['id_surat']; ?>');

                // Kirim ke server menggunakan AJAX
                fetch('/administrasi_desa/arsip/save_pdf.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            console.log('PDF berhasil disimpan di server');
                        } else {
                            console.error('Gagal menyimpan PDF di server: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            });
        }

        function printAndSavePDF() {
            // Cetak dokumen
            window.print();
            
            // Tunggu sebentar sebelum menyimpan PDF
            setTimeout(() => {
                savePDFToServer();
                showNotification();
            }, 1000);
        }

        function showNotification() {
            const notification = document.getElementById('notification');
            notification.style.display = 'block';

            // Sembunyikan notifikasi setelah 3 detik
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }

        // Auto print ketika halaman dimuat
        window.onload = function () {
            printAndSavePDF();
        };
    </script>
</body>
</html>