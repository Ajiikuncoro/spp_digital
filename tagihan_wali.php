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
$isReadOnly = ($role === 'siswa');
$siswa = spp_get_siswa_for_user($koneksi, $user);
$nisSiswa = $siswa['nis'] ?? '';
$pesan = '';
$tipe = 'error';

// Ambil semua tagihan belum lunas
$unpaid = [];
if ($nisSiswa !== '') {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM tagihan WHERE nis = ? AND status = 'belum_lunas' ORDER BY jatuh_tempo ASC");
    mysqli_stmt_bind_param($stmt, "s", $nisSiswa);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        $unpaid[] = $r;
    }
    mysqli_stmt_close($stmt);
}

$allowedMethods = [
    'QRIS'       => ['label' => 'QRIS (Instan & Dinamis)', 'admin' => 2500],
    'BCA VA'     => ['label' => 'BCA Virtual Account',     'admin' => 2500],
    'Mandiri VA' => ['label' => 'Mandiri Virtual Account', 'admin' => 2500],
    'BNI VA'     => ['label' => 'BNI Virtual Account',     'admin' => 2500],
    'BRI VA'     => ['label' => 'BRI Virtual Account',     'admin' => 2500],
    'GoPay'      => ['label' => 'GoPay Direct',            'admin' => 2500],
    'OVO'        => ['label' => 'OVO Direct',              'admin' => 2500],
    'DANA'       => ['label' => 'DANA Direct',             'admin' => 2500],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isReadOnly) {
    $metode = $_POST['metode'] ?? 'QRIS';
    $selectedIds = $_POST['tagihan_ids'] ?? [];

    if (!array_key_exists($metode, $allowedMethods)) {
        $pesan = "Metode pembayaran tidak valid.";
    } elseif (!is_array($selectedIds) || count($selectedIds) === 0) {
        $pesan = "Pilih minimal satu item tagihan yang akan dibayar.";
    } else {
        $validItems = [];
        $nominalTagihan = 0;
        $idSet = array_map('intval', $selectedIds);
        foreach ($unpaid as $item) {
            if (in_array((int) $item['id_tagihan'], $idSet, true)) {
                $validItems[] = $item;
                $nominalTagihan += (int) $item['nominal'];
            }
        }

        if (count($validItems) === 0 || $nominalTagihan <= 0) {
            $pesan = "Item tagihan tidak valid atau sudah lunas.";
        } else {
            $biayaAdmin = $allowedMethods[$metode]['admin'];
            $totalBayar = $nominalTagihan + $biayaAdmin;
            $noTrx = '#TRX-SPP-' . date('Ym') . '-' . random_int(1000, 9999);
            $idRef = '#BILL-SPP-' . random_int(10000, 99999);
            $kodeVa = '8801' . preg_replace('/\D/', '', str_pad($nisSiswa, 8, '0', STR_PAD_LEFT)) . random_int(1000, 9999);
            $batasWaktu = date('Y-m-d H:i:s', time() + 15 * 60);

            $stmtIns = mysqli_prepare($koneksi, "INSERT INTO pembayaran (no_transaksi, id_referensi, nis, metode, nominal_tagihan, biaya_admin, total_bayar, status, kode_va, batas_waktu) VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu', ?, ?)");
            mysqli_stmt_bind_param($stmtIns, "ssssiiiss", $noTrx, $idRef, $nisSiswa, $metode, $nominalTagihan, $biayaAdmin, $totalBayar, $kodeVa, $batasWaktu);
            if (mysqli_stmt_execute($stmtIns)) {
                $idPembayaran = mysqli_insert_id($koneksi);
                mysqli_stmt_close($stmtIns);

                $stmtDet = mysqli_prepare($koneksi, "INSERT INTO pembayaran_detail (id_pembayaran, id_tagihan, nominal) VALUES (?, ?, ?)");
                foreach ($validItems as $vi) {
                    $tid = (int) $vi['id_tagihan'];
                    $tnom = (int) $vi['nominal'];
                    mysqli_stmt_bind_param($stmtDet, "iii", $idPembayaran, $tid, $tnom);
                    mysqli_stmt_execute($stmtDet);
                }
                mysqli_stmt_close($stmtDet);

                header("Location: status_pembayaran.php?id=" . $idPembayaran);
                exit;
            }
            mysqli_stmt_close($stmtIns);
            $pesan = "Gagal membuat kode pembayaran. Silakan coba lagi.";
        }
    }
}

$totalUnpaid = array_sum(array_map(fn($x) => (int) $x['nominal'], $unpaid));
$biayaAdminDefault = 2500;

spp_render_header('Detail Tagihan', 'index.php', $pesan, $tipe);
?>

<div class="row g-4">
    <!-- Kolom Kiri: Rincian Tagihan -->
    <div class="col-lg-7">
        <div class="spp-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <div class="small text-muted">ID Tagihan: <strong>#INV-<?php echo date('Y-m'); ?>-<?php echo htmlspecialchars($nisSiswa ?: '0000'); ?></strong></div>
                    <h5 class="fw-bold mb-1">Rincian Tagihan SPP &amp; Uang Sekolah</h5>
                    <div class="small text-muted">
                        <?php echo htmlspecialchars(($siswa['nama_siswa'] ?? '-') . ' • Kelas ' . ($siswa['nama_kelas'] ?? '-') . ' • NISN: ' . ($nisSiswa ?: '-')); ?>
                    </div>
                </div>
                <?php if ($totalUnpaid > 0) { ?>
                    <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">Menunggu Bayar</span>
                <?php } else { ?>
                    <span class="badge rounded-pill text-bg-success px-3 py-2">Semua Lunas</span>
                <?php } ?>
            </div>

            <?php if (count($unpaid) === 0) { ?>
                <div class="alert alert-success rounded-3 small mb-0">
                    Seluruh tagihan SPP Anda saat ini sudah <strong>Lunas</strong>. Tidak ada tagihan yang perlu dibayar.
                </div>
            <?php } else { ?>
                <form method="POST" id="checkoutForm">
                    <div class="table-responsive mb-3">
                        <table class="table align-middle mb-0 table-spp">
                            <thead>
                                <tr>
                                    <th style="width:40px;">Pilih</th>
                                    <th>Item Tagihan</th>
                                    <th>Jatuh Tempo</th>
                                    <th class="text-end">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($unpaid as $row) { ?>
                                <tr>
                                    <td>
                                        <input
                                            type="checkbox"
                                            class="form-check-input bill-check"
                                            name="tagihan_ids[]"
                                            value="<?php echo (int) $row['id_tagihan']; ?>"
                                            data-nominal="<?php echo (int) $row['nominal']; ?>"
                                            checked
                                            <?php echo $isReadOnly ? 'disabled' : ''; ?>
                                        >
                                    </td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($row['periode']); ?></td>
                                    <td class="small text-muted"><?php echo htmlspecialchars(date('d M Y', strtotime($row['jatuh_tempo']))); ?></td>
                                    <td class="text-end fw-semibold"><?php echo spp_format_rp((int) $row['nominal']); ?></td>
                                </tr>
                            <?php } ?>
                                <tr>
                                    <td></td>
                                    <td class="text-muted">Biaya Admin Bank</td>
                                    <td></td>
                                    <td class="text-end text-muted"><?php echo spp_format_rp($biayaAdminDefault); ?></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th colspan="3" class="fs-6">Total Pembayaran</th>
                                    <th class="text-end fs-5 text-success" id="totalDisplay">
                                        <?php echo spp_format_rp($totalUnpaid + $biayaAdminDefault); ?>
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
            <?php } ?>
        </div>
    </div>

    <!-- Kolom Kanan: Pilih Metode Pembayaran -->
    <div class="col-lg-5" id="metode">
        <div class="spp-card p-4 h-100">
            <h6 class="fw-bold mb-3">Pilih Metode Pembayaran</h6>

            <?php if ($isReadOnly) { ?>
                <div class="alert alert-info small rounded-3">
                    Akun <strong>Siswa</strong> memiliki akses baca saja (Read-Only). Pembayaran dilakukan melalui akun <strong>Wali Murid</strong>.
                </div>
                <a href="index.php" class="btn btn-spp-outline w-100">Kembali ke Dashboard</a>
            <?php } elseif (count($unpaid) === 0) { ?>
                <a href="riwayat.php" class="btn btn-spp-primary w-100 mb-2">Lihat Riwayat Kuitansi</a>
                <a href="index.php" class="btn btn-spp-outline w-100">Kembali ke Dashboard</a>
            <?php } else { ?>
                <div class="mb-3">
                    <div class="small fw-semibold text-muted mb-2">QRIS (Instan &amp; Dinamis) <span class="badge spp-badge-soft ms-1">Rekomendasi</span></div>
                    <label class="d-flex align-items-center justify-content-between border rounded-3 p-2 mb-2 cursor-pointer">
                        <span><input type="radio" name="metode" value="QRIS" class="form-check-input me-2" checked> QRIS (BCA, GoPay, OVO, DANA)</span>
                        <span class="small text-muted">Instan</span>
                    </label>
                </div>

                <div class="mb-3">
                    <div class="small fw-semibold text-muted mb-2">Virtual Account Bank (Verifikasi Otomatis)</div>
                    <div class="row g-2">
                        <?php foreach (['BCA VA', 'Mandiri VA', 'BNI VA', 'BRI VA'] as $va) { ?>
                            <div class="col-6">
                                <label class="d-flex align-items-center border rounded-3 p-2 small">
                                    <input type="radio" name="metode" value="<?php echo $va; ?>" class="form-check-input me-2"> <?php echo $va; ?>
                                </label>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="small fw-semibold text-muted mb-2">E-Wallet Direct App-to-App</div>
                    <div class="row g-2">
                        <?php foreach (['GoPay', 'OVO', 'DANA'] as $ew) { ?>
                            <div class="col-4">
                                <label class="d-flex align-items-center border rounded-3 p-2 small">
                                    <input type="radio" name="metode" value="<?php echo $ew; ?>" class="form-check-input me-1"> <?php echo $ew; ?>
                                </label>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="small text-muted mb-3">
                    Waktu penyelesaian transaksi <strong>15 menit</strong> setelah kode pembayaran diterbitkan.
                </div>

                <button type="submit" class="btn btn-spp-primary w-100 py-2 mb-2" id="btnBayar">
                    Lanjutkan Pembayaran (<span id="btnNominal"><?php echo spp_format_rp($totalUnpaid + $biayaAdminDefault); ?></span>)
                </button>
                <a href="index.php" class="btn btn-spp-outline w-100">Batal / Kembali ke Dashboard</a>
                </form>
            <?php } ?>
        </div>
    </div>
</div>

<?php if (count($unpaid) > 0 && !$isReadOnly) { ?>
<script>
    const checks = document.querySelectorAll('.bill-check');
    const totalDisplay = document.getElementById('totalDisplay');
    const btnNominal = document.getElementById('btnNominal');
    const btnBayar = document.getElementById('btnBayar');
    const adminFee = <?php echo $biayaAdminDefault; ?>;

    function formatRp(num) {
        return 'Rp ' + num.toLocaleString('id-ID');
    }

    function recalc() {
        let sum = 0;
        let count = 0;
        checks.forEach((c) => {
            if (c.checked) {
                sum += parseInt(c.dataset.nominal || '0', 10);
                count++;
            }
        });
        const total = count > 0 ? sum + adminFee : 0;
        totalDisplay.textContent = formatRp(total);
        btnNominal.textContent = formatRp(total);
        btnBayar.disabled = count === 0;
    }

    checks.forEach((c) => c.addEventListener('change', recalc));
</script>
<?php } ?>

<?php spp_render_footer(); ?>
