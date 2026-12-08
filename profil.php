<?php
session_start();
include 'koneksi.php';
require_once 'layout.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$idUser = (int) ($user['id_user'] ?? 0);
$role = $user['role'] ?? 'wali_murid';
$pesan = '';
$tipe = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ganti_sandi') {
        $sandiLama = $_POST['sandi_lama'] ?? '';
        $sandiBaru = $_POST['sandi_baru'] ?? '';
        $konfirmasi = $_POST['konfirmasi'] ?? '';

        if ($sandiLama === '' || $sandiBaru === '' || $konfirmasi === '') {
            $pesan = "Semua kolom kata sandi wajib diisi.";
            $tipe = 'error';
        } elseif (md5($sandiLama) !== $user['password']) {
            $pesan = "Kata sandi lama tidak sesuai.";
            $tipe = 'error';
        } elseif (strlen($sandiBaru) < 6) {
            $pesan = "Kata sandi baru minimal 6 karakter.";
            $tipe = 'error';
        } elseif ($sandiBaru !== $konfirmasi) {
            $pesan = "Konfirmasi kata sandi baru tidak cocok.";
            $tipe = 'error';
        } else {
            $hashBaru = md5($sandiBaru);
            $stmt = mysqli_prepare($koneksi, "UPDATE user SET password = ? WHERE id_user = ?");
            mysqli_stmt_bind_param($stmt, "si", $hashBaru, $idUser);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['user']['password'] = $hashBaru;
                $user['password'] = $hashBaru;
                $pesan = "Kata sandi berhasil diperbarui.";
                $tipe = 'ok';
            } else {
                $pesan = "Gagal memperbarui kata sandi.";
                $tipe = 'error';
            }
            mysqli_stmt_close($stmt);
        }
    } elseif ($aksi === 'update_kontak') {
        $noWa = trim($_POST['no_wa'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $stmt = mysqli_prepare($koneksi, "UPDATE user SET no_wa = ?, email = ? WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $noWa, $email, $idUser);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['user']['no_wa'] = $noWa;
            $_SESSION['user']['email'] = $email;
            $user['no_wa'] = $noWa;
            $user['email'] = $email;
            $pesan = "Informasi kontak berhasil disimpan.";
            $tipe = 'ok';
        }
        mysqli_stmt_close($stmt);
    }
}

$siswa = ($role !== 'bendahara') ? spp_get_siswa_for_user($koneksi, $user) : null;
$roleLabels = [
    'wali_murid' => 'Wali Murid',
    'siswa'      => 'Siswa',
    'bendahara'  => 'Bendahara / TU',
];
$roleLabel = $roleLabels[$role] ?? 'Pengguna';
$inisial = spp_inisial($user['nama'] ?? 'U');

spp_render_header('Profil Akun', 'index.php', $pesan, $tipe);
?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="spp-card p-4 text-center">
            <div class="p-4 rounded-3 mb-3 text-white" style="background: linear-gradient(160deg, #19422b 0%, #235539 100%);">
                <div class="mx-auto mb-3 rounded-circle bg-white text-dark fw-bold d-flex align-items-center justify-content-center" style="width: 72px; height: 72px; font-size: 1.4rem; border: 3px solid #c89d42;">
                    <?php echo htmlspecialchars($inisial); ?>
                </div>
                <div class="fw-bold fs-5"><?php echo htmlspecialchars($user['nama'] ?? '-'); ?></div>
                <div class="small text-white-50"><?php echo htmlspecialchars($roleLabel); ?></div>
                <?php if ($siswa) { ?>
                    <div class="small text-white-50 mt-1">Wali/Siswa: <?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                <?php } ?>
            </div>
            <a href="logout.php" class="btn btn-outline-danger w-100">Keluar</a>
        </div>
    </div>

    <div class="col-md-8">
        <div class="spp-card p-4 mb-3">
            <h6 class="fw-bold mb-3">Data Akun</h6>
            <div class="row g-2 small">
                <div class="col-5 text-muted">Nama Lengkap</div>
                <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($user['nama'] ?? '-'); ?></div>
                <div class="col-5 text-muted">Username / NISN</div>
                <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($user['username'] ?? '-'); ?></div>
                <?php if ($siswa) { ?>
                    <div class="col-5 text-muted">NISN Siswa</div>
                    <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($siswa['nis']); ?></div>
                    <div class="col-5 text-muted">Kelas</div>
                    <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($siswa['nama_kelas'] ?? '-'); ?></div>
                <?php } ?>
                <div class="col-5 text-muted">No. WhatsApp</div>
                <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($user['no_wa'] ?: '-'); ?></div>
                <div class="col-5 text-muted">Email</div>
                <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($user['email'] ?: '-'); ?></div>
            </div>
        </div>

        <div class="spp-card overflow-hidden">
            <div class="list-group list-group-flush small">
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" data-bs-toggle="modal" data-bs-target="#modalGantiSandi">
                    <span class="fw-semibold">Ganti Kata Sandi</span>
                    <span class="text-muted">&rsaquo;</span>
                </button>
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" data-bs-toggle="modal" data-bs-target="#modalKontak">
                    <span class="fw-semibold">Pengaturan Kontak &amp; Notifikasi</span>
                    <span class="text-muted">&rsaquo;</span>
                </button>
                <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3" data-bs-toggle="modal" data-bs-target="#modalBantuan">
                    <span class="fw-semibold">Bantuan Tata Usaha</span>
                    <span class="text-muted">&rsaquo;</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ganti Kata Sandi -->
<div class="modal fade" id="modalGantiSandi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            <input type="hidden" name="aksi" value="ganti_sandi">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Ganti Kata Sandi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Lama</label>
                    <input type="password" name="sandi_lama" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Baru (min. 6 karakter)</label>
                    <input type="password" name="sandi_baru" class="form-control" minlength="6" required>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="konfirmasi" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-spp-primary btn-sm">Simpan Kata Sandi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kontak -->
<div class="modal fade" id="modalKontak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            <input type="hidden" name="aksi" value="update_kontak">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Pengaturan Kontak &amp; Notifikasi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">No. WhatsApp</label>
                    <input type="text" name="no_wa" class="form-control" value="<?php echo htmlspecialchars($user['no_wa'] ?? ''); ?>" placeholder="0812xxxxxxxx">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" placeholder="nama@email.com">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-spp-primary btn-sm">Simpan Kontak</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Bantuan -->
<div class="modal fade" id="modalBantuan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Bantuan Tata Usaha</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body small text-muted">
                Hubungi loket Tata Usaha / Bendahara sekolah pada jam kerja (Senin–Jumat, 07.30–15.00 WIB) untuk pembaruan data induk siswa atau kendala pembayaran.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php spp_render_footer(); ?>
