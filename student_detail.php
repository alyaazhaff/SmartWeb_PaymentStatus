<?php
require "includes/init.php";
$judul = "Detail Siswa";

$id = (int)($_GET['id'] ?? 0);
$s = one(q($conn, "SELECT s.*, p.nama_program
                   FROM students s
                   JOIN programs p ON p.id = s.program_id
                   WHERE s.id = ?", "i", [$id]));
if (!$s) { flash("Siswa tidak ditemukan.", "error"); header("Location: students.php"); exit; }

$active = $s['status'] === 'aktif' ? "students" : "archive";
$back   = $s['status'] === 'aktif' ? "students.php" : "archive.php";

$riwayat = rows(q($conn, "SELECT pay.*, pm.bank FROM payments pay
                          LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
                          WHERE pay.student_id = ? ORDER BY pay.periode DESC", "i", [$id]));

include "includes/head.php";
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <h3 class="mb-0"><?= e($s['nama_lengkap']) ?>
      <?php if ($s['status'] !== 'aktif'): ?><span class="badge bg-secondary fs-6">Tidak Aktif</span><?php endif; ?>
    </h3>
    <small class="text-muted"><a href="<?= $back ?>">&larr; Kembali</a></small>
  </div>
  <div class="d-flex gap-2">
    <a href="payment_history.php?student_id=<?= $s['id'] ?>" class="btn btn-outline-primary">Riwayat Pembayaran</a>
    <a href="student_form.php?id=<?= $s['id'] ?>" class="btn btn-outline-secondary">Edit Data</a>
  </div>
</div>

<div class="card-box mb-4">
  <h5 class="mb-3">Data Siswa</h5>
  <div class="row g-3">
    <div class="col-md-4"><small class="text-muted d-block">Student ID</small><?= e($s['student_code']) ?></div>
    <div class="col-md-4"><small class="text-muted d-block">Telp Orang Tua</small><?= e($s['telp_ortu']) ?: '-' ?></div>
    <div class="col-md-4"><small class="text-muted d-block">SPP Bulanan</small><?= rupiah($s['spp_bulanan']) ?></div>
    <div class="col-md-4"><small class="text-muted d-block">Program</small><?= e($s['nama_program']) ?></div>
    <div class="col-md-4"><small class="text-muted d-block">Nama Kelas</small><?= e($s['nama_kelas']) ?: '-' ?></div>
    <div class="col-md-4"><small class="text-muted d-block">Tahun Masuk</small><?= e($s['tahun_masuk']) ?></div>
    <div class="col-md-4"><small class="text-muted d-block">Tanggal Masuk / Pembayaran Pertama</small><?= tgl($s['tanggal_masuk']) ?></div>
    <div class="col-md-4"><small class="text-muted d-block">Tanggal Kelas Pertama</small><?= tgl($s['tanggal_kelas_pertama']) ?></div>
    <div class="col-12"><small class="text-muted d-block">Deskripsi</small><?= nl2br(e($s['deskripsi'])) ?: '-' ?></div>
  </div>
</div>

<div class="card-box">
  <h5 class="mb-3">Riwayat Pembayaran</h5>
  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>Jatuh Tempo</th><th>Tagihan</th><th>Dibayar</th><th>Tanggal Bayar</th><th>Bank</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$riwayat): ?>
      <tr><td colspan="6" class="text-center text-muted py-4">Belum ada tagihan.</td></tr>
    <?php else: foreach ($riwayat as $r): ?>
      <tr>
        <td><?= tgl($r['periode']) ?></td>
        <td><?= rupiah($r['jumlah_tagihan']) ?></td>
        <td><?= $r['jumlah_dibayar'] !== null ? rupiah($r['jumlah_dibayar']) : '-' ?></td>
        <td><?= tgl($r['tanggal_bayar']) ?></td>
        <td><?= e($r['bank']) ?: '-' ?></td>
        <td><?= badge_bayar($r['status']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include "includes/foot.php"; ?>
