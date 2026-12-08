<?php
session_start();
include 'koneksi.php';
require_once 'layout.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$idPay = (int) ($_GET['id'] ?? 0);
$pesan = '';
$tipe = 'ok';

$stmt = mysqli_prepare($koneksi, "SELECT p.*, s.nama_siswa, k.nama_kelas FROM pembayaran p JOIN siswa s ON p.nis = s.nis LEFT JOIN kelas k ON s.id_kelas = k.id_kelas WHERE p.id_pembayaran = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $idPay);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$pay = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$pay) {
    spp_render_header('Status Transaksi', 'tagihan_wali.php', 'Transaksi pembayaran tidak ditemukan.', 'error');
    spp_render_footer();
    exit;
}

// Cek apakah sudah melewati batas_waktu jika masih menunggu
if ($pay['status'] === 'menunggu' && $pay['batas_waktu'] && strtotime($pay['batas_waktu']) < time()) {
    $stmtExp = mysqli_prepare($koneksi, "UPDATE pembayaran SET status = 'kedaluwarsa' WHERE id_pembayaran = ?");
    mysqli_stmt_bind_param($stmtExp, "i", $idPay);
    mysqli_stmt_execute($stmtExp);
    mysqli_stmt_close($stmtExp);
    $pay['status'] = 'kedaluwarsa';
}

// Handle aksi konfirmasi simulasi bayar / tandai kedaluwarsa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($user['role'] ?? '') !== 'siswa') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'konfirmasi_bayar' && $pay['status'] === 'menunggu') {
        $now = date('Y-m-d H:i:s');
        $stmtUp = mysqli_prepare($koneksi, "UPDATE pembayaran SET status = 'lunas', paid_at = ? WHERE id_pembayaran = ?");
        mysqli_stmt_bind_param($stmtUp, "si", $now, $idPay);
        mysqli_stmt_execute($stmtUp);
        mysqli_stmt_close($stmtUp);

        // Update semua tagihan terkait menjadi lunas
        $stmtT = mysqli_prepare($koneksi, "UPDATE tagihan t JOIN pembayaran_detail d ON t.id_tagihan = d.id_tagihan SET t.status = 'lunas' WHERE d.id_pembayaran = ?");
        mysqli_stmt_bind_param($stmtT, "i", $idPay);
        mysqli_stmt_execute($stmtT);
        mysqli_stmt_close($stmtT);

        // Tambahkan notifikasi pembayaran berhasil
        $uname = $user['username'] ?? '';
        $judulNotif = 'Pembayaran berhasil';
        $isiNotif = 'Pembayaran ' . $pay['no_transaksi'] . ' sebesar ' . spp_format_rp((int) $pay['total_bayar']) . ' telah diverifikasi.';
        $stmtN = mysqli_prepare($koneksi, "INSERT INTO notifikasi (username, judul, pesan, tipe) VALUES (?, ?, ?, 'pembayaran')");
        mysqli_stmt_bind_param($stmtN, "sss", $uname, $judulNotif, $isiNotif);
        mysqli_stmt_execute($stmtN);
        mysqli_stmt_close($stmtN);

        header("Location: kuitansi.php?id=" . $idPay);
        exit;
    } elseif ($aksi === 'simulasi_gagal' && $pay['status'] === 'menunggu') {
        $stmtFail = mysqli_prepare($koneksi, "UPDATE pembayaran SET status = 'kedaluwarsa' WHERE id_pembayaran = ?");
        mysqli_stmt_bind_param($stmtFail, "i", $idPay);
        mysqli_stmt_execute($stmtFail);
        mysqli_stmt_close($stmtFail);
        $pay['status'] = 'kedaluwarsa';
    }
}

if ($pay['status'] === 'lunas') {
    header("Location: kuitansi.php?id=" . $idPay);
    exit;
}

if ($pay['status'] === 'kedaluwarsa') {
    // Screen 6: Pembayaran Gagal / Kedaluwarsa
    spp_render_header('Pembayaran Gagal', 'tagihan_wali.php');
?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="spp-card p-5 text-center h-100 d-flex flex-column justify-content-center align-items-center">
                <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px; font-size: 2rem; font-weight: 700;">
                    &times;
                </div>
                <h4 class="fw-bold mb-2">Waktu Pembayaran Habis</h4>
                <p class="text-muted small mb-0" style="max-width: 420px;">
                    Kode pembayaran sudah kedaluwarsa (batas 15 menit). Tidak ada dana yang terpotong dari rekening Anda.
                </p>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="spp-card p-4 h-100">
                <h6 class="fw-bold mb-3">Detail Transaksi</h6>
                <div class="row g-2 small mb-3">
                    <div class="col-5 text-muted">ID Referensi</div>
                    <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($pay['id_referensi']); ?></div>
                    <div class="col-5 text-muted">Total Tagihan</div>
                    <div class="col-7 fw-semibold text-end"><?php echo spp_format_rp((int) $pay['total_bayar']); ?></div>
                    <div class="col-5 text-muted">Metode</div>
                    <div class="col-7 fw-semibold text-end"><?php echo htmlspecialchars($pay['metode']); ?></div>
                    <div class="col-5 text-muted">Batas Waktu</div>
                    <div class="col-7 fw-semibold text-end">15 menit (habis)</div>
                    <div class="col-5 text-muted">Status</div>
                    <div class="col-7 text-end"><span class="badge rounded-pill text-bg-danger">Kedaluwarsa</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-2 mt-3">
        <div class="col-md-4">
            <a href="tagihan_wali.php" class="btn btn-spp-primary w-100">Buat Kode Pembayaran Baru</a>
        </div>
        <div class="col-md-4">
            <a href="tagihan_wali.php#metode" class="btn btn-spp-outline w-100">Ganti Metode Pembayaran</a>
        </div>
        <div class="col-md-4">
            <a href="index.php" class="btn btn-spp-outline w-100">Kembali ke Dashboard</a>
        </div>
    </div>
    <p class="small text-muted text-center mt-3">Butuh bantuan? Hubungi Tata Usaha sekolah atau coba lagi dari menu Tagihan.</p>
<?php
    spp_render_footer();
    exit;
}

// Screen 5: Status Transaksi (Menunggu)
$sisaDetik = max(0, strtotime($pay['batas_waktu']) - time());
spp_render_header('Bukti Pembayaran', 'tagihan_wali.php');
?>
<div class="spp-card p-3 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2">Status: Menunggu Pembayaran</span>
        <span class="small text-muted">ID Referensi: <strong><?php echo htmlspecialchars($pay['id_referensi']); ?></strong></span>
    </div>
    <div class="small fw-semibold">
        Sisa Waktu: <span class="text-danger fs-6" id="timerDisplay">00:15:00</span>
    </div>
</div>

<div class="spp-card p-4 mb-4">
    <div class="small text-muted">Total Tagihan Termasuk Biaya Admin</div>
    <div class="fs-3 fw-bold text-success mb-1"><?php echo spp_format_rp((int) $pay['total_bayar']); ?></div>
    <div class="small text-muted">Metode Terpilih: <strong><?php echo htmlspecialchars($pay['metode']); ?></strong></div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="spp-card p-4 text-center h-100">
            <h6 class="fw-bold mb-3">Pindai QRIS Standar Bank Indonesia</h6>
            <div class="p-3 border rounded-3 d-inline-block bg-white mb-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="150" height="150" fill="#15221a" viewBox="0 0 16 16">
                    <path d="M2 2h2v2H2z"/>
                    <path d="M6 0v6H0V0zM5 1H1v4h4zM4 12H2v2h2z"/>
                    <path d="M6 10v6H0v-6zm-5 1v4h4v-4zm11-9h2v2h-2z"/>
                    <path d="M10 0v6h6V0zm5 1v4h-4V1zM8 1V0h1v2H8v2H7V1zm0 5V4h1v2zM6 8V7h1V6h1v2h1V7h5v1h-4v1H7V8zm0 0v1H2V8H1v1H0V7h3v1zm10 1h-1V7h1zm-1 0h-1v2h2v-1h-1zm-4 0h2v1h-1v1h-1zm2 3v-1h-1v1h-1v1H9v1h3v-2zm0 0h3v1h-2v1h-1zm-4-1v1h1v-2H7v1z"/>
                    <path d="M7 12h1v3h4v1H7zm9 2v2h-3v-1h2v-1z"/>
                </svg>
            </div>
            <div class="small text-muted mb-3">Mendukung BCA, Mandiri, BRI, BNI, GoPay, OVO, DANA</div>
            <form method="POST" class="d-grid gap-2">
                <button type="submit" name="aksi" value="konfirmasi_bayar" class="btn btn-spp-primary">
                    Cek Status Pembayaran (Verifikasi Lunas)
                </button>
                <button type="submit" name="aksi" value="simulasi_gagal" class="btn btn-outline-danger btn-sm">
                    Simulasikan Kedaluwarsa
                </button>
            </form>
        </div>
    </div>

    <div class="col-md-6">
        <div class="spp-card p-4 h-100">
            <h6 class="fw-bold mb-2">Atau Salin Virtual Account</h6>
            <div class="small text-muted mb-2">Nomor Virtual Account Siswa (<?php echo htmlspecialchars($pay['metode']); ?>)</div>
            <div class="border rounded-3 p-3 bg-light d-flex justify-content-between align-items-center mb-3">
                <span class="fw-bold fs-5" id="vaNumber"><?php echo htmlspecialchars(trim(chunk_split($pay['kode_va'] ?? '8801202311049921', 4, ' '))); ?></span>
                <button type="button" class="btn btn-spp-outline btn-sm" id="copyVaBtn">Salin No VA</button>
            </div>
            <div class="small text-muted mb-3">Transaksi terverifikasi otomatis 10–30 detik setelah bayar.</div>

            <h6 class="fw-bold small mb-2">Cara Membayar</h6>
            <ol class="small text-muted ps-3 mb-0">
                <li>Buka aplikasi bank / e-wallet Anda</li>
                <li>Pindai QRIS atau masukkan nomor Virtual Account</li>
                <li>Konfirmasi nominal <strong><?php echo spp_format_rp((int) $pay['total_bayar']); ?></strong></li>
                <li>Kuitansi digital terbit otomatis setelah lunas</li>
            </ol>
        </div>
    </div>
</div>

<script>
    let remaining = <?php echo (int) $sisaDetik; ?>;
    const timerDisplay = document.getElementById('timerDisplay');
    function updateTimer() {
        const hrs = Math.floor(remaining / 3600);
        const mins = Math.floor((remaining % 3600) / 60);
        const secs = remaining % 60;
        timerDisplay.textContent =
            String(hrs).padStart(2, '0') + ':' +
            String(mins).padStart(2, '0') + ':' +
            String(secs).padStart(2, '0');
        if (remaining > 0) {
            remaining--;
        }
    }
    updateTimer();
    setInterval(updateTimer, 1000);

    document.getElementById('copyVaBtn').addEventListener('click', function () {
        const va = document.getElementById('vaNumber').textContent.replace(/\s+/g, '');
        if (navigator.clipboard) {
            navigator.clipboard.writeText(va);
            this.textContent = 'Tersalin!';
            setTimeout(() => { this.textContent = 'Salin No VA'; }, 1500);
        }
    });
</script>

<?php spp_render_footer(); ?>
