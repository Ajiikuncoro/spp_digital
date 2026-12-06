<?php
session_start();
include 'koneksi.php';

if (isset($_POST['username'])) {
    $nama = $_POST['nama'];
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    $role = $_POST['role'];
    // Role bendahara (admin) tidak boleh didaftarkan lewat form publik
    if (!in_array($role, ['wali_murid', 'siswa'])) {
        $role = 'wali_murid';
    }

    $query = mysqli_query($koneksi, "INSERT INTO user (nama, username, password, role) VALUES ('$nama', '$username', '$password', '$role')");

    if ($query) {
        echo "<script>alert('Pendaftaran berhasil, silakan login'); window.location='login.php';</script>";
    } else {
        echo "<script>alert('Pendaftaran gagal');</script>";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Daftar - Sistem Pembayaran SPP Digital</title>
</head>
<body style="text-align:center; font-family:Arial;">
    <h3>Pendaftaran User Sistem Pembayaran SPP Digital</h3>

    <form method="POST">
        <table align="center">
            <tr>
                <td>Nama</td>
                <td><input type="text" name="nama" required></td>
            </tr>
            <tr>
                <td>Username / NIS</td>
                <td><input type="text" name="username" required></td>
            </tr>
            <tr>
                <td>Password</td>
                <td><input type="password" name="password" required></td>
            </tr>
            <tr>
                <td>Role</td>
                <td>
                    <select name="role">
                        <option value="wali_murid">Wali Murid</option>
                        <option value="siswa">Siswa</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td></td>
                <td><input type="submit" value="Daftar"></td>
            </tr>
        </table>
    </form>

    <p>Sudah punya akun? <a href="login.php">Login</a></p>
</body>
</html>
