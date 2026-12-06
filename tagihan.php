<?php
include 'cek_admin.php';

$judul = "Data Tagihan";
$pesan = "";
$tipe  = "";

if (isset($_GET['ok'])) {
    if ($_GET['ok'] == 'tambah') {
        $pesan = "Tagihan berhasil ditambahkan.";
    } elseif ($_GET['ok'] == 'update') {
        $pesan = "Tagihan berhasil diperbarui.";
    } else {
        $pesan = "Tagihan berhasil dihapus.";
    }
    $tipe = "ok";
}

// Ambil data tagihan yang akan diedit jika ada parameter ?edit=
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, "SELECT id_tagihan, nis, periode, nominal, jatuh_tempo, status FROM tagihan WHERE id_tagihan = ?");
    mysqli_stmt_bind_param($stmt_edit, "i", $id_edit);
    mysqli_stmt_execute($stmt_edit);
    $res_edit = mysqli_stmt_get_result($stmt_edit);
    $edit_data = mysqli_fetch_assoc($res_edit);
    if (!$edit_data) {
        $pesan = "Data tagihan tidak ditemukan.";
        $tipe  = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // INSERT
    if (isset($_POST['tambah'])) {
        $nis     = $_POST['nis'];
        $periode = trim($_POST['periode']);
        $nominal = (int) $_POST['nominal'];
        $jt      = $_POST['jatuh_tempo'];

        if ($nis === "" || $periode === "" || $nominal <= 0 || !DateTime::createFromFormat('Y-m-d', $jt)) {
            $pesan = "Semua kolom wajib diisi dengan benar.";
            $tipe  = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO tagihan (nis, periode, nominal, jatuh_tempo) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssis", $nis, $periode, $nominal, $jt);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: tagihan.php?ok=tambah");
                exit;
            }
            $pesan = "Gagal menambah tagihan.";
            $tipe  = "error";
        }
    }

    // UPDATE
    if (isset($_POST['update'])) {
        $id      = (int) $_POST['id_tagihan'];
        $nis     = $_POST['nis'];
        $periode = trim($_POST['periode']);
        $nominal = (int) $_POST['nominal'];
        $jt      = $_POST['jatuh_tempo'];
        $status  = $_POST['status'] ?? 'belum_lunas';

        $allowed_status = ['belum_lunas', 'lunas'];
        if ($id <= 0 || $nis === "" || $periode === "" || $nominal <= 0 || !DateTime::createFromFormat('Y-m-d', $jt) || !in_array($status, $allowed_status)) {
            $pesan = "Semua kolom wajib diisi dengan benar.";
            $tipe  = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "UPDATE tagihan SET nis = ?, periode = ?, nominal = ?, jatuh_tempo = ?, status = ? WHERE id_tagihan = ?");
            mysqli_stmt_bind_param($stmt, "ssissi", $nis, $periode, $nominal, $jt, $status, $id);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: tagihan.php?ok=update");
                exit;
            }
            $pesan = "Gagal memperbarui tagihan.";
            $tipe  = "error";
        }
    }

    // DELETE
    if (isset($_POST['hapus'])) {
        $id = (int) $_POST['id_tagihan'];
        $stmt = mysqli_prepare($koneksi, "DELETE FROM tagihan WHERE id_tagihan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: tagihan.php?ok=hapus");
            exit;
        }
        $pesan = "Gagal menghapus tagihan.";
        $tipe  = "error";
    }
}

$siswa_res = mysqli_query($koneksi, "SELECT nis, nama_siswa FROM siswa ORDER BY nama_siswa");
$daftar_siswa = [];
while ($s = mysqli_fetch_assoc($siswa_res)) {
    $daftar_siswa[] = $s;
}

$data = mysqli_query($koneksi, "SELECT t.*, s.nama_siswa FROM tagihan t JOIN siswa s ON t.nis = s.nis ORDER BY t.jatuh_tempo DESC");
include 'header_admin.php';
?>

<?php if (count($daftar_siswa) == 0) { ?>
    <div class="alert alert-danger" role="alert">
        Belum ada data siswa. Tambahkan dulu di menu <a href="siswa.php" class="alert-link">Data Siswa</a>.
    </div>
<?php } elseif ($edit_data) { ?>
<div class="card mb-4">
    <div class="card-body form-tambah">
        <h5 class="card-title mb-3">Edit Tagihan</h5>
        <form method="POST" class="row g-2 align-items-center">
            <input type="hidden" name="id_tagihan" value="<?php echo (int) $edit_data['id_tagihan']; ?>">
            <div class="col-md-3">
                <select name="nis" class="form-select" required>
                    <?php foreach ($daftar_siswa as $s) { ?>
                        <option value="<?php echo htmlspecialchars($s['nis']); ?>" <?php echo ($s['nis'] === $edit_data['nis']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($s['nis'] . " - " . $s['nama_siswa']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2">
                <input type="text" name="periode" class="form-control" placeholder="Periode (mis. Januari 2027)" value="<?php echo htmlspecialchars($edit_data['periode']); ?>" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="nominal" class="form-control" placeholder="Nominal" min="1" value="<?php echo (int) $edit_data['nominal']; ?>" required>
            </div>
            <div class="col-md-2">
                <input type="date" name="jatuh_tempo" class="form-control" value="<?php echo htmlspecialchars($edit_data['jatuh_tempo']); ?>" required>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select" required>
                    <option value="belum_lunas" <?php echo ($edit_data['status'] === 'belum_lunas') ? 'selected' : ''; ?>>Belum Lunas</option>
                    <option value="lunas" <?php echo ($edit_data['status'] === 'lunas') ? 'selected' : ''; ?>>Lunas</option>
                </select>
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button type="submit" name="update" class="btn btn-primary btn-sm">Update</button>
                <a href="tagihan.php" class="btn btn-secondary btn-sm">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php } else { ?>
<div class="card mb-4">
    <div class="card-body form-tambah">
        <h5 class="card-title mb-3">Tambah Tagihan</h5>
        <form method="POST" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="nis" class="form-select" required>
                    <?php foreach ($daftar_siswa as $s) { ?>
                        <option value="<?php echo htmlspecialchars($s['nis']); ?>">
                            <?php echo htmlspecialchars($s['nis'] . " - " . $s['nama_siswa']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="text" name="periode" class="form-control" placeholder="Periode (mis. Januari 2027)" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="nominal" class="form-control" placeholder="Nominal" min="1" required>
            </div>
            <div class="col-md-2">
                <input type="date" name="jatuh_tempo" class="form-control" required>
            </div>
            <div class="col-md-2">
                <button type="submit" name="tambah" class="btn btn-primary w-100">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php } ?>

<div class="table-responsive">
    <table class="table table-bordered table-striped table-hover align-middle data">
        <thead class="table-light">
            <tr>
                <th>No</th>
                <th>NIS</th>
                <th>Nama</th>
                <th>Periode</th>
                <th>Nominal</th>
                <th>Jatuh Tempo</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php $no = 1; while ($r = mysqli_fetch_assoc($data)) { ?>
        <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo htmlspecialchars($r['nis']); ?></td>
            <td><?php echo htmlspecialchars($r['nama_siswa']); ?></td>
            <td><?php echo htmlspecialchars($r['periode']); ?></td>
            <td>Rp <?php echo number_format($r['nominal'], 0, ',', '.'); ?></td>
            <td><?php echo $r['jatuh_tempo']; ?></td>
            <td><?php echo str_replace('_', ' ', $r['status']); ?></td>
            <td>
                <a href="tagihan.php?edit=<?php echo (int) $r['id_tagihan']; ?>" class="btn btn-warning btn-sm">Edit</a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus tagihan ini?')">
                    <input type="hidden" name="id_tagihan" value="<?php echo $r['id_tagihan']; ?>">
                    <button class="btn btn-danger btn-sm" type="submit" name="hapus">Hapus</button>
                </form>
            </td>
        </tr>
        <?php } ?>
        <?php if ($no == 1) { ?><tr><td colspan="8" class="text-center">Belum ada data tagihan.</td></tr><?php } ?>
        </tbody>
    </table>
</div>
</div>
</body>
</html>