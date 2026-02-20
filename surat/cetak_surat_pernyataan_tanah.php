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
                pt.*,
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
                pernyataan_tanah pt ON st.id_surat_tanah = pt.id_surat_tanah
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
            'no_sertifikat' => $row['no_sertifikat'],
            'luas_tanah' => $row['luas_tanah'],
            'letak_tanah' => $row['letak_tanah'],
            'rt_tanah' => $row['rt_tanah'],
            'rw_tanah' => $row['rw_tanah'],
            'status_tanah' => $row['status_tanah'],
            'pernyataan' => $row['pernyataan'],
            'tujuan_pernyataan' => $row['tujuan_pernyataan']
        ];
    } else {
        $_SESSION['error'] = "Data surat tidak ditemukan";
        header('Location: surat_tanah.php');
        exit();
    }
} 
// Cek apakah ada data surat di session (untuk surat baru)
elseif (isset($_SESSION['surat_data'])) {
    $surat_data = $_SESSION['surat_data'];
    unset($_SESSION['surat_data']);
} else {
    $_SESSION['error'] = "Data surat tidak ditemukan";
    header('Location: surat_tanah.php');
    exit();
}

// Ambil data dari $surat_data
 $penduduk = $surat_data['penduduk'];
 $tanggal = $surat_data['tanggal'];
 $no_surat = $surat_data['no_surat'];
 $no_sertifikat = $surat_data['no_sertifikat'];
 $luas_tanah = $surat_data['luas_tanah'];
 $letak_tanah = $surat_data['letak_tanah'];
 $rt_tanah = $surat_data['rt_tanah'];
 $rw_tanah = $surat_data['rw_tanah'];
 $status_tanah = $surat_data['status_tanah'];
 $pernyataan = $surat_data['pernyataan'];
 $tujuan_pernyataan = $surat_data['tujuan_pernyataan'];

// Format jenis kelamin
 $jenis_kelamin = ($penduduk['jenis_kelamin'] == 'L') ? 'Laki-laki' : 'Perempuan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Surat Pernyataan Tanah</title>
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
        <a href="surat_tanah.php" class="btn-print" style="background-color: #2196F3;">Kembali</a>
    </div>

    <div class="kop-surat">
        <h1>PEMERINTAH KABUPATEN BARITO SELATAN</h1>
        <h1>KECAMATAN DESUN UTARA</h1>
        <h1>DESA MANJUNDRE</h1>
    </div>

    <div class="judul-surat">
        SURAT PERNYATAAN TANAH
    </div>

    <div class="nomor-surat">
        Nomor: <?php echo htmlspecialchars($no_surat); ?>
    </div>

    <div class="content">
        <p>Yang bertanda tangan di bawah ini Kepala Desa Manjundre, Kecamatan Desun Utara, Kabupaten Barito Selatan, menerangkan dengan sebenarnya bahwa:</p>
        
        <table>
            <tr>
                <th width="30%">Data Pemohon</th>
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
                <td>: <?php echo $jenis_kelamin; ?></td>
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

        <?php if ($no_sertifikat || $luas_tanah || $letak_tanah || $rt_tanah || $rw_tanah || $status_tanah): ?>
        <table>
            <tr>
                <th width="30%">Data Tanah</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <?php if ($no_sertifikat): ?>
            <tr>
                <td>Nomor Sertifikat</td>
                <td>: <?php echo htmlspecialchars($no_sertifikat); ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($luas_tanah): ?>
            <tr>
                <td>Luas Tanah</td>
                <td>: <?php echo htmlspecialchars($luas_tanah); ?> m²</td>
            </tr>
            <?php endif; ?>
            <?php if ($letak_tanah): ?>
            <tr>
                <td>Letak Tanah</td>
                <td>: <?php echo htmlspecialchars($letak_tanah); ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($rt_tanah && $rw_tanah): ?>
            <tr>
                <td>RT/RW</td>
                <td>: <?php echo htmlspecialchars($rt_tanah); ?>/<?php echo htmlspecialchars($rw_tanah); ?></td>
            </tr>
            <?php endif; ?>
            <?php if ($status_tanah): ?>
            <tr>
                <td>Status Tanah</td>
                <td>: <?php echo htmlspecialchars($status_tanah); ?></td>
            </tr>
            <?php endif; ?>
        </table>
        <?php endif; ?>

        <table>
            <tr>
                <th width="30%">Pernyataan</th>
                <th width="70%">&nbsp;</th>
            </tr>
            <tr>
                <td>Tujuan</td>
                <td>: <?php echo htmlspecialchars($tujuan_pernyataan); ?></td>
            </tr>
            <tr>
                <td>Isi Pernyataan</td>
                <td>: <?php echo nl2br(htmlspecialchars($pernyataan)); ?></td>
            </tr>
        </table>

        <p>Demikian surat pernyataan ini dibuat dengan sebenarnya untuk digunakan sebagaimana mestinya.</p>
    </div>

    <div class="ttd-container">
        <div class="ttd-box">
            <div class="jabatan">Pemohon</div>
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