<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$oldUsername = $_COOKIE['spp_remember_user'] ?? '';
$rememberChecked = isset($_COOKIE['spp_remember_user']);
$pesan = '';
$sukses = '';

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $sukses = "Anda berhasil keluar dari sistem.";
} elseif (isset($_GET['reset']) && $_GET['reset'] === 'ok') {
    $sukses = "Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.";
} elseif (isset($_GET['daftar']) && $_GET['daftar'] === 'ok') {
    $sukses = "Pendaftaran berhasil! Silakan masuk menggunakan akun Anda.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $passwordRaw = $_POST['password'] ?? '';
    $rememberChecked = isset($_POST['ingat_sesi']);
    $oldUsername = $username;

    if ($username === '' || $passwordRaw === '') {
        $pesan = "NISN / NIP / Username dan Kata Sandi wajib diisi.";
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id_user, nama, username, password, role, no_wa, email, nis_terkait FROM user WHERE username = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $data = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if ($data && md5($passwordRaw) === $data['password']) {
                session_regenerate_id(true);
                $_SESSION['user'] = $data;

                if ($rememberChecked) {
                    $expire = time() + (60 * 60 * 24 * 7);
                    setcookie('spp_remember_user', $username, $expire, '/', '', false, true);
                    setcookie(session_name(), session_id(), $expire, '/', '', false, true);
                } else {
                    setcookie('spp_remember_user', '', time() - 3600, '/');
                }
                setcookie('spp_remember_role', '', time() - 3600, '/');

                header("Location: index.php");
                exit;
            } else {
                $pesan = "NISN / NIP / Username atau kata sandi tidak sesuai!";
            }
        } else {
            $pesan = "Terjadi kesalahan pada server. Silakan coba lagi.";
        }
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
            --spp-green-tint: #e9f2ed;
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
            margin-bottom: 4px;
        }

        .login-subheading {
            font-size: 0.9rem;
            color: var(--spp-text-muted);
            margin-bottom: 18px;
        }

        .role-selector {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 20px;
        }

        .role-tab {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            color: var(--spp-text-muted);
            border-radius: 10px;
            padding: 9px 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .role-tab:hover {
            border-color: var(--spp-green-mid);
            color: var(--spp-green-dark);
        }

        .role-tab.active {
            background-color: var(--spp-green-tint);
            border-color: var(--spp-green-dark);
            color: var(--spp-green-dark);
            box-shadow: 0 0 0 1px var(--spp-green-dark) inset;
        }

        .required-pill {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--spp-green-dark);
            background-color: var(--spp-green-tint);
            padding: 2px 8px;
            border-radius: 999px;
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

        .password-wrap {
            position: relative;
        }

        .password-wrap .form-control-spp {
            padding-right: 44px;
        }

        .btn-toggle-pass {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: var(--spp-text-muted);
            padding: 4px 6px;
            cursor: pointer;
            line-height: 1;
        }

        .btn-toggle-pass:hover {
            color: var(--spp-green-dark);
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
            <h2 class="login-heading mb-3">Masuk Portal</h2>

            <?php if ($sukses !== '') { ?>
                <div class="alert alert-success py-2 px-3 small rounded-3" role="alert">
                    <?php echo htmlspecialchars($sukses); ?>
                </div>
            <?php } ?>

            <?php if ($pesan !== '') { ?>
                <div class="alert alert-danger py-2 px-3 small rounded-3" role="alert">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="username" class="form-label-custom mb-0">NISN / NIP / Username</label>
                        <span class="required-pill">Wajib</span>
                    </div>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control form-control-spp"
                        placeholder="Format: 10 digit NISN atau NIP terdaftar"
                        value="<?php echo htmlspecialchars($oldUsername); ?>"
                        autocomplete="username"
                        required
                    >
                    <div class="invalid-feedback">NISN / NIP / Username wajib diisi.</div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label-custom mb-0">Kata Sandi / PIN</label>
                        <a href="lupa_sandi.php" class="forgot-link">Lupa Kata Sandi?</a>
                    </div>
                    <div class="password-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control form-control-spp"
                            placeholder="••••••••••"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="btn-toggle-pass" id="togglePassword" aria-label="Tampilkan kata sandi" title="Tampilkan / sembunyikan kata sandi">
                            <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                            </svg>
                        </button>
                    </div>
                    <div class="invalid-feedback d-none" id="passwordFeedback">Password wajib diisi.</div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="ingatSesi" name="ingat_sesi" <?php echo $rememberChecked ? 'checked' : ''; ?>>
                    <label class="form-check-label small text-muted" for="ingatSesi">
                        Simpan sesi perangkat ini
                    </label>
                </div>

                <button type="submit" class="btn-spp-primary mb-3">Masuk ke Sistem</button>

                <div class="row g-2">
                    <div class="col-6">
                        <button type="button" class="btn btn-spp-outline w-100" data-bs-toggle="modal" data-bs-target="#qrLoginModal">
                            Masuk via QR
                        </button>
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

<!-- Modal Masuk via QR -->
<div class="modal fade" id="qrLoginModal" tabindex="-1" aria-labelledby="qrLoginLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="qrLoginLabel">Masuk via QR</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center small text-muted">
                <div class="p-3 mb-2 border rounded-3 d-inline-block bg-light">
                    <svg xmlns="http://www.w3.org/2000/svg" width="96" height="96" fill="#1f472e" viewBox="0 0 16 16">
                        <path d="M2 2h2v2H2z"/>
                        <path d="M6 0v6H0V0zM5 1H1v4h4zM4 12H2v2h2z"/>
                        <path d="M6 10v6H0v-6zm-5 1v4h4v-4zm11-9h2v2h-2z"/>
                        <path d="M10 0v6h6V0zm5 1v4h-4V1zM8 1V0h1v2H8v2H7V1zm0 5V4h1v2zM6 8V7h1V6h1v2h1V7h5v1h-4v1H7V8zm0 0v1H2V8H1v1H0V7h3v1zm10 1h-1V7h1zm-1 0h-1v2h2v-1h-1zm-4 0h2v1h-1v1h-1zm2 3v-1h-1v1h-1v1H9v1h3v-2zm0 0h3v1h-2v1h-1zm-4-1v1h1v-2H7v1z"/>
                        <path d="M7 12h1v3h4v1H7zm9 2v2h-3v-1h2v-1z"/>
                    </svg>
                </div>
                <p class="mb-0">Pindai kode QR melalui aplikasi atau kartu pelajar digital sekolah untuk masuk cepat.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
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
                Jika mengalami kendala masuk akun atau lupa kata sandi, silakan hubungi bagian Tata Usaha / Bendahara sekolah pada jam operasional (Senin–Jumat, 07.30–15.00 WIB).
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
    const usernameInput = document.getElementById('username');

    // Toggle password visibility
    const passwordInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePassword');
    toggleBtn.addEventListener('click', () => {
        const isPass = passwordInput.type === 'password';
        passwordInput.type = isPass ? 'text' : 'password';
    });

    // Bootstrap form validation
    const form = document.querySelector('.needs-validation');
    const passwordFeedback = document.getElementById('passwordFeedback');
    form.addEventListener('submit', (event) => {
        usernameInput.value = usernameInput.value.trim();
        const passEmpty = passwordInput.value === '';
        if (passEmpty) {
            passwordFeedback.classList.remove('d-none');
            passwordInput.classList.add('is-invalid');
        } else {
            passwordFeedback.classList.add('d-none');
            passwordInput.classList.remove('is-invalid');
        }
        if (!form.checkValidity() || passEmpty) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
</script>
</body>
</html>
