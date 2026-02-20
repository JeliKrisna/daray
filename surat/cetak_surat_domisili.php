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
    header('Location: ../surat/surat_tidak_mampu.php');
    exit();
}

 $data = $_SESSION['surat_data'];
 $penduduk = $data['penduduk'];

// Ambil data KK berdasarkan id_kk penduduk
 $no_kk = '';
if (!empty($penduduk['id_kk'])) {
    $query_kk = "SELECT no_kk FROM kk WHERE id_kk = ?";
    $stmt = $conn->prepare($query_kk);
    $stmt->bind_param("i", $penduduk['id_kk']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $no_kk = $row['no_kk'];
    }
}

// Format alamat lengkap
 $alamat_lengkap = $penduduk['alamat'] . ", RT " . $penduduk['rt'] . "/RW " . $penduduk['rw'] . 
                 ", Desa " . $penduduk['desa'] . ", Kec. " . $penduduk['kecamatan'] . 
                 ", Kab. " . $penduduk['kabupaten'] . ", " . $penduduk['provinsi'] . " " . $penduduk['kode_pos'];

// Buat folder arsip jika belum ada
 $arsip_dir = $_SERVER['DOCUMENT_ROOT'] . '/administrasi_desa/assets/arsip_files/data_arsip';
if (!file_exists($arsip_dir)) {
    mkdir($arsip_dir, 0777, true);
}

// Path lengkap file
 $file_path = '/administrasi_desa/assets/arsip_files/data_arsip/' . $data['nama_file'];

// Simpan ke tabel arsip
 $stmt = $conn->prepare("INSERT INTO arsip (id_surat, file_path) VALUES (?, ?)");
 $stmt->bind_param("is", $data['id_surat'], $file_path);
 $stmt->execute();

// Hitung umur suami dan istri jika ada
 $umur_suami = '';
if (isset($data['suami']) && $data['suami']) {
    $tanggal_lahir_suami = new DateTime($data['suami']['tanggal_lahir']);
    $today = new DateTime();
    $umur_suami = $today->diff($tanggal_lahir_suami)->y;
}

 $umur_istri = '';
if (isset($data['istri']) && $data['istri']) {
    $tanggal_lahir_istri = new DateTime($data['istri']['tanggal_lahir']);
    $today = new DateTime();
    $umur_istri = $today->diff($tanggal_lahir_istri)->y;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Keterangan Tidak Mampu</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
                line-height: 1.5;
                font-family: 'Times New Roman', Times, serif;
                background-color: white !important;
                color: black !important;
            }
            .container {
                width: 100%;
                max-width: 100%;
                padding: 0;
                margin: 0;
            }
            /* Perubahan untuk ukuran kertas F4 dan margin yang lebih kecil */
            @page {
                margin: 15mm 10mm 15mm 10mm; /* atas kanan bawah kiri - margin kiri/kanan diperkecil */
                size: 210mm 330mm; /* Ukuran F4 dalam mm */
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
            .surat-container {
                padding: 0 !important; /* Menghapus padding untuk memastikan margin kertas bekerja dengan baik */
                box-shadow: none !important;
                border-radius: 0 !important;
                background-color: white !important;
                width: 100%;
                max-width: 100%;
            }
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            line-height: 1.5;
            background-color: #f3f4f6;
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
            line-height: 1.8;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table td {
            padding: 5px 0;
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
            font-size: 16px;
        }
        .nomor-surat {
            text-align: center;
            margin-bottom: 15px;
            font-size: 12px;
        }
        .section-title {
            font-weight: bold;
            margin-top: 10px;
            margin-bottom: 5px;
        }
        .indent {
            margin-left: 30px;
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
        .signature-container {
            margin-top: 60px;
            text-align: right;
            margin-right: 50px;
        }
        .signature-space {
            height: 50px;
            margin-bottom: 5px;
        }
        .paragraf-spacing {
            margin-bottom: 10px;
        }
        .bold {
            font-weight: bold;
        }
        .underline {
            text-decoration: underline;
        }
        .print-container {
            background-color: white;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
    </style>
</head>

<body>
    <div class="no-print bg-gray-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Cetak Surat Keterangan Tidak Mampu</h1>
            <div>
                <button onclick="printAndSavePDF()"
                    class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-print mr-2"></i>Cetak & Simpan PDF
                </button>
                <button onclick="saveAsPDF()" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-file-pdf mr-2"></i>Simpan PDF
                </button>
                <a href="/administrasi_desa/surat/surat_tidak_mampu.php"
                    class="bg-gray-600 hover:bg-gray-700 text-white py-2 px-4 rounded">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="print-container">
        <div class="surat-container" id="surat-content">
            <div class="header">
                <div class="logo-container">
                    <img src="/administrasi_desa/assets/images/logo_baritoselatan.png" alt="Logo Desa" class="logo">
                    <div class="header-text">
                        <div class="title text-lg font-bold">PEMERINTAH KABUPATEN <?php echo strtoupper($penduduk['kabupaten']); ?></div>
                        <div class="title text-lg font-bold">KECAMATAN <?php echo strtoupper($penduduk['kecamatan']); ?></div>
                        <div class="title text-lg font-bold">DESA <?php echo strtoupper($penduduk['desa']); ?></div>
                        <div class="text-sm">Alamat: <?php echo $penduduk['alamat']; ?> RT <?php echo $penduduk['rt']; ?>/RW <?php echo $penduduk['rw']; ?>, <?php echo $penduduk['desa']; ?>, <?php echo $penduduk['kecamatan']; ?>, <?php echo $penduduk['kabupaten']; ?>, <?php echo $penduduk['kode_pos']; ?></div>
                    </div>
                    <div style="width: 80px;"></div> <!-- Spacer untuk menjaga keseimbangan -->
                </div>
            </div>

            <!-- Menggunakan SVG untuk garis dengan ketebalan sedang -->
            <svg height="1" width="100%" style="margin: 15px 0;">
                <line x1="0" y1="0.5" x2="100%" y2="0.5" style="stroke:black;stroke-width:0.8" />
            </svg>

            <div class="text-center mb-6">
                <h2 class="text-xl font-bold underline">SURAT KETERANGAN TIDAK MAMPU</h2>
                <p class="text-sm">Nomor: <?php echo sprintf('%04d/SKTM/%s/%d', $data['id_surat'], strtoupper($penduduk['desa']), date('Y')); ?></p>
            </div>

            <div class="content">
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Nama</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><span class="bold">SUBANDRIO, S.Pd.SD</span></td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Jabatan</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;">Kepala Desa <?php echo $penduduk['desa']; ?></td>
                    </tr>
                </table>
                
                <p class="paragraf-spacing">Dengan ini menerangkan bahwa:</p>
                
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Nama</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><span class="bold"><?php echo $penduduk['nama']; ?></span></td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">NIK</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $penduduk['nik']; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Jenis Kelamin</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $penduduk['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan'; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Umur</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $data['umur']; ?> Tahun</td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Agama</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $penduduk['agama']; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Pekerjaan</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $penduduk['pekerjaan']; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 180px; vertical-align: top;">Alamat</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;">
                            <?php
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
                            ?>
                        </td>
                    </tr>
                </table>
                
                <p class="paragraf-spacing">Anak Pasangan Suami-Isteri dari:</p>
                
                <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                    <tr>
                        <td style="width: 30px; vertical-align: top;">1.</td>
                        <td style="width: 100px; vertical-align: top;">Nama (suami)</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><span class="bold"><?php echo isset($data['suami']) ? $data['suami']['nama'] : '-'; ?></span></td>
                    </tr>
                    <tr>
                        <td style="width: 30px; vertical-align: top;"></td>
                        <td style="width: 100px; vertical-align: top;">Umur</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $umur_suami ? $umur_suami . ' Tahun' : '-'; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 30px; vertical-align: top;"></td>
                        <td style="width: 100px; vertical-align: top;">Pekerjaan</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo isset($data['suami']) ? $data['suami']['pekerjaan'] : '-'; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 30px; vertical-align: top;">2.</td>
                        <td style="width: 100px; vertical-align: top;">Nama (isteri)</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><span class="bold"><?php echo isset($data['istri']) ? $data['istri']['nama'] : '-'; ?></span></td>
                    </tr>
                    <tr>
                        <td style="width: 30px; vertical-align: top;"></td>
                        <td style="width: 100px; vertical-align: top;">Umur</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo $umur_istri ? $umur_istri . ' Tahun' : '-'; ?></td>
                    </tr>
                    <tr>
                        <td style="width: 30px; vertical-align: top;"></td>
                        <td style="width: 100px; vertical-align: top;">Pekerjaan</td>
                        <td style="width: 10px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo isset($data['istri']) ? $data['istri']['pekerjaan'] : '-'; ?></td>
                    </tr>
                </table>
                
                <p class="paragraf-spacing">Demikian Surat Keterangan Tidak Mampu ini dibuat dan diberikan kepada yang bersangkutan untuk dipergunakan sebagaimana mestinya.</p>
            </div>

            <div class="signature-container">
                <p><?php echo $penduduk['desa']; ?>, <?php echo date('d F Y'); ?></p>
                <p class="bold">Kepala Desa <?php echo $penduduk['desa']; ?></p>
                <div class="signature-space"></div>
                <p class="bold underline">(SUBANDRIO, S.Pd.SD)</p>
            </div>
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
                margin: [15, 10, 15, 10], // [atas, kanan, bawah, kiri] dalam mm - margin kiri/kanan diperkecil
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                // Perubahan untuk ukuran kertas F4
                jsPDF: { 
                    unit: 'mm', 
                    format: [210, 330], // Ukuran F4 dalam mm (lebar x tinggi)
                    orientation: 'portrait' 
                }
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
                margin: [15, 10, 15, 10], // [atas, kanan, bawah, kiri] dalam mm - margin kiri/kanan diperkecil
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                // Perubahan untuk ukuran kertas F4
                jsPDF: { 
                    unit: 'mm', 
                    format: [210, 330], // Ukuran F4 dalam mm (lebar x tinggi)
                    orientation: 'portrait' 
                }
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

        // Auto print confirmation
        window.onload = function () {
            if (confirm('Apakah Anda ingin mencetak dan menyimpan PDF surat ini sekarang?')) {
                printAndSavePDF();
            }
        };
    </script>
</body>
</html>