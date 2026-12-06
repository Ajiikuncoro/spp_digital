<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['username'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    $query = mysqli_query($koneksi, "SELECT * FROM user WHERE username='$username' AND password='$password'");
    $jumlah = mysqli_num_rows($query);

    if ($jumlah > 0) {
        $data = mysqli_fetch_array($query);
        $_SESSION['user'] = $data;
        header("Location: index.php");
        exit;
    } else {
        $pesan = "Username atau password tidak sesuai!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Sistem Pembayaran SPP Digital</title>
</head>
<body style="text-align:center; font-family:Arial;">
    <h3>Login Sistem Pembayaran SPP Digital</h3>

    <?php if (isset($pesan)) { ?>
        <p style="color:red;"><?php echo $pesan; ?></p>
    <?php } ?>

    <form method="POST">
        <table align="center">
            <tr>
                <td>Username / NIS</td>
                <td><input type="text" name="username" required></td>
            </tr>
            <tr>
                <td>Password</td>
                <td><input type="password" name="password" required></td>
            </tr>
            <tr>
                <td></td>
                <td><input type="submit" value="Login"></td>
            </tr>
        </table>
    </form>

    <p>Belum punya akun? <a href="daftar.php">Daftar</a></p>
</body>
</html>
