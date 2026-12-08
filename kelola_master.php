<?php
include 'cek_admin.php';
require_once 'layout.php';

$tab = $_GET['tab'] ?? 'siswa';
$q = trim($_GET['q'] ?? '');

$resSiswaCount = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM siswa");
$jmlSiswa = (int) (mysqli_fetch_assoc($resSiswaCount)['jml'] ?? 0);

$resKelasCount = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM kelas");
$jmlKelas = (int) (mysqli_fetch_assoc($resKelasCount)['jml'] ?? 0);

$resAvgSpp = mysqli_query($koneksi, "SELECT COALESCE(AVG(spp_nominal), 400000) AS rata FROM siswa");
$rataSpp = (int) (mysqli_fetch_assoc($resAvgSpp)['rata'] ?? 400000);

spp_render_header('Kelola Data Master', 'index.php');
?>

<div class="spp-card p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex gap-2 flex-wrap">
            <a href="kelola_master.php?tab=siswa" class="btn btn-sm <?php echo ($tab === 'siswa') ? 'btn-spp-primary' : 'btn-spp-outline'; ?>">Siswa</a>
            <a href="kelola_master.php?tab=kelas" class="btn btn-sm <?php echo ($tab === 'kelas') ? 'btn-spp-primary' : 'btn-spp-outline'; ?>">Kelas</a>
            <a href="kelola_master.php?tab=spp" class="btn btn-sm <?php echo ($tab === 'spp') ? 'btn-spp-primary' : 'btn-spp-outline'; ?>">Nominal SPP</a>
        </div>
        <div class="d-flex gap-2">
            <?php if ($tab === 'kelas') { ?>
                <a href="kelas.php" class="btn btn-spp-primary btn-sm">+ Tambah Data Kelas</a>
            <?php } elseif ($tab === 'spp') { ?>
                <a href="tagihan.php" class="btn btn-spp-primary btn-sm">+ Kelola Tagihan SPP</a>
            <?php } else { ?>
                <a href="siswa.php" class="btn btn-spp-primary btn-sm">+ Tambah Data Siswa</a>
            <?php } ?>
        </div>
    </div>

    <form method="GET" class="d-flex gap-2">
        <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari nama / NISN / kelas..." value="<?php echo htmlspecialchars($q); ?>">
        <button type="submit" class="btn btn-spp-outline btn-sm px-3">Cari</button>
    </form>
</div>

<div class="spp-card p-3 mb-4">
    <div class="table-responsive">
        <?php if ($tab === 'kelas') {
            $sql = "SELECT k.*, (SELECT COUNT(*) FROM siswa s WHERE s.id_kelas = k.id_kelas) AS jml_siswa FROM kelas k";
            if ($q !== '') {
                $like = '%' . mysqli_real_escape_string($koneksi, $q) . '%';
                $sql .= " WHERE k.nama_kelas LIKE '$like' OR k.tahun_ajaran LIKE '$like'";
            }
            $sql .= " ORDER BY k.nama_kelas";
            $res = mysqli_query($koneksi, $sql);
        ?>
            <table class="table table-hover align-middle mb-0 table-spp">
                <thead>
                    <tr>
                        <th>Nama Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th>Jumlah Siswa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = mysqli_fetch_assoc($res)) { ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($r['nama_kelas']); ?></td>
                        <td><?php echo htmlspecialchars($r['tahun_ajaran']); ?></td>
                        <td><?php echo (int) $r['jml_siswa']; ?> siswa</td>
                        <td><a href="kelas.php?edit=<?php echo (int) $r['id_kelas']; ?>" class="btn btn-spp-outline btn-sm">Edit</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } elseif ($tab === 'spp') {
            $sql = "SELECT t.*, s.nama_siswa, k.nama_kelas FROM tagihan t JOIN siswa s ON t.nis = s.nis LEFT JOIN kelas k ON s.id_kelas = k.id_kelas";
            if ($q !== '') {
                $like = '%' . mysqli_real_escape_string($koneksi, $q) . '%';
                $sql .= " WHERE s.nama_siswa LIKE '$like' OR t.nis LIKE '$like' OR t.periode LIKE '$like'";
            }
            $sql .= " ORDER BY t.jatuh_tempo DESC";
            $res = mysqli_query($koneksi, $sql);
        ?>
            <table class="table table-hover align-middle mb-0 table-spp">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Periode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = mysqli_fetch_assoc($res)) { ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($r['nama_siswa']); ?></td>
                        <td><?php echo htmlspecialchars($r['nama_kelas'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($r['periode']); ?></td>
                        <td><?php echo spp_format_rp((int) $r['nominal']); ?></td>
                        <td>
                            <?php if ($r['status'] === 'lunas') { ?>
                                <span class="badge rounded-pill text-bg-success">Lunas</span>
                            <?php } else { ?>
                                <span class="badge rounded-pill text-bg-warning text-dark">Belum Lunas</span>
                            <?php } ?>
                        </td>
                        <td><a href="tagihan.php?edit=<?php echo (int) $r['id_tagihan']; ?>" class="btn btn-spp-outline btn-sm">Edit</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } else {
            $sql = "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas";
            if ($q !== '') {
                $like = '%' . mysqli_real_escape_string($koneksi, $q) . '%';
                $sql .= " WHERE s.nama_siswa LIKE '$like' OR s.nis LIKE '$like' OR k.nama_kelas LIKE '$like'";
            }
            $sql .= " ORDER BY s.nama_siswa";
            $res = mysqli_query($koneksi, $sql);
        ?>
            <table class="table table-hover align-middle mb-0 table-spp">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NISN</th>
                        <th>Kelas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($r = mysqli_fetch_assoc($res)) { ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($r['nama_siswa']); ?></td>
                        <td><?php echo htmlspecialchars($r['nis']); ?></td>
                        <td><?php echo htmlspecialchars($r['nama_kelas'] ?? '-'); ?></td>
                        <td><span class="badge rounded-pill spp-badge-soft">Aktif</span></td>
                        <td><a href="siswa.php?edit=<?php echo urlencode($r['nis']); ?>" class="btn btn-spp-outline btn-sm">Edit</a></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="spp-card p-3">
            <div class="small text-muted">Siswa Aktif</div>
            <div class="fs-4 fw-bold"><?php echo $jmlSiswa; ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="spp-card p-3">
            <div class="small text-muted">Jumlah Kelas</div>
            <div class="fs-4 fw-bold"><?php echo $jmlKelas; ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="spp-card p-3">
            <div class="small text-muted">SPP / Bulan (Rata-rata)</div>
            <div class="fs-4 fw-bold text-success"><?php echo spp_format_rp($rataSpp); ?></div>
        </div>
    </div>
</div>

<?php spp_render_footer(); ?>
