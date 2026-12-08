<?php
include 'cek_admin.php';
require_once 'layout.php';

$pesan = '';
$tipe = 'ok';
$nisCari = trim($_GET['nis'] ?? $_POST['nis_siswa'] ?? '');

$siswa = null;
$unpaid = [];

if ($nisCari !== '') {
    $stmtS = mysqli_prepare($koneksi, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE s.nis = ? OR s.nama_siswa LIKE ? LIMIT 1");
    $like = '%' . $nisCari . '%';
    mysqli_stmt_bind_param($stmtS, "ss", $nisCari, $like);
    mysqli_stmt_execute($stmtS);
    $resS = mysqli_stmt_get_result($stmtS);
    $siswa = mysqli_fetch_assoc($resS);
    mysqli_stmt_close($stmtS);

    if ($siswa) {
        $stmtT = mysqli_prepare($koneksi, "SELECT * FROM tagihan WHERE nis = ? AND status = 'belum_lunas' ORDER BY jatuh_tempo ASC");
        mysqli_stmt_bind_param($stmtT, "s", $siswa['nis']);
        mysqli_stmt_execute($stmtT);
        $resT = mysqli_stmt_get_result($stmtT);
        while ($rt = mysqli_fetch_assoc($resT)) {
            $unpaid[] = $rt;
        }
        mysqli_stmt_close($stmtT);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_manual']) && $siswa) {
    $selectedIds = $_POST['tagihan_ids'] ?? [];
    $metode = $_POST['metode_penerimaan'] ?? 'Tunai / Loket';
    $catatan = trim($_POST['catatan'] ?? '');
    $allowedMetode = ['Tunai / Loket', 'Transfer Manual'];
    if (!in_array($metode, $allowedMetode, true)) {
        $metode = 'Tunai / Loket';
    }

    if (!is_array($selectedIds) || count($selectedIds) === 0) {
        $pesan = "Pilih minimal satu tagihan yang dibayarkan.";
        $tipe = 'error';
    } else {
        $idSet = array_map('intval', $selectedIds);
        $validItems = [];
        $totalTagihan = 0;
        foreach ($unpaid as $u) {
            if (in_array((int) $u['id_tagihan'], $idSet, true)) {
                $validItems[] = $u;
                $totalTagihan += (int) $u['nominal'];
            }
        }

        if (count($validItems) === 0 || $totalTagihan <= 0) {
            $pesan = "Tagihan tidak valid atau sudah lunas.";
            $tipe = 'error';
        } else {
            $noTrx = '#TRX-LOC-' . date('Ym') . '-' . random_int(1000, 9999);
            $idRef = '#BILL-LOC-' . random_int(10000, 99999);
            $now = date('Y-m-d H:i:s');
            $nisSiswa = $siswa['nis'];

            $stmtIns = mysqli_prepare($koneksi, "INSERT INTO pembayaran (no_transaksi, id_referensi, nis, metode, nominal_tagihan, biaya_admin, total_bayar, status, catatan, paid_at) VALUES (?, ?, ?, ?, ?, 0, ?, 'lunas', ?, ?)");
            mysqli_stmt_bind_param($stmtIns, "ssssiiss", $noTrx, $idRef, $nisSiswa, $metode, $totalTagihan, $totalTagihan, $catatan, $now);
            if (mysqli_stmt_execute($stmtIns)) {
                $idPay = mysqli_insert_id($koneksi);
                mysqli_stmt_close($stmtIns);

                $stmtDet = mysqli_prepare($koneksi, "INSERT INTO pembayaran_detail (id_pembayaran, id_tagihan, nominal) VALUES (?, ?, ?)");
                $stmtUpd = mysqli_prepare($koneksi, "UPDATE tagihan SET status = 'lunas' WHERE id_tagihan = ?");
                foreach ($validItems as $vi) {
                    $tid = (int) $vi['id_tagihan'];
                    $tnom = (int) $vi['nominal'];
                    mysqli_stmt_bind_param($stmtDet, "iii", $idPay, $tid, $tnom);
                    mysqli_stmt_execute($stmtDet);
                    mysqli_stmt_bind_param($stmtUpd, "i", $tid);
                    mysqli_stmt_execute($stmtUpd);
                }
                mysqli_stmt_close($stmtDet);
                mysqli_stmt_close($stmtUpd);

                header("Location: kuitansi.php?id=" . $idPay);
                exit;
            }
            mysqli_stmt_close($stmtIns);
            $pesan = "Gagal memverifikasi pembayaran manual.";
            $tipe = 'error';
        }
    }
}

$totalDefault = array_sum(array_map(fn($x) => (int) $x['nominal'], $unpaid));
spp_render_header('Verifikasi Manual', 'index.php', $pesan, $tipe);
?>

<div class="alert alert-warning bg-warning bg-opacity-10 border-warning-subtle rounded-3 py-2 px-3 small mb-4">
    Untuk pembayaran tunai di loket atau transfer manual. Kuitansi resmi terbit otomatis setelah petugas mengonfirmasi penerimaan dana.
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="spp-card p-4 mb-3">
            <h6 class="fw-bold mb-2">Cari Siswa</h6>
            <form method="GET" class="d-flex gap-2 mb-3">
                <input type="text" name="nis" class="form-control form-control-sm" placeholder="Masukkan NISN atau nama siswa (mis. 20231104)" value="<?php echo htmlspecialchars($nisCari); ?>" required>
                <button type="submit" class="btn btn-spp-primary btn-sm px-3">Cari</button>
            </form>

            <?php if ($nisCari !== '' && !$siswa) { ?>
                <div class="alert alert-danger small py-2 mb-0">Siswa tidak ditemukan.</div>
            <?php } elseif ($siswa) { ?>
                <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-light">
                    <span class="spp-avatar-lg"><?php echo htmlspecialchars(spp_inisial($siswa['nama_siswa'])); ?></span>
                    <div>
                        <div class="fw-bold"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                        <div class="small text-muted">NISN <?php echo htmlspecialchars($siswa['nis']); ?> &bull; Kelas <?php echo htmlspecialchars($siswa['nama_kelas'] ?? '-'); ?></div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <?php if ($siswa) { ?>
        <form method="POST" id="manualForm" class="spp-card p-4">
            <input type="hidden" name="nis_siswa" value="<?php echo htmlspecialchars($siswa['nis']); ?>">
            <h6 class="fw-bold mb-3">Pilih Tagihan yang Dibayar</h6>

            <?php if (count($unpaid) === 0) { ?>
                <div class="alert alert-success small mb-0">Seluruh tagihan siswa ini sudah lunas.</div>
            <?php } else { ?>
                <div class="mb-3">
                    <?php foreach ($unpaid as $u) { ?>
                        <label class="d-flex justify-content-between align-items-center border rounded-3 p-2 mb-2 small">
                            <span>
                                <input type="checkbox" name="tagihan_ids[]" value="<?php echo (int) $u['id_tagihan']; ?>" class="form-check-input me-2 manual-check" data-nominal="<?php echo (int) $u['nominal']; ?>" checked>
                                <strong><?php echo htmlspecialchars($u['periode']); ?></strong>
                            </span>
                            <span class="fw-bold"><?php echo spp_format_rp((int) $u['nominal']); ?></span>
                        </label>
                    <?php } ?>
                </div>

                <h6 class="fw-bold small mb-2">Metode Penerimaan</h6>
                <div class="d-flex gap-2 mb-3">
                    <label class="btn btn-spp-outline btn-sm flex-fill">
                        <input type="radio" name="metode_penerimaan" value="Tunai / Loket" class="form-check-input me-1" checked> Tunai (Loket)
                    </label>
                    <label class="btn btn-spp-outline btn-sm flex-fill">
                        <input type="radio" name="metode_penerimaan" value="Transfer Manual" class="form-check-input me-1"> Transfer Manual
                    </label>
                </div>

                <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan (opsional)</label>
                    <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Contoh: dibayar wali di loket">
                </div>
            <?php } ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="spp-card p-4">
            <h6 class="fw-bold mb-3">Ringkasan Pembayaran</h6>
            <div class="row g-2 small mb-3">
                <div class="col-5 text-muted">Siswa</div>
                <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($siswa['nama_siswa']); ?></div>
                <div class="col-5 text-muted">NISN / Kelas</div>
                <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($siswa['nis'] . ' • ' . ($siswa['nama_kelas'] ?? '-')); ?></div>
                <div class="col-5 text-muted">Item Tagihan</div>
                <div class="col-7 fw-semibold text-end" id="manualCount"><?php echo count($unpaid); ?> item</div>
            </div>
            <div class="d-flex justify-content-between align-items-center py-3 border-top border-bottom mb-3">
                <span class="fw-bold">Total Dibayarkan</span>
                <span class="fs-4 fw-bold text-success" id="manualTotal"><?php echo spp_format_rp($totalDefault); ?></span>
            </div>

            <?php if (count($unpaid) > 0) { ?>
                <button type="submit" name="konfirmasi_manual" value="1" class="btn btn-spp-primary w-100 mb-2" id="btnManualConfirm">
                    Konfirmasi &amp; Terbitkan Kuitansi
                </button>
            <?php } ?>
            <a href="index.php" class="btn btn-spp-outline w-100">Batal</a>
        </div>
        </form>
        <?php } else { ?>
    </div>
    <div class="col-lg-5">
        <div class="spp-card p-4 text-muted small">
            Cari siswa terlebih dahulu untuk menampilkan daftar tagihan yang dapat diverifikasi secara manual.
        </div>
    </div>
    <?php } ?>
</div>

<?php if ($siswa && count($unpaid) > 0) { ?>
<script>
    const mChecks = document.querySelectorAll('.manual-check');
    const mTotal = document.getElementById('manualTotal');
    const mCount = document.getElementById('manualCount');
    const mBtn = document.getElementById('btnManualConfirm');

    function updateManual() {
        let sum = 0;
        let cnt = 0;
        mChecks.forEach((c) => {
            if (c.checked) {
                sum += parseInt(c.dataset.nominal || '0', 10);
                cnt++;
            }
        });
        mCount.textContent = cnt + ' item';
        mTotal.textContent = 'Rp ' + sum.toLocaleString('id-ID');
        mBtn.disabled = cnt === 0;
    }
    mChecks.forEach((c) => c.addEventListener('change', updateManual));
</script>
<?php } ?>

<?php spp_render_footer(); ?>
