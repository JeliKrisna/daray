<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

 $surat_data = null;

// Cek apakah ada ID surat di URL
if (isset($_GET['id'])) {
    $id_surat_tanah = $_GET['id'];
    
    // Ambil data dari database
    $query = "SELECT 
                st.*,
                jbt.*,
                p.*,
                k.no_kk, 
                k.kepala_keluarga, 
                k.alamat, 
                k.rt, 
                k.rw, 
                k.desa, 
                k.kecamatan, 
                k.kabupaten, 
                k.provinsi, 
                k.kode_pos,
                jst.nama_surat,
                jst.kode_surat,
                DATE_FORMAT(st.tanggal_pengajuan, '%d-%m-%Y') as tanggal_formatted
              FROM 
                surat_tanah st
              JOIN 
                jual_beli_tanah jbt ON st.id_surat_tanah = jbt.id_surat_tanah
              JOIN 
                penduduk p ON st.id_penduduk = p.id_penduduk
              JOIN 
                kk k ON p.id_kk = k.id_kk
              JOIN 
                jenis_surat_tanah jst ON st.id_jenis_surat_tanah = jst.id_jenis_surat_tanah
              WHERE 
                st.id_surat_tanah = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_surat_tanah);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Format data untuk ditampilkan
        $surat_data = [
            'jenis_surat' => $row['nama_surat'],
            'penduduk' => [
                'id_penduduk' => $row['id_penduduk'],
                'nama' => $row['nama'],
                'nik' => $row['nik'],
                'jenis_kelamin' => $row['jenis_kelamin'],
                'pekerjaan' => $row['pekerjaan'],
                'alamat' => $row['alamat'],
                'rt' => $row['rt'],
                'rw' => $row['rw'],
                'desa' => $row['desa'],
                'kecamatan' => $row['kecamatan'],
                'kabupaten' => $row['kabupaten'],
                'provinsi' => $row['provinsi'],
                'kode_pos' => $row['kode_pos'],
                'no_kk' => $row['no_kk'],
                'kepala_keluarga' => $row['kepala_keluarga']
            ],
            'tanggal' => $row['tanggal_formatted'],
            'id_surat_tanah' => $row['id_surat_tanah'],
            'nama_file' => $row['file_surat'],
            'no_surat' => $row['kode_surat'] . '/' . sprintf("%04d", $row['id_surat_tanah']) . '/DESA/' . date('Y', strtotime($row['tanggal_pengajuan'])),
            'pembeli_nama' => $row['pembeli_nama'],
            'pembeli_nik' => $row['pembeli_nik'],
            'pembeli_umur' => $row['pembeli_umur'],
            'pembeli_jenis_kelamin' => $row['pembeli_jenis_kelamin'],
            'pembeli_pekerjaan' => $row['pembeli_pekerjaan'],
            'pembeli_alamat' => $row['pembeli_alamat'],
            'no_sertifikat' => $row['no_sertifikat'],
            'luas_tanah' => $row['luas_tanah'],
            'letak_tanah' => $row['letak_tanah'],
            'rt_tanah' => $row['rt_tanah'],
            'rw_tanah' => $row['rw_tanah'],
            'harga_jual' => $row['harga_jual'],
            'batas_utara' => $row['batas_utara'],
            'batas_selatan' => $row['batas_selatan'],
            'batas_timur' => $row['batas_timur'],
            'batas_barat' => $row['batas_barat'],
            'ukuran_utara' => $row['ukuran_utara'],
            'ukuran_selatan' => $row['ukuran_selatan'],
            'ukuran_timur' => $row['ukuran_timur'],
            'ukuran_barat' => $row['ukuran_barat'],
            'saksi_nama' => $row['saksi_nama'],
            'saksi_nik' => $row['saksi_nik'],
            'saksi_pekerjaan' => $row['saksi_pekerjaan'],
            'saksi_alamat' => $row['saksi_alamat']
        ];
    } else {
        $_SESSION['error'] = "Data surat tidak ditemukan";
        header('Location: jual_beli_tanah.php');
        exit();
    }
} 
// Cek apakah ada data surat di session (untuk surat baru)
elseif (isset($_SESSION['surat_data'])) {
    $surat_data = $_SESSION['surat_data'];
    unset($_SESSION['surat_data']);
} else {
    $_SESSION['error'] = "Data surat tidak ditemukan";
    header('Location: jual_beli_tanah.php');
    exit();
}

// Ambil data dari $surat_data
 $penduduk = $surat_data['penduduk'];
 $tanggal = $surat_data['tanggal'];
 $no_surat = $surat_data['no_surat'];
 $pembeli_nama = $surat_data['pembeli_nama'];
 $pembeli_nik = $surat_data['pembeli_nik'];
 $pembeli_umur = $surat_data['pembeli_umur'];
 $pembeli_jenis_kelamin = $surat_data['pembeli_jenis_kelamin'];
 $pembeli_pekerjaan = $surat_data['pembeli_pekerjaan'];
 $pembeli_alamat = $surat_data['pembeli_alamat'];
 $no_sertifikat = $surat_data['no_sertifikat'];
 $luas_tanah = $surat_data['luas_tanah'];
 $letak_tanah = $surat_data['letak_tanah'];
 $rt_tanah = $surat_data['rt_tanah'];
 $rw_tanah = $surat_data['rw_tanah'];
 $harga_jual = $surat_data['harga_jual'];
 $batas_utara = $surat_data['batas_utara'];
 $batas_selatan = $surat_data['batas_selatan'];
 $batas_timur = $surat_data['batas_timur'];
 $batas_barat = $surat_data['batas_barat'];
 $ukuran_utara = $surat_data['ukuran_utara'];
 $ukuran_selatan = $surat_data['ukuran_selatan'];
 $ukuran_timur = $surat_data['ukuran_timur'];
 $ukuran_barat = $surat_data['ukuran_barat'];
 $saksi_nama = $surat_data['saksi_nama'];
 $saksi_nik = $surat_data['saksi_nik'];
 $saksi_pekerjaan = $surat_data['saksi_pekerjaan'];
 $saksi_alamat = $surat_data['saksi_alamat'];

// Format harga jual
 $harga_jual_formatted = "Rp " . number_format($harga_jual, 0, ',', '.');

// Format jenis kelamin
 $jenis_kelamin_pembeli = ($pembeli_jenis_kelamin == 'L') ? 'Laki-laki' : 'Perempuan';
 $jenis_kelamin_penjual = ($penduduk['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Jual Beli Tanah</title>
    <style>
        @media print {
            body {
                margin: 0;
                padding: 0;
                font-family: 'Times New Roman', serif;
                font-size: 12pt;
            }
            .no-print {
                display: none;
            }
            @page {
                margin: 1cm;
            }
        }
        body {
            margin: 0;
            padding: 20px;
            font-family: 'Times New Roman', serif;
            font-size: 12pt;
            line-height: 1.5;
        }
        .kop-surat {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .kop-surat h1 {
            font-size: 16pt;
            font-weight: bold;
            margin: 5px 0;
        }
        .kop-surat h2 {
            font-size: 14pt;
            font-weight: bold;
            margin: 5px 0;
        }
        .judul-surat {
            text-align: center;
            font-weight: bold;
            font-size: 14pt;
            margin: 20px 0;
            text-decoration: underline;
        }
        .nomor-surat {
            text-align: right;
            margin-bottom: 20px;
        }
        .content {
            margin-bottom: 20px;
        }
        .content p {
            margin: 5px 0;
            text-align: justify;
        }
        .ttd-container {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }
        .ttd-box {
            width: 45%;
            text-align: center;
        }
        .ttd-box .jabatan {
            margin-bottom: 50px;
            font-weight: bold;
        }
        .ttd-box .nama {
            font-weight: bold;
            text-decoration: underline;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        table, th, td {
            border: 1px solid black;
        }
        th, td {
            padding: 5px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .btn-print {
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-bottom: 20px;
        }
        .btn-print:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak Surat</button>
        <a href="jual_beli_tanah.php" class="btn-print" style="background-color: #2196F3;">Kembali</a>
    </div>

    <div class="kop-surat">
        <h1>PEMERINTAH KABUPATEN BARITO SELATAN</h1>
        <h1>KECAMATAN DESUN UTARA</h1>
        <h1>DESA MANJUNDRE</h1>
    </div>

    <div class="judul-surat">
        SURAT KETERANGAN JUAL-BELI HAK MILIK TANAH
    </div>

    <div class="nomor-surat">
        Nomor: <?php echo htmlspecialchars($no_surat); ?>
    </div>

    <div class="content">
        <p>Yang bertanda tangan di bawah ini Kepala Desa Manjundre, Kecamatan Desun Utara, Kabupaten Barito Selatan, menerangkan dengan sebenarnya bahwa:</p>
        
        <table>
            <tr>
                <th width="30%">Data Penjual (Pemilik Tanah)</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <tr>
                <td>Nama</td>
                <td>: <?php echo htmlspecialchars($penduduk['nama']); ?></td>
            </tr>
            <tr>
                <td>NIK</td>
                <td>: <?php echo htmlspecialchars($penduduk['nik']); ?></td>
            </tr>
            <tr>
                <td>Jenis Kelamin</td>
                <td>: <?php echo $jenis_kelamin_penjual; ?></td>
            </tr>
            <tr>
                <td>Pekerjaan</td>
                <td>: <?php echo htmlspecialchars($penduduk['pekerjaan']); ?></td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>: <?php echo htmlspecialchars($penduduk['alamat']); ?></td>
            </tr>
        </table>

        <table>
            <tr>
                <th width="30%">Data Pembeli</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <tr>
                <td>Nama</td>
                <td>: <?php echo htmlspecialchars($pembeli_nama); ?></td>
            </tr>
            <tr>
                <td>NIK</td>
                <td>: <?php echo htmlspecialchars($pembeli_nik); ?></td>
            </tr>
            <tr>
                <td>Umur</td>
                <td>: <?php echo htmlspecialchars($pembeli_umur); ?> Tahun</td>
            </tr>
            <tr>
                <td>Jenis Kelamin</td>
                <td>: <?php echo $jenis_kelamin_pembeli; ?></td>
            </tr>
            <tr>
                <td>Pekerjaan</td>
                <td>: <?php echo htmlspecialchars($pembeli_pekerjaan); ?></td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>: <?php echo htmlspecialchars($pembeli_alamat); ?></td>
            </tr>
        </table>

        <table>
            <tr>
                <th width="30%">Data Tanah</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <tr>
                <td>Nomor Sertifikat</td>
                <td>: <?php echo htmlspecialchars($no_sertifikat); ?></td>
            </tr>
            <tr>
                <td>Luas Tanah</td>
                <td>: <?php echo htmlspecialchars($luas_tanah); ?> m²</td>
            </tr>
            <tr>
                <td>Letak Tanah</td>
                <td>: <?php echo htmlspecialchars($letak_tanah); ?></td>
            </tr>
            <tr>
                <td>RT/RW</td>
                <td>: <?php echo htmlspecialchars($rt_tanah); ?>/<?php echo htmlspecialchars($rw_tanah); ?></td>
            </tr>
            <tr>
                <td>Harga Jual</td>
                <td>: <?php echo $harga_jual_formatted; ?></td>
            </tr>
        </table>

        <table>
            <tr>
                <th width="30%">Batas dan Ukuran Tanah</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <tr>
                <td>Batas Utara</td>
                <td>: <?php echo htmlspecialchars($batas_utara); ?> (<?php echo htmlspecialchars($ukuran_utara); ?> m)</td>
            </tr>
            <tr>
                <td>Batas Selatan</td>
                <td>: <?php echo htmlspecialchars($batas_selatan); ?> (<?php echo htmlspecialchars($ukuran_selatan); ?> m)</td>
            </tr>
            <tr>
                <td>Batas Timur</td>
                <td>: <?php echo htmlspecialchars($batas_timur); ?> (<?php echo htmlspecialchars($ukuran_timur); ?> m)</td>
            </tr>
            <tr>
                <td>Batas Barat</td>
                <td>: <?php echo htmlspecialchars($batas_barat); ?> (<?php echo htmlspecialchars($ukuran_barat); ?> m)</td>
            </tr>
        </table>

        <table>
            <tr>
                <th width="30%">Saksi Pengukuran</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <tr>
                <td>Nama</td>
                <td>: <?php echo htmlspecialchars($saksi_nama); ?></td>
            </tr>
            <tr>
                <td>NIK</td>
                <td>: <?php echo htmlspecialchars($saksi_nik); ?></td>
            </tr>
            <tr>
                <td>Pekerjaan</td>
                <td>: <?php echo htmlspecialchars($saksi_pekerjaan); ?></td>
            </tr>
            <tr>
                <td>Alamat</td>
                <td>: <?php echo htmlspecialchars($saksi_alamat); ?></td>
            </tr>
        </table>

        <p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk digunakan sebagaimana mestinya.</p>
    </div>

    <div class="ttd-container">
        <div class="ttd-box">
            <div class="jabatan">Penjual</div>
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div class="nama"><?php echo htmlspecialchars($penduduk['nama']); ?></div>
        </div>
        <div class="ttd-box">
            <div class="jabatan">Kepala Desa Manjundre</div>
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div class="nama">SUBANDRIO.S.Pd.SD</div>
        </div>
    </div>
</body>
</html>