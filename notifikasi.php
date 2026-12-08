<?php
session_start();
include 'koneksi.php';
require_once 'layout.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user = $_SESSION['user'];
$uname = $user['username'] ?? '';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $stmtU = mysqli_prepare($koneksi, "UPDATE notifikasi SET dibaca = 1 WHERE username = ?");
    mysqli_stmt_bind_param($stmtU, "s", $uname);
    mysqli_stmt_execute($stmtU);
    mysqli_stmt_close($stmtU);
    $pesan = "Semua notifikasi telah ditandai sudah dibaca.";
}

if (isset($_GET['baca'])) {
    $idN = (int) $_GET['baca'];
    $stmtB = mysqli_prepare($koneksi, "UPDATE notifikasi SET dibaca = 1 WHERE id_notif = ? AND username = ?");
    mysqli_stmt_bind_param($stmtB, "is", $idN, $uname);
    mysqli_stmt_execute($stmtB);
    mysqli_stmt_close($stmtB);
}

$filter = $_GET['filter'] ?? 'semua';
$notifs = [];
$unreadCount = 0;

$stmt = mysqli_prepare($koneksi, "SELECT * FROM notifikasi WHERE username = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($stmt, "s", $uname);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) {
    if ((int) $r['dibaca'] === 0) {
        $unreadCount++;
    }
    if ($filter === 'belum' && (int) $r['dibaca'] === 1) {
        continue;
    }
    $notifs[] = $r;
}
mysqli_stmt_close($stmt);

spp_render_header('Notifikasi', 'index.php', $pesan, 'ok');
?>

<div class="spp-card p-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex gap-2">
            <a href="notifikasi.php?filter=semua" class="btn btn-sm <?php echo ($filter === 'semua') ? 'btn-spp-primary' : 'btn-spp-outline'; ?>">Semua</a>
            <a href="notifikasi.php?filter=belum" class="btn btn-sm <?php echo ($filter === 'belum') ? 'btn-spp-primary' : 'btn-spp-outline'; ?>">Belum Dibaca (<?php echo $unreadCount; ?>)</a>
        </div>
        <form method="POST">
            <button type="submit" name="mark_all_read" class="btn btn-spp-outline btn-sm">Tandai Semua Sudah Dibaca</button>
        </form>
    </div>

    <?php if (count($notifs) === 0) { ?>
        <div class="text-center text-muted py-4 small">Tidak ada notifikasi pada kategori ini.</div>
    <?php } else { ?>
        <div class="list-group list-group-flush">
            <?php foreach ($notifs as $n) {
                $isUnread = ((int) $n['dibaca'] === 0);
            ?>
                <a href="notifikasi.php?filter=<?php echo urlencode($filter); ?>&baca=<?php echo (int) $n['id_notif']; ?>"
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-3 py-3 <?php echo $isUnread ? 'bg-light' : ''; ?>">
                    <div>
                        <div class="fw-semibold small">
                            <?php if ($isUnread) { ?><span class="badge rounded-pill text-bg-success me-1">&bull; Baru</span><?php } ?>
                            <?php echo htmlspecialchars($n['judul']); ?>
                        </div>
                        <div class="small text-muted"><?php echo htmlspecialchars($n['pesan']); ?></div>
                    </div>
                    <span class="small text-muted text-nowrap"><?php echo htmlspecialchars(date('d M Y', strtotime($n['created_at']))); ?></span>
                </a>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<?php spp_render_footer(); ?>
