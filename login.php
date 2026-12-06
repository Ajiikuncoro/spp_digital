<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['username'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $query = mysqli_query($koneksi, "SELECT * FROM user WHERE username='$username' AND password='$password'");
    $jumlah = mysqli_num_rows($query);

    if ($jumlah > 0) {
        $data = mysqli_fetch_array($query);
        $_SESSION['user'] = $data;
        header("Location: index.php");
        exit;
    } else {
        $pesan = "Username atau password tidak sesuai!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pembayaran SPP Digital</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        :root {
            --spp-green-dark: #1f472e;
            --spp-green-mid: #27583a;
            --spp-green-soft: #366d4b;
            --spp-gold: #c89d42;
            --spp-bg-right: #f7f9f8;
            --spp-text-dark: #16201a;
            --spp-text-muted: #6c7870;
            --spp-border: #dce3de;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background-color: var(--spp-bg-right);
            color: var(--spp-text-dark);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
            flex-wrap: wrap;
        }

        .brand-panel {
            position: relative;
            overflow: hidden;
            background: linear-gradient(160deg, var(--spp-green-dark) 0%, var(--spp-green-mid) 100%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding: 48px 32px;
        }

        .brand-circle-tr {
            position: absolute;
            top: -55px;
            right: -45px;
            width: 210px;
            height: 210px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.06);
            pointer-events: none;
        }

        .brand-circle-bl {
            position: absolute;
            bottom: -75px;
            left: -55px;
            width: 240px;
            height: 240px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.06);
            pointer-events: none;
        }

        .spp-badge {
            position: relative;
            z-index: 1;
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background-color: #ffffff;
            color: var(--spp-green-dark);
            border: 3px solid var(--spp-gold);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.5rem;
            letter-spacing: 0.5px;
            margin-bottom: 22px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14);
        }

        .brand-title {
            position: relative;
            z-index: 1;
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .brand-subtitle {
            position: relative;
            z-index: 1;
            color: rgba(255, 255, 255, 0.82);
            font-size: 0.98rem;
            margin-bottom: 18px;
        }

        .gold-divider {
            position: relative;
            z-index: 1;
            width: 68px;
            height: 3px;
            border-radius: 99px;
            background-color: var(--spp-gold);
        }

        .form-panel {
            background-color: var(--spp-bg-right);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 28px;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
        }

        .login-heading {
            font-size: 1.85rem;
            font-weight: 700;
            color: var(--spp-text-dark);
            margin-bottom: 24px;
        }

        .form-label-custom {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--spp-text-dark);
            margin-bottom: 6px;
        }

        .form-control-spp {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 0.95rem;
            color: var(--spp-text-dark);
        }

        .form-control-spp:focus {
            background-color: #ffffff;
            border-color: var(--spp-green-mid);
            box-shadow: 0 0 0 0.2rem rgba(31, 71, 46, 0.14);
        }

        .forgot-link {
            font-size: 0.82rem;
            color: var(--spp-text-muted);
            text-decoration: none;
        }

        .forgot-link:hover {
            color: var(--spp-green-dark);
            text-decoration: underline;
        }

        .btn-spp-primary {
            background-color: var(--spp-green-dark);
            border: 1px solid var(--spp-green-dark);
            color: #ffffff;
            border-radius: 10px;
            padding: 11px 16px;
            font-weight: 600;
            font-size: 0.96rem;
            width: 100%;
            transition: background-color 0.15s ease;
        }

        .btn-spp-primary:hover,
        .btn-spp-primary:focus {
            background-color: var(--spp-green-soft);
            border-color: var(--spp-green-soft);
            color: #ffffff;
        }

        .btn-spp-outline {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            color: var(--spp-text-dark);
            border-radius: 10px;
            padding: 10px 14px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .btn-spp-outline:hover {
            background-color: #eef3f0;
            border-color: var(--spp-green-mid);
            color: var(--spp-green-dark);
        }

        .helper-footer {
            font-size: 0.83rem;
            color: var(--spp-text-muted);
            text-align: center;
            margin-top: 24px;
        }

        @media (min-width: 992px) {
            .brand-panel {
                width: 46%;
                min-height: 100vh;
            }
            .form-panel {
                width: 54%;
                min-height: 100vh;
            }
        }

        @media (max-width: 991.98px) {
            .brand-panel,
            .form-panel {
                width: 100%;
            }
            .brand-panel {
                padding: 36px 24px;
            }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <!-- Panel Kiri: Hijau Tua + Badge Emas -->
    <div class="brand-panel">
        <div class="brand-circle-tr"></div>
        <div class="brand-circle-bl"></div>
        <div class="spp-badge">SPP</div>
        <h1 class="brand-title">Sistem Pembayaran SPP Digital</h1>
        <p class="brand-subtitle">Portal Tagihan &amp; Pembayaran Sekolah</p>
        <div class="gold-divider"></div>
    </div>

    <!-- Panel Kanan: Form Masuk Portal -->
    <div class="form-panel">
        <div class="login-box">
            <h2 class="login-heading">Masuk Portal</h2>

            <?php if (isset($pesan)) { ?>
                <div class="alert alert-danger py-2 px-3 small" role="alert">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>

            <form method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label-custom">Username / NIS</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control form-control-spp"
                        placeholder="Masukkan Username atau NIS"
                        required
                    >
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label-custom mb-0">Password</label>
                        <a href="lupa_sandi.php" class="forgot-link">Lupa Kata Sandi?</a>
                    </div>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control form-control-spp"
                        placeholder="••••••••••"
                        required
                    >
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="ingatSesi" name="ingat_sesi">
                    <label class="form-check-label small text-muted" for="ingatSesi">
                        Simpan sesi perangkat ini
                    </label>
                </div>

                <button type="submit" class="btn-spp-primary mb-3">Masuk ke Sistem</button>

                <div class="row g-2">
                    <div class="col-6">
                        <a href="daftar.php" class="btn btn-spp-outline w-100">Daftar Akun</a>
                    </div>
                    <div class="col-6">
                        <button type="button" class="btn btn-spp-outline w-100" data-bs-toggle="modal" data-bs-target="#bantuanTuModal">
                            Bantuan TU
                        </button>
                    </div>
                </div>
            </form>

            <p class="helper-footer">
                Belum punya akun? <a href="daftar.php" class="text-decoration-none fw-semibold" style="color: var(--spp-green-dark);">Daftar</a> &bull; Butuh bantuan? Hubungi Tata Usaha sekolah.
            </p>
        </div>
    </div>
</div>

<!-- Modal Bantuan TU -->
<div class="modal fade" id="bantuanTuModal" tabindex="-1" aria-labelledby="bantuanTuLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bantuanTuLabel">Bantuan Tata Usaha</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Jika mengalami kendala masuk akun atau lupa kata sandi, silakan hubungi bagian Tata Usaha / Bendahara sekolah pada jam operasional.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>