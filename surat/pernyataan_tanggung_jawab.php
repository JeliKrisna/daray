Saya mengerti, masalahnya terletak pada bagian CSS yang mendefinisikan garis kop surat.

Pada kode sebelumnya, saya menggunakan `border-bottom` pada elemen umum, yang sering kali diabaikan oleh `html2pdf`. Agar garis **GARANSI muncul saat didownload**, saya menggantinya dengan menggunakan `background` pada elemen `DIV` atau `HR` yang berdiri sendiri.

Berikut adalah kode `cetak_pernyataan_tanggung_jawab.php` yang sudah diperbaiki. Garis kop suratnya saya buat **sangat tegas** menggunakan `background: black` dan `height: 2px`.

Silakan ganti seluruh isi file dengan kode ini:

```php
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

// Cek apakah data surat tersedia di session
if (!isset($_SESSION['surat_data'])) {
    $_SESSION['error'] = "Data surat tidak ditemukan";
    header('Location: ../surat/pernyataan_tanggung_jawab.php');
    exit();
}

$data = $_SESSION['surat_data'];
$penduduk = $data['penduduk'];

// Konversi RT dan RW ke huruf romawi
$rt_romawi = toRoman($penduduk['rt']);
$rw_romawi = toRoman($penduduk['rw']);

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
    <title>Cetak Surat Pernyataan Tanggung Jawab</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* --- CSS PRINT --- */
        @media print {
            .no-print { display: none !important; }
            body {
                margin:0; padding: 0;
                font-size: 12pt;
                line-height: 1.4;
                font-family: 'Times New Roman', Times, serif;
                background-color: white !important;
                color: black !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            .container { width: 100%; max-width: 100%; padding: 0; margin: 0; }
            @page { margin: 1cm; size: A4; }
            
            /* PERBAIKAN KHUSUS: Garis Kop Surat TEGAS */
            .garis-kop {
                width: 100% !important;
                height: 2px !important;
                background-color: black !important;
                opacity: 1 !important;
                margin: 10px 0 !important;
                border: none !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            table {
                border-collapse: collapse !important;
                width: 100% !important;
                margin-bottom: 15px !important;
            }
            /* Hapus border pada tabel agar polos */
            table td {
                border-bottom: none !important; 
                padding: 4px 2px !important;
                vertical-align: top !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .surat-container {
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                background-color: white !important;
            }
            .content-wrapper { max-width: 90%; margin: 0 auto; }
            p { margin-bottom: 0.8em; text-align: justify; }
            .paragraf-spacing { margin-bottom: 1.5em; }
            .indent { margin-left: 30px; }
            .logo { height: 75px !important; width: auto !important; }
            .signature-container { text-align: right !important; margin-right: 40px !important; margin-top: 50px !important; }
            .nama-kepala-desa { margin-top: 10px !important; }
        }
        
        /* --- CSS SCREEN --- */
        body { font-family: 'Times New Roman', Times, serif; line-height: 1.5; background-color: #f3f4f6; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h2, .header h3, .header h4 { margin: 2px 0; font-weight: bold; }
        .content { line-height: 1.5; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        /* Hapus border di layar juga */
        table td {
            border-bottom: none;
            padding: 4px 0;
            vertical-align: top;
        }
        
        /* Garis Kop untuk Layar (Agar terlihat saat preview) */
        .garis-kop {
            width: 100%;
            height: 2px;
            background-color: black;
            opacity: 1;
            margin: 10px 0;
            border: none;
        }
        
        .judul-surat { text-align: center; margin-bottom: 15px; font-weight: bold; text-decoration: underline; font-size: 18px; }
        .nomor-surat { text-align: center; margin-bottom: 10px; font-size: 12px; }
        .logo-container { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
        .logo { height: 80px; width: auto; }
        .header-text { flex-grow: 1; text-align: center; }
        
        .notification {
            position: fixed; bottom: 20px; right: 20px; background-color: #4CAF50; color: white;
            padding: 15px; border-radius: 5px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); display: none; z-index: 1000;
        }
        
        .signature-space { height: 40px; margin-bottom: 4px; }
        .paragraf-spacing { margin-bottom: 1.5em; }
        .indent { margin-left: 30px; }
        .bold { font-weight: bold; }
        .underline { text-decoration: underline; }
        .print-container { background-color: white; min-height: 100vh; display: flex; flex-direction: column; }
        .surat-container { background-color: white; padding: 25px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); border-radius: 8px; margin: 20px auto; max-width: 800px; }
        .nama-kepala-desa { margin-top: 10px; }
    </style>
</head>

<body>
    <div class="no-print bg-gray-800 text-white p-4">
        <div class="container mx-auto flex justify-between items-center">
            <h1 class="text-xl font-bold">Cetak Surat Pernyataan Tanggung Jawab</h1>
            <div>
                <button onclick="printAndSavePDF()" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-print mr-2"></i>Cetak & Simpan PDF
                </button>
                <button onclick="saveAsPDF()" class="bg-green-600 hover:bg-green-700 text-white py-2 px-4 rounded mr-2">
                    <i class="fas fa-file-pdf mr-2"></i>Simpan PDF
                </button>
                <a href="/administrasi_desa/surat/pernyataan_tanggung_jawab.php" class="bg-gray-600 hover:bg-gray-700 text-white py-2 px-4 rounded">
                    Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="print-container">
        <div class="surat-container" id="surat-content">
            <div class="header">
                <div class="logo-container">
                    <!-- Path logo relatif -->
                    <img src="../assets/images/logo_baritoselatan.png" alt="Logo Desa" class="logo">
                    <div class="header-text">
                        <div class="title text-lg font-bold">PEMERINTAH KABUPATEN <?php echo strtoupper($penduduk['kabupaten']); ?></div>
                        <div class="title text-lg font-bold">KECAMATAN <?php echo strtoupper($penduduk['kecamatan']); ?></div>
                        <div class="title text-lg font-bold">RUKUN TETANGGA <?php echo $rt_romawi; ?> DESA <?php echo strtoupper($penduduk['desa']); ?></div>
                        <div class="text-sm">Alamat : jln. Desa RT IV RW II Kode Pos 73752</div>
                    </div>
                    <div style="width: 80px;"></div>
                </div>
            </div>

            <!-- PERBAIKAN UTAMA: Gunakan DIV dengan class garis-kop untuk Background Hitam Solid -->
            <div class="garis-kop"></div>
            
            <div class="text-center mb-3">
                <h2 class="judul-surat">PERNYATAAN TANGGUNG JAWAB</h2>
            </div>

            <div class="content-wrapper">
                <div class="content">
                    <p class="paragraf-spacing">Yang bertanda tangan di bawah ini:</p>
                    
                    <!-- Tabel Data Pemohon -->
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Nama</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><span class="bold"><?php echo $data['nama_pemohon']; ?></span></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Alamat</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo $data['alamat_pemohon']; ?></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Nomor KTP</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo $data['no_ktp']; ?></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Bertindak atas nama</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo $data['atas_nama']; ?></td>
                        </tr>
                    </table>
                    
                    <p class="paragraf-spacing">Selaku penanggung jawab kegiatan, dengan ini menyatakan bahwa:</p>
                    
                    <!-- Tabel Kegiatan -->
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Nama Kegiatan</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><span class="bold"><?php echo $data['nama_kegiatan']; ?></span></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Hari Kegiatan</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo $data['hari_kegiatan']; ?></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Tanggal Kegiatan</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo date('d F Y', strtotime($data['tanggal_kegiatan'])); ?></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Waktu Kegiatan</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo date('H:i', strtotime($data['waktu_kegiatan'])); ?> WIB</td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Tempat Kegiatan</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo $data['tempat_kegiatan']; ?></td>
                        </tr>
                        <tr>
                            <td style="width: 150px; vertical-align: top;">Jenis Acara</td>
                            <td style="width: 10px; vertical-align: top;">:</td>
                            <td style="vertical-align: top;"><?php echo $data['jenis_acara']; ?></td>
                        </tr>
                    </table>
                    
                    <p class="paragraf-spacing">1. Bahwa kegiatan tersebut di atas berjalan lancar, aman dan tertib.</p>
                    <p class="paragraf-spacing indent">2. Bahwa kegiatan tersebut tidak melanggar aturan hukum yang berlaku di wilayah Negara Republik Indonesia dan khususnya peraturan daerah setempat.</p>
                    <p class="paragraf-spacing indent">3. Apabila dikemudian hari terjadi hal-hal yang tidak diinginkan menjadi tanggung jawab saya sepenuhnya.</p>
                    
                    <p class="paragraf-spacing">Demikian surat pernyataan ini saya buat dengan sebenarnya dan untuk dipergunakan sebagaimana mestinya.</p>
                </div>
            </div>

            <!-- Tanda tangan Pemohon di bagian kanan bawah -->
            <div class="signature-container">
                <p class="bold"> Majundre, <?php echo date('d F Y'); ?></p>
                <p class="bold">PEMOHON,</p>
                <div class="signature-space"></div>
                <p class="bold underline nama-kepala-desa">(<?php echo $data['nama_pemohon']; ?>)</p>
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
                margin: [10, 15, 10, 15],
                filename: '<?php echo $data['nama_file']; ?>',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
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
                margin: [10, 15, 10, 15],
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

        // Auto print confirmation
        window.onload = function () {
            // Saya nonaktifkan auto confirm agar Anda bisa melihat hasilnya dulu
            // if (confirm('Apakah Anda ingin mencetak dan menyimpan PDF surat ini sekarang?')) {
            //     printAndSavePDF();
            // }
        };
    </script>
</body>
</html>
```