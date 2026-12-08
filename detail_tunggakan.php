<?php
include 'cek_admin.php';
require_once 'layout.php';

$nis = trim($_GET['nis'] ?? '');
$pesan = '';
$tipe = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_notif_wa']) && $nis !== '') {
    $judul = 'Pengingat Tunggakan SPP';
    $isi = 'Mohon segera menyelesaikan tunggakan SPP siswa NISN ' . $nis . '.';
    $stmtN = mysqli_prepare($koneksi, "INSERT INTO notifikasi (username, judul, pesan, tipe) VALUES (?, ?, ?, 'tunggakan')");
    mysqli_stmt_bind_param($stmtN, "sss", $nis, $judul, $isi);
    mysqli_stmt_execute($stmtN);
    mysqli_stmt_close($stmtN);
    $pesan = "Notifikasi pengingat berhasil dikirim ke kontak Wali Murid.";
}

$stmt = mysqli_prepare($koneksi, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.nis = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $nis);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$siswa = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$siswa) {
    spp_render_header('Detail Tunggakan', 'monitoring_tunggakan.php', 'Data siswa tidak ditemukan.', 'error');
    spp_render_footer();
    exit;
}

$tunggakan = [];
$totalTunggakan = 0;
$stmtT = mysqli_prepare($koneksi, "SELECT * FROM tagihan WHERE nis = ? AND status = 'belum_lunas' ORDER BY jatuh_tempo ASC");
mysqli_stmt_bind_param($stmtT, "s", $nis);
mysqli_stmt_execute($stmtT);
$resT = mysqli_stmt_get_result($stmtT);
while ($rt = mysqli_fetch_assoc($resT)) {
    $tunggakan[] = $rt;
    $totalTunggakan += (int) $rt['nominal'];
}
mysqli_stmt_close($stmtT);

$riwayatNotif = [];
$stmtRN = mysqli_prepare($koneksi, "SELECT * FROM notifikasi WHERE username = ? AND tipe = 'tunggakan' ORDER BY created_at DESC LIMIT 5");
mysqli_stmt_bind_param($stmtRN, "s", $nis);
mysqli_stmt_execute($stmtRN);
$resRN = mysqli_stmt_get_result($stmtRN);
while ($rn = mysqli_fetch_assoc($resRN)) {
    $riwayatNotif[] = $rn;
}
mysqli_stmt_close($stmtRN);

spp_render_header('Detail Tunggakan', 'monitoring_tunggakan.php', $pesan, $tipe);
?>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="spp-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="spp-avatar-lg"><?php echo htmlspecialchars(spp_inisial($siswa['nama_siswa'])); ?></span>
                    <div>
                        <div class="fw-bold fs-5"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                        <div class="small text-muted">NISN <?php echo htmlspecialchars($siswa['nis']); ?> &bull; <?php echo htmlspecialchars($siswa['nama_kelas'] ?? '-'); ?></div>
                    </div>
                </div>
                <span class="badge rounded-pill text-bg-danger"><?php echo ($totalTunggakan > 0) ? 'Menunggak' : 'Lunas'; ?></span>
            </div>
            <div class="small text-muted">Wali: <strong><?php echo htmlspecialchars($siswa['wali_nama'] ?: '-'); ?></strong></div>
            <div class="small text-muted">Kontak: <strong><?php echo htmlspecialchars($siswa['wali_wa'] ?: '-'); ?></strong></div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="spp-card p-4 h-100">
            <h6 class="fw-bold mb-3">Rincian Tunggakan</h6>
            <?php if (count($tunggakan) === 0) { ?>
                <div class="small text-success fw-semibold">Tidak ada tunggakan aktif.</div>
            <?php } else {
                foreach ($tunggakan as $t) { ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                    <div>
                        <div class="fw-semibold"><?php echo htmlspecialchars($t['periode']); ?></div>
                        <div class="text-muted">Jatuh tempo <?php echo htmlspecialchars(date('d M Y', strtotime($t['jatuh_tempo']))); ?></div>
                    </div>
                    <div class="fw-bold"><?php echo spp_format_rp((int) $t['nominal']); ?></div>
                </div>
            <?php } } ?>
            <div class="d-flex justify-content-between align-items-center pt-3">
                <span class="fw-bold">Total Tunggakan</span>
                <span class="fs-5 fw-bold text-danger"><?php echo spp_format_rp($totalTunggakan); ?></span>
            </div>
        </div>
    </div>
</div>

<div class="spp-card p-3 mb-4">
    <h6 class="fw-bold mb-3">Riwayat Pengingat</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-spp">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kanal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($riwayatNotif) === 0) { ?>
                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada riwayat pengingat.</td></tr>
            <?php } else {
                foreach ($riwayatNotif as $rn) { ?>
                <tr>
                    <td class="small"><?php echo htmlspecialchars(date('d M Y, H:i', strtotime($rn['created_at']))); ?></td>
                    <td>Notifikasi WhatsApp / Sistem</td>
                    <td><span class="badge rounded-pill text-bg-success">Terkirim</span></td>
                </tr>
            <?php } } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex gap-2 flex-wrap">
    <form method="POST">
        <button type="submit" name="kirim_notif_wa" class="btn btn-spp-primary px-4">Kirim Notif WA</button>
    </form>
    <a href="verifikasi_manual.php?nis=<?php echo urlencode($siswa['nis']); ?>" class="btn btn-spp-outline px-4">Catat Pembayaran Manual</a>
    <a href="rekap_pembayaran.php?q=<?php echo urlencode($siswa['nis']); ?>" class="btn btn-spp-outline px-4">Lihat Riwayat Pembayaran Siswa</a>
</div>

<?php spp_render_footer(); ?>
