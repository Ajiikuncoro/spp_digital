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
        :root {
            --spp-green-dark: #1f472e;
            --spp-green-mid: #27583a;
            --spp-green-soft: #366d4b;
            --spp-gold: #c89d42;
            --spp-bg: #f7f9f8;
            --spp-border: #dce3de;
        }

        body {
            background-color: var(--spp-bg);
            color: #16201a;
        }

        .navbar-spp {
            background: linear-gradient(90deg, var(--spp-green-dark) 0%, var(--spp-green-mid) 100%);
            border-bottom: 2px solid var(--spp-gold);
        }

        .card-spp {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            border-radius: 14px;
        }

        .badge-role-spp {
            background-color: #e9f0ec;
            color: var(--spp-green-dark);
            border: 1px solid #c5d5cc;
            font-weight: 600;
        }

        .btn-spp {
            background-color: var(--spp-green-dark);
            border-color: var(--spp-green-dark);
            color: #ffffff;
            border-radius: 10px;
            font-weight: 600;
            padding: 9px 16px;
        }

        .btn-spp:hover {
            background-color: var(--spp-green-soft);
            border-color: var(--spp-green-soft);
            color: #ffffff;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-spp">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">SPP Digital</a>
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
            <a class="btn btn-outline-light btn-sm rounded-3 px-3" href="logout.php">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4" style="max-width: 820px;">
    <div class="card card-spp shadow-sm">
        <div class="card-body p-4">
            <h3 class="card-title fw-bold mb-2">Selamat datang, <?php echo htmlspecialchars($user['nama']); ?></h3>
            <p class="text-muted mb-3">
                Role: <span class="badge badge-role-spp"><?php echo htmlspecialchars($user['role']); ?></span>
            </p>

            <?php if ($user['role'] === 'bendahara') { ?>
                <hr>
                <h5 class="fw-semibold mb-3">Menu Bendahara</h5>
                <div class="d-flex flex-wrap gap-2">
                    <a href="kelas.php" class="btn btn-spp">Data Kelas</a>
                    <a href="siswa.php" class="btn btn-spp">Data Siswa</a>
                    <a href="tagihan.php" class="btn btn-spp">Data Tagihan</a>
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