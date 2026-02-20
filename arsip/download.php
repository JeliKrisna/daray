<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}

include '../config/database.php';

// Cek apakah parameter id_arsip ada
if (!isset($_GET['id'])) {
    die("ID arsip tidak ditemukan");
}

$id_arsip = $_GET['id'];

// Ambil informasi file dari database
$stmt = $conn->prepare("SELECT a.file_path, s.jenis_surat, p.nama as nama_penduduk, p.nik FROM arsip a JOIN surat s ON a.id_surat = s.id_surat JOIN penduduk p ON s.id_penduduk = p.id_penduduk WHERE a.id_arsip = ?");
$stmt->bind_param("i", $id_arsip);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Arsip tidak ditemukan");
}

$row = $result->fetch_assoc();
$file_path = $row['file_path']; // Path relatif dari root proyek
$jenis_surat = $row['jenis_surat'];
$nama_penduduk = $row['nama_penduduk'];
$nik = $row['nik'];

// Konversi path relatif ke path absolut
$base_path = $_SERVER['DOCUMENT_ROOT']; // Path absolut root proyek
$full_path = $base_path . $file_path; // Perhatikan: tidak menggunakan tambahan slash karena path sudah diawali slash

// Cek apakah file ada di server
if (!file_exists($full_path)) {
    die("File tidak ditemukan di server: " . $full_path);
}

// Dapatkan informasi file
$file_info = pathinfo($full_path);
$file_extension = strtolower($file_info['extension']);
$file_size = filesize($full_path);

// Buat nama file yang bersih untuk download
$nama_bersih = preg_replace('/[^a-zA-Z0-9\s]/', '', $nama_penduduk);
$nama_bersih = str_replace(' ', '_', $nama_bersih);
$jenis_surat_text = $jenis_surat == 'tidak_mampu' ? 'Surat_Keterangan_Tidak_Mampu' : 'Surat_Keterangan_Domisili';
$download_name = $jenis_surat_text . '_' . $nama_bersih . '_' . $nik . '.' . $file_extension;

// Set header untuk download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $download_name . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $file_size);

// Bersihkan output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Baca file dan kirim ke output
readfile($full_path);
exit;
?>