<?php
// Pastikan tabel tambahan dan kolom pendukung tersedia tanpa merusak data lama.
if (!function_exists('spp_ensure_schema')) {
    function spp_ensure_schema(mysqli $koneksi): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $addCols = [
            ['user', 'no_wa', "ALTER TABLE user ADD COLUMN no_wa VARCHAR(20) DEFAULT NULL"],
            ['user', 'email', "ALTER TABLE user ADD COLUMN email VARCHAR(100) DEFAULT NULL"],
            ['user', 'nis_terkait', "ALTER TABLE user ADD COLUMN nis_terkait VARCHAR(20) DEFAULT NULL"],
            ['siswa', 'wali_nama', "ALTER TABLE siswa ADD COLUMN wali_nama VARCHAR(100) DEFAULT NULL"],
            ['siswa', 'wali_wa', "ALTER TABLE siswa ADD COLUMN wali_wa VARCHAR(20) DEFAULT NULL"],
            ['siswa', 'spp_nominal', "ALTER TABLE siswa ADD COLUMN spp_nominal INT NOT NULL DEFAULT 400000"],
        ];

        foreach ($addCols as [$table, $col, $sql]) {
            $res = mysqli_query($koneksi, "SHOW COLUMNS FROM `$table` LIKE '$col'");
            if ($res && mysqli_num_rows($res) === 0) {
                mysqli_query($koneksi, $sql);
            }
        }

        mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS pembayaran (
            id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
            no_transaksi VARCHAR(40) NOT NULL,
            id_referensi VARCHAR(40) NOT NULL,
            nis VARCHAR(20) NOT NULL,
            metode VARCHAR(50) NOT NULL,
            nominal_tagihan INT NOT NULL,
            biaya_admin INT NOT NULL DEFAULT 0,
            total_bayar INT NOT NULL,
            status ENUM('menunggu','lunas','kedaluwarsa') NOT NULL DEFAULT 'menunggu',
            kode_va VARCHAR(40) DEFAULT NULL,
            batas_waktu DATETIME DEFAULT NULL,
            catatan VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            paid_at DATETIME DEFAULT NULL,
            FOREIGN KEY (nis) REFERENCES siswa(nis) ON DELETE CASCADE
        )");

        mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS pembayaran_detail (
            id_detail INT AUTO_INCREMENT PRIMARY KEY,
            id_pembayaran INT NOT NULL,
            id_tagihan INT NOT NULL,
            nominal INT NOT NULL,
            FOREIGN KEY (id_pembayaran) REFERENCES pembayaran(id_pembayaran) ON DELETE CASCADE,
            FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan) ON DELETE CASCADE
        )");

        mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS notifikasi (
            id_notif INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            judul VARCHAR(120) NOT NULL,
            pesan VARCHAR(255) NOT NULL,
            tipe VARCHAR(30) NOT NULL DEFAULT 'info',
            dibaca TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        )");

        // Seed data demo hanya jika tabel kelas masih kosong
        $cekKelas = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM kelas");
        $rowKelas = $cekKelas ? mysqli_fetch_assoc($cekKelas) : ['jml' => 1];
        if ((int) ($rowKelas['jml'] ?? 0) === 0) {
            mysqli_query($koneksi, "INSERT INTO kelas (nama_kelas, tahun_ajaran) VALUES
                ('XI IPA 2', '2024/2025'),
                ('X RPL 1', '2024/2025'),
                ('X RPL 2', '2024/2025'),
                ('XII IPS 3', '2024/2025'),
                ('XII MIPA 1', '2024/2025')");

            $kMap = [];
            $kRes = mysqli_query($koneksi, "SELECT id_kelas, nama_kelas FROM kelas");
            while ($kr = mysqli_fetch_assoc($kRes)) {
                $kMap[$kr['nama_kelas']] = (int) $kr['id_kelas'];
            }

            $kXi = $kMap['XI IPA 2'] ?? 1;
            $kXr1 = $kMap['X RPL 1'] ?? 1;
            $kXr2 = $kMap['X RPL 2'] ?? 1;
            $kXii3 = $kMap['XII IPS 3'] ?? 1;
            $kXii1 = $kMap['XII MIPA 1'] ?? 1;

            mysqli_query($koneksi, "INSERT IGNORE INTO siswa (nis, nama_siswa, jenis_kelamin, id_kelas, wali_nama, wali_wa, spp_nominal) VALUES
                ('20231104', 'Muhammad Faiz', 'L', $kXi, 'Ny. Siti Rahma', '081234567890', 400000),
                ('20231107', 'Anisa Putri', 'P', $kXr1, 'Bp. Hendra Wijaya', '081345678901', 400000),
                ('20231112', 'Budi Santoso', 'L', $kXii3, 'Ny. Ratna Dewi', '081567890123', 400000),
                ('00539120', 'Dimas Aditya', 'L', $kXr2, 'Bp. Agus Salim', '085678901234', 400000),
                ('00388147', 'Siti Sarah', 'P', $kXii1, 'Ny. Aminah', '087812345678', 400000)");

            mysqli_query($koneksi, "INSERT INTO tagihan (nis, periode, nominal, jatuh_tempo, status) VALUES
                ('20231104', 'SPP Bulan Oktober 2024', 400000, '2024-10-20', 'belum_lunas'),
                ('20231104', 'SPP September (Tunggakan)', 350000, '2024-09-10', 'belum_lunas'),
                ('20231104', 'Iuran Komite', 50000, '2024-10-20', 'belum_lunas'),
                ('20231104', 'SPP Bulan Agustus 2024', 400000, '2024-08-10', 'lunas'),
                ('20231104', 'SPP Bulan Juli 2024', 400000, '2024-07-10', 'lunas'),
                ('20231107', 'SPP Bulan Oktober 2024', 400000, '2024-10-20', 'lunas'),
                ('20231112', 'SPP Bulan Oktober 2024', 400000, '2024-10-20', 'lunas'),
                ('00539120', 'SPP September 2024', 400000, '2024-09-10', 'belum_lunas'),
                ('00539120', 'SPP Oktober 2024', 400000, '2024-10-20', 'belum_lunas'),
                ('00388147', 'SPP Oktober 2024', 400000, '2024-10-20', 'belum_lunas')");

            mysqli_query($koneksi, "INSERT INTO pembayaran (no_transaksi, id_referensi, nis, metode, nominal_tagihan, biaya_admin, total_bayar, status, kode_va, paid_at) VALUES
                ('#TRX-0821', '#BILL-SPP-0821', '20231104', 'Transfer Bank', 400000, 0, 400000, 'lunas', '8801202311040821', '2024-08-10 10:15:00'),
                ('#TRX-0715', '#BILL-SPP-0715', '20231104', 'Virtual Account', 400000, 0, 400000, 'lunas', '8801202311040715', '2024-07-12 09:30:00'),
                ('#TRX-0901', '#BILL-SPP-0901', '20231107', 'Mandiri VA', 400000, 0, 400000, 'lunas', '8801202311070901', '2024-10-24 11:10:00'),
                ('#TRX-0902', '#BILL-SPP-0902', '20231112', 'Tunai / Loket', 400000, 0, 400000, 'lunas', NULL, '2024-10-24 13:05:00')");

            // Akun demo Wali Murid & Siswa (password: 12345678)
            mysqli_query($koneksi, "INSERT IGNORE INTO user (nama, username, password, role, no_wa, email, nis_terkait) VALUES
                ('Ny. Siti Rahma', '20231104', MD5('12345678'), 'wali_murid', '081234567890', 'siti.rahma@email.com', '20231104'),
                ('Muhammad Faiz', 'siswa20231104', MD5('12345678'), 'siswa', '081234567890', 'faiz@siswa.sch.id', '20231104')");

            mysqli_query($koneksi, "INSERT INTO notifikasi (username, judul, pesan, tipe, dibaca, created_at) VALUES
                ('20231104', 'Tagihan jatuh tempo 20 Okt 2024', 'SPP Oktober Rp 400.000 menunggu pembayaran.', 'tagihan', 0, NOW()),
                ('20231104', 'Pengingat tunggakan', 'SPP September 2024 Rp 350.000 belum dibayar.', 'tunggakan', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
                ('20231104', 'Pembayaran berhasil', 'SPP Agustus 2024 Rp 400.000 telah diverifikasi.', 'pembayaran', 1, '2024-08-10 10:16:00'),
                ('20231104', 'Kuitansi tersedia', 'Kuitansi #TRX-0821 siap diunduh.', 'kuitansi', 1, '2024-08-10 10:17:00'),
                ('20231104', 'Pembayaran berhasil', 'SPP Juli 2024 Rp 400.000 telah diverifikasi.', 'pembayaran', 1, '2024-07-12 09:35:00')");
        }
    }
}

if (isset($koneksi) && $koneksi instanceof mysqli) {
    spp_ensure_schema($koneksi);
}
