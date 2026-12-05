<?php
require "includes/init.php";
sync_bills($conn);   // pastikan tagihan sesuai tanggal masuk tiap siswa

$judul  = "Dashboard";
$active = "dashboard";

// Tanggal & hari (Bahasa Indonesia)
$hari = ["Minggu","Senin","Selasa","Rabu","Kamis","Jumat","Sabtu"];
$tanggal_hari_ini = $hari[date('w')] . ", " . date('j') . " " . $BULAN[(int)date('n')] . " " . date('Y');

// Ringkasan
$total_siswa   = one(q($conn, "SELECT COUNT(*) AS n FROM students WHERE status = 'aktif'"))['n'];
$total_program = one(q($conn, "SELECT COUNT(*) AS n FROM programs"))['n'];
$total_kelas   = one(q($conn, "SELECT COUNT(DISTINCT nama_kelas) AS n FROM students
                               WHERE status = 'aktif' AND nama_kelas IS NOT NULL AND nama_kelas <> ''"))['n'];

// Payment Reminder: belum lunas, jatuh tempo sudah lewat / hari ini / 7 hari ke depan
$reminder = rows(q($conn, "
  SELECT s.nama_lengkap, p.periode
  FROM payments p
  JOIN students s ON s.id = p.student_id
  WHERE p.status <> 'lunas'
    AND s.status = 'aktif'
    AND p.periode <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
  ORDER BY p.periode ASC, s.nama_lengkap ASC"));

include "includes/head.php";
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h3 class="mb-0">Dashboard</h3>
  </div>
  <div class="date-chip"><?= e($tanggal_hari_ini) ?></div>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="stat-card"><span>Total Siswa Aktif</span><h2><?= $total_siswa ?></h2></div></div>
  <div class="col-md-4"><div class="stat-card"><span>Total Program</span><h2><?= $total_program ?></h2></div></div>
  <div class="col-md-4"><div class="stat-card"><span>Kelas Berjalan</span><h2><?= $total_kelas ?></h2></div></div>
</div>

<div class="card-box">
  <h5 class="mb-3">Payment Reminder</h5>
  <table class="table align-middle mb-0">
    <thead><tr><th>Siswa</th><th>Jatuh Tempo</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$reminder): ?>
      <tr><td colspan="3" class="text-center text-muted py-4">Tidak ada pembayaran yang perlu diingatkan.</td></tr>
    <?php else: foreach ($reminder as $r):
        $today = date('Y-m-d');
        if ($r['periode'] < $today)      { $label = "Terlambat"; $cls = "badge-late"; }
        elseif ($r['periode'] == $today) { $label = "Hari Ini";  $cls = "badge-today"; }
        else                             { $label = "Segera";    $cls = "badge-soon"; }
    ?>
      <tr>
        <td><?= e($r['nama_lengkap']) ?></td>
        <td><?= tgl($r['periode']) ?></td>
        <td><span class="badge <?= $cls ?>"><?= $label ?></span></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php include "includes/foot.php"; ?>
