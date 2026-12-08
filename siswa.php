<?php
include 'cek_admin.php';

$judul = "Data Siswa";
$pesan = "";
$tipe  = "";

if (isset($_GET['ok'])) {
    if ($_GET['ok'] == 'tambah') {
        $pesan = "Data siswa berhasil ditambahkan.";
    } elseif ($_GET['ok'] == 'update') {
        $pesan = "Data siswa berhasil diperbarui.";
    } else {
        $pesan = "Data siswa berhasil dihapus.";
    }
    $tipe = "ok";
}

// Ambil data siswa yang akan diedit jika ada parameter ?edit=
$edit_data = null;
if (isset($_GET['edit']) && $_GET['edit'] !== '') {
    $nis_edit = trim($_GET['edit']);
    $stmt_edit = mysqli_prepare($koneksi, "SELECT nis, nama_siswa, jenis_kelamin, id_kelas FROM siswa WHERE nis = ?");
    mysqli_stmt_bind_param($stmt_edit, "s", $nis_edit);
    mysqli_stmt_execute($stmt_edit);
    $res_edit = mysqli_stmt_get_result($stmt_edit);
    $edit_data = mysqli_fetch_assoc($res_edit);
    if (!$edit_data) {
        $pesan = "Data siswa tidak ditemukan.";
        $tipe  = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // INSERT
    if (isset($_POST['tambah'])) {
        $nis      = trim($_POST['nis'] ?? '');
        $nama     = trim($_POST['nama_siswa'] ?? '');
        $jk       = $_POST['jenis_kelamin'] ?? '';
        $id_kelas = (int) ($_POST['id_kelas'] ?? 0);

        if ($nis === "" || $nama === "" || !in_array($jk, ['L', 'P']) || $id_kelas <= 0) {
            $pesan = "Semua kolom wajib diisi.";
            $tipe  = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO siswa (nis, nama_siswa, jenis_kelamin, id_kelas) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssi", $nis, $nama, $jk, $id_kelas);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: siswa.php?ok=tambah");
                exit;
            }
            $pesan = (mysqli_errno($koneksi) == 1062) ? "NIS sudah terdaftar." : "Gagal menambah data siswa.";
            $tipe  = "error";
        }
    }

    // UPDATE
    if (isset($_POST['update'])) {
        $nis      = trim($_POST['nis'] ?? '');
        $nama     = trim($_POST['nama_siswa'] ?? '');
        $jk       = $_POST['jenis_kelamin'] ?? '';
        $id_kelas = (int) ($_POST['id_kelas'] ?? 0);

        if ($nis === "" || $nama === "" || !in_array($jk, ['L', 'P']) || $id_kelas <= 0) {
            $pesan = "Semua kolom wajib diisi.";
            $tipe  = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "UPDATE siswa SET nama_siswa = ?, jenis_kelamin = ?, id_kelas = ? WHERE nis = ?");
            mysqli_stmt_bind_param($stmt, "ssis", $nama, $jk, $id_kelas, $nis);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: siswa.php?ok=update");
                exit;
            }
            $pesan = "Gagal memperbarui data siswa.";
            $tipe  = "error";
        }
    }

    // DELETE (tagihan milik siswa ikut terhapus)
    if (isset($_POST['hapus'])) {
        $nis = trim($_POST['nis'] ?? '');
        $stmt = mysqli_prepare($koneksi, "DELETE FROM siswa WHERE nis = ?");
        mysqli_stmt_bind_param($stmt, "s", $nis);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: siswa.php?ok=hapus");
            exit;
        }
        $pesan = "Gagal menghapus data siswa.";
        $tipe  = "error";
    }
}

$kelas_res = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
$daftar_kelas = [];
while ($k = mysqli_fetch_assoc($kelas_res)) {
    $daftar_kelas[] = $k;
}

$data = mysqli_query($koneksi, "SELECT s.*, k.nama_kelas FROM siswa s LEFT JOIN kelas k ON s.id_kelas = k.id_kelas ORDER BY s.nis");
include 'header_admin.php';
?>

<?php if (count($daftar_kelas) == 0) { ?>
    <div class="alert alert-danger rounded-3" role="alert">
        Belum ada data kelas. Tambahkan dulu di menu <a href="kelas.php" class="alert-link">Data Kelas</a>.
    </div>
<?php } elseif ($edit_data) { ?>
<div class="card card-spp mb-4">
    <div class="card-body p-4 form-tambah">
        <h5 class="card-title fw-semibold mb-3">Edit Siswa</h5>
        <form method="POST" class="row g-2 align-items-center">
            <div class="col-md-2">
                <input type="text" name="nis" class="form-control" value="<?php echo htmlspecialchars($edit_data['nis']); ?>" readonly required>
            </div>
            <div class="col-md-3">
                <input type="text" name="nama_siswa" class="form-control" placeholder="Nama siswa" value="<?php echo htmlspecialchars($edit_data['nama_siswa']); ?>" maxlength="100" required>
            </div>
            <div class="col-md-2">
                <select name="jenis_kelamin" class="form-select" required>
                    <option value="L" <?php echo ($edit_data['jenis_kelamin'] === 'L') ? 'selected' : ''; ?>>Laki-laki</option>
                    <option value="P" <?php echo ($edit_data['jenis_kelamin'] === 'P') ? 'selected' : ''; ?>>Perempuan</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="id_kelas" class="form-select" required>
                    <?php foreach ($daftar_kelas as $k) { ?>
                        <option value="<?php echo (int) $k['id_kelas']; ?>" <?php echo ((int) $k['id_kelas'] === (int) $edit_data['id_kelas']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($k['nama_kelas']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" name="update" class="btn btn-spp-simpan btn-sm px-2">Update</button>
                <a href="siswa.php" class="btn btn-outline-secondary btn-sm rounded-2 px-2">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php } else { ?>
<div class="card card-spp mb-4">
    <div class="card-body p-4 form-tambah">
        <h5 class="card-title fw-semibold mb-3">Tambah Siswa</h5>
        <form method="POST" class="row g-2 align-items-center">
            <div class="col-md-2">
                <input type="text" name="nis" class="form-control" placeholder="NIS" maxlength="20" required>
            </div>
            <div class="col-md-3">
                <input type="text" name="nama_siswa" class="form-control" placeholder="Nama siswa" maxlength="100" required>
            </div>
            <div class="col-md-2">
                <select name="jenis_kelamin" class="form-select" required>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="id_kelas" class="form-select" required>
                    <?php foreach ($daftar_kelas as $k) { ?>
                        <option value="<?php echo (int) $k['id_kelas']; ?>"><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" name="tambah" class="btn btn-spp-simpan w-100">Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php } ?>

<div class="card card-spp">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle mb-0 data table-spp">
                <thead>
                    <tr>
                        <th style="width: 70px;">No</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th style="width: 80px;">JK</th>
                        <th>Kelas</th>
                        <th style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($r = mysqli_fetch_assoc($data)) { ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($r['nis']); ?></td>
                    <td><?php echo htmlspecialchars($r['nama_siswa']); ?></td>
                    <td><?php echo htmlspecialchars($r['jenis_kelamin']); ?></td>
                    <td><?php echo htmlspecialchars($r['nama_kelas']); ?></td>
                    <td>
                        <a href="siswa.php?edit=<?php echo urlencode($r['nis']); ?>" class="btn btn-warning btn-sm rounded-2">Edit</a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus siswa ini beserta tagihannya?')">
                            <input type="hidden" name="nis" value="<?php echo htmlspecialchars($r['nis']); ?>">
                            <button class="btn btn-danger btn-sm rounded-2" type="submit" name="hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
                <?php if ($no == 1) { ?><tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data siswa.</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</main>
</div>
</div>
</body>
</html>