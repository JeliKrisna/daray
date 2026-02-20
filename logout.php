<?php
session_start();

// Simpan flag logged_out sementara
 $logged_out_flag = true;

// Hapus semua variabel session
 $_SESSION = array();

// Hapus session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Mulai session baru untuk menyimpan flag logged_out
session_start();
 $_SESSION['logged_out'] = $logged_out_flag;

// Redirect ke halaman login
header("Location: login.php");
exit();
?>