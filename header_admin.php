<?php
require_once __DIR__ . '/layout.php';
$judulHalaman = $judul ?? 'Admin';
$pesanNotif = $pesan ?? '';
$tipeNotif = $tipe ?? 'ok';
spp_render_header($judulHalaman, 'kelola_master.php', $pesanNotif, $tipeNotif);
