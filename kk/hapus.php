<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

$id_kk = $_GET['id'];
$stmt = $conn->prepare("DELETE FROM kk WHERE id_kk = ?");
$stmt->bind_param("i", $id_kk);
$stmt->execute();

header('Location: /administrasi_desa/kk/kk.php');
exit();
?>