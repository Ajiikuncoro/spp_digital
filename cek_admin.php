<?php
// Dipanggil paling atas di setiap halaman khusus bendahara (yang merangkap administrator).
session_start();
include 'koneksi.php';
mysqli_report(MYSQLI_REPORT_OFF);   // error query dicek manual lewat mysqli_errno()

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['user']['role'] !== 'bendahara') {
    die("Akses ditolak. Halaman ini hanya untuk bendahara. <a href='index.php'>Kembali</a>");
}
?>
