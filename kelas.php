<?php
include 'cek_admin.php';

$judul = "Data Kelas";
$pesan = "";
$tipe  = "";

if (isset($_GET['ok'])) {
    if ($_GET['ok'] == 'tambah') {
        $pesan = "Data kelas berhasil ditambahkan.";
    } elseif ($_GET['ok'] == 'update') {
        $pesan = "Data kelas berhasil diperbarui.";
    } else {
        $pesan = "Data kelas berhasil dihapus.";
    }
    $tipe = "ok";
}

// Ambil data kelas yang akan diedit jika ada parameter ?edit=
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    $stmt_edit = mysqli_prepare($koneksi, "SELECT id_kelas, nama_kelas, tahun_ajaran FROM kelas WHERE id_kelas = ?");
    mysqli_stmt_bind_param($stmt_edit, "i", $id_edit);
    mysqli_stmt_execute($stmt_edit);
    $res_edit = mysqli_stmt_get_result($stmt_edit);
    $edit_data = mysqli_fetch_assoc($res_edit);
    if (!$edit_data) {
        $pesan = "Data kelas tidak ditemukan.";
        $tipe  = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // INSERT
    if (isset($_POST['tambah'])) {
        $nama  = trim($_POST['nama_kelas'] ?? '');
        $tahun = trim($_POST['tahun_ajaran'] ?? '');

        if ($nama === "" || $tahun === "") {
            $pesan = "Nama kelas dan tahun ajaran wajib diisi.";
            $tipe  = "error";
        } elseif (mb_strlen($nama) > 30 || mb_strlen($tahun) > 9) {
            $pesan = "Nama kelas maksimal 30 karakter dan tahun ajaran maksimal 9 karakter (mis. 2026/2027).";
            $tipe  = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO kelas (nama_kelas, tahun_ajaran) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ss", $nama, $tahun);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: kelas.php?ok=tambah");
                exit;
            }
            $pesan = "Gagal menambah data kelas.";
            $tipe  = "error";
        }
    }

    // UPDATE
    if (isset($_POST['update'])) {
        $id    = (int) ($_POST['id_kelas'] ?? 0);
        $nama  = trim($_POST['nama_kelas'] ?? '');
        $tahun = trim($_POST['tahun_ajaran'] ?? '');

        if ($id <= 0 || $nama === "" || $tahun === "") {
            $pesan = "Nama kelas dan tahun ajaran wajib diisi.";
            $tipe  = "error";
        } elseif (mb_strlen($nama) > 30 || mb_strlen($tahun) > 9) {
            $pesan = "Nama kelas maksimal 30 karakter dan tahun ajaran maksimal 9 karakter (mis. 2026/2027).";
            $tipe  = "error";
        } else {
            $stmt = mysqli_prepare($koneksi, "UPDATE kelas SET nama_kelas = ?, tahun_ajaran = ? WHERE id_kelas = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $nama, $tahun, $id);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: kelas.php?ok=update");
                exit;
            }
            $pesan = "Gagal memperbarui data kelas.";
            $tipe  = "error";
        }
    }

    // DELETE
    if (isset($_POST['hapus'])) {
        $id = (int) $_POST['id_kelas'];
        $stmt = mysqli_prepare($koneksi, "DELETE FROM kelas WHERE id_kelas = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: kelas.php?ok=hapus");
            exit;
        }
        $pesan = (mysqli_errno($koneksi) == 1451)
            ? "Kelas tidak bisa dihapus karena masih memiliki siswa."
            : "Gagal menghapus data kelas.";
        $tipe = "error";
    }
}

$data = mysqli_query($koneksi, "SELECT * FROM kelas ORDER BY nama_kelas");
include 'header_admin.php';
?>

<?php if ($edit_data) { ?>
<div class="card card-spp mb-4">
    <div class="card-body p-4 form-tambah">
        <h5 class="card-title fw-semibold mb-3">Edit Kelas</h5>
        <form method="POST" class="row g-2 align-items-center">
            <input type="hidden" name="id_kelas" value="<?php echo (int) $edit_data['id_kelas']; ?>">
            <div class="col-md-4">
                <input type="text" name="nama_kelas" class="form-control" placeholder="Nama kelas (mis. X-1)" value="<?php echo htmlspecialchars($edit_data['nama_kelas']); ?>" maxlength="30" required>
            </div>
            <div class="col-md-4">
                <input type="text" name="tahun_ajaran" class="form-control" placeholder="Tahun ajaran (2026/2027)" value="<?php echo htmlspecialchars($edit_data['tahun_ajaran']); ?>" maxlength="9" required>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" name="update" class="btn btn-spp-simpan px-3">Update</button>
                <a href="kelas.php" class="btn btn-outline-secondary rounded-3 px-3">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php } else { ?>
<div class="card card-spp mb-4">
    <div class="card-body p-4 form-tambah">
        <h5 class="card-title fw-semibold mb-3">Tambah Kelas</h5>
        <form method="POST" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="nama_kelas" class="form-control" placeholder="Nama kelas (mis. X-1)" maxlength="30" required>
            </div>
            <div class="col-md-4">
                <input type="text" name="tahun_ajaran" class="form-control" placeholder="Tahun ajaran (2026/2027)" maxlength="9" required>
            </div>
            <div class="col-md-4">
                <button type="submit" name="tambah" class="btn btn-spp-simpan px-4">Simpan</button>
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
                        <th>Nama Kelas</th>
                        <th>Tahun Ajaran</th>
                        <th style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($r = mysqli_fetch_assoc($data)) { ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo htmlspecialchars($r['nama_kelas']); ?></td>
                    <td><?php echo htmlspecialchars($r['tahun_ajaran']); ?></td>
                    <td>
                        <a href="kelas.php?edit=<?php echo (int) $r['id_kelas']; ?>" class="btn btn-warning btn-sm rounded-2">Edit</a>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                            <input type="hidden" name="id_kelas" value="<?php echo (int) $r['id_kelas']; ?>">
                            <button class="btn btn-danger btn-sm rounded-2" type="submit" name="hapus">Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php } ?>
                <?php if ($no == 1) { ?><tr><td colspan="4" class="text-center py-4 text-muted">Belum ada data kelas.</td></tr><?php } ?>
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