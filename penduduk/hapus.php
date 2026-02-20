<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
include '../config/database.php';

$id_penduduk = $_GET['id'];
$stmt = $conn->prepare("DELETE FROM penduduk WHERE id_penduduk = ?");
$stmt->bind_param("i", $id_penduduk);
$stmt->execute();

header('Location: /administrasi_desa/penduduk/penduduk.php');
exit();
?>