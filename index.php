<?php
session_start();
include 'koneksi.php';
require_once 'layout.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$role = $user['role'] ?? 'wali_murid';
$namaUser = $user['nama'] ?? 'Pengguna';

if ($role === 'bendahara') {
    spp_render_header('Dashboard Bendahara');

    // Ringkasan Bendahara dari DB
    $resMasuk = mysqli_query($koneksi, "SELECT COALESCE(SUM(total_bayar), 0) AS total FROM pembayaran WHERE status = 'lunas'");
    $totalPemasukan = (int) (mysqli_fetch_assoc($resMasuk)['total'] ?? 0);

    $resSiswa = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM siswa");
    $totalSiswa = (int) (mysqli_fetch_assoc($resSiswa)['jml'] ?? 0);

    $resMenunggak = mysqli_query($koneksi, "SELECT COUNT(DISTINCT nis) AS jml_siswa, COALESCE(SUM(nominal), 0) AS total FROM tagihan WHERE status = 'belum_lunas'");
    $rowMenunggak = mysqli_fetch_assoc($resMenunggak) ?: ['jml_siswa' => 0, 'total' => 0];
    $siswaMenunggak = (int) $rowMenunggak['jml_siswa'];
    $totalTunggakan = (int) $rowMenunggak['total'];

    $siswaLunas = max(0, $totalSiswa - $siswaMenunggak);
    $persentaseLunas = ($totalSiswa > 0) ? round(($siswaLunas / $totalSiswa) * 100) : 0;

    $logRes = mysqli_query($koneksi, "SELECT p.*, s.nama_siswa, k.nama_kelas
        FROM pembayaran p
        JOIN siswa s ON p.nis = s.nis
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        ORDER BY COALESCE(p.paid_at, p.created_at) DESC
        LIMIT 5");
?>
    <div class="spp-card p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div class="fw-bold fs-5"><?php echo htmlspecialchars($namaUser); ?></div>
            <div class="small text-muted">Role: Bendahara / Tata Usaha &bull; Aktif (SIAKAD)</div>
        </div>
        <span class="badge rounded-pill spp-badge-soft px-3 py-2">Bendahara / TU</span>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="fw-bold mb-0">Ringkasan SPP</h6>
        <span class="small text-muted">Data Real-Time Database</span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="spp-card p-3 h-100">
                <div class="small text-muted mb-1">Total Pemasukan Terverifikasi</div>
                <div class="fs-4 fw-bold text-success mb-1"><?php echo spp_format_rp($totalPemasukan); ?></div>
                <div class="small text-muted"><?php echo $siswaLunas; ?> Siswa Lunas dari <?php echo $totalSiswa; ?> terdaftar</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="spp-card p-3 h-100">
                <div class="small text-muted mb-1">Persentase Lunas</div>
                <div class="fs-4 fw-bold mb-1"><?php echo $persentaseLunas; ?>%</div>
                <div class="small text-muted">Siswa Memenuhi Kewajiban</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="spp-card p-3 h-100">
                <div class="small text-muted mb-1">Total Tunggakan</div>
                <div class="fs-4 fw-bold text-danger mb-1"><?php echo spp_format_rp($totalTunggakan); ?></div>
                <div class="small text-muted"><?php echo $siswaMenunggak; ?> Siswa Belum Lunas</div>
            </div>
        </div>
    </div>

    <h6 class="fw-bold mb-2">Aksi Cepat Tata Usaha</h6>
    <div class="row g-2 mb-4">
        <div class="col-6 col-md">
            <a href="monitoring_tunggakan.php" class="btn btn-spp-outline w-100 py-2 small">Monitoring Tunggakan</a>
        </div>
        <div class="col-6 col-md">
            <a href="rekap_pembayaran.php" class="btn btn-spp-outline w-100 py-2 small">Rekap Pembayaran</a>
        </div>
        <div class="col-6 col-md">
            <a href="laporan.php" class="btn btn-spp-outline w-100 py-2 small">Laporan &amp; Ekspor</a>
        </div>
        <div class="col-6 col-md">
            <a href="verifikasi_manual.php" class="btn btn-spp-outline w-100 py-2 small">Verifikasi Manual</a>
        </div>
        <div class="col-12 col-md">
            <a href="kelola_master.php" class="btn btn-spp-outline w-100 py-2 small">Kelola Data Master</a>
        </div>
    </div>

    <div class="spp-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Log Pembayaran Masuk Real-Time</h6>
            <a href="rekap_pembayaran.php" class="small text-decoration-none fw-semibold" style="color: var(--spp-green-dark);">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-3 table-spp">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Nominal</th>
                        <th>Waktu</th>
                        <th>Metode</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $adaLog = false;
                while ($log = mysqli_fetch_assoc($logRes)) {
                    $adaLog = true;
                    $waktu = date('d M Y H:i', strtotime($log['paid_at'] ?: $log['created_at']));
                ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($log['nama_siswa']); ?></td>
                        <td><?php echo htmlspecialchars($log['nama_kelas'] ?? '-'); ?></td>
                        <td><?php echo spp_format_rp((int) $log['total_bayar']); ?></td>
                        <td class="small text-muted"><?php echo htmlspecialchars($waktu); ?></td>
                        <td><?php echo htmlspecialchars($log['metode']); ?></td>
                        <td>
                            <?php if ($log['status'] === 'lunas') { ?>
                                <span class="badge rounded-pill text-bg-success">Lunas</span>
                            <?php } elseif ($log['status'] === 'menunggu') { ?>
                                <span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>
                            <?php } else { ?>
                                <span class="badge rounded-pill text-bg-danger">Kedaluwarsa</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
                <?php if (!$adaLog) { ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">Belum ada log pembayaran.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <div class="text-end">
            <a href="monitoring_tunggakan.php" class="btn btn-spp-primary btn-sm px-3">Ke Halaman Monitoring &amp; Laporan</a>
        </div>
    </div>
<?php
    spp_render_footer();
    exit;
}

// Data untuk Wali Murid & Siswa
$siswa = spp_get_siswa_for_user($koneksi, $user);
$nisSiswa = $siswa['nis'] ?? '';
$namaSiswa = $siswa['nama_siswa'] ?? $namaUser;
$kelasSiswa = $siswa['nama_kelas'] ?? '-';
$taSiswa = $siswa['tahun_ajaran'] ?? '2024/2025';
$waliNama = $siswa['wali_nama'] ?: $namaUser;
$inisialSiswa = spp_inisial($namaSiswa);

// Hitung tagihan belum lunas
$totalTagihanAktif = 0;
$tunggakanLalu = 0;
$daftarUnpaid = [];
if ($nisSiswa !== '') {
    $stmtT = mysqli_prepare($koneksi, "SELECT * FROM tagihan WHERE nis = ? AND status = 'belum_lunas' ORDER BY jatuh_tempo ASC");
    mysqli_stmt_bind_param($stmtT, "s", $nisSiswa);
    mysqli_stmt_execute($stmtT);
    $resT = mysqli_stmt_get_result($stmtT);
    while ($rowT = mysqli_fetch_assoc($resT)) {
        $daftarUnpaid[] = $rowT;
        $totalTagihanAktif += (int) $rowT['nominal'];
        if (stripos($rowT['periode'], 'tunggakan') !== false || strtotime($rowT['jatuh_tempo']) < strtotime(date('Y-m-01'))) {
            $tunggakanLalu += (int) $rowT['nominal'];
        }
    }
    mysqli_stmt_close($stmtT);
}

// Pembayaran terakhir
$lastPay = null;
$recentPays = [];
if ($nisSiswa !== '') {
    $stmtP = mysqli_prepare($koneksi, "SELECT * FROM pembayaran WHERE nis = ? ORDER BY COALESCE(paid_at, created_at) DESC LIMIT 3");
    mysqli_stmt_bind_param($stmtP, "s", $nisSiswa);
    mysqli_stmt_execute($stmtP);
    $resP = mysqli_stmt_get_result($stmtP);
    while ($rowP = mysqli_fetch_assoc($resP)) {
        if ($lastPay === null && $rowP['status'] === 'lunas') {
            $lastPay = $rowP;
        }
        $recentPays[] = $rowP;
    }
    mysqli_stmt_close($stmtP);
}

// Hitung notifikasi belum dibaca
$unreadNotif = 0;
$uname = $user['username'] ?? '';
$stmtN = mysqli_prepare($koneksi, "SELECT COUNT(*) AS jml FROM notifikasi WHERE username = ? AND dibaca = 0");
if ($stmtN) {
    mysqli_stmt_bind_param($stmtN, "s", $uname);
    mysqli_stmt_execute($stmtN);
    $resN = mysqli_stmt_get_result($stmtN);
    $unreadNotif = (int) (mysqli_fetch_assoc($resN)['jml'] ?? 0);
    mysqli_stmt_close($stmtN);
}

if ($role === 'siswa') {
    spp_render_header('Dashboard Siswa');
?>
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <span class="badge rounded-pill spp-badge-soft px-3 py-2">Hak Akses: Read-Only System</span>
        <span class="small text-muted">Siswa: <?php echo htmlspecialchars($namaSiswa . ' / ' . $kelasSiswa . ' / NISN ' . $nisSiswa); ?></span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="spp-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Identitas Siswa</h6>
                    <span class="badge rounded-pill spp-badge-soft">Data Terverifikasi</span>
                </div>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="spp-avatar-lg"><?php echo htmlspecialchars($inisialSiswa); ?></span>
                    <div>
                        <div class="fw-bold fs-5"><?php echo htmlspecialchars($namaSiswa); ?></div>
                        <div class="small text-muted">NISN: <?php echo htmlspecialchars($nisSiswa ?: '-'); ?></div>
                    </div>
                </div>
                <div class="row g-2 small">
                    <div class="col-6 text-muted">Kelas / Jurusan</div>
                    <div class="col-6 fw-semibold text-end"><?php echo htmlspecialchars($kelasSiswa); ?></div>
                    <div class="col-6 text-muted">Wali Murid</div>
                    <div class="col-6 fw-semibold text-end"><?php echo htmlspecialchars($waliNama); ?></div>
                    <div class="col-6 text-muted">Status Akademik</div>
                    <div class="col-6 fw-semibold text-end text-success">Aktif (<?php echo htmlspecialchars($taSiswa); ?>)</div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="spp-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Status SPP Semester Ini</h6>
                    <span class="small text-muted">T.A. <?php echo htmlspecialchars($taSiswa); ?></span>
                </div>
                <div class="mb-3">
                    <div class="small text-muted mb-1">Status SPP Bulan Ini</div>
                    <?php if ($totalTagihanAktif > 0) { ?>
                        <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">Belum Lunas</span>
                    <?php } else { ?>
                        <span class="badge rounded-pill text-bg-success px-3 py-2">Lunas</span>
                    <?php } ?>
                </div>
                <div class="small text-muted">Total Tagihan Siswa</div>
                <div class="fs-3 fw-bold mb-2"><?php echo spp_format_rp($totalTagihanAktif); ?></div>
                <div class="small text-muted">
                    Jatuh Tempo Terdekat:
                    <strong><?php echo isset($daftarUnpaid[0]) ? htmlspecialchars(date('d M Y', strtotime($daftarUnpaid[0]['jatuh_tempo']))) : '-'; ?></strong>
                </div>
            </div>
        </div>
    </div>

    <div class="spp-card p-3 mb-4 bg-light">
        <div class="fw-semibold small mb-1">Catatan Hak Akses Siswa</div>
        <div class="small text-muted">Siswa dapat melihat status &amp; riwayat pembayaran. Notifikasi tagihan dikirim otomatis ke kontak Wali Murid.</div>
    </div>

    <div class="spp-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Riwayat Pembayaran Siswa</h6>
            <span class="small text-muted"><?php echo count($recentPays); ?> Transaksi Terakhir</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-3 table-spp">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nominal</th>
                        <th>Kuitansi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($recentPays) === 0) { ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat pembayaran.</td></tr>
                <?php } else {
                    foreach ($recentPays as $rp) {
                        $tgl = date('d M Y', strtotime($rp['paid_at'] ?: $rp['created_at']));
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($tgl); ?></td>
                        <td class="fw-semibold"><?php echo spp_format_rp((int) $rp['total_bayar']); ?></td>
                        <td><a href="kuitansi.php?id=<?php echo (int) $rp['id_pembayaran']; ?>" class="text-decoration-none fw-semibold"><?php echo htmlspecialchars($rp['no_transaksi']); ?></a></td>
                        <td><span class="badge rounded-pill text-bg-success">Lunas</span></td>
                    </tr>
                <?php } } ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="riwayat.php" class="btn btn-spp-primary btn-sm px-3">Lihat Ringkasan &amp; Kuitansi</a>
            <a href="notifikasi.php" class="btn btn-spp-outline btn-sm px-3">Lihat Detail Notifikasi (<?php echo $unreadNotif; ?>)</a>
        </div>
    </div>
<?php
    spp_render_footer();
    exit;
}

// Default: Dashboard Wali Murid (Screen 3)
spp_render_header('Dashboard Wali Murid');
?>
    <div class="spp-card p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="spp-avatar-lg"><?php echo htmlspecialchars($inisialSiswa); ?></span>
            <div>
                <div class="small text-muted">Akses Aktif Wali Murid: <strong><?php echo htmlspecialchars($waliNama); ?></strong></div>
                <div class="fw-bold fs-5"><?php echo htmlspecialchars($namaSiswa); ?></div>
                <div class="small text-muted">
                    NISN: <?php echo htmlspecialchars($nisSiswa ?: '-'); ?> &bull; Kelas: <?php echo htmlspecialchars($kelasSiswa); ?> &bull; TA <?php echo htmlspecialchars($taSiswa); ?>
                </div>
            </div>
        </div>
        <span class="badge rounded-pill spp-badge-soft px-3 py-2">Status: Siswa Aktif</span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="spp-card p-3 h-100">
                <div class="small text-muted mb-1">Total Tagihan Aktif</div>
                <div class="fs-4 fw-bold mb-2"><?php echo spp_format_rp($totalTagihanAktif); ?></div>
                <?php if ($totalTagihanAktif > 0) { ?>
                    <span class="badge rounded-pill text-bg-warning text-dark">Belum Lunas</span>
                <?php } else { ?>
                    <span class="badge rounded-pill text-bg-success">Lunas</span>
                <?php } ?>
                <div class="small text-muted mt-2"><?php echo count($daftarUnpaid); ?> item tagihan aktif</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="spp-card p-3 h-100">
                <div class="small text-muted mb-1">Tunggakan Periode Lalu</div>
                <div class="fs-4 fw-bold mb-2"><?php echo spp_format_rp($tunggakanLalu); ?></div>
                <?php if ($tunggakanLalu > 0) { ?>
                    <span class="badge rounded-pill text-bg-danger">Menunggak</span>
                <?php } else { ?>
                    <span class="badge rounded-pill text-bg-success">Tidak Ada</span>
                <?php } ?>
                <div class="small text-muted mt-2">Tagihan melewati jatuh tempo</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="spp-card p-3 h-100">
                <div class="small text-muted mb-1">Pembayaran Terakhir</div>
                <div class="fs-4 fw-bold mb-2"><?php echo $lastPay ? spp_format_rp((int) $lastPay['total_bayar']) : 'Rp 0'; ?></div>
                <span class="badge rounded-pill text-bg-success">Lunas</span>
                <div class="small text-muted mt-2">
                    <?php echo $lastPay ? htmlspecialchars(date('d M Y', strtotime($lastPay['paid_at'] ?: $lastPay['created_at']))) : 'Belum ada transaksi'; ?>
                </div>
            </div>
        </div>
    </div>

    <a href="tagihan_wali.php" class="btn btn-spp-primary w-100 py-2 mb-4">Bayar Tagihan Sekarang</a>

    <h6 class="fw-bold mb-2">Menu Pintas</h6>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <a href="tagihan_wali.php" class="spp-card p-3 d-block text-decoration-none text-dark h-100">
                <div class="fw-bold small mb-1">Detail Tagihan</div>
                <div class="small text-muted">Breakdown pos iuran</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="tagihan_wali.php#metode" class="spp-card p-3 d-block text-decoration-none text-dark h-100">
                <div class="fw-bold small mb-1">Pilih Metode</div>
                <div class="small text-muted">VA, QRIS &amp; E-Wallet</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="riwayat.php" class="spp-card p-3 d-block text-decoration-none text-dark h-100">
                <div class="fw-bold small mb-1">Riwayat Transaksi</div>
                <div class="small text-muted">Arsip kuitansi digital</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="notifikasi.php" class="spp-card p-3 d-block text-decoration-none text-dark h-100">
                <div class="fw-bold small mb-1">Notifikasi (<?php echo $unreadNotif; ?>)</div>
                <div class="small text-muted">Pengingat jatuh tempo</div>
            </a>
        </div>
    </div>

    <div class="spp-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Riwayat Pembayaran Terakhir</h6>
            <a href="riwayat.php" class="small text-decoration-none fw-semibold" style="color: var(--spp-green-dark);">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-2 table-spp">
                <thead>
                    <tr>
                        <th>No. Transaksi</th>
                        <th>Tanggal &bull; Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($recentPays) === 0) { ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat pembayaran.</td></tr>
                <?php } else {
                    foreach ($recentPays as $rp) {
                        $tgl = date('d/m/Y', strtotime($rp['paid_at'] ?: $rp['created_at']));
                ?>
                    <tr>
                        <td class="fw-semibold">
                            <a href="<?php echo ($rp['status'] === 'lunas') ? 'kuitansi.php?id=' . (int) $rp['id_pembayaran'] : 'status_pembayaran.php?id=' . (int) $rp['id_pembayaran']; ?>" class="text-decoration-none">
                                <?php echo htmlspecialchars($rp['no_transaksi']); ?>
                            </a>
                        </td>
                        <td class="small text-muted"><?php echo htmlspecialchars($tgl . ' • ' . $rp['metode']); ?></td>
                        <td class="fw-semibold"><?php echo spp_format_rp((int) $rp['total_bayar']); ?></td>
                        <td>
                            <?php if ($rp['status'] === 'lunas') { ?>
                                <span class="badge rounded-pill text-bg-success">Lunas</span>
                            <?php } elseif ($rp['status'] === 'menunggu') { ?>
                                <span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>
                            <?php } else { ?>
                                <span class="badge rounded-pill text-bg-danger">Kedaluwarsa</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } } ?>
                </tbody>
            </table>
        </div>
        <div class="small text-muted">Pembayaran via Virtual Account &amp; QRIS terverifikasi otomatis. Simpan kuitansi digital Anda.</div>
    </div>
<?php
spp_render_footer();
?>
