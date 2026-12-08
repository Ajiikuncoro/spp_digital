<?php
session_start();
include 'koneksi.php';
require_once 'layout.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$siswa = spp_get_siswa_for_user($koneksi, $user);
$nisSiswa = $siswa['nis'] ?? '';

$filterStatus = $_GET['status'] ?? 'semua';
$cari = trim($_GET['q'] ?? '');

$rows = [];
$totalDibayar = 0;
$totalKuitansi = 0;

if ($nisSiswa !== '') {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM pembayaran WHERE nis = ? ORDER BY COALESCE(paid_at, created_at) DESC");
    mysqli_stmt_bind_param($stmt, "s", $nisSiswa);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($r = mysqli_fetch_assoc($res)) {
        if ($r['status'] === 'lunas') {
            $totalDibayar += (int) $r['total_bayar'];
            $totalKuitansi++;
        }
        $rows[] = $r;
    }
    mysqli_stmt_close($stmt);
}

$filtered = array_filter($rows, function ($r) use ($filterStatus, $cari) {
    if ($filterStatus === 'lunas' && $r['status'] !== 'lunas') return false;
    if ($filterStatus === 'menunggu' && $r['status'] !== 'menunggu') return false;
    if ($filterStatus === 'gagal' && $r['status'] !== 'kedaluwarsa') return false;
    if ($cari !== '') {
        $haystack = strtolower($r['no_transaksi'] . ' ' . $r['metode'] . ' ' . $r['id_referensi']);
        if (strpos($haystack, strtolower($cari)) === false) return false;
    }
    return true;
});

spp_render_header('Riwayat Transaksi', 'index.php');
?>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="spp-card p-3 h-100">
            <div class="small text-muted mb-1">Total Transaksi</div>
            <div class="fs-4 fw-bold"><?php echo count($rows); ?> transaksi</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="spp-card p-3 h-100">
            <div class="small text-muted mb-1">Total Dibayar</div>
            <div class="fs-4 fw-bold text-success"><?php echo spp_format_rp($totalDibayar); ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="spp-card p-3 h-100">
            <div class="small text-muted mb-1">Kuitansi Tersedia</div>
            <div class="fs-4 fw-bold"><?php echo $totalKuitansi; ?> kuitansi</div>
        </div>
    </div>
</div>

<div class="spp-card p-3">
    <form method="GET" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex gap-1 flex-wrap">
            <?php
            $tabs = [
                'semua'    => 'Semua',
                'lunas'    => 'Lunas',
                'menunggu' => 'Menunggu',
                'gagal'    => 'Gagal',
            ];
            foreach ($tabs as $k => $lbl) {
                $active = ($filterStatus === $k) ? 'btn-spp-primary' : 'btn-spp-outline';
            ?>
                <a href="riwayat.php?status=<?php echo $k; ?>&q=<?php echo urlencode($cari); ?>" class="btn btn-sm <?php echo $active; ?>"><?php echo $lbl; ?></a>
            <?php } ?>
        </div>
        <div class="d-flex gap-2">
            <input type="text" name="status" value="<?php echo htmlspecialchars($filterStatus); ?>" hidden>
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari no. kuitansi / metode..." value="<?php echo htmlspecialchars($cari); ?>">
            <button type="submit" class="btn btn-spp-outline btn-sm">Cari</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-spp">
            <thead>
                <tr>
                    <th>No. Kuitansi</th>
                    <th>Tanggal &bull; Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($filtered) === 0) { ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada transaksi yang sesuai.</td></tr>
            <?php } else {
                foreach ($filtered as $r) {
                    $tgl = date('d M Y', strtotime($r['paid_at'] ?: $r['created_at']));
            ?>
                <tr>
                    <td class="fw-semibold"><?php echo htmlspecialchars($r['no_transaksi']); ?></td>
                    <td class="small text-muted"><?php echo htmlspecialchars($tgl . ' • ' . $r['metode']); ?></td>
                    <td class="fw-semibold"><?php echo spp_format_rp((int) $r['total_bayar']); ?></td>
                    <td>
                        <?php if ($r['status'] === 'lunas') { ?>
                            <span class="badge rounded-pill text-bg-success">Lunas</span>
                        <?php } elseif ($r['status'] === 'menunggu') { ?>
                            <span class="badge rounded-pill text-bg-warning text-dark">Menunggu</span>
                        <?php } else { ?>
                            <span class="badge rounded-pill text-bg-danger">Kedaluwarsa</span>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if ($r['status'] === 'lunas') { ?>
                            <a href="kuitansi.php?id=<?php echo (int) $r['id_pembayaran']; ?>" class="btn btn-spp-outline btn-sm">Kuitansi</a>
                        <?php } else { ?>
                            <a href="status_pembayaran.php?id=<?php echo (int) $r['id_pembayaran']; ?>" class="btn btn-spp-outline btn-sm">Detail</a>
                        <?php } ?>
                    </td>
                </tr>
            <?php } } ?>
            </tbody>
        </table>
    </div>
</div>

<?php spp_render_footer(); ?>
