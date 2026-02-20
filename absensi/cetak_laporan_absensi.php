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

// Filter bulan dan tahun dengan validasi sederhana agar aman
 $bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('m');
 $tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

// Validasi range bulan (1-12) agar tidak error di fungsi tanggal
if ($bulan < 1) $bulan = 1;
if ($bulan > 12) $bulan = 12;

// Mendapatkan jumlah hari dalam bulan tersebut
if (function_exists('cal_days_in_month')) {
    $jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
} else {
    // Fallback jika cal_days_in_month mati
    $jumlah_hari = date('t', mktime(0, 0, 0, $bulan, 1, $tahun));
}

// Query untuk mendapatkan semua pegawai aktif
 $query_pegawai = "SELECT * FROM pegawai WHERE status = 'aktif' ORDER BY nama ASC";
 $result_pegawai = $conn->query($query_pegawai);

 $pegawai_list = [];
if ($result_pegawai) {
    while ($row = $result_pegawai->fetch_assoc()) {
        $pegawai_list[] = $row;
    }
}

// Query untuk mendapatkan data absensi berdasarkan filter
 $query = "SELECT a.*, p.nama, p.jabatan 
          FROM absensi a 
          JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
          WHERE MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ?
          ORDER BY a.tanggal ASC";

 $stmt = $conn->prepare($query);
if ($stmt) {
    $stmt->bind_param("ii", $bulan, $tahun);
    $stmt->execute();
    $result = $stmt->get_result();

    // Menyimpan data absensi dalam array multidimensi
    $data_absensi = [];
    while ($row = $result->fetch_assoc()) {
        $tanggal = date('j', strtotime($row['tanggal'])); // Mendapatkan tanggal tanpa leading zero (1-31)
        $id_pegawai = $row['id_pegawai'];
        // Simpan status kehadiran
        $data_absensi[$id_pegawai][$tanggal] = $row['status_kehadiran'];
    }
    $stmt->close();
} else {
    $data_absensi = [];
}

// Query untuk mendapatkan data izin berdasarkan filter
 $query_izin = "SELECT i.*, p.nama, p.jabatan 
               FROM izin i 
               JOIN pegawai p ON i.id_pegawai = p.id_pegawai 
               WHERE (MONTH(i.tanggal_mulai) = ? AND YEAR(i.tanggal_mulai) = ?) 
                  OR (MONTH(i.tanggal_selesai) = ? AND YEAR(i.tanggal_selesai) = ?)
               ORDER BY i.tanggal_mulai ASC";

 $stmt_izin = $conn->prepare($query_izin);
 $data_izin = [];

if ($stmt_izin) {
    $stmt_izin->bind_param("iiii", $bulan, $tahun, $bulan, $tahun);
    $stmt_izin->execute();
    $result_izin = $stmt_izin->get_result();

    // Menyimpan data izin dalam array multidimensi
    while ($row = $result_izin->fetch_assoc()) {
        $id_pegawai = $row['id_pegawai'];
        $jenis_izin = $row['jenis_izin'];
        
        // Pastikan tanggal valid
        if (!empty($row['tanggal_mulai']) && !empty($row['tanggal_selesai'])) {
            try {
                // Mendapatkan rentang tanggal izin
                $tgl_mulai = new DateTime($row['tanggal_mulai']);
                $tgl_selesai = new DateTime($row['tanggal_selesai']);
                
                // Menambahkan setiap tanggal dalam rentang izin
                while ($tgl_mulai <= $tgl_selesai) {
                    if ($tgl_mulai->format('m') == $bulan && $tgl_mulai->format('Y') == $tahun) {
                        $tanggal_izin = $tgl_mulai->format('j'); // Mendapatkan tanggal tanpa leading zero
                        $data_izin[$id_pegawai][$tanggal_izin] = $jenis_izin;
                    }
                    $tgl_mulai->modify('+1 day');
                }
            } catch (Exception $e) {
                // Abaikan error format tanggal
            }
        }
    }
    $stmt_izin->close();
}

// Menggabungkan data absensi dan izin
 $data_gabungan = [];
foreach ($pegawai_list as $pegawai) {
    $id_pegawai = $pegawai['id_pegawai'];
    $data_gabungan[$id_pegawai] = [
        'nama' => $pegawai['nama'],
        'jabatan' => $pegawai['jabatan'],
        'data_harian' => []
    ];
    
    // Mengisi data untuk setiap hari dalam bulan
    for ($hari = 1; $hari <= $jumlah_hari; $hari++) {
        // Prioritaskan data izin jika ada
        $status = '';
        if (isset($data_izin[$id_pegawai][$hari])) {
            $status = $data_izin[$id_pegawai][$hari];
        } elseif (isset($data_absensi[$id_pegawai][$hari])) {
            $status = $data_absensi[$id_pegawai][$hari];
        }
        
        $data_gabungan[$id_pegawai]['data_harian'][$hari] = $status;
    }
}

// Hitung statistik
 $total_hadir = 0;
 $total_izin = 0;
 $total_sakit = 0;
 $total_cuti = 0;
 $total_alpha = 0;

foreach ($data_gabungan as $pegawai) {
    if (isset($pegawai['data_harian']) && is_array($pegawai['data_harian'])) {
        foreach ($pegawai['data_harian'] as $status) {
            // Normalisasi string status ke lowercase untuk perbandingan
            $status_lower = strtolower($status);
            
            if ($status_lower == 'hadir') {
                $total_hadir++;
            } elseif ($status_lower == 'izin') {
                $total_izin++;
            } elseif ($status_lower == 'sakit') {
                $total_sakit++;
            } elseif ($status_lower == 'cuti') {
                $total_cuti++;
            } elseif ($status_lower == 'alpha' || $status_lower == 'alpa') {
                $total_alpha++;
            }
        }
    }
}

 $total_pegawai = count($pegawai_list);
 $total_absensi = $total_hadir + $total_izin + $total_sakit + $total_cuti + $total_alpha;
 $persentase_kehadiran = $total_absensi > 0 ? round(($total_hadir / $total_absensi) * 100, 2) : 0;

// Nama bulan dalam bahasa Indonesia
 $nama_bulan = array(
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
);

// Format tanggal untuk tanda tangan
 $tanggal_ttd = date('d') . ' ' . $nama_bulan[date('m')] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Absensi</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 5mm 5mm 5mm 5mm;
        }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8pt;
            margin: 0;
            padding: 0;
            line-height: 1.1;
            color: #000;
        }
        
        .kop-surat {
            text-align: center;
            margin-bottom: 5px;
            border-bottom: 1px solid #000;
            padding-bottom: 5px;
            position: relative;
        }
        
        .logo-container {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .logo-container img {
            max-width: 35px;
            max-height: 35px;
        }
        
        .kop-content {
            display: inline-block;
            width: calc(100% - 50px);
        }
        
        .kop-surat h1 { font-size: 12pt; font-weight: bold; margin: 1px 0; }
        .kop-surat h2 { font-size: 9pt; font-weight: bold; margin: 1px 0; }
        .kop-surat h3 { font-size: 8pt; font-weight: normal; margin: 1px 0; font-style: italic; }
        .kop-surat .alamat { font-size: 8pt; margin: 1px 0; }
        
        .judul-laporan { text-align: center; margin: 8px 0; }
        .judul-laporan h3 { font-size: 10pt; font-weight: bold; margin: 2px 0; text-transform: uppercase; }
        
        .info-laporan { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 8pt; }
        .info-laporan div { flex: 1; }
        .info-laporan .nomor { text-align: left; }
        .info-laporan .tanggal { text-align: right; }
        
        .table-container { overflow-x: auto; margin-bottom: 8px; }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7pt;
            table-layout: fixed;
        }
        
        th, td {
            border: 1px solid #000;
            padding: 2px 1px;
            text-align: center;
            vertical-align: middle;
            height: auto;
            min-height: 15px;
            word-wrap: break-word;
        }
        
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            font-size: 6.5pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            height: 20px;
        }
        
        th.nama-col { width: 80px; }
        th.jabatan-col { width: 80px; }
        th.hari-col { width: 22px; }
        
        td.nama-col { text-align: left; }
        td.jabatan-col { text-align: left; }
        
        .status-hadir { background-color: #d4edda; color: #155724; }
        .status-izin { background-color: #fff3cd; color: #856404; }
        .status-sakit { background-color: #e2e3e5; color: #383d41; }
        .status-cuti { background-color: #d1ecf1; color: #0c5460; }
        .status-alpha { background-color: #f8d7da; color: #721c24; }
        
        tr { page-break-inside: avoid; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        
        .no-data { text-align: center; font-style: italic; padding: 5px; background-color: #f9f9f9; }
        
        .statistik-text { margin: 8px 0; font-size: 8pt; }
        .statistik-item { display: flex; margin-bottom: 3px; }
        .statistik-label { width: 160px; font-weight: bold; }
        .statistik-value { flex: 1; }
        
        /* --- PERUBAHAN DI SINI --- */
        .ttd-container {
            display: flex;
            justify-content: flex-end; /* Diubah dari space-between menjadi flex-end agar ke kanan */
            margin-top: 10px;
        }
        
        .ttd {
            width: 40%; /* Lebar kolom tanda tangan */
            text-align: center;
        }
        /* ------------------------- */
        
        .ttd p { margin: 1px 0; font-size: 8pt; }
        .ttd .jabatan { font-weight: bold; margin-top: 5px; }
        .ttd .nama { margin-top: 10px; text-decoration: underline; }
        .ttd .nip { margin-top: 2px; }
        
        @media print {
            body { margin: 0; }
            tr:hover { background-color: transparent; }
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
        <h3>Laporan Bulanan Absensi Pegawai</h3>
        <h3>Bulan <?php echo $nama_bulan[str_pad($bulan, 2, '0', STR_PAD_LEFT)]; ?> Tahun <?php echo $tahun; ?></h3>
    </div>
    
    <div class="info-laporan">
        <div class="nomor">
            Nomor: LAP-ABS/<?php echo $bulan; ?>/<?php echo substr($tahun, -2); ?>/01
        </div>
        <div class="tanggal">
            Dibuat: <?php echo $tanggal_ttd; ?>
        </div>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th class="nama-col">No</th>
                    <th class="nama-col">Nama</th>
                    <th class="jabatan-col">Jabatan</th>
                    <?php for ($hari = 1; $hari <= $jumlah_hari; $hari++): ?>
                        <th class="hari-col"><?php echo $hari; ?></th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if (count($data_gabungan) > 0) {
                    foreach ($data_gabungan as $pegawai): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td class="nama-col"><?php echo htmlspecialchars($pegawai['nama']); ?></td>
                            <td class="jabatan-col"><?php echo htmlspecialchars($pegawai['jabatan']); ?></td>
                            <?php for ($hari = 1; $hari <= $jumlah_hari; $hari++): ?>
                                <?php 
                                $status = $pegawai['data_harian'][$hari] ?? '';
                                $status_lower = strtolower($status);
                                ?>
                                <td class="<?php 
                                    if (!empty($status)) {
                                        if ($status_lower == 'hadir') echo 'status-hadir';
                                        elseif ($status_lower == 'izin') echo 'status-izin';
                                        elseif ($status_lower == 'sakit') echo 'status-sakit';
                                        elseif ($status_lower == 'cuti') echo 'status-cuti';
                                        elseif ($status_lower == 'alpha' || $status_lower == 'alpa') echo 'status-alpha';
                                    }
                                ?>">
                                    <?php 
                                    if (!empty($status)) {
                                        if ($status_lower == 'hadir') echo 'H';
                                        elseif ($status_lower == 'izin') echo 'I';
                                        elseif ($status_lower == 'sakit') echo 'S';
                                        elseif ($status_lower == 'cuti') echo 'C';
                                        elseif ($status_lower == 'alpha' || $status_lower == 'alpa') echo 'A';
                                        else echo ucfirst(substr($status, 0, 1));
                                    }
                                    ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach;
                } else { ?>
                    <tr>
                        <td colspan="<?php echo 3 + $jumlah_hari; ?>" class="no-data">Tidak ada data absensi pada bulan <?php echo $nama_bulan[str_pad($bulan, 2, '0', STR_PAD_LEFT)] . ' ' . $tahun; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    
    <div class="statistik-text">
        <div class="statistik-item">
            <div class="statistik-label">Total pegawai</div>
            <div class="statistik-value">: <?php echo $total_pegawai; ?></div>
        </div>
        <div class="statistik-item">
            <div class="statistik-label">Hadir</div>
            <div class="statistik-value">: <?php echo $total_hadir; ?></div>
        </div>
        <div class="statistik-item">
            <div class="statistik-label">Izin</div>
            <div class="statistik-value">: <?php echo $total_izin; ?></div>
        </div>
        <div class="statistik-item">
            <div class="statistik-label">Sakit</div>
            <div class="statistik-value">: <?php echo $total_sakit; ?></div>
        </div>
        <div class="statistik-item">
            <div class="statistik-label">Cuti</div>
            <div class="statistik-value">: <?php echo $total_cuti; ?></div>
        </div>
        <div class="statistik-item">
            <div class="statistik-label">Alpa</div>
            <div class="statistik-value">: <?php echo $total_alpha; ?></div>
        </div>
        <div class="statistik-item">
            <div class="statistik-label">Persentase Kehadiran</div>
            <div class="statistik-value">: <?php echo $persentase_kehadiran; ?>%</div>
        </div>
    </div>
    
    <div class="ttd-container">
        <div class="ttd">
            <p>Manjundre, <?php echo $tanggal_ttd; ?></p>
            <p class="jabatan">KEPALA DESA Majundre</p>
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