-- Aman di-import ulang: tabel lama tidak dihapus, data admin tidak dobel.
CREATE DATABASE IF NOT EXISTS db_spp;
USE db_spp;

CREATE TABLE IF NOT EXISTS user (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'wali_murid',
  no_wa VARCHAR(20) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  nis_terkait VARCHAR(20) DEFAULT NULL
);

-- Akun bendahara (merangkap administrator): admin / admin
INSERT IGNORE INTO user (nama, username, password, role, no_wa, email)
VALUES ('Dra. Endang Kusuma', 'admin', MD5('admin'), 'bendahara', '081200001111', 'bendahara@sekolah.sch.id');
UPDATE user SET role = 'bendahara' WHERE username = 'admin';

-- Data master (sesuai ERD 1)
CREATE TABLE IF NOT EXISTS kelas (
  id_kelas INT AUTO_INCREMENT PRIMARY KEY,
  nama_kelas VARCHAR(30) NOT NULL,
  tahun_ajaran VARCHAR(9) NOT NULL
);

CREATE TABLE IF NOT EXISTS siswa (
  nis VARCHAR(20) PRIMARY KEY,
  nama_siswa VARCHAR(100) NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  id_kelas INT NOT NULL,
  wali_nama VARCHAR(100) DEFAULT NULL,
  wali_wa VARCHAR(20) DEFAULT NULL,
  spp_nominal INT NOT NULL DEFAULT 400000,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id_kelas) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS tagihan (
  id_tagihan INT AUTO_INCREMENT PRIMARY KEY,
  nis VARCHAR(20) NOT NULL,
  periode VARCHAR(30) NOT NULL,
  nominal INT NOT NULL,
  jatuh_tempo DATE NOT NULL,
  status ENUM('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  FOREIGN KEY (nis) REFERENCES siswa(nis) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS pembayaran (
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
);

CREATE TABLE IF NOT EXISTS pembayaran_detail (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_pembayaran INT NOT NULL,
  id_tagihan INT NOT NULL,
  nominal INT NOT NULL,
  FOREIGN KEY (id_pembayaran) REFERENCES pembayaran(id_pembayaran) ON DELETE CASCADE,
  FOREIGN KEY (id_tagihan) REFERENCES tagihan(id_tagihan) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifikasi (
  id_notif INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  judul VARCHAR(120) NOT NULL,
  pesan VARCHAR(255) NOT NULL,
  tipe VARCHAR(30) NOT NULL DEFAULT 'info',
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
