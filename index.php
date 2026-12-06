<?php
session_start();

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Utama - Sistem Pembayaran SPP Digital</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="index.php">SPP Digital</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama" aria-controls="navUtama" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navUtama">
            <?php if ($user['role'] === 'bendahara') { ?>
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="kelas.php">Data Kelas</a></li>
                    <li class="nav-item"><a class="nav-link" href="siswa.php">Data Siswa</a></li>
                    <li class="nav-item"><a class="nav-link" href="tagihan.php">Data Tagihan</a></li>
                </ul>
            <?php } else { ?>
                <div class="me-auto"></div>
            <?php } ?>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4" style="max-width: 800px;">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h3 class="card-title mb-2">Selamat datang, <?php echo htmlspecialchars($user['nama']); ?></h3>
            <p class="text-muted mb-3">
                Role: <span class="badge bg-secondary"><?php echo htmlspecialchars($user['role']); ?></span>
            </p>

            <?php if ($user['role'] === 'bendahara') { ?>
                <hr>
                <h5 class="mb-3">Menu Bendahara</h5>
                <div class="d-flex flex-wrap gap-2">
                    <a href="kelas.php" class="btn btn-primary">Data Kelas</a>
                    <a href="siswa.php" class="btn btn-primary">Data Siswa</a>
                    <a href="tagihan.php" class="btn btn-primary">Data Tagihan</a>
                </div>
            <?php } else { ?>
                <hr>
                <p class="mb-0">Anda berhasil masuk sebagai wali murid. Silakan gunakan tombol <strong>Logout</strong> di pojok kanan atas jika ingin keluar dari akun.</p>
            <?php } ?>
        </div>
    </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>