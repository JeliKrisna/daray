<?php
session_start();
include 'config/database.php';

header('Content-Type: application/json');

 $response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    
    if (empty($email)) {
        $response['message'] = 'Email tidak boleh kosong!';
        echo json_encode($response);
        exit();
    }
    
    // Cek apakah email ada di database
    $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        
        // Generate token
        $token = bin2hex(random_bytes(32));
        
        // Set expiry time (24 jam dari sekarang)
        $expires_at = date('Y-m-d H:i:s', time() + 86400);
        
        // Hapus token lama jika ada
        $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        // Simpan token baru
        $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $token, $expires_at);
        $stmt->execute();
        
        // Dalam implementasi nyata, kirim email dengan link reset password
        // $reset_link = "http://yourdomain.com/reset_password.php?token=" . $token;
        // mail($email, "Reset Password", "Klik link berikut untuk reset password: " . $reset_link);
        
        // Untuk keperluan demo, kita hanya akan mengembalikan pesan sukses
        $response['success'] = true;
        $response['message'] = 'Link reset password telah dikirim ke email Anda. Silakan cek inbox Anda.';
    } else {
        // Untuk keamanan, beri pesan yang sama meskipun email tidak ditemukan
        $response['success'] = true;
        $response['message'] = 'Jika email Anda terdaftar di sistem, kami akan mengirimkan link reset password.';
    }
} else {
    $response['message'] = 'Metode permintaan tidak valid!';
}

echo json_encode($response);
?>