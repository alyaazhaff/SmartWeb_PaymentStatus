<?php
// Proses: nonaktifkan / aktifkan kembali / hapus permanen siswa (hanya lewat POST)
require "includes/init.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: students.php"); exit; }

$id   = (int)($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$s = one(q($conn, "SELECT id, nama_lengkap FROM students WHERE id = ?", "i", [$id]));
if (!$s) { flash("Siswa tidak ditemukan.", "error"); header("Location: students.php"); exit; }

if ($aksi === 'nonaktif') {
    q($conn, "UPDATE students SET status = 'tidak_aktif' WHERE id = ?", "i", [$id]);
    flash($s['nama_lengkap'] . " dinonaktifkan dan dipindah ke Student Archive.");
    header("Location: students.php");
} elseif ($aksi === 'aktif') {
    q($conn, "UPDATE students SET status = 'aktif' WHERE id = ?", "i", [$id]);
    flash($s['nama_lengkap'] . " diaktifkan kembali.");
    header("Location: archive.php");
} elseif ($aksi === 'hapus') {
    // Hapus permanen hanya boleh kalau belum ada pembayaran yang tercatat.
    // Tagihan "belum bayar" (dibuat otomatis) ikut dihapus.
    $jumlah = one(q($conn, "SELECT COUNT(*) AS n FROM payments WHERE student_id = ? AND status <> 'belum_bayar'", "i", [$id]))['n'];
    if ($jumlah > 0) {
        flash("Tidak bisa dihapus permanen: siswa ini punya riwayat pembayaran. Biarkan di Student Archive.", "error");
    } else {
        q($conn, "DELETE FROM payments WHERE student_id = ?", "i", [$id]);
        q($conn, "DELETE FROM students WHERE id = ?", "i", [$id]);
        flash($s['nama_lengkap'] . " dihapus permanen.");
    }
    header("Location: archive.php");
} else {
    header("Location: students.php");
}
exit;
