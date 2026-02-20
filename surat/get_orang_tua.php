<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Anda belum login']);
    exit();
}

include '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kk = isset($_POST['id_kk']) ? trim($_POST['id_kk']) : '';
    
    if (empty($id_kk)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'ID KK tidak boleh kosong']);
        exit();
    }
    
    // Ambil data ayah (Kepala Keluarga) dari tabel penduduk
    $query_ayah = "SELECT * FROM penduduk WHERE id_kk = ? AND hubungan_keluarga = 'Kepala Keluarga'";
    $stmt = $conn->prepare($query_ayah);
    $stmt->bind_param("i", $id_kk);
    $stmt->execute();
    $result_ayah = $stmt->get_result();
    
    // Ambil data ibu (Istri) dari tabel penduduk
    $query_ibu = "SELECT * FROM penduduk WHERE id_kk = ? AND hubungan_keluarga = 'Istri'";
    $stmt = $conn->prepare($query_ibu);
    $stmt->bind_param("i", $id_kk);
    $stmt->execute();
    $result_ibu = $stmt->get_result();
    
    if ($result_ayah->num_rows > 0 || $result_ibu->num_rows > 0) {
        $orang_tua = [];
        
        if ($result_ayah->num_rows > 0) {
            $orang_tua['ayah'] = $result_ayah->fetch_assoc();
        }
        
        if ($result_ibu->num_rows > 0) {
            $orang_tua['ibu'] = $result_ibu->fetch_assoc();
        }
        
        // Simpan data orang tua ke session
        $_SESSION['orang_tua'] = $orang_tua;
        
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Data orang tua tidak ditemukan']);
    }
    
    $stmt->close();
    $conn->close();
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Metode permintaan tidak valid']);
}
?>