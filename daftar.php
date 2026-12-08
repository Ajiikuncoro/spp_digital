<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$allowedRoles = [
    'wali_murid' => 'Wali Murid',
    'siswa'      => 'Siswa',
];

$oldNama = '';
$oldUsername = '';
$selectedRole = 'wali_murid';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $passwordRaw = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $selectedRole = $_POST['role'] ?? 'wali_murid';

    // Role bendahara (admin) tidak boleh didaftarkan lewat form publik
    if (!array_key_exists($selectedRole, $allowedRoles)) {
        $selectedRole = 'wali_murid';
    }

    $oldNama = $nama;
    $oldUsername = $username;

    if ($nama === '' || $username === '' || $passwordRaw === '' || $konfirmasi === '') {
        $pesan = "Semua kolom wajib diisi.";
    } elseif (mb_strlen($nama) > 100) {
        $pesan = "Nama lengkap maksimal 100 karakter.";
    } elseif (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
        $pesan = "Username / NIS harus 3-50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung tanpa spasi).";
    } elseif (strlen($passwordRaw) < 6) {
        $pesan = "Password minimal 6 karakter.";
    } elseif ($passwordRaw !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak cocok.";
    } else {
        $cekStmt = mysqli_prepare($koneksi, "SELECT id_user FROM user WHERE username = ? LIMIT 1");
        if ($cekStmt) {
            mysqli_stmt_bind_param($cekStmt, "s", $username);
            mysqli_stmt_execute($cekStmt);
            $cekRes = mysqli_stmt_get_result($cekStmt);
            $exists = mysqli_fetch_assoc($cekRes);
            mysqli_stmt_close($cekStmt);

            if ($exists) {
                $pesan = "Username / NIS sudah terdaftar. Silakan gunakan yang lain atau login.";
            } else {
                $passwordHash = md5($passwordRaw);
                $stmt = mysqli_prepare($koneksi, "INSERT INTO user (nama, username, password, role) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "ssss", $nama, $username, $passwordHash, $selectedRole);
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header("Location: login.php?daftar=ok");
                        exit;
                    }
                    $errNo = mysqli_errno($koneksi);
                    mysqli_stmt_close($stmt);
                    $pesan = ($errNo === 1062)
                        ? "Username / NIS sudah terdaftar."
                        : "Pendaftaran gagal. Silakan coba lagi.";
                } else {
                    $pesan = "Terjadi kesalahan pada server. Silakan coba lagi.";
                }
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
    <title>Daftar Akun - Sistem Pembayaran SPP Digital</title>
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
            padding: 36px 28px;
        }

        .login-box {
            width: 100%;
            max-width: 440px;
        }

        .back-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: var(--spp-green-tint);
            color: var(--spp-green-dark);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 999px;
            text-decoration: none;
            margin-bottom: 16px;
            transition: background-color 0.15s ease;
        }

        .back-pill:hover {
            background-color: #dcebe2;
            color: var(--spp-green-dark);
        }

        .login-heading {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--spp-text-dark);
            margin-bottom: 4px;
        }

        .login-subheading {
            font-size: 0.88rem;
            color: var(--spp-text-muted);
            margin-bottom: 18px;
        }

        .role-selector {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 18px;
        }

        .role-tab {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            color: var(--spp-text-muted);
            border-radius: 10px;
            padding: 9px 10px;
            font-size: 0.86rem;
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

        .form-label-custom {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--spp-text-dark);
            margin-bottom: 6px;
        }

        .form-control-spp {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.94rem;
            color: var(--spp-text-dark);
        }

        .form-control-spp:focus {
            background-color: #ffffff;
            border-color: var(--spp-green-mid);
            box-shadow: 0 0 0 0.2rem rgba(31, 71, 46, 0.14);
        }

        .btn-spp-primary {
            background-color: var(--spp-green-dark);
            border: 1px solid var(--spp-green-dark);
            color: #ffffff;
            border-radius: 10px;
            padding: 11px 16px;
            font-weight: 600;
            font-size: 0.95rem;
            width: 100%;
            transition: background-color 0.15s ease;
        }

        .btn-spp-primary:hover,
        .btn-spp-primary:focus {
            background-color: var(--spp-green-soft);
            border-color: var(--spp-green-soft);
            color: #ffffff;
        }

        .helper-footer {
            font-size: 0.83rem;
            color: var(--spp-text-muted);
            text-align: center;
            margin-top: 20px;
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
    <div class="brand-panel">
        <div class="brand-circle-tr"></div>
        <div class="brand-circle-bl"></div>
        <div class="spp-badge">SPP</div>
        <h1 class="brand-title">Sistem Pembayaran SPP Digital</h1>
        <p class="brand-subtitle">Portal Tagihan &amp; Pembayaran Sekolah</p>
        <div class="gold-divider"></div>
    </div>

    <div class="form-panel">
        <div class="login-box">
            <a href="login.php" class="back-pill">&larr; Kembali ke Login</a>

            <h2 class="login-heading">Daftar Akun</h2>
            <p class="login-subheading">Buat akun untuk Wali Murid atau Siswa</p>

            <?php if ($pesan !== '') { ?>
                <div class="alert alert-danger py-2 px-3 small rounded-3" role="alert">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>

            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="role" id="selectedRole" value="<?php echo htmlspecialchars($selectedRole); ?>">

                <div class="role-selector" role="tablist" aria-label="Pilih peran">
                    <?php foreach ($allowedRoles as $roleKey => $roleLabel) { ?>
                        <button
                            type="button"
                            class="role-tab <?php echo ($selectedRole === $roleKey) ? 'active' : ''; ?>"
                            data-role="<?php echo htmlspecialchars($roleKey); ?>"
                        >
                            <?php echo htmlspecialchars($roleLabel); ?>
                        </button>
                    <?php } ?>
                </div>

                <div class="mb-3">
                    <label for="nama" class="form-label-custom">Nama Lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        class="form-control form-control-spp"
                        placeholder="Masukkan nama lengkap"
                        value="<?php echo htmlspecialchars($oldNama); ?>"
                        maxlength="100"
                        required
                    >
                    <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                </div>

                <div class="mb-3">
                    <label for="username" class="form-label-custom">Username / NIS</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control form-control-spp"
                        placeholder="Minimal 3 karakter tanpa spasi"
                        value="<?php echo htmlspecialchars($oldUsername); ?>"
                        pattern="[a-zA-Z0-9._-]{3,50}"
                        maxlength="50"
                        required
                    >
                    <div class="invalid-feedback">Gunakan 3–50 karakter (huruf, angka, titik, _ atau - tanpa spasi).</div>
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-sm-6">
                        <label for="password" class="form-label-custom">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control form-control-spp"
                            placeholder="Minimal 6 karakter"
                            minlength="6"
                            required
                        >
                        <div class="invalid-feedback">Password minimal 6 karakter.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="konfirmasiPassword" class="form-label-custom">Konfirmasi Password</label>
                        <input
                            type="password"
                            id="konfirmasiPassword"
                            name="konfirmasi_password"
                            class="form-control form-control-spp"
                            placeholder="Ulangi password"
                            minlength="6"
                            required
                        >
                        <div class="invalid-feedback" id="konfirmasiFeedback">Konfirmasi password wajib cocok.</div>
                    </div>
                </div>

                <button type="submit" class="btn-spp-primary">Daftar Sekarang</button>
            </form>

            <p class="helper-footer">
                Sudah punya akun? <a href="login.php" class="text-decoration-none fw-semibold" style="color: var(--spp-green-dark);">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
    const roleTabs = document.querySelectorAll('.role-tab');
    const selectedRoleInput = document.getElementById('selectedRole');

    roleTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            roleTabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            selectedRoleInput.value = tab.dataset.role;
        });
    });

    const passwordInput = document.getElementById('password');
    const konfirmasiInput = document.getElementById('konfirmasiPassword');
    const konfirmasiFeedback = document.getElementById('konfirmasiFeedback');

    function validatePasswordMatch() {
        if (konfirmasiInput.value !== '' && passwordInput.value !== konfirmasiInput.value) {
            konfirmasiInput.setCustomValidity('Password tidak cocok');
            konfirmasiFeedback.textContent = 'Konfirmasi password tidak cocok.';
        } else {
            konfirmasiInput.setCustomValidity('');
            konfirmasiFeedback.textContent = 'Konfirmasi password wajib diisi (minimal 6 karakter).';
        }
    }

    passwordInput.addEventListener('input', validatePasswordMatch);
    konfirmasiInput.addEventListener('input', validatePasswordMatch);

    const form = document.querySelector('.needs-validation');
    form.addEventListener('submit', (event) => {
        document.getElementById('nama').value = document.getElementById('nama').value.trim();
        document.getElementById('username').value = document.getElementById('username').value.trim();
        validatePasswordMatch();
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
</script>
</body>
</html>
