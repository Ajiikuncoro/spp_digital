<?php
include 'cek_admin.php';
require_once 'layout.php';

$kelasId = (int) ($_GET['kelas'] ?? 0);
$statusFilter = $_GET['status'] ?? 'semua';
$q = trim($_GET['q'] ?? '');

$sql = "SELECT p.*, s.nama_siswa, k.nama_kelas
        FROM pembayaran p
        JOIN siswa s ON p.nis = s.nis
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        WHERE 1=1";
$params = [];
$types = '';

if ($kelasId > 0) {
    $sql .= " AND s.id_kelas = ?";
    $params[] = $kelasId;
    $types .= 'i';
}
if (in_array($statusFilter, ['lunas', 'menunggu', 'kedaluwarsa'], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if ($q !== '') {
    $sql .= " AND (s.nama_siswa LIKE ? OR s.nis LIKE ? OR p.no_transaksi LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
$sql .= " ORDER BY COALESCE(p.paid_at, p.created_at) DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$rows = [];
$totalMasuk = 0;
$jmlLunas = 0;
$jmlMenunggu = 0;

while ($r = mysqli_fetch_assoc($res)) {
    if ($r['status'] === 'lunas') {
        $totalMasuk += (int) $r['total_bayar'];
        $jmlLunas++;
    } elseif ($r['status'] === 'menunggu') {
        $jmlMenunggu++;
    }
    $rows[] = $r;
}
mysqli_stmt_close($stmt);

// Ekspor CSV jika diminta
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=rekap_pembayaran_' . date('Ymd') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No Transaksi', 'NIS', 'Nama Siswa', 'Kelas', 'Metode', 'Tanggal', 'Nominal', 'Status']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['no_transaksi'],
            $r['nis'],
            $r['nama_siswa'],
            $r['nama_kelas'] ?? '-',
            $r['metode'],
            date('Y-m-d', strtotime($r['paid_at'] ?: $r['created_at'])),
            $r['total_bayar'],
            $r['status'],
        ]);
    }
    fclose($out);
    exit;
}

$kelasList = [];
$kRes = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
while ($kr = mysqli_fetch_assoc($kRes)) {
    $kelasList[] = $kr;
}

spp_render_header('Rekap Data Pembayaran', 'index.php');
?>

<div class="spp-card p-3 mb-4">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama / NISN / no. transaksi" value="<?php echo htmlspecialchars($q); ?>">
        </div>
        <div class="col-md-3">
            <select name="kelas" class="form-select form-select-sm">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $kl) { ?>
                    <option value="<?php echo (int) $kl['id_kelas']; ?>" <?php echo ($kelasId === (int) $kl['id_kelas']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($kl['nama_kelas']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="semua" <?php echo ($statusFilter === 'semua') ? 'selected' : ''; ?>>Semua Status</option>
                <option value="lunas" <?php echo ($statusFilter === 'lunas') ? 'selected' : ''; ?>>Lunas</option>
                <option value="menunggu" <?php echo ($statusFilter === 'menunggu') ? 'selected' : ''; ?>>Menunggu</option>
                <option value="kedaluwarsa" <?php echo ($statusFilter === 'kedaluwarsa') ? 'selected' : ''; ?>>Kedaluwarsa</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2 justify-content-md-end">
            <button type="submit" class="btn btn-spp-outline btn-sm">Filter</button>
            <a href="rekap_pembayaran.php?export=csv&kelas=<?php echo $kelasId; ?>&status=<?php echo urlencode($statusFilter); ?>&q=<?php echo urlencode($q); ?>" class="btn btn-spp-primary btn-sm">Ekspor Excel</a>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="spp-card p-3">
            <div class="small text-muted">Total Masuk</div>
            <div class="fs-4 fw-bold text-success"><?php echo spp_format_rp($totalMasuk); ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="spp-card p-3">
            <div class="small text-muted">Lunas</div>
            <div class="fs-4 fw-bold"><?php echo $jmlLunas; ?> transaksi</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="spp-card p-3">
            <div class="small text-muted">Menunggu</div>
            <div class="fs-4 fw-bold text-warning"><?php echo $jmlMenunggu; ?> transaksi</div>
        </div>
    </div>
</div>

<div class="spp-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-spp">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Kelas</th>
                    <th>Metode</th>
                    <th>Tanggal</th>
                    <th>Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($rows) === 0) { ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada data pembayaran.</td></tr>
            <?php } else {
                foreach ($rows as $r) { ?>
                <tr>
                    <td class="fw-semibold"><?php echo htmlspecialchars($r['nama_siswa']); ?></td>
                    <td><?php echo htmlspecialchars($r['nama_kelas'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($r['metode']); ?></td>
                    <td class="small text-muted"><?php echo htmlspecialchars(date('d M Y', strtotime($r['paid_at'] ?: $r['created_at']))); ?></td>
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
                </tr>
            <?php } } ?>
            </tbody>
        </table>
    </div>
</div>

<?php spp_render_footer(); ?>
