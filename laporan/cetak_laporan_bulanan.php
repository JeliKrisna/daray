<?php
// Mulai session dan gunakan session_id yang dikirimkan jika ada
if (isset($_GET['session_id'])) {
    session_id($_GET['session_id']);
}
session_start();

// Cek autentikasi admin
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}

// Koneksi ke database
include '../config/database.php';

// Inisialisasi filter bulan dan tahun
 $bulan_filter = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
 $tahun_filter = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query untuk mendapatkan data surat berdasarkan bulan dan tahun dengan tambahan data penduduk
 $query = "SELECT s.*, p.nama as nama_penduduk, p.nik, p.tempat_lahir, p.tanggal_lahir, p.jenis_kelamin, p.agama, k.no_kk, k.kepala_keluarga 
          FROM surat s 
          JOIN penduduk p ON s.id_penduduk = p.id_penduduk 
          JOIN kk k ON p.id_kk = k.id_kk
          WHERE MONTH(s.tanggal_pengajuan) = ? AND YEAR(s.tanggal_pengajuan) = ?
          ORDER BY p.nama ASC, s.tanggal_pengajuan ASC";

 $stmt = $conn->prepare($query);
 $stmt->bind_param("ii", $bulan_filter, $tahun_filter);
 $stmt->execute();
 $result = $stmt->get_result();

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

// Format tanggal untuk tanda tangan
 $tanggal_ttd = date('d') . ' ' . $nama_bulan[date('m')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Bulanan</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 15mm 10mm;
        }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            margin: 0;
            padding: 0;
            line-height: 1.2;
            color: #000;
        }
        
        .kop-surat {
            text-align: center;
            margin-bottom: 8px;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            position: relative;
        }
        
        .logo-container {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo-container img {
            max-width: 55px;
            max-height: 55px;
        }
        
        .kop-content {
            display: inline-block;
            width: calc(100% - 80px);
        }
        
        .kop-surat h1 {
            font-size: 14pt;
            font-weight: bold;
            margin: 2px 0;
        }
        
        .kop-surat h2 {
            font-size: 11pt;
            font-weight: bold;
            margin: 1px 0;
        }
        
        .kop-surat h3 {
            font-size: 9pt;
            font-weight: normal;
            margin: 1px 0;
            font-style: italic;
        }
        
        .kop-surat .alamat {
            font-size: 9pt;
            margin: 1px 0;
        }
        
        .judul-laporan {
            text-align: center;
            margin: 12px 0;
        }
        
        .judul-laporan h3 {
            font-size: 12pt;
            font-weight: bold;
            margin: 3px 0;
            text-transform: uppercase;
        }
        
        .info-laporan {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 10pt;
        }
        
        .info-laporan div {
            flex: 1;
        }
        
        .info-laporan .nomor {
            text-align: left;
        }
        
        .info-laporan .tanggal {
            text-align: right;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 9pt;
            table-layout: fixed;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 6px 4px;
            text-align: center;
            vertical-align: middle;
            height: auto;
            min-height: 25px;
            word-wrap: break-word;
        }
        
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            height: 30px;
        }
        
        tr {
            page-break-inside: avoid;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        /* Perubahan utama di sini untuk tampilan landscape */
        th:nth-child(1), td:nth-child(1) {
            width: 3% !important; /* Kolom No */
        }
        
        th:nth-child(2), td:nth-child(2) {
            width: 15% !important; /* Kolom Nama */
        }
        
        th:nth-child(3), td:nth-child(3) {
            width: 10% !important; /* Kolom NIK */
        }
        
        th:nth-child(4), td:nth-child(4),
        th:nth-child(5), td:nth-child(5),
        th:nth-child(6), td:nth-child(6),
        th:nth-child(9), td:nth-child(9) {
            width: 6% !important;
        }
        
        th:nth-child(7), td:nth-child(7) {
            width: 8% !important; /* Kolom No KK */
        }
        
        th:nth-child(8), td:nth-child(8) {
            width: 25% !important; /* Kolom Jenis Surat - diperbesar untuk landscape */
        }
        
        /* Menambahkan kolom baru untuk Kepala Keluarga di landscape */
        th:nth-child(10), td:nth-child(10) {
            width: 15% !important; /* Kolom Kepala Keluarga */
        }
        
        .no-data {
            text-align: center;
            font-style: italic;
            padding: 10px;
            background-color: #f9f9f9;
        }
        
        /* --- PERUBAHAN DI SINI --- */
        .ttd-container {
            display: flex;
            justify-content: flex-end; /* Diubah dari space-between menjadi flex-end agar ke kanan */
            margin-top: 20px;
        }
        
        .ttd {
            width: 40%; /* Lebar kolom tanda tangan */
            text-align: center;
        }
        /* ------------------------- */
        
        .ttd p {
            margin: 2px 0;
            font-size: 10pt;
        }
        
        .ttd .jabatan {
            font-weight: bold;
            margin-top: 8px;
        }
        
        .ttd .nama {
            margin-top: 20px;
            text-decoration: underline;
        }
        
        .ttd .nip {
            margin-top: 3px;
        }
        
        @media print {
            body {
                margin: 0;
            }
            
            tr:hover {
                background-color: transparent;
            }
            
            /* Pastikan CSS print juga menggunakan lebar yang sama */
            th:nth-child(1), td:nth-child(1) { width: 3% !important; }
            th:nth-child(2), td:nth-child(2) { width: 15% !important; }
            th:nth-child(3), td:nth-child(3) { width: 10% !important; }
            th:nth-child(4), td:nth-child(4) { width: 6% !important; }
            th:nth-child(5), td:nth-child(5) { width: 4% !important; }
            th:nth-child(6), td:nth-child(6) { width: 6% !important; }
            th:nth-child(7), td:nth-child(7) { width: 12% !important; }
            th:nth-child(8), td:nth-child(8) { width: 20% !important; }
            th:nth-child(9), td:nth-child(9) { width: 6% !important; }
            th:nth-child(10), td:nth-child(10) { width: 15% !important; }
        }
    </style>
</head>
<body>
    <div class="kop-surat">
        <div class="logo-container">
            <img src="../assets/images/logo_baritoselatan.png" alt="Logo Pemerintah Kabupaten Barito Selatan">
        </div>
        <div class="kop-content">
            <h1>PEMERINTAH KABUPATEN BARITO SELATAN</h1>
            <h2>KECAMATAN DUSUN UTARA</h2>
            <h2>DESA MAJUNDRE</h2>
            <div class="alamat">Jl. Desa RT IV RW II Kode Pos 73752 </div>
        </div>
    </div>
    
    <div class="judul-laporan">
        <h3>Laporan Bulanan Surat Keterangan</h3>
        <h3>Bulan <?php echo $nama_bulan[$bulan_filter]; ?> Tahun <?php echo $tahun_filter; ?></h3>
    </div>
    
    <div class="info-laporan">
        <div class="nomor">
            Nomor: LAP-SRT/<?php echo $bulan_filter; ?>/<?php echo substr($tahun_filter, -2); ?>/01
        </div>
        <div class="tanggal">
            Dibuat: <?php echo $tanggal_ttd; ?>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>NIK</th>
                <th>Tgl Lahir</th>
                <th>JK</th>
                <th>Agama</th>
                <th>No KK</th>
                <th>Jenis Surat</th>
                <th>Tanggal</th>
                <th>Kepala Keluarga</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($row['nama_penduduk']); ?></td>
                        <td><?php echo htmlspecialchars($row['nik']); ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['tanggal_lahir'])); ?></td>
                        <td><?php echo $row['jenis_kelamin'] == 'L' ? 'L' : 'P'; ?></td>
                        <td><?php echo htmlspecialchars($row['agama']); ?></td>
                        <td><?php echo htmlspecialchars($row['no_kk']); ?></td>
                        <td><?php echo $row['jenis_surat'] == 'tidak_mampu' ? 'Surat Keterangan Tidak Mampu' : 'Surat Keterangan Domisili'; ?></td>
                        <td><?php echo date('d-m-Y', strtotime($row['tanggal_pengajuan'])); ?></td>
                        <td><?php echo htmlspecialchars($row['kepala_keluarga']); ?></td>
                    </tr>
                <?php endwhile;
            } else { ?>
                <tr>
                    <td colspan="10" class="no-data">Tidak ada data surat yang dibuat pada bulan <?php echo $nama_bulan[$bulan_filter] . ' ' . $tahun_filter; ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    
    <div class="ttd-container">
        <div class="ttd">
            <p>MANJUNDRE, <?php echo $tanggal_ttd; ?></p>
            <p class="jabatan">KEPALA DESA MAJUNDRE</p>
            <p class="nama">&nbsp;</p>
            <p class="nama">_________________________</p>
          
        </div>
    </div>
    
    <script>
        // Auto print when page loads
        window.onload = function() {
            window.print();
            // Optional: close window after printing
            setTimeout(function() {
                window.close();
            }, 500);
        };
    </script>
</body>
</html>