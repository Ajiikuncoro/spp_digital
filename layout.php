<?php
if (!function_exists('spp_format_rp')) {
    function spp_format_rp(int|float $nominal): string
    {
        return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
    }
}

if (!function_exists('spp_inisial')) {
    function spp_inisial(string $nama): string
    {
        $parts = preg_split('/\s+/', trim($nama));
        $out = '';
        foreach ($parts as $p) {
            if ($p !== '') {
                $out .= mb_strtoupper(mb_substr($p, 0, 1));
            }
            if (mb_strlen($out) >= 2) {
                break;
            }
        }
        return $out !== '' ? $out : 'U';
    }
}

if (!function_exists('spp_get_siswa_for_user')) {
    function spp_get_siswa_for_user(mysqli $koneksi, array $user): ?array
    {
        $nisCandidate = trim((string) ($user['nis_terkait'] ?? ''));
        if ($nisCandidate === '') {
            $uname = trim((string) ($user['username'] ?? ''));
            $nisCandidate = preg_replace('/^siswa/i', '', $uname);
        }

        if ($nisCandidate !== '') {
            $stmt = mysqli_prepare($koneksi, "SELECT s.*, k.nama_kelas, k.tahun_ajaran FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.nis = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $nisCandidate);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $row = mysqli_fetch_assoc($res);
                mysqli_stmt_close($stmt);
                if ($row) {
                    return $row;
                }
            }
        }

        // Fallback: ambil siswa pertama agar tampilan tetap informatif pada akun baru
        $fallback = mysqli_query($koneksi, "SELECT s.*, k.nama_kelas, k.tahun_ajaran FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ORDER BY s.nis LIMIT 1");
        return $fallback ? mysqli_fetch_assoc($fallback) : null;
    }
}

if (!function_exists('spp_render_header')) {
    function spp_render_header(string $judul, string $backUrl = '', string $pesan = '', string $tipe = 'ok'): void
    {
        $user = $_SESSION['user'] ?? [];
        $role = $user['role'] ?? 'wali_murid';
        $halamanAktif = basename($_SERVER['PHP_SELF'] ?? '');

        $roleMeta = [
            'wali_murid' => ['label' => 'Wali Murid', 'badge' => 'W'],
            'siswa'      => ['label' => 'Siswa',      'badge' => 'S'],
            'bendahara'  => ['label' => 'Bendahara',  'badge' => 'B'],
        ];
        $meta = $roleMeta[$role] ?? $roleMeta['wali_murid'];

        if ($role === 'bendahara') {
            $menuItems = [
                ['url' => 'index.php',                'label' => 'Beranda',              'match' => ['index.php']],
                ['url' => 'monitoring_tunggakan.php', 'label' => 'Monitoring Tunggakan', 'match' => ['monitoring_tunggakan.php', 'detail_tunggakan.php']],
                ['url' => 'rekap_pembayaran.php',     'label' => 'Rekap Pembayaran',     'match' => ['rekap_pembayaran.php']],
                ['url' => 'laporan.php',              'label' => 'Laporan & Ekspor',     'match' => ['laporan.php']],
                ['url' => 'verifikasi_manual.php',    'label' => 'Verifikasi Manual',    'match' => ['verifikasi_manual.php']],
                ['url' => 'kelola_master.php',        'label' => 'Kelola Data Master',   'match' => ['kelola_master.php', 'kelas.php', 'siswa.php', 'tagihan.php']],
                ['url' => 'profil.php',               'label' => 'Profil',               'match' => ['profil.php']],
            ];
        } else {
            $menuItems = [
                ['url' => 'index.php',        'label' => 'Beranda',    'match' => ['index.php']],
                ['url' => 'tagihan_wali.php', 'label' => 'Tagihan',    'match' => ['tagihan_wali.php', 'status_pembayaran.php']],
                ['url' => 'riwayat.php',      'label' => 'Riwayat',    'match' => ['riwayat.php', 'kuitansi.php']],
                ['url' => 'notifikasi.php',   'label' => 'Notifikasi', 'match' => ['notifikasi.php']],
                ['url' => 'profil.php',       'label' => 'Profil',     'match' => ['profil.php']],
            ];
        }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($judul); ?> - SPP Digital</title>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <style>
        :root {
            --spp-green-dark: #19422b;
            --spp-green-mid: #235539;
            --spp-green-soft: #e9f2ed;
            --spp-gold: #c89d42;
            --spp-bg: #f6f8f7;
            --spp-border: #dce4df;
            --spp-text: #15221a;
            --spp-muted: #5b6b62;
        }

        body {
            background-color: var(--spp-bg);
            color: var(--spp-text);
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        }

        .spp-shell {
            display: flex;
            min-height: 100vh;
        }

        .spp-sidebar {
            width: 248px;
            background-color: var(--spp-green-dark);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex-shrink: 0;
            padding: 18px 14px;
        }

        .spp-brand-badge {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: var(--spp-gold);
            color: var(--spp-text);
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .spp-nav-link {
            color: rgba(255, 255, 255, 0.84);
            text-decoration: none;
            padding: 10px 12px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 4px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .spp-nav-link:hover,
        .spp-nav-link.active {
            background-color: var(--spp-green-mid);
            color: #ffffff;
            border-left: 3px solid var(--spp-gold);
        }

        .spp-sidebar-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            padding-top: 14px;
            margin-top: 18px;
        }

        .spp-role-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.16);
            color: #ffffff;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }

        .spp-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .spp-topbar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--spp-border);
            border-top: 2px solid var(--spp-gold);
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .spp-back-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: var(--spp-green-soft);
            color: var(--spp-green-dark);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            text-decoration: none;
        }

        .spp-back-pill:hover {
            background-color: #d7e8de;
            color: var(--spp-green-dark);
        }

        .spp-top-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid var(--spp-border);
            background-color: #ffffff;
            color: var(--spp-text);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 999px;
            text-decoration: none;
        }

        .spp-top-pill:hover {
            border-color: var(--spp-green-mid);
            color: var(--spp-green-dark);
        }

        .spp-card,
        .card-spp {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            border-radius: 12px;
        }

        .btn-spp-primary,
        .btn-spp-simpan {
            background-color: var(--spp-green-dark);
            border: 1px solid var(--spp-green-dark);
            color: #ffffff;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-spp-primary:hover,
        .btn-spp-simpan:hover {
            background-color: var(--spp-green-mid);
            border-color: var(--spp-green-mid);
            color: #ffffff;
        }

        .btn-spp-outline {
            background-color: #ffffff;
            border: 1px solid var(--spp-border);
            color: var(--spp-text);
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-spp-outline:hover {
            background-color: var(--spp-green-soft);
            border-color: var(--spp-green-mid);
            color: var(--spp-green-dark);
        }

        .spp-avatar-lg {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background-color: var(--spp-green-soft);
            color: var(--spp-green-dark);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .spp-badge-soft {
            background-color: var(--spp-green-soft);
            color: var(--spp-green-dark);
            border: 1px solid #c5d5cc;
            font-weight: 600;
        }

        .table-spp thead th {
            background-color: var(--spp-green-soft);
            color: var(--spp-green-dark);
            border-bottom: 2px solid var(--spp-gold);
            font-weight: 600;
            font-size: 0.85rem;
        }

        .table-spp tbody td {
            font-size: 0.9rem;
        }

        .spp-content,
        .isi {
            padding: 24px;
            max-width: 1180px;
            width: 100%;
        }

        @media (max-width: 768px) {
            .spp-shell {
                flex-direction: column;
            }
            .spp-sidebar {
                width: 100%;
            }
            .spp-topbar {
                padding: 12px 16px;
            }
            .spp-content,
            .isi {
                padding: 16px;
            }
        }

        @media print {
            .spp-sidebar,
            .spp-topbar,
            .no-print {
                display: none !important;
            }
            .spp-content {
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body>
<div class="spp-shell">
    <aside class="spp-sidebar">
        <div>
            <div class="d-flex align-items-center gap-2 pb-3 mb-3 border-bottom border-light border-opacity-25">
                <span class="spp-brand-badge">S</span>
                <div>
                    <div class="fw-bold lh-1">SPP Digital</div>
                    <small class="text-white-50">Portal Sekolah</small>
                </div>
            </div>

            <div class="text-uppercase small text-white-50 px-2 mb-2" style="font-size: 0.72rem; letter-spacing: 0.6px;">MENU</div>
            <?php foreach ($menuItems as $item) {
                $isActive = in_array($halamanAktif, $item['match'], true);
            ?>
                <a href="<?php echo htmlspecialchars($item['url']); ?>" class="spp-nav-link <?php echo $isActive ? 'active' : ''; ?>">
                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                </a>
            <?php } ?>
        </div>

        <div class="spp-sidebar-footer d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="spp-role-avatar"><?php echo htmlspecialchars($meta['badge']); ?></span>
                <div class="lh-sm">
                    <div class="small fw-semibold"><?php echo htmlspecialchars($meta['label']); ?></div>
                    <a href="logout.php" class="text-white-50 small text-decoration-none">Keluar</a>
                </div>
            </div>
        </div>
    </aside>

    <div class="spp-main">
        <header class="spp-topbar">
            <div class="d-flex align-items-center gap-2">
                <?php if ($backUrl !== '') { ?>
                    <a href="<?php echo htmlspecialchars($backUrl); ?>" class="spp-back-pill">&larr; Kembali</a>
                <?php } ?>
                <h5 class="fw-bold mb-0"><?php echo htmlspecialchars($judul); ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="spp-top-pill">
                    <span class="badge rounded-circle text-bg-success" style="width:20px;height:20px;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;">S</span>
                    Sekolah
                </span>
                <a href="profil.php" class="spp-top-pill">Profil</a>
            </div>
        </header>

        <main class="spp-content isi">
            <?php if ($pesan !== '') {
                $kelasAlert = ($tipe === 'ok') ? 'alert-success' : 'alert-danger';
            ?>
                <div class="alert <?php echo $kelasAlert; ?> rounded-3 py-2 px-3 small" role="alert">
                    <?php echo htmlspecialchars($pesan); ?>
                </div>
            <?php } ?>
<?php
    }
}

if (!function_exists('spp_render_footer')) {
    function spp_render_footer(): void
    {
?>
        </main>
    </div>
</div>
<script src="bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
    }
}
?>
