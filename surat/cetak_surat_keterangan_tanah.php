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
    header('Location: keterangan_tanah.php');
    exit();
}

 $data = $_SESSION['surat_data'];
 $penduduk = $data['penduduk'];

// Mengambil data no_kk dari tabel kk
 $no_kk = "";
if (isset($penduduk['id_kk']) && !empty($penduduk['id_kk'])) {
    $stmt_kk = $conn->prepare("SELECT no_kk FROM kk WHERE id_kk = ?");
    $stmt_kk->bind_param("i", $penduduk['id_kk']);
    $stmt_kk->execute();
    $result_kk = $stmt_kk->get_result();
    if ($result_kk->num_rows > 0) {
        $row_kk = $result_kk->fetch_assoc();
        $no_kk = $row_kk['no_kk'];
    }
    $stmt_kk->close();
}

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
 $stmt->close();

// Update tabel surat dengan path file PDF dan jenis surat
 $jenis_surat = "Surat Keterangan Tanah"; // Jenis surat
 $stmt_update = $conn->prepare("UPDATE surat SET file_surat = ?, jenis_surat = ? WHERE id_surat = ?");
 $stmt_update->bind_param("ssi", $file_path, $jenis_surat, $data['id_surat']);
 $stmt_update->execute();
 $stmt_update->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Keterangan Tanah</title>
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
                padding: 5mm;
                font-family: 'Times New Roman', serif;
                font-size: 10pt;
                line-height: 1.3;
            }
            @page {
                margin: 5mm;
                size: A4;
            }
            .surat-container {
                padding: 0;
            }
            .kop-surat h1 {
                font-size: 12pt;
                margin: 2px 0;
            }
            .judul-surat {
                font-size: 11pt;
                margin: 8px 0;
            }
            .nomor-surat {
                margin: 8px 0;
                font-size: 9pt;
            }
            .content p {
                margin: 5px 0;
            }
            table {
                margin: 5px 0;
            }
            table td {
                padding: 2px 3px;
                font-size: 10pt;
            }
            .signature {
                margin-top: 20px;
            }
            .ttd-box .nama {
                margin-top: 20px;
            }
            .logo {
                height: 40px;
                width: auto;
            }
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'Times New Roman', serif;
            background-color: #f5f5f5;
        }
        .kop-surat {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
        }
        .kop-surat h1 {
            font-size: 14pt;
            font-weight: bold;
            margin: 3px 0;
        }
        .judul-surat {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            margin: 10px 0;
            text-decoration: underline;
        }
        .nomor-surat {
            text-align: center;
            margin: 10px 0;
            font-size: 10pt;
        }
        .content {
            margin-bottom: 10px;
        }
        .content p {
            margin: 5px 0;
            text-align: justify;
        }
        .ttd-container {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .ttd-box {
            width: 45%;
            text-align: center;
        }
        .ttd-box .jabatan {
            margin-bottom: 20px;
            font-weight: bold;
        }
        .ttd-box .nama {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 20px;
        }
        .data-table {
            width: 100%;
            margin: 8px 0;
        }
        .data-table tr {
            vertical-align: top;
        }
        .data-table td:first-child {
            width: 150px;
            padding-right: 10px;
        }
        .btn-print {
            background-color: #4CAF50;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-bottom: 15px;
        }
        .btn-print:hover {
            background-color: #45a049;
        }
        .btn-back {
            background-color: #2196F3;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            margin-bottom: 15px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-back:hover {
            background-color: #0b7dda;
        }
        .no-print {
            background-color: #333;
            color: white;
            padding: 10px 15px;
            margin-bottom: 15px;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .paper-size-selector {
            margin-right: 10px;
            padding: 4px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: white;
            font-size: 12px;
        }
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        .loading-content {
            background-color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #3498db;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 2s linear infinite;
            margin: 0 auto 10px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: #4CAF50;
            color: white;
            padding: 12px;
            border-radius: 5px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: none;
            z-index: 1000;
            font-size: 12px;
        }
        .surat-container {
            background-color: white;
            padding: 15px;
            box-shadow: 0 0 5px rgba(0,0,0,0.1);
            border-radius: 3px;
        }
        .header-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .logo-container {
            width: 60px;
            text-align: left;
        }
        .kop-content {
            flex-grow: 1;
            text-align: center;
        }
        .spacer {
            width: 60px;
        }
    </style>
</head>

<body>
    <div class="no-print">
        <h1 style="font-size: 16px;">Cetak Surat Keterangan Tanah</h1>
        <div>
            <select id="paperSize" class="paper-size-selector">
                <option value="A4">A4</option>
                <option value="F4">F4</option>
            </select>
            <button onclick="printDocument()" class="btn-print">
                <i class="fas fa-print mr-1"></i>Cetak
            </button>
            <a href="/administrasi_desa/surat/keterangan_tanah.php" class="btn-back">
                Kembali
            </a>
        </div>
    </div>

    <div class="surat-container" id="surat-content">
        <div class="header-container">
            <div class="logo-container">
                <img src="/administrasi_desa/assets/images/logo_baritoselatan.png" alt="Logo Pemerintah" class="logo">
            </div>
            <div class="kop-content">
                <div class="kop-surat">
                    <h1>PEMERINTAH KABUPATEN BARITO SELATAN</h1>
                    <h1>KECAMATAN DESUN UTARA</h1>
                    <h1>DESA MANJUNDRE</h1>
                </div>
            </div>
            <div class="spacer"></div>
        </div>

        <div class="judul-surat">
            SURAT KETERANGAN TANAH (SKT)
        </div>

        <div class="nomor-surat">
            Nomor: <?php echo htmlspecialchars($data['no_surat'] ?? '183/ /SKT/MD/III/2025'); ?>
        </div>

        <div class="content">
            <p>Yang bertanda tangan di bawah ini Kepala Desa Majundre, Kecamatan Desun Utara, Kabupaten Barito Selatan, menerangkan dengan sebenarnya bahwa:</p>
            
            <table class="data-table">
                <tr>
                    <td>Nama</td>
                    <td>: <?php echo htmlspecialchars($penduduk['nama'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Tempat, Tanggal Lahir</td>
                    <td>: <?php echo htmlspecialchars($penduduk['tempat_lahir'] ?? ''); ?>, <?php echo htmlspecialchars($penduduk['tanggal_lahir'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Pekerjaan</td>
                    <td>: <?php echo htmlspecialchars($penduduk['pekerjaan'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Agama</td>
                    <td>: <?php echo htmlspecialchars($penduduk['agama'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Status Perkawinan</td>
                    <td>: <?php echo htmlspecialchars($penduduk['status_perkawinan'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Alamat</td>
                    <td>: <?php 
                        $alamat = $penduduk['alamat'] ?? '';
                        $has_rt = (strpos($alamat, 'RT') !== false);
                        $has_rw = (strpos($alamat, 'RW') !== false);
                        
                        if ($has_rt && $has_rw) {
                            echo $alamat . ', Desa ' . ($penduduk['desa'] ?? '') . ', Kecamatan ' . ($penduduk['kecamatan'] ?? '') . ', Kabupaten ' . ($penduduk['kabupaten'] ?? '');
                        } else {
                            echo $alamat . ' RT ' . ($penduduk['rt'] ?? '') . '/RW ' . ($penduduk['rw'] ?? '') . ', Desa ' . ($penduduk['desa'] ?? '') . ', Kecamatan ' . ($penduduk['kecamatan'] ?? '') . ', Kabupaten ' . ($penduduk['kabupaten'] ?? '');
                        }
                    ?></td>
                </tr>
            </table>
            
            <p>Adalah benar-benar warga Desa Majundre yang memiliki sebidang tanah yang terletak di:</p>
            
            <table class="data-table">
                <tr>
                    <td>Letak Tanah</td>
                    <td>: <?php echo htmlspecialchars($data['letak_tanah'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Luas Tanah</td>
                    <td>: <?php echo htmlspecialchars($data['luas_tanah'] ?? ''); ?> m²</td>
                </tr>
            </table>
            
            <p>Batas-batas:</p>
            
            <table class="data-table">
                <tr>
                    <td>Sebelah Utara</td>
                    <td>: <?php echo htmlspecialchars($data['batas_utara'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Sebelah Selatan</td>
                    <td>: <?php echo htmlspecialchars($data['batas_selatan'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Sebelah Timur</td>
                    <td>: <?php echo htmlspecialchars($data['batas_timur'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td>Sebelah Barat</td>
                    <td>: <?php echo htmlspecialchars($data['batas_barat'] ?? ''); ?></td>
                </tr>
            </table>
            
            <p>Tanah tersebut di atas adalah milik sendiri hasil:</p>
            
            <table class="data-table">
                <tr>
                    <td>&nbsp;</td>
                    <td>: <?php echo htmlspecialchars($data['peruntukan'] ?? ''); ?></td>
                </tr>
            </table>
            
            <p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
        </div>

        <div class="ttd-container">
            <div class="ttd-box">
                <div class="jabatan">Pengetahuan,</div>
                <div>Kepala Dusun</div>
                <div>&nbsp;</div>
                <div>&nbsp;</div>
                <div class="nama"><?php echo htmlspecialchars($data['saksi_nama'] ?? ''); ?></div>
            </div>
            <div class="ttd-box">
                <div class="jabatan">Mengetahui,</div>
                <div>Kepala Desa Majundre</div>
                <div>&nbsp;</div>
                <div>&nbsp;</div>
                <div class="nama">SUBANDRIO.S.Pd.SD</div>
            </div>
        </div>
    </div>

    <!-- Loading overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-content">
            <div class="spinner"></div>
            <p>Menyimpan PDF ke folder arsip...</p>
        </div>
    </div>

    <!-- Notification element -->
    <div id="notification" class="notification">
        <i class="fas fa-check-circle mr-1"></i> PDF berhasil disimpan di folder arsip dan database!
    </div>

    <!-- Include html2pdf library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
        function printDocument() {
            const paperSize = document.getElementById('paperSize').value;
            
            // Tampilkan loading overlay
            document.getElementById('loadingOverlay').style.display = 'flex';
            
            // Generate PDF dan simpan ke server
            savePDFToServer(paperSize).then(() => {
                // Sembunyikan loading overlay
                document.getElementById('loadingOverlay').style.display = 'none';
                
                // Tampilkan notifikasi
                showNotification();
                
                // Cetak dokumen
                window.print();
            }).catch(error => {
                console.error('Error:', error);
                document.getElementById('loadingOverlay').style.display = 'none';
                alert('Terjadi kesalahan saat menyimpan PDF. Silakan coba lagi.');
            });
        }

        function savePDFToServer(paperSize = 'A4') {
            return new Promise((resolve, reject) => {
                const element = document.getElementById('surat-content');
                const opt = {
                    margin: paperSize === 'F4' ? 10 : 5,
                    filename: '<?php echo $data['nama_file']; ?>',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2 },
                    jsPDF: { 
                        unit: 'mm', 
                        format: paperSize.toLowerCase(), 
                        orientation: 'portrait' 
                    },
                    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
                };

                // Generate PDF dan dapatkan sebagai blob
                html2pdf().set(opt).from(element).toPdf().get('pdf').then(function (pdf) {
                    const blob = pdf.output('blob');
                    const formData = new FormData();
                    formData.append('pdf_file', blob, '<?php echo $data['nama_file']; ?>');
                    formData.append('id_surat', '<?php echo $data['id_surat']; ?>');
                    formData.append('paper_size', paperSize);

                    // Kirim ke server menggunakan AJAX
                    fetch('/administrasi_desa/arsip/save_pdf.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                console.log('PDF berhasil disimpan di server');
                                // Update path file dan jenis surat di tabel surat
                                updateSuratFile('<?php echo $data['id_surat']; ?>', '<?php echo $file_path; ?>');
                                resolve();
                            } else {
                                console.error('Gagal menyimpan PDF di server: ' + data.message);
                                reject(new Error(data.message));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            reject(error);
                        });
                });
            });
        }

        function updateSuratFile(id_surat, file_path) {
            fetch('/administrasi_desa/surat/update_surat_file.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id_surat: id_surat,
                    file_path: file_path,
                    jenis_surat: "Surat Keterangan Tanah"
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    console.log('Path file dan jenis surat berhasil diupdate di tabel surat');
                } else {
                    console.error('Gagal update path file: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        function showNotification() {
            const notification = document.getElementById('notification');
            notification.style.display = 'block';

            // Sembunyikan notifikasi setelah 3 detik
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }
    </script>
</body>
</html>