<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($judul); ?> - SPP Digital</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .isi { padding: 24px 0; max-width: 1000px; }
        .form-tambah input, .form-tambah select { margin: 4px 6px 4px 0; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="index.php">SPP Digital</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin" aria-controls="navAdmin" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navAdmin">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="kelas.php">Data Kelas</a></li>
                <li class="nav-item"><a class="nav-link" href="siswa.php">Data Siswa</a></li>
                <li class="nav-item"><a class="nav-link" href="tagihan.php">Data Tagihan</a></li>
            </ul>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="container isi">
<h2 class="mb-3"><?php echo htmlspecialchars($judul); ?></h2>
<?php if ($pesan != "") {
    $kelas_alert = ($tipe === 'ok') ? 'alert-success' : 'alert-danger';
?>
    <div class="alert <?php echo $kelas_alert; ?>" role="alert">
        <?php echo htmlspecialchars($pesan); ?>
    </div>
<?php } ?>
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>