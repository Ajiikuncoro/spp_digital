<?php
mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect("localhost", "root", "", "db_spp");

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
mysqli_set_charset($koneksi, "utf8mb4");
require_once __DIR__ . '/init_schema.php';
?>
