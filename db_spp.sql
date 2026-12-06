-- Aman di-import ulang: tabel lama tidak dihapus, data admin tidak dobel.
CREATE DATABASE IF NOT EXISTS db_spp;
USE db_spp;

CREATE TABLE IF NOT EXISTS user (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'wali_murid'
);

-- Akun bendahara (merangkap administrator): admin / admin
INSERT IGNORE INTO user (nama, username, password, role)
VALUES ('Administrator', 'admin', MD5('admin'), 'bendahara');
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
