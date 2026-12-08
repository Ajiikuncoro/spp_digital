<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$pesan = '';
$sukses = '';
$otpSimulasi = '';
$resetSession = $_SESSION['reset_otp'] ?? null;
$targetUsername = $resetSession['username'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'kirim_otp') {
        $username = trim($_POST['username'] ?? '');
        $targetUsername = $username;

        if ($username === '') {
            $pesan = "Username atau NIS wajib diisi untuk mengirim kode OTP.";
        } else {
            $stmt = mysqli_prepare($koneksi, "SELECT id_user, nama, username FROM user WHERE username = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $username);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $userFound = mysqli_fetch_assoc($res);
                mysqli_stmt_close($stmt);

                if (!$userFound) {
                    $pesan = "Akun dengan Username / NIS tersebut tidak ditemukan.";
                } else {
                    $kodeOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $_SESSION['reset_otp'] = [
                        'username' => $userFound['username'],
                        'code'     => $kodeOtp,
                        'expires'  => time() + 300,
                    ];
                    $resetSession = $_SESSION['reset_otp'];
                    $otpSimulasi = $kodeOtp;
                    $sukses = "Kode OTP 6 digit berhasil dibuat untuk akun " . htmlspecialchars($userFound['username']) . " (berlaku 5 menit).";
                }
            } else {
                $pesan = "Terjadi kesalahan pada server. Silakan coba lagi.";
            }
        }
    } elseif ($aksi === 'reset_sandi') {
        $otpInput = preg_replace('/\D/', '', $_POST['otp'] ?? '');
        $sandiBaru = $_POST['sandi_baru'] ?? '';
        $konfirmasi = $_POST['konfirmasi_sandi'] ?? '';

        if (!$resetSession) {
            $pesan = "Silakan minta kode OTP terlebih dahulu.";
        } elseif (time() > ($resetSession['expires'] ?? 0)) {
            unset($_SESSION['reset_otp']);
            $resetSession = null;
            $pesan = "Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.";
        } elseif (strlen($otpInput) !== 6) {
            $pesan = "Kode OTP harus terdiri dari 6 digit angka.";
        } elseif ($otpInput !== $resetSession['code']) {
            $pesan = "Kode OTP tidak sesuai. Periksa kembali kode yang Anda masukkan.";
        } elseif (strlen($sandiBaru) < 8) {
            $pesan = "Kata sandi baru minimal 8 karakter.";
        } elseif ($sandiBaru !== $konfirmasi) {
            $pesan = "Konfirmasi kata sandi tidak cocok.";
        } else {
            $hashBaru = md5($sandiBaru);
            $uname = $resetSession['username'];
            $stmt = mysqli_prepare($koneksi, "UPDATE user SET password = ? WHERE username = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ss", $hashBaru, $uname);
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    unset($_SESSION['reset_otp']);
                    header("Location: login.php?reset=ok");
                    exit;
                }
                mysqli_stmt_close($stmt);
            }
            $pesan = "Gagal memperbarui kata sandi. Silakan coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - Sistem Pembayaran SPP Digital</title>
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
            max-width: 450px;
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
            margin-bottom: 18px;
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
            margin-bottom: 6px;
        }

        .login-subheading {
            font-size: 0.88rem;
            color: var(--spp-text-muted);
            margin-bottom: 20px;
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

        .otp-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 8px;
        }

        .otp-box {
            height: 48px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 700;
            border: 1px solid var(--spp-border);
            border-radius: 10px;
            background-color: #ffffff;
            color: var(--spp-text-dark);
        }

        .otp-box:focus {
            outline: none;
            border-color: var(--spp-green-dark);
            box-shadow: 0 0 0 0.2rem rgba(31, 71, 46, 0.14);
        }

        .otp-sim-box {
            background-color: var(--spp-green-tint);
            border: 1px dashed var(--spp-green-mid);
            color: var(--spp-green-dark);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.86rem;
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
    <!-- Panel Kiri -->
    <div class="brand-panel">
        <div class="brand-circle-tr"></div>
        <div class="brand-circle-bl"></div>
        <div class="spp-badge">SPP</div>
        <h1 class="brand-title">Sistem Pembayaran SPP Digital</h1>
        <p class="brand-subtitle">Portal Tagihan &amp; Pembayaran Sekolah</p>
        <div class="gold-divider"></div>
    </div>

    <!-- Panel Kanan: Lupa Kata Sandi -->
    <div class="form-panel">
        <div class="login-box">
            <a href="login.php" class="back-pill">&larr; Kembali ke Login</a>

            <h2 class="login-heading">Lupa Kata Sandi?</h2>
            <p class="login-subheading">
                Masukkan NISN / NIP terdaftar. Kami akan mengirim kode verifikasi ke nomor WhatsApp yang terdaftar.
            </p>

            <?php if ($pesan !== '') { ?>
                <div class="alert alert-danger py-2 px-3 small rounded-3" role="alert">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>

            <?php if ($sukses !== '') { ?>
                <div class="alert alert-success py-2 px-3 small rounded-3" role="alert">
                    <?php echo $sukses; ?>
                </div>
            <?php } ?>

            <?php if ($otpSimulasi !== '') { ?>
                <div class="otp-sim-box mb-3">
                    <strong>Simulasi OTP Lokal:</strong> Gunakan kode <span class="fw-bold fs-6 tracking-wide"><?php echo htmlspecialchars($otpSimulasi); ?></span> pada kolom di bawah ini.
                </div>
            <?php } ?>

            <!-- Langkah 1: Kirim OTP -->
            <form method="POST" class="needs-validation mb-4" novalidate>
                <input type="hidden" name="aksi" value="kirim_otp">
                <div class="mb-3">
                    <label for="username" class="form-label-custom">NISN / NIP / Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control form-control-spp"
                        placeholder="Contoh: 20231104"
                        value="<?php echo htmlspecialchars($targetUsername); ?>"
                        required
                    >
                    <div class="invalid-feedback">NISN / NIP / Username wajib diisi.</div>
                </div>
                <button type="submit" class="btn-spp-primary">Kirim Kode Verifikasi</button>
            </form>

            <!-- Langkah 2: Input OTP & Kata Sandi Baru -->
            <form method="POST" id="resetForm" class="needs-validation" novalidate>
                <input type="hidden" name="aksi" value="reset_sandi">
                <input type="hidden" name="otp" id="otpCombined" value="">

                <div class="mb-2">
                    <label class="form-label-custom">Kode Verifikasi (6 digit)</label>
                    <div class="otp-grid" id="otpGrid">
                        <?php for ($i = 0; $i < 6; $i++) { ?>
                            <input
                                type="text"
                                inputmode="numeric"
                                maxlength="1"
                                pattern="[0-9]"
                                class="otp-box"
                                aria-label="Digit OTP <?php echo $i + 1; ?>"
                                autocomplete="one-time-code"
                            >
                        <?php } ?>
                    </div>
                    <div class="small text-danger mt-1 d-none" id="otpError">Masukkan 6 digit kode OTP yang valid.</div>
                </div>

                <div class="small text-muted mb-3" id="resendTimerText">
                    <?php if ($resetSession) { ?>
                        Kirim ulang kode dalam <strong id="countdownVal">00:45</strong>
                    <?php } else { ?>
                        Belum menerima kode? Klik <strong>Kirim Kode Verifikasi</strong> di atas.
                    <?php } ?>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label for="sandiBaru" class="form-label-custom">Kata Sandi Baru</label>
                        <input
                            type="password"
                            id="sandiBaru"
                            name="sandi_baru"
                            class="form-control form-control-spp"
                            placeholder="Minimal 8 karakter"
                            minlength="8"
                            required
                        >
                        <div class="invalid-feedback">Minimal 8 karakter.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="konfirmasiSandi" class="form-label-custom">Konfirmasi</label>
                        <input
                            type="password"
                            id="konfirmasiSandi"
                            name="konfirmasi_sandi"
                            class="form-control form-control-spp"
                            placeholder="Ulangi kata sandi"
                            minlength="8"
                            required
                        >
                        <div class="invalid-feedback" id="konfirmasiFeedback">Konfirmasi kata sandi wajib cocok.</div>
                    </div>
                </div>

                <button type="submit" class="btn-spp-primary">Simpan Kata Sandi Baru</button>
            </form>
        </div>
    </div>
</div>

<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
    const otpBoxes = Array.from(document.querySelectorAll('.otp-box'));
    const otpCombined = document.getElementById('otpCombined');
    const otpError = document.getElementById('otpError');

    function syncOtp() {
        otpCombined.value = otpBoxes.map((b) => b.value).join('');
    }

    otpBoxes.forEach((box, idx) => {
        box.addEventListener('input', (e) => {
            const digits = e.target.value.replace(/\D/g, '');
            e.target.value = digits.slice(-1);
            syncOtp();
            if (digits && idx < otpBoxes.length - 1) {
                otpBoxes[idx + 1].focus();
            }
            if (otpCombined.value.length === 6) {
                otpError.classList.add('d-none');
            }
        });

        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && idx > 0) {
                otpBoxes[idx - 1].focus();
            }
        });

        box.addEventListener('paste', (e) => {
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
            if (pasted.length > 0) {
                e.preventDefault();
                for (let i = 0; i < otpBoxes.length; i++) {
                    otpBoxes[i].value = pasted[i] || '';
                }
                syncOtp();
                const nextIndex = Math.min(pasted.length, otpBoxes.length - 1);
                otpBoxes[nextIndex].focus();
            }
        });
    });

    const resetForm = document.getElementById('resetForm');
    const sandiBaru = document.getElementById('sandiBaru');
    const konfirmasiSandi = document.getElementById('konfirmasiSandi');
    const konfirmasiFeedback = document.getElementById('konfirmasiFeedback');

    function checkMatch() {
        if (konfirmasiSandi.value !== '' && sandiBaru.value !== konfirmasiSandi.value) {
            konfirmasiSandi.setCustomValidity('Kata sandi tidak cocok');
            konfirmasiFeedback.textContent = 'Konfirmasi kata sandi tidak cocok.';
        } else {
            konfirmasiSandi.setCustomValidity('');
            konfirmasiFeedback.textContent = 'Konfirmasi kata sandi wajib diisi (minimal 6 karakter).';
        }
    }

    sandiBaru.addEventListener('input', checkMatch);
    konfirmasiSandi.addEventListener('input', checkMatch);

    const countdownEl = document.getElementById('countdownVal');
    if (countdownEl) {
        let secs = 45;
        const timer = setInterval(() => {
            secs--;
            if (secs <= 0) {
                clearInterval(timer);
                document.getElementById('resendTimerText').innerHTML = 'Belum menerima kode? Klik <strong>Kirim Kode Verifikasi</strong> di atas.';
            } else {
                countdownEl.textContent = '00:' + String(secs).padStart(2, '0');
            }
        }, 1000);
    }

    document.querySelectorAll('.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.id === 'resetForm') {
                syncOtp();
                checkMatch();
                if (otpCombined.value.length !== 6) {
                    otpError.classList.remove('d-none');
                    event.preventDefault();
                    event.stopPropagation();
                } else {
                    otpError.classList.add('d-none');
                }
            }
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
</script>
</body>
</html>
