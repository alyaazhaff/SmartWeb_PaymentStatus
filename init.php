<?php
// Dipakai di semua halaman admin: cek login, koneksi DB, dan fungsi bantu.
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require __DIR__ . "/../config/koneksi.php";

$BULAN = ["","Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return "Rp" . number_format((int)$n, 0, ',', '.'); }
function tgl($d) {
    global $BULAN;
    if (!$d) return "-";
    $t = strtotime($d);
    return date('j', $t) . " " . $BULAN[(int)date('n', $t)] . " " . date('Y', $t);
}
function flash($msg, $type = 'success') { $_SESSION['flash'] = [$msg, $type]; }

// Jalankan query aman (prepared statement). Mengembalikan statement.
function q($conn, $sql, $types = "", $params = []) {
    $st = mysqli_prepare($conn, $sql);
    if ($types !== "") mysqli_stmt_bind_param($st, $types, ...$params);
    mysqli_stmt_execute($st);
    return $st;
}
function rows($st) { return mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC); }
function one($st)  { return mysqli_fetch_assoc(mysqli_stmt_get_result($st)); }

function badge_bayar($status) {
    $map = [
        'lunas' => ['Lunas', 'bg-success'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'badge-soon'],
        'belum_bayar' => ['Belum Bayar', 'badge-late'],
    ];
    [$label, $cls] = $map[$status] ?? [$status, 'bg-secondary'];
    return '<span class="badge ' . $cls . '">' . e($label) . '</span>';
}

// ---------- Perhitungan jatuh tempo ----------
// Jatuh tempo ke-$k = tanggal patokan ($anchor = tanggal masuk / pembayaran pertama) + $k bulan,
// dengan tanggal yang sama setiap bulan. Kalau bulannya lebih pendek (mis. 31 Jan -> Februari),
// dipakai tanggal terakhir bulan itu.
function due_date($anchor, $k) {
    $d = new DateTime($anchor);
    $hari = (int)$d->format('j');
    $d->modify('first day of this month');
    $d->modify("+$k month");
    $d->setDate((int)$d->format('Y'), (int)$d->format('n'), min($hari, (int)$d->format('t')));
    return $d->format('Y-m-d');
}

// Buat tagihan bulanan otomatis untuk siswa aktif (aman dipanggil berulang kali).
// Yang dibuat: tagihan siklus berjalan (jatuh tempo terakhir yang sudah lewat/hari ini)
// sampai tagihan yang jatuh tempo dalam 7 hari ke depan.
function sync_bills($conn) {
    $today = date('Y-m-d');
    $batas = date('Y-m-d', strtotime('+7 days'));
    foreach (rows(q($conn, "SELECT id, tanggal_masuk, spp_bulanan FROM students WHERE status = 'aktif'")) as $s) {
        $kmax = 0;
        $kcur = 0;
        for ($k = 1; $k <= 600; $k++) {
            $due = due_date($s['tanggal_masuk'], $k);
            if ($due > $batas) break;
            $kmax = $k;
            if ($due <= $today) $kcur = $k;
        }
        if ($kmax < 1) continue;
        for ($k = max(1, $kcur); $k <= $kmax; $k++) {
            $due = due_date($s['tanggal_masuk'], $k);
            $ada = one(q($conn, "SELECT id FROM payments WHERE student_id = ? AND periode = ?", "is", [$s['id'], $due]));
            if (!$ada) {
                q($conn, "INSERT INTO payments (student_id, periode, jumlah_tagihan, status) VALUES (?, ?, ?, 'belum_bayar')",
                  "isi", [$s['id'], $due, $s['spp_bulanan']]);
            }
        }
    }
}
