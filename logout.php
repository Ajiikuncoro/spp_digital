<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Logout</title>
</head>
<body>
    <script>
        alert("Anda berhasil logout");
        window.location = "login.php";
    </script>
</body>
</html>
