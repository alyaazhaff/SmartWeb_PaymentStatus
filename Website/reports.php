<?php
require "includes/init.php";

$judul  = "Reports";
$active = "reports";

// Filter bulan (format YYYY-MM), bawaan = bulan ini
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) $bulan = date('Y-m');

// Total pemasukan bulan terpilih (berdasarkan tanggal bayar, hanya yang Lunas)
$tot = one(q($conn, "SELECT COALESCE(SUM(jumlah_dibayar),0) AS total, COUNT(*) AS jml
                     FROM payments
                     WHERE status = 'lunas' AND DATE_FORMAT(tanggal_bayar, '%Y-%m') = ?",
             "s", [$bulan]));

// Pemasukan per bank
$per_bank = rows(q($conn, "SELECT pm.bank, COUNT(*) AS jml, SUM(pay.jumlah_dibayar) AS total
                           FROM payments pay
                           JOIN payment_methods pm ON pm.id = pay.payment_method_id
                           WHERE pay.status = 'lunas' AND DATE_FORMAT(pay.tanggal_bayar, '%Y-%m') = ?
                           GROUP BY pm.bank ORDER BY pm.bank", "s", [$bulan]));

// Siswa aktif yang sudah membayar tagihan yang jatuh tempo di bulan ini
$sudah = rows(q($conn, "SELECT s.student_code, s.nama_lengkap, s.nama_kelas, pay.periode, pay.jumlah_dibayar, pay.tanggal_bayar
                        FROM payments pay JOIN students s ON s.id = pay.student_id
                        WHERE s.status = 'aktif' AND pay.status = 'lunas'
                          AND DATE_FORMAT(pay.periode, '%Y-%m') = ?
                        ORDER BY s.nama_lengkap", "s", [$bulan]));

// Siswa aktif yang belum lunas untuk tagihan bulan ini
$belum = rows(q($conn, "SELECT s.student_code, s.nama_lengkap, s.nama_kelas, pay.periode, pay.jumlah_tagihan, pay.status
                        FROM payments pay JOIN students s ON s.id = pay.student_id
                        WHERE s.status = 'aktif' AND pay.status <> 'lunas'
                          AND DATE_FORMAT(pay.periode, '%Y-%m') = ?
                        ORDER BY s.nama_lengkap", "s", [$bulan]));

include "includes/head.php";
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <h3 class="mb-0">Reports</h3>
  <form method="get" class="d-flex gap-2">
    <input type="month" name="bulan" value="<?= e($bulan) ?>" class="form-control">
    <button class="btn btn-primary">Tampilkan</button>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card-box">
      <small class="text-muted d-block">Total pemasukan bulan ini</small>
      <h3 class="mb-0"><?= rupiah($tot['total']) ?></h3>
      <small class="text-muted"><?= (int)$tot['jml'] ?> transaksi lunas</small>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card-box">
      <small class="text-muted d-block mb-2">Per bank</small>
      <?php if (!$per_bank): ?>
        <span class="text-muted">Belum ada pemasukan.</span>
      <?php else: foreach ($per_bank as $b): ?>
        <div class="d-flex justify-content-between">
          <span><strong><?= e($b['bank']) ?></strong> (<?= (int)$b['jml'] ?> transaksi)</span>
          <span><?= rupiah($b['total']) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<div class="card-box mb-4">
  <h5 class="mb-3">Sudah membayar (<?= count($sudah) ?>)</h5>
  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>Student ID</th><th>Nama</th><th>Kelas</th><th>Jatuh Tempo</th><th>Dibayar</th><th>Tanggal Bayar</th></tr></thead>
    <tbody>
    <?php if (!$sudah): ?>
      <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data.</td></tr>
    <?php else: foreach ($sudah as $r): ?>
      <tr>
        <td><?= e($r['student_code']) ?></td>
        <td><?= e($r['nama_lengkap']) ?></td>
        <td><?= e($r['nama_kelas']) ?: '-' ?></td>
        <td><?= tgl($r['periode']) ?></td>
        <td><?= rupiah($r['jumlah_dibayar']) ?></td>
        <td><?= tgl($r['tanggal_bayar']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card-box">
  <h5 class="mb-3">Belum membayar (<?= count($belum) ?>)</h5>
  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>Student ID</th><th>Nama</th><th>Kelas</th><th>Jatuh Tempo</th><th>Tagihan</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$belum): ?>
      <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada data.</td></tr>
    <?php else: foreach ($belum as $r): ?>
      <tr>
        <td><?= e($r['student_code']) ?></td>
        <td><?= e($r['nama_lengkap']) ?></td>
        <td><?= e($r['nama_kelas']) ?: '-' ?></td>
        <td><?= tgl($r['periode']) ?></td>
        <td><?= rupiah($r['jumlah_tagihan']) ?></td>
        <td><?= badge_bayar($r['status']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include "includes/foot.php"; ?>