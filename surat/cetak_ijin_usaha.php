<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Fungsi untuk mengkonversi angka ke huruf romawi
function toRoman($num) {
    $map = array('M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1);
    $returnValue = '';
    while ($num > 0) {
        foreach ($map as $roman => $value) {
            if ($num >= $value) {
                $returnValue .= $roman;
                $num -= $value;
                break;
            }
        }
    }
    return $returnValue;
}

// Cek data
if (!isset($_SESSION['surat_data'])) {
    $_SESSION['error'] = "Data surat tidak ditemukan";
    header('Location: ../surat/ijin_usaha.php');
    exit();
}

 $data = $_SESSION['surat_data'];
 $penduduk = $data['penduduk'];

// Konversi RT dan RW
 $rt_romawi = toRoman($penduduk['rt']);
 $rw_romawi = toRoman($penduduk['rw']);

// Ambil data KK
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

// Format alamat
 $alamat_lengkap = $penduduk['alamat'] . ", RT " . $penduduk['rt'] . "/RW " . $penduduk['rw'] . 
                 ", Desa " . $penduduk['desa'] . ", Kec. " . $penduduk['kecamatan'] . 
                 ", Kab. " . $penduduk['kabupaten'] . ", " . $penduduk['provinsi'] . " " . $penduduk['kode_pos'];

// --- PERUBAHAN 1: HAPUS INSERT DATABASE DI SINI ---
// Kita akan memindahkannya ke save_pdf.php agar file benar-benar ada sebelum dicatat

// Buat folder arsip jika belum ada
 $arsip_dir = $_SERVER['DOCUMENT_ROOT'] . '/administrasi_desa/assets/arsip_files/data_arsip';
if (!file_exists($arsip_dir)) {
    mkdir($arsip_dir, 0777, true);
}

 $file_path = '/administrasi_desa/assets/arsip_files/data_arsip/' . $data['nama_file'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Keterangan Ijin Usaha</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* --- PERUBAHAN 2: PERBAIKAN CSS UNTUK GARIS --- */
        @media print {
            .no-print { display: none !important; }
            body {
                margin: 0;
                padding: 0;
                font-size: 14px;
                line-height: 1.4;
                font-family: 'Times New Roman', Times, serif;
                background-color: white !important;
                color: black !important;
                /* WAJIB: Memaksa browser mencetak background color & border */
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .container { width: 100%; max-width: 100%; padding: 0; margin: 0; }
            @page { margin: 0.8cm 1.2cm 0.8cm 1.2cm; size: A4; }
            
            /* Garis Kop Surat */
            .kop-surat, hr {
                border: none !important;
                height: 1px !important; /* Ditebalkan sedikit */
                background: #000 !important;
                opacity: 1 !important;
                margin: 8px 0 !important;
                display: block !important;
            }
            
            /* Garis Tabel */
            table td {
                border: 1px solid black !important; /* Garis tabel yang tegas */
                padding: 4px !important;
            }
            /* Trik: Border collapse dan cell padding untuk garis rapi */
            table { border-collapse: collapse !important; width: 100% !important; }

            .surat-container {
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                background-color: white !important;
            }
            .content-wrapper { max-width: 95%; margin: 0 auto; }
            p { margin-bottom: 0.6em; }
            .paragraf-spacing { margin-bottom: 1.2em; }
            .logo { height: 85px !important; width: auto !important; }
            .signature-box-right { padding-right: 60px !important; }
            .nama-kepala-desa { margin-top: 8px !important; }
        }
        
        body { font-family: 'Times New Roman', Times, serif; line-height: 1.4; background-color: #f3f4f6; }
        .header { text-align: center; margin-bottom: 8px; }
        .header h2, .header h3, .header h4 { margin: 2px 0; font-weight: bold; }
        .content { line-height: 1.4; }
        
        /* CSS Default (Screen) */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        /* Tambahkan border di screen juga agar user bisa melihat sebelum print */
        table td {
            border-bottom: 1px solid #ddd; 
            padding: 3px 0;
            vertical-align: top;
        }
        
        .kop-surat {
            height: 1px;
            background: #000;
            margin: 8px 0;
            opacity: 0.8;
            display: block; /* Pastikan display block */
        }
        
        .judul-surat { text-align: center; margin-bottom: 12px; font-weight: bold; text-decoration: underline; font-size: 18px; }
        .nomor-surat { text-align: center; margin-bottom: 8px; font-size: 12px; }
        .section-title { font-weight: bold; margin-top: 6px; margin-bottom: 3px; }
        .indent { margin-left: 30px; }
        .logo-container { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .logo { height: 90px; width: auto; }
        .header-text { flex-grow: 1; text-align: center; }
        
        .notification {
            position: fixed; bottom: 20px; right: 20px; background-color: #4CAF50; color: white;
            padding: 15px; border-radius: 5px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); display: none; z-index: 1000;
        }
        
        hr { border: none; height: 1px; background: #000; opacity: 0.8; margin: 8px 0; }
        .signature-container { margin-top: 35px; text-align: right; margin-right: 50px; }
        .signature-space { height: 35px; margin-bottom: 3px; }
        .paragraf-spacing { margin-bottom: 1.2em; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        .print-container { background-color: white; min-height: 100vh; display: flex; flex-direction: column; }
        .surat-container { background-color: white; padding: 20px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px; margin: 20px auto; max-width: 800px; }
        .signature-row { display: flex; justify-content: space-between; margin-top: 35px; }
        .signature-box { width: 45%; text-align: center; }
        .signature-box-right { text-align: right; padding-right: 60px; }
        .nama-kepala-desa { margin-top: 8px; }
    </style>
</head>
<body>
    <div class="no-print bg-gray-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Cetak Surat Keterangan Ijin Usaha</h1>
            <div>
                <button onclick="printAndSavePDF()" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-print mr-2"></i>Cetak & Simpan PDF
                </button>
                <button onclick="saveAsPDF()" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-file-pdf mr-2"></i>Simpan PDF
                </button>
                <a href="/administrasi_desa/surat/ijin_usaha.php" class="bg-gray-600 hover:bg-gray-700 text-white py-2 px-4 rounded">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="print-container">
        <!-- ID penting untuk html2pdf -->
        <div class="surat-container" id="surat-content">
            <div class="header">
                <div class="logo-container">
                    <img src="/administrasi_desa/assets/images/logo_baritoselatan.png" alt="Logo Desa" class="logo">
                    <div class="header-text">
                        <div class="title text-lg font-bold">PEMERINTAH KABUPATEN <?php echo strtoupper($penduduk['kabupaten']); ?></div>
                        <div class="title text-lg font-bold">KECAMATAN <?php echo strtoupper($penduduk['kecamatan']); ?></div>
                        <div class="title text-lg font-bold">RUKUN TETANGGA <?php echo $rt_romawi; ?> DESA <?php echo strtoupper($penduduk['desa']); ?></div>
                        <div class="text-sm">Alamat : jln. Desa RT VI RW II Kode Pos 73752</div>
                    </div>
                    <div style="width: 80px;"></div>
                </div>
            </div>

            <!-- Gunakan DIV class kop-surat atau HR biasa -->
            <div class="kop-surat"></div>

            <div class="text-center mb-3">
                <h2 class="judul-surat">SURAT KETERANGAN IJIN USAHA</h2>
                <p class="text-sm">Nomor: <?php echo sprintf('%04d / SKIU-RT %s / MD / %d', $data['id_surat'], $rt_romawi, date('Y')); ?></p>
            </div>

            <div class="content-wrapper">
                <div class="content">
                    <p class="paragraf-spacing">Yang bertanda tangan dibawah ini selaku Kepala Desa Majundre, Kecamatan Dusun Utara Kabupaten Barito Selatan dengan ini menerangkan bahwa :</p>
                    
                    <!-- Struktur tabel tetap -->
                    <table>
                        <tr>
                            <td style="width: 180px;">Nama</td>
                            <td style="width: 10px;">:</td>
                            <td><span class="bold"><?php echo $penduduk['nama']; ?></span></td>
                        </tr>
                        <tr>
                            <td>Tempat Tgl. Lahir</td>
                            <td>:</td>
                            <td><?php echo $penduduk['tempat_lahir'] . ', ' . date('d-m-Y', strtotime($penduduk['tanggal_lahir'])); ?></td>
                        </tr>
                        <tr>
                            <td>NIK</td>
                            <td>:</td>
                            <td><?php echo $penduduk['nik']; ?></td>
                        </tr>
                        <tr>
                            <td>Agama</td>
                            <td>:</td>
                            <td><?php echo $penduduk['agama']; ?></td>
                        </tr>
                        <tr>
                            <td>Pekerjaan</td>
                            <td>:</td>
                            <td><?php echo $penduduk['pekerjaan']; ?></td>
                        </tr>
                        <tr>
                            <td>Alamat</td>
                            <td>:</td>
                            <td>
                                <?php
                                $alamat = $penduduk['alamat'];
                                $has_rt = (strpos($alamat, 'RT') !== false);
                                $has_rw = (strpos($alamat, 'RW') !== false);
                                if ($has_rt && $has_rw) {
                                    echo $alamat . ', Desa ' . $penduduk['desa'] . ', Kecamatan ' . $penduduk['kecamatan'] . ', Kabupaten ' . $penduduk['kabupaten'];
                                } else {
                                    echo $alamat . ', RT ' . $rt_romawi . '/RW ' . $rw_romawi . ', Desa ' . $penduduk['desa'] . ', Kecamatan ' . $penduduk['kecamatan'] . ', Kabupaten ' . $penduduk['kabupaten'];
                                }
                                ?>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="paragraf-spacing">Nama tersebut diatas adalah penduduk yang berdomisili di RT. <?php echo $rt_romawi; ?> RW. <?php echo $rw_romawi; ?> Desa Majundre Kecamatan Dusun Utara Kabupaten Barito Selatan. Berdasarkan pengamatan kami bahwa yang bersangkutan adalah benar memiliki Usaha <span class="bold"><?php echo $data['jenis_usaha']; ?></span>, di wilayah Desa Majundre.</p>
                    
                    <p class="paragraf-spacing">Demikian Surat Keterangan Usaha ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>
                </div>
            </div>

            <div class="signature-row">
                <div class="signature-box" style="width: 35%;"></div>
                <div class="signature-box signature-box-right">
                    <p>Dikelurkan di : Desa Majundre</p>
                    <p>Pada Tangggal : <?php echo date('d F Y'); ?></p>
                    <p>Kepala Desa Majundre,</p>
                    <div class="signature-space"></div>
                    <p class="bold underline nama-kepala-desa">SUBANDRIO, S.Pd.SD</p>
                </div>
            </div>
        </div>
    </div>

    <div id="notification" class="notification">
        <i class="fas fa-check-circle mr-2"></i> PDF berhasil disimpan di folder arsip!
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
        function saveAsPDF() {
            const element = document.getElementById('surat-content');
            
            // --- PERUBAHAN 3: KONFIGURASI AGAR GARIS TERBACA ---
            const opt = {
                margin: [8, 12, 8, 12],
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { 
                    scale: 2, 
                    useCORS: true, // Penting untuk gambar logo
                    logging: false
                },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(element).save().then(() => {
                showNotification();
                savePDFToServer();
            });
        }

        function savePDFToServer() {
            const element = document.getElementById('surat-content');
            const opt = {
                margin: [8, 12, 8, 12],
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            html2pdf().set(opt).from(element).toPdf().get('pdf').then(function (pdf) {
                const blob = pdf.output('blob');
                const formData = new FormData();
                formData.append('pdf_file', blob, '<?php echo $data['nama_file']; ?>');
                formData.append('id_surat', '<?php echo $data['id_surat']; ?>');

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
            window.print();
            setTimeout(() => {
                savePDFToServer();
                showNotification();
            }, 1000);
        }

        function showNotification() {
            const notification = document.getElementById('notification');
            notification.style.display = 'block';
            setTimeout(() => { notification.style.display = 'none'; }, 3000);
        }

        window.onload = function () {
            if (confirm('Apakah Anda ingin mencetak dan menyimpan PDF surat ini sekarang?')) {
                printAndSavePDF();
            }
        };
    </script>
</body>
</html>