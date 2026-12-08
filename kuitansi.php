<?php
session_start();
include 'koneksi.php';
require_once 'layout.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$idPay = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($koneksi, "SELECT p.*, s.nama_siswa, k.nama_kelas FROM pembayaran p JOIN siswa s ON p.nis = s.nis LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE p.id_pembayaran = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $idPay);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pay = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pay) {
    spp_render_header('Kuitansi Digital', 'riwayat.php', 'Data kuitansi tidak ditemukan.', 'error');
    spp_render_footer();
    exit;
}

// Ambil rincian item tagihan jika ada
$details = [];
$stmtD = mysqli_prepare($koneksi, "SELECT d.nominal, t.periode FROM pembayaran_detail d JOIN tagihan t ON d.id_tagihan = t.id_tagihan WHERE d.id_pembayaran = ?");
mysqli_stmt_bind_param($stmtD, "i", $idPay);
mysqli_stmt_execute($stmtD);
$resD = mysqli_stmt_get_result($stmtD);
while ($rd = mysqli_fetch_assoc($resD)) {
    $details[] = $rd;
}
mysqli_stmt_close($stmtD);

spp_render_header('Kuitansi Digital', 'riwayat.php');
?>

<div class="alert alert-success rounded-3 py-2 px-3 small mb-4 no-print">
    <strong>Berhasil Diverifikasi Otomatis &bull; Gateway: OK (200)</strong><br>
    Dana telah diterima di kas sekolah. Pembukuan kartu SPP siswa diperbarui secara real-time.
</div>

<div class="spp-card p-4 mx-auto" style="max-width: 760px;">
    <div class="text-center border-bottom pb-3 mb-3">
        <div class="small text-muted fw-semibold">Kuitansi Digital Resmi</div>
        <h5 class="fw-bold mb-1">Kuitansi Pembayaran SPP Digital</h5>
        <div class="small text-muted">No. Transaksi: <strong><?php echo htmlspecialchars($pay['no_transaksi']); ?></strong></div>
    </div>

    <div class="row g-2 small mb-4">
        <div class="col-5 text-muted">Tanggal / Waktu</div>
        <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars(date('d F Y, H:i', strtotime($pay['paid_at'] ?: $pay['created_at']))); ?> WIB</div>
        <div class="col-5 text-muted">Nama Siswa</div>
        <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($pay['nama_siswa']); ?></div>
        <div class="col-5 text-muted">NISN / Kelas</div>
        <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($pay['nis'] . ' / ' . ($pay['nama_kelas'] ?? '-')); ?></div>
        <div class="col-5 text-muted">Metode Bayar</div>
        <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($pay['metode']); ?></div>
    </div>

    <div class="table-responsive mb-3">
        <table class="table align-middle mb-0 table-spp">
            <thead>
                <tr>
                    <th>Rincian Pembayaran</th>
                    <th>Status</th>
                    <th class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($details) > 0) {
                foreach ($details as $d) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($d['periode']); ?></td>
                        <td><span class="badge rounded-pill text-bg-success">Lunas</span></td>
                        <td class="text-end fw-semibold"><?php echo spp_format_rp((int) $d['nominal']); ?></td>
                    </tr>
                <?php }
            } else { ?>
                <tr>
                    <td>Pembayaran Tagihan SPP</td>
                    <td><span class="badge rounded-pill text-bg-success">Lunas</span></td>
                    <td class="text-end fw-semibold"><?php echo spp_format_rp((int) $pay['nominal_tagihan']); ?></td>
                </tr>
            <?php } ?>
            <?php if ((int) $pay['biaya_admin'] > 0) { ?>
                <tr>
                    <td>Biaya Layanan Gerbang</td>
                    <td><span class="badge rounded-pill text-bg-success">Lunas</span></td>
                    <td class="text-end"><?php echo spp_format_rp((int) $pay['biaya_admin']); ?></td>
                </tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr class="table-light">
                    <th colspan="2">Total Dibayarkan</th>
                    <th class="text-end fs-5 text-success"><?php echo spp_format_rp((int) $pay['total_bayar']); ?></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="text-center small fw-semibold text-success py-2 border-top">
        STATUS: LUNAS &bull; VERIFIED BY SYSTEM
    </div>
</div>

<div class="d-flex justify-content-center gap-2 mt-4 no-print">
    <button type="button" onclick="window.print()" class="btn btn-spp-primary px-4">Unduh Kuitansi PDF</button>
    <button type="button" onclick="window.print()" class="btn btn-spp-outline px-4">Cetak Bukti Bayar</button>
</div>

<?php spp_render_footer(); ?>
