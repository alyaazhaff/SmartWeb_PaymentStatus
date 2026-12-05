# Smart and Fun: Sistem Administrasi Siswa dan Pembayaran SPP

Proyek akhir mata kuliah Pemrograman Berbasis Web. Aplikasi web internal untuk admin Smart and Fun English Education: mengelola data siswa, memantau pembayaran SPP, mengingatkan jatuh tempo, dan menyimpan riwayat pembayaran.

Dibuat dengan **PHP Native (mysqli)**, **MariaDB/MySQL**, **Bootstrap 5**, dan dijalankan di **XAMPP (localhost)**.

## Fitur

- Login dan logout admin (semua halaman dijaga)
- **Dashboard**: tanggal otomatis, ringkasan, dan Payment Reminder (Terlambat, Hari Ini, Segera)
- **Students**: tambah, lihat detail, cari, edit, dan nonaktifkan siswa (CRUD)
- **Student Archive**: siswa tidak aktif, aktifkan kembali, hapus permanen
- **Payments**: Payment Monitoring, update status (Belum Bayar, Menunggu Verifikasi, Lunas), bank BCA/BNI, unggah bukti
- **Student Payment History**: riwayat pembayaran per siswa dari bulan ke bulan
- Jatuh tempo bulanan dihitung otomatis dari tanggal pembayaran pertama

## Cara menjalankan

1. Pasang [XAMPP](https://www.apachefriends.org/), buka XAMPP Control Panel, lalu **Start MySQL** (tunggu hijau) dan **Start Apache**.
2. Salin folder proyek ini ke `C:\xampp\htdocs\SmartWeb` sehingga ada `C:\xampp\htdocs\SmartWeb\login.php`.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database/sf_db.sql`, lalu klik **Import**.
   File ini membuat database `sf_db` lengkap dengan struktur tabel, relasi, dan data contoh (dummy).
   Perhatian: file ini menghapus database `sf_db` yang lama sebelum membuatnya ulang.
4. Buka `http://localhost/SmartWeb/login.php` di browser.
5. Login: username `admin`, password `admin123`.

Pengaturan koneksi database ada di `config/koneksi.php` (bawaan XAMPP: user `root`, password kosong, database `sf_db`).

## Struktur folder

```
config/koneksi.php     koneksi database
includes/              cek login, fungsi bantu, kerangka halaman
assets/style.css       tampilan
database/sf_db.sql     struktur tabel dan data contoh
uploads/               bukti pembayaran (diblokir dari akses langsung)
*.php                  halaman aplikasi
```

## Database

Lima tabel: `admin`, `programs`, `students`, `payment_methods`, `payments`. Relasi: `programs` 1-N `students`, `students` 1-N `payments`, `payment_methods` 1-N `payments`. Penjelasan lengkap, ERD, dan kamus data ada di dokumentasi proyek (PDF).

## Keamanan dasar

Prepared statement, `password_hash`/`password_verify`, escaping keluaran, penjagaan halaman dengan sesi, validasi file unggahan, dan folder `uploads/` yang hanya bisa dibuka lewat `receipt.php` setelah login.
