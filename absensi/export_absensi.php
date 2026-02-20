<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

// Filter bulan dan tahun
 $bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
 $tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query untuk mendapatkan data surat berdasarkan filter
 $query = "SELECT s.*, p.nama as nama_penduduk, p.nik, k.no_kk, k.kepala_keluarga 
          FROM surat s 
          JOIN penduduk p ON s.id_penduduk = p.id_penduduk 
          JOIN kk k ON p.id_kk = k.id_kk
          WHERE MONTH(s.tanggal_pengajuan) = ? AND YEAR(s.tanggal_pengajuan) = ?
          ORDER BY s.tanggal_pengajuan DESC";

 $stmt = $conn->prepare($query);
 $stmt->bind_param("ii", $bulan, $tahun);
 $stmt->execute();
 $result = $stmt->get_result();

// Generate nomor laporan
 $nomor_laporan = "LAP-SRT/" . $bulan . "/" . $tahun;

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

// Format bulan dengan leading zero
 $bulan_formatted = str_pad($bulan, 2, '0', STR_PAD_LEFT);

// Header untuk download Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Surat_{$bulan}_{$tahun}.xls");

// Output HTML untuk Excel
echo "<html>";
echo "<head>";
echo "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=Windows-1252\">";
echo "<title>Laporan Surat</title>";
echo "<style>";
echo "body { 
    font-family: 'Times New Roman', Times, serif; 
    font-size: 12pt; 
    margin: 0;
    padding: 0;
    line-height: 1.5;
}";
echo ".container { 
    width: 210mm; 
    margin: 0 auto; 
    padding: 20mm 15mm; 
    box-sizing: border-box;
}";
echo "h1, h2, h3, h4 { 
    font-weight: bold; 
    text-align: center; 
    margin: 0;
    padding: 0;
}";
echo "h1 { font-size: 16pt; margin-bottom: 5px; }";
echo "h2 { font-size: 14pt; margin-bottom: 5px; }";
echo "h3 { font-size: 12pt; margin-bottom: 5px; }";
echo "h4 { font-size: 11pt; margin-bottom: 10px; }";
echo "table { 
    width: 100%; 
    border-collapse: collapse; 
    margin: 15px 0;
    font-size: 11pt;
}";
echo "th, td { 
    border: 1px solid black; 
    padding: 6px 8px; 
    text-align: left;
    vertical-align: top;
}";
echo "th { 
    background-color: #f2f2f2; 
    font-weight: bold;
    text-align: center;
}";
echo ".kop { 
    text-align: center; 
    margin-bottom: 25px;
    line-height: 1.2;
}";
echo ".kop p { 
    margin: 3px 0; 
    font-size: 11pt;
}";
echo ".kop h1 { 
    margin: 0; 
    font-size: 16pt;
    letter-spacing: 1px;
}";
echo ".kop h2 { 
    margin: 0; 
    font-size: 14pt;
    letter-spacing: 0.5px;
}";
echo ".kop h3 { 
    margin: 0; 
    font-size: 12pt;
    letter-spacing: 0.5px;
}";
echo ".garis-tebal { 
    border-top: 2px solid black; 
    border-bottom: 2px solid black; 
    margin: 8px 0;
    height: 1px;
}";
echo ".garis-tipis { 
    border-top: 1px solid black; 
    margin: 5px 0;
    height: 1px;
}";
echo ".info-laporan { 
    text-align: center; 
    margin-bottom: 20px;
    font-size: 11pt;
}";
echo ".ttd { 
    text-align: right; 
    margin-top: 40px;
    font-size: 11pt;
    line-height: 1.8;
}";
echo ".ttd p { 
    margin: 0; 
    padding: 0;
}";
echo ".ttd .nama-jabatan { 
    margin-top: 40px;
    font-weight: bold;
    text-decoration: underline;
    text-underline-offset: 3px;
}";
echo ".ttd .nama { 
    margin-top: 5px;
    font-weight: bold;
}";
echo ".ttd .nip { 
    margin-top: 2px;
}";
echo ".judul-tabel { 
    text-align: left; 
    margin: 20px 0 10px 0;
    font-weight: bold;
    font-size: 12pt;
    text-decoration: underline;
    text-underline-offset: 3px;
}";
echo ".no { text-align: center; width: 5%; }";
echo ".jenis-surat-col { width: 25%; }";
echo ".nama-col { width: 25%; }";
echo ".nik-col { width: 15%; }";
echo ".kk-col { width: 15%; }";
echo ".tanggal-col { width: 15%; }";
echo ".keterangan-col { width: 20%; }";
echo ".center { text-align: center; }";
echo ".right { text-align: right; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";

// Kop Surat
echo "<div class='kop'>";
echo "<h1>PEMERINTAH KABUPATEN BARITO SELATAN</h1>";
echo "<h2>KECAMATAN JENAMAS</h2>";
echo "<h3>KELURAHAN MANJUNDRE</h3>";
echo "<p>Jl. Desa Manjundre RT 001 RW 001 Kode Pos 73752</p>";
echo "<div class='garis-tebal'></div>";
echo "<h1>LAPORAN BULANAN SURAT</h1>";
echo "<div class='garis-tebal'></div>";
echo "</div>";

// Informasi Laporan
echo "<div class='info-laporan'>";
echo "<p><strong>Nomor Laporan : " . $nomor_laporan . "</strong></p>";
echo "<p><strong>Periode : " . $nama_bulan[$bulan_formatted] . " " . $tahun . "</strong></p>";
echo "<p><strong>Tanggal Cetak : " . date('d F Y') . "</strong></p>";
echo "</div>";

// Tabel Surat
echo "<div class='judul-tabel'>DATA SURAT</div>";
echo "<table>";
echo "<tr>";
echo "<th class='no'>No</th>";
echo "<th class='jenis-surat-col'>Jenis Surat</th>";
echo "<th class='nama-col'>Nama Pemohon</th>";
echo "<th class='nik-col'>NIK</th>";
echo "<th class='kk-col'>No. KK</th>";
echo "<th class='tanggal-col center'>Tanggal Pengajuan</th>";
echo "<th class='keterangan-col'>Keterangan</th>";
echo "</tr>";

// Function to format letter type
function formatJenisSurat($jenis_surat) {
    switch ($jenis_surat) {
        case 'domisili':
            return 'Surat Keterangan Domisili';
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
        default:
            return ucwords(str_replace('_', ' ', $jenis_surat));
    }
}

 $no = 1;
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td class='no center'>" . $no++ . "</td>";
    echo "<td class='jenis-surat-col'>" . formatJenisSurat($row['jenis_surat']) . "</td>";
    echo "<td class='nama-col'>" . $row['nama_penduduk'] . "</td>";
    echo "<td class='nik-col'>" . $row['nik'] . "</td>";
    echo "<td class='kk-col'>" . $row['no_kk'] . "</td>";
    echo "<td class='tanggal-col center'>" . date('d/m/Y', strtotime($row['tanggal_pengajuan'])) . "</td>";
    echo "<td class='keterangan-col'>" . ($row['keterangan'] ?? '-') . "</td>";
    echo "</tr>";
}

echo "</table>";

// Tanda Tangan
echo "<div class='ttd'>";
echo "<p>Mengetahui,</p>";
echo "<p class='nama-jabatan'>KEPALA KELURAHAN MANJUNDRE</p>";
echo "<p class='nama'>NURHAYATI, S.Sos</p>";
echo "<p class='nip'>NIP. 19760510 200501 1 001</p>";
echo "</div>";

echo "</div>"; // End container
echo "</body>";
echo "</html>";