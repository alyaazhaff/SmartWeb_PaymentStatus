-- SF Student & Payment Management System
-- Import lewat Command Prompt (source) atau phpMyAdmin (tab Import).
-- PERHATIAN: file ini menghapus database sf_db lama lalu membuatnya ulang dari nol.

DROP DATABASE IF EXISTS sf_db;
CREATE DATABASE sf_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE sf_db;

CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE programs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_program VARCHAR(100) NOT NULL,
  spp_standar INT NOT NULL DEFAULT 0
);

CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_code VARCHAR(30) NOT NULL UNIQUE,      -- ID resmi dari lembaga
  nama_lengkap VARCHAR(100) NOT NULL,
  telp_ortu VARCHAR(20),
  tanggal_masuk DATE NOT NULL,                   -- = tanggal pembayaran pertama (patokan jatuh tempo tiap bulan)
  tahun_masuk YEAR NOT NULL,
  tanggal_kelas_pertama DATE,
  program_id INT NOT NULL,
  nama_kelas VARCHAR(100),                       -- diketik bebas oleh admin (Cupcake, Pancake, dst)
  spp_bulanan INT NOT NULL,
  deskripsi TEXT,
  status ENUM('aktif','tidak_aktif') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (program_id) REFERENCES programs(id)
);

CREATE TABLE payment_methods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bank VARCHAR(20) NOT NULL,
  nomor_rekening VARCHAR(50),
  nama_pemilik VARCHAR(100)
);

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  periode DATE NOT NULL,                         -- tanggal jatuh tempo tagihan
  jumlah_tagihan INT NOT NULL,                   -- harga saat tagihan dibuat
  jumlah_dibayar INT,
  tanggal_bayar DATE,
  payment_method_id INT,
  no_referensi VARCHAR(100),
  file_bukti VARCHAR(255),
  status ENUM('belum_bayar','menunggu_verifikasi','lunas') NOT NULL DEFAULT 'belum_bayar',
  UNIQUE KEY uq_student_periode (student_id, periode),
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (payment_method_id) REFERENCES payment_methods(id)
);

-- Program & harga standar
INSERT INTO programs (nama_program, spp_standar) VALUES
('Pre-Kids / Preparatory', 300000),
('Foundation', 300000),
('Basic 1', 300000),
('Basic 2', 300000),
('Basic 3', 300000),
('Primary 1', 300000),
('Primary 2', 300000),
('Primary 3', 300000),
('Elementary 1', 350000),
('Elementary 2', 350000),
('Elementary 3', 350000),
('Pre-Intermediate', 400000),
('Intermediate', 450000),
('Conversation', 450000);

-- Rekening (isi nomor asli nanti lewat Settings)
INSERT INTO payment_methods (bank, nomor_rekening, nama_pemilik) VALUES
('BCA', '', ''),
('BNI', '', '');

-- Akun admin awal: username = admin, password = admin123 (ganti nanti!)
INSERT INTO admin (username, password, nama) VALUES
('admin', '$2y$10$AeyukHxlLEYqeMQnbInJ3eesXRrniADocEH72pX1LcNsxKfQZjFBG', 'Administrator');

-- ===== DATA CONTOH (dummy) untuk demo =====
-- Tanggal masuk dibuat relatif terhadap hari ini supaya Payment Reminder selalu punya contoh
-- Terlambat / Hari Ini / Segera. Ganti dengan data asli dan Student ID resmi nanti.
INSERT INTO students (student_code, nama_lengkap, telp_ortu, tanggal_masuk, tahun_masuk, tanggal_kelas_pertama, program_id, nama_kelas, spp_bulanan, deskripsi, status) VALUES
('DUMMY-001', 'Alya',   '081200000001', DATE_SUB(DATE_SUB(CURDATE(), INTERVAL 5 DAY), INTERVAL 2 MONTH), YEAR(DATE_SUB(DATE_SUB(CURDATE(), INTERVAL 5 DAY), INTERVAL 2 MONTH)), DATE_ADD(DATE_SUB(DATE_SUB(CURDATE(), INTERVAL 5 DAY), INTERVAL 2 MONTH), INTERVAL 7 DAY), 3, 'Cupcake',    300000, 'Data contoh', 'aktif'),
('DUMMY-002', 'Amanda', '081200000002', DATE_SUB(CURDATE(), INTERVAL 3 MONTH), YEAR(DATE_SUB(CURDATE(), INTERVAL 3 MONTH)), DATE_ADD(DATE_SUB(CURDATE(), INTERVAL 3 MONTH), INTERVAL 7 DAY), 2, 'Cheesecake', 300000, 'Data contoh', 'aktif'),
('DUMMY-003', 'Darren', '081200000003', DATE_SUB(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 4 MONTH), YEAR(DATE_SUB(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 4 MONTH)), DATE_ADD(DATE_SUB(DATE_ADD(CURDATE(), INTERVAL 1 DAY), INTERVAL 4 MONTH), INTERVAL 7 DAY), 6, 'Pancake',    300000, 'Data contoh', 'aktif');
-- Riwayat pembayaran contoh: pembayaran pertama (tanggal masuk) dan bulan-bulan sebelumnya sudah lunas via BCA.
-- Tagihan siklus berjalan dibuat otomatis oleh aplikasi dari tanggal_masuk (lihat includes/init.php).
INSERT INTO payments (student_id, periode, jumlah_tagihan, jumlah_dibayar, tanggal_bayar, payment_method_id, no_referensi, status)
SELECT s.id, DATE_ADD(s.tanggal_masuk, INTERVAL k.n MONTH), s.spp_bulanan, s.spp_bulanan,
       DATE_ADD(s.tanggal_masuk, INTERVAL k.n MONTH), 1, 'REF-CONTOH', 'lunas'
FROM students s
JOIN (SELECT 0 AS n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3) k
WHERE (s.student_code = 'DUMMY-001' AND k.n <= 1)
   OR (s.student_code = 'DUMMY-002' AND k.n <= 2)
   OR (s.student_code = 'DUMMY-003' AND k.n <= 3);
