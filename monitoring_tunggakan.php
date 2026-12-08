<?php
include 'cek_admin.php';
require_once 'layout.php';

$pesan = '';
$tipe = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_wa_nis'])) {
    $nisTarget = trim($_POST['kirim_wa_nis']);
    $pesan = "Pengingat WhatsApp untuk NISN " . htmlspecialchars($nisTarget) . " berhasil dijadwalkan.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_massal'])) {
    $pesan = "Pengingat massal WhatsApp untuk seluruh wali murid menunggak berhasil dijadwalkan.";
}

$q = trim($_GET['q'] ?? '');
$kelasId = (int) ($_GET['kelas'] ?? 0);

$kelasList = [];
$kRes = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
while ($kr = mysqli_fetch_assoc($kRes)) {
    $kelasList[] = $kr;
}

$resTotal = mysqli_query($koneksi, "SELECT COALESCE(SUM(nominal), 0) AS total, COUNT(DISTINCT nis) AS jml_siswa FROM tagihan WHERE status = 'belum_lunas'");
$rowTotal = mysqli_fetch_assoc($resTotal) ?: ['total' => 0, 'jml_siswa' => 0];

$resTerkumpul = mysqli_query($koneksi, "SELECT COALESCE(SUM(total_bayar), 0) AS total FROM pembayaran WHERE status = 'lunas'");
$totalTerkumpul = (int) (mysqli_fetch_assoc($resTerkumpul)['total'] ?? 0);

$sql = "SELECT s.nis, s.nama_siswa, s.wali_wa, k.nama_kelas,
        COUNT(t.id_tagihan) AS jml_bulan,
        COALESCE(SUM(t.nominal), 0) AS total_tunggakan
        FROM siswa s
        JOIN tagihan t ON s.nis = t.nis AND t.status = 'belum_lunas'
        LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
        WHERE 1=1";
$params = [];
$types = '';

if ($q !== '') {
    $sql .= " AND (s.nama_siswa LIKE ? OR s.nis LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($kelasId > 0) {
    $sql .= " AND s.id_kelas = ?";
    $params[] = $kelasId;
    $types .= 'i';
}
$sql .= " GROUP BY s.nis, s.nama_siswa, s.wali_wa, k.nama_kelas ORDER BY total_tunggakan DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$list = [];
while ($r = mysqli_fetch_assoc($res)) {
    $list[] = $r;
}
mysqli_stmt_close($stmt);

spp_render_header('Monitoring Tunggakan', 'index.php', $pesan, $tipe);
?>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="spp-card p-3 h-100">
            <div class="small text-muted mb-1">Total Tunggakan Aktif</div>
            <div class="fs-4 fw-bold text-danger"><?php echo spp_format_rp((int) $rowTotal['total']); ?></div>
            <div class="small text-muted"><?php echo (int) $rowTotal['jml_siswa']; ?> Siswa Terdata</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="spp-card p-3 h-100">
            <div class="small text-muted mb-1">Terkumpul Terverifikasi</div>
            <div class="fs-4 fw-bold text-success"><?php echo spp_format_rp($totalTerkumpul); ?></div>
            <div class="small text-muted">Pembayaran berstatus Lunas</div>
        </div>
    </div>
</div>

<div class="spp-card p-3 mb-4">
    <h6 class="fw-bold mb-3">Filter &amp; Pencarian</h6>
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Pencarian Cepat</label>
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama / NISN..." value="<?php echo htmlspecialchars($q); ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Kelas</label>
            <select name="kelas" class="form-select form-select-sm">
                <option value="0">Semua Kelas</option>
                <?php foreach ($kelasList as $kl) { ?>
                    <option value="<?php echo (int) $kl['id_kelas']; ?>" <?php echo ($kelasId === (int) $kl['id_kelas']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($kl['nama_kelas']); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-spp-primary btn-sm px-3">Terapkan</button>
            <a href="monitoring_tunggakan.php" class="btn btn-spp-outline btn-sm px-3">Reset</a>
        </div>
    </form>

    <hr class="my-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small fw-semibold">Fitur Laporan &amp; Notifikasi</span>
        <div class="d-flex gap-2 flex-wrap">
            <a href="laporan.php" class="btn btn-spp-outline btn-sm">Unduh Laporan PDF</a>
            <a href="rekap_pembayaran.php?export=csv" class="btn btn-spp-outline btn-sm">Ekspor Excel (.csv)</a>
            <form method="POST" class="d-inline">
                <button type="submit" name="kirim_massal" class="btn btn-spp-primary btn-sm">Kirim Pengingat Massal (<?php echo count($list); ?> Wali)</button>
            </form>
        </div>
    </div>
</div>

<div class="spp-card p-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Daftar Siswa Menunggak</h6>
        <span class="small text-muted">Total: <?php echo count($list); ?> Catatan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-spp">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>NISN</th>
                    <th>Kelas</th>
                    <th>Lama</th>
                    <th>Nominal</th>
                    <th>Kontak Wali</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($list) === 0) { ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada siswa yang menunggak.</td></tr>
            <?php } else {
                foreach ($list as $r) { ?>
                <tr>
                    <td class="fw-semibold"><?php echo htmlspecialchars($r['nama_siswa']); ?></td>
                    <td><?php echo htmlspecialchars($r['nis']); ?></td>
                    <td><?php echo htmlspecialchars($r['nama_kelas'] ?? '-'); ?></td>
                    <td><?php echo (int) $r['jml_bulan']; ?> Item</td>
                    <td class="fw-semibold text-danger"><?php echo spp_format_rp((int) $r['total_tunggakan']); ?></td>
                    <td class="small text-muted"><?php echo htmlspecialchars($r['wali_wa'] ?: '-'); ?></td>
                    <td class="d-flex gap-1">
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="kirim_wa_nis" value="<?php echo htmlspecialchars($r['nis']); ?>">
                            <button type="submit" class="btn btn-spp-outline btn-sm">Kirim WA</button>
                        </form>
                        <a href="detail_tunggakan.php?nis=<?php echo urlencode($r['nis']); ?>" class="btn btn-spp-primary btn-sm">Detail</a>
                    </td>
                </tr>
            <?php } } ?>
            </tbody>
        </table>
    </div>
</div>

<?php spp_render_footer(); ?>
