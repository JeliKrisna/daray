<?php
session_start();
if (!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Sesi habis, silakan login ulang']);
    exit();
}

// Sertakan file konfigurasi database
include '../config/database.php';

// Cek apakah ada file dan id_surat
if (!isset($_FILES['pdf_file']) || !isset($_POST['id_surat'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit();
}

 $id_surat = $_POST['id_surat'];
 $file_name = $_FILES['pdf_file']['name'];
 $file_tmp = $_FILES['pdf_file']['tmp_name'];
 $file_error = $_FILES['pdf_file']['error'];

// 1. Validasi Error Upload
if ($file_error !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Gagal upload file. Kode error: ' . $file_error]);
    exit();
}

// 2. Validasi Ekstensi File (Keamanan Tambahan)
 $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
if ($file_ext !== 'pdf') {
    echo json_encode(['success' => false, 'message' => 'Hanya file PDF yang diperbolehkan']);
    exit();
}

// 3. Persiapan Folder
 $arsip_dir = $_SERVER['DOCUMENT_ROOT'] . '/administrasi_desa/assets/arsip_files/data_arsip';
if (!file_exists($arsip_dir)) {
    mkdir($arsip_dir, 0777, true);
}

 $file_path_full = $arsip_dir . '/' . $file_name;
 $file_path_db = '/administrasi_desa/assets/arsip_files/data_arsip/' . $file_name;

// 4. Cek Data di Database (Apakah Update atau Insert?)
 $stmt = $conn->prepare("SELECT id_arsip, file_path FROM arsip WHERE id_surat = ?");
 $stmt->bind_param("i", $id_surat);
 $stmt->execute();
 $result = $stmt->get_result();

 $is_update = false;
 $old_file_path = '';

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $is_update = true;
    $old_file_path = $_SERVER['DOCUMENT_ROOT'] . $row['file_path'];
}

// 5. Proses Pindahkan File Baru
if (move_uploaded_file($file_tmp, $file_path_full)) {
    
    // Jika ini update, HAPUS file lama agar server tidak penuh
    if ($is_update && !empty($old_file_path)) {
        if (file_exists($old_file_path) && $old_file_path !== $file_path_full) {
            unlink($old_file_path); // Menghapus file lama
        }
    }

    // 6. Simpan/Update ke Database
    if ($is_update) {
        // Update entri yang sudah ada
        $stmt = $conn->prepare("UPDATE arsip SET file_path = ? WHERE id_surat = ?");
        $stmt->bind_param("si", $file_path_db, $id_surat);
        $action = "diupdate";
    } else {
        // Buat entri baru
        $stmt = $conn->prepare("INSERT INTO arsip (id_surat, file_path) VALUES (?, ?)");
        $stmt->bind_param("is", $id_surat, $file_path_db);
        $action = "disimpan";
    }
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'PDF berhasil ' . $action . '.',
            'file_name' => $file_name
        ]);
    } else {
        // Jika gagal simpan DB, hapus file yang sudah diupload agar tidak jadi sampah
        unlink($file_path_full);
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan ke database: ' . $conn->error]);
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal memindahkan file ke folder arsip. Cek izin tulis folder.']);
}
?>