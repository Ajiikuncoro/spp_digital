CARA MENJALANKAN:

1. Jalankan Apache dan MySQL di XAMPP.
2. phpMyAdmin > Import > pilih db_spp.sql (aman diimport ulang, data lama tidak hilang).
3. Salin semua file ke C:\xampp\htdocs\spp_login
4. Buka http://localhost/spp_login/login.php

AKUN BENDAHARA (merangkap administrator, mengelola data):
Username: admin
Password: admin

URUTAN MENGISI DATA (karena saling berelasi):
Data Kelas -> Data Siswa -> Data Tagihan

CATATAN:
- Password memakai MD5 mengikuti contoh video. Untuk sistem sungguhan gunakan password_hash().
- Halaman daftar.php bisa dipakai siapa saja memilih role; form ini hanya untuk wali murid dan siswa, akun bendahara dibuat lewat database.
