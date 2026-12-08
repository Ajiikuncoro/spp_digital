<?php
include 'cek_admin.php';
require_once 'layout.php';

$jenis = $_GET['jenis'] ?? 'rekap';
$periode = trim($_GET['periode'] ?? 'Okt 2024');
$format = $_GET['format'] ?? 'pdf';
$kelasId = (int) ($_GET['kelas'] ?? 0);

// Hitung ringkasan dari DB
$resPemasukan = mysqli_query($koneksi, "SELECT COALESCE(SUM(total_bayar), 0) AS total FROM pembayaran WHERE status = 'lunas'");
$totalPemasukan = (int) (mysqli_fetch_assoc($resPemasukan)['total'] ?? 0);

$resSiswa = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM siswa");
$siswaTerdaftar = (int) (mysqli_fetch_assoc($resSiswa)['jml'] ?? 0);

$resMenunggak = mysqli_query($koneksi, "SELECT COUNT(DISTINCT nis) AS jml FROM tagihan WHERE status = 'belum_lunas'");
$siswaMenunggak = (int) (mysqli_fetch_assoc($resMenunggak)['jml'] ?? 0);
$siswaLunas = max(0, $siswaTerdaftar - $siswaMenunggak);
$persen = ($siswaTerdaftar > 0) ? round(($siswaLunas / $siswaTerdaftar) * 100) : 0;

if (isset($_GET['download']) && $_GET['download'] === '1') {
    if ($format === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=laporan_spp_' . date('Ymd') . '.csv');
        $out = fopen('php://output', 'w');
        if ($jenis === 'tunggakan') {
            fputcsv($out, ['NIS', 'Nama Siswa', 'Kelas', 'Periode', 'Nominal', 'Jatuh Tempo']);
            $qRes = mysqli_query($koneksi, "SELECT t.*, s.nama_siswa, k.nama_kelas FROM tagihan t JOIN siswa s ON t.nis = s.nis LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE t.status = 'belum_lunas'");
            while ($row = mysqli_fetch_assoc($qRes)) {
                fputcsv($out, [$row['nis'], $row['nama_siswa'], $row['nama_kelas'] ?? '-', $row['periode'], $row['nominal'], $row['jatuh_tempo']]);
            }
        } else {
            fputcsv($out, ['No Transaksi', 'NIS', 'Nama Siswa', 'Metode', 'Total Bayar', 'Status', 'Tanggal']);
            $qRes = mysqli_query($koneksi, "SELECT p.*, s.nama_siswa FROM pembayaran p JOIN siswa s ON p.nis = s.nis WHERE p.status = 'lunas'");
            while ($row = mysqli_fetch_assoc($qRes)) {
                fputcsv($out, [$row['no_transaksi'], $row['nis'], $row['nama_siswa'], $row['metode'], $row['total_bayar'], $row['status'], $row['paid_at'] ?: $row['created_at']]);
            }
        }
        fclose($out);
        exit;
    }
}

$kelasList = [];
$kRes = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
while ($kr = mysqli_fetch_assoc($kRes)) {
    $kelasList[] = $kr;
}

spp_render_header('Laporan & Ekspor', 'index.php');
?>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="spp-card p-4 h-100">
            <h6 class="fw-bold mb-3">Parameter Laporan</h6>
            <form method="GET">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Laporan</label>
                    <div class="d-flex gap-2">
                        <label class="btn btn-sm <?php echo ($jenis === 'rekap') ? 'btn-spp-primary' : 'btn-spp-outline'; ?> flex-fill">
                            <input type="radio" name="jenis" value="rekap" class="d-none" <?php echo ($jenis === 'rekap') ? 'checked' : ''; ?> onchange="this.form.submit()"> Rekap Pembayaran Bulanan
                        </label>
                        <label class="btn btn-sm <?php echo ($jenis === 'tunggakan') ? 'btn-spp-primary' : 'btn-spp-outline'; ?> flex-fill">
                            <input type="radio" name="jenis" value="tunggakan" class="d-none" <?php echo ($jenis === 'tunggakan') ? 'checked' : ''; ?> onchange="this.form.submit()"> Monitoring Tunggakan
                        </label>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label small fw-semibold">Periode</label>
                        <input type="text" name="periode" class="form-control form-control-sm" value="<?php echo htmlspecialchars($periode); ?>">
                    </div>
                    <div class="col-sm-6">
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
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Format File</label>
                    <div class="d-flex gap-2">
                        <label class="btn btn-sm <?php echo ($format === 'pdf') ? 'btn-spp-primary' : 'btn-spp-outline'; ?> flex-fill">
                            <input type="radio" name="format" value="pdf" class="d-none" <?php echo ($format === 'pdf') ? 'checked' : ''; ?> onchange="this.form.submit()"> PDF (Cetak)
                        </label>
                        <label class="btn btn-sm <?php echo ($format === 'csv') ? 'btn-spp-primary' : 'btn-spp-outline'; ?> flex-fill">
                            <input type="radio" name="format" value="csv" class="d-none" <?php echo ($format === 'csv') ? 'checked' : ''; ?> onchange="this.form.submit()"> Excel (.csv)
                        </label>
                    </div>
                </div>

                <?php if ($format === 'pdf') { ?>
                    <button type="button" onclick="window.print()" class="btn btn-spp-primary w-100">Buat &amp; Unduh Laporan (PDF)</button>
                <?php } else { ?>
                    <button type="submit" name="download" value="1" class="btn btn-spp-primary w-100">Buat &amp; Unduh Laporan (Excel / CSV)</button>
                <?php } ?>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="spp-card p-4 h-100">
            <h6 class="fw-bold mb-3">Pratinjau Ringkasan</h6>
            <div class="row g-2 small mb-3">
                <div class="col-6 text-muted">Total Pemasukan</div>
                <div class="col-6 fw-bold text-end text-success"><?php echo spp_format_rp($totalPemasukan); ?></div>
                <div class="col-6 text-muted">Siswa Lunas</div>
                <div class="col-6 fw-bold text-end"><?php echo $siswaLunas; ?></div>
                <div class="col-6 text-muted">Siswa Menunggak</div>
                <div class="col-6 fw-bold text-end text-danger"><?php echo $siswaMenunggak; ?></div>
                <div class="col-6 text-muted">Siswa Terdaftar</div>
                <div class="col-6 fw-bold text-end"><?php echo $siswaTerdaftar; ?></div>
            </div>
            <div class="progress mb-2" style="height: 8px;">
                <div class="progress-bar bg-success" style="width: <?php echo $persen; ?>%;"></div>
            </div>
            <div class="small text-muted"><?php echo $persen; ?>% siswa memenuhi kewajiban SPP</div>
        </div>
    </div>
</div>

<div class="spp-card p-3 no-print">
    <h6 class="fw-bold mb-3">Akses Cepat Ekspor</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-spp">
            <thead>
                <tr>
                    <th>Nama Laporan</th>
                    <th>Format</th>
                    <th>Periode</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="fw-semibold">Rekap Pembayaran <?php echo htmlspecialchars($periode); ?></td>
                    <td>CSV / Excel</td>
                    <td><?php echo htmlspecialchars($periode); ?></td>
                    <td><a href="laporan.php?jenis=rekap&format=csv&download=1" class="btn btn-spp-outline btn-sm">Unduh</a></td>
                </tr>
                <tr>
                    <td class="fw-semibold">Daftar Tunggakan <?php echo htmlspecialchars($periode); ?></td>
                    <td>CSV / Excel</td>
                    <td><?php echo htmlspecialchars($periode); ?></td>
                    <td><a href="laporan.php?jenis=tunggakan&format=csv&download=1" class="btn btn-spp-outline btn-sm">Unduh</a></td>
                </tr>
                <tr>
                    <td class="fw-semibold">Ringkasan Laporan Resmi</td>
                    <td>PDF (Cetak)</td>
                    <td><?php echo htmlspecialchars($periode); ?></td>
                    <td><button type="button" onclick="window.print()" class="btn btn-spp-outline btn-sm">Cetak</button></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php spp_render_footer(); ?>
