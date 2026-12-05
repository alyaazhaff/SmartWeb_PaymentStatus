<?php
require "includes/init.php";
sync_bills($conn);   // pastikan tagihan siklus berjalan sudah dibuat

$judul  = "Payments";
$active = "payments";
$tab    = "monitoring";

// Filter
$cari   = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$bulan  = $_GET['bulan'] ?? '';
if (!in_array($status, ['belum_bayar', 'menunggu_verifikasi', 'lunas'], true)) $status = '';
if (!preg_match('/^\d{4}-\d{2}$/', $bulan)) $bulan = '';

$sql = "SELECT pay.*, s.student_code, s.nama_lengkap, s.nama_kelas, p.nama_program, pm.bank
        FROM payments pay
        JOIN students s ON s.id = pay.student_id
        JOIN programs p ON p.id = s.program_id
        LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
        WHERE s.status = 'aktif'";
$types = "";
$params = [];
if ($cari !== '') {
    $sql .= " AND (s.nama_lengkap LIKE ? OR s.student_code LIKE ?)";
    $like = "%" . $cari . "%";
    $types .= "ss"; $params[] = $like; $params[] = $like;
}
if ($status !== '') { $sql .= " AND pay.status = ?"; $types .= "s"; $params[] = $status; }
if ($bulan !== '')  { $sql .= " AND DATE_FORMAT(pay.periode, '%Y-%m') = ?"; $types .= "s"; $params[] = $bulan; }
// Yang belum lunas di atas (jatuh tempo paling dekat dulu), yang lunas di bawah (terbaru dulu)
$sql .= " ORDER BY (pay.status = 'lunas'), IF(pay.status = 'lunas', -TO_DAYS(pay.periode), TO_DAYS(pay.periode)), s.nama_lengkap LIMIT 300";
$data = rows(q($conn, $sql, $types, $params));

$hari_ini = date('Y-m-d');
include "includes/head.php";
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div>
    <h3 class="mb-0">Payments</h3>
    <small class="text-muted">Pantau tagihan SPP semua siswa aktif</small>
  </div>
  <a href="payment_form.php" class="btn btn-primary">+ Catat Pembayaran</a>
</div>

<?php include "includes/payment_tabs.php"; ?>

<div class="card-box">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-4">
      <input type="text" name="q" value="<?= e($cari) ?>" class="form-control" placeholder="Cari nama atau Student ID...">
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select">
        <option value="">Semua status</option>
        <option value="belum_bayar" <?= $status === 'belum_bayar' ? 'selected' : '' ?>>Belum Bayar</option>
        <option value="menunggu_verifikasi" <?= $status === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
        <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
      </select>
    </div>
    <div class="col-md-3">
      <input type="month" name="bulan" value="<?= e($bulan) ?>" class="form-control" title="Filter bulan jatuh tempo">
    </div>
    <div class="col-auto"><button class="btn btn-primary">Filter</button></div>
    <?php if ($cari !== '' || $status !== '' || $bulan !== ''): ?>
      <div class="col-auto"><a href="payments.php" class="btn btn-outline-secondary">Reset</a></div>
    <?php endif; ?>
  </form>

  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead>
      <tr>
        <th>ID</th><th>Name</th><th>Class</th><th>Jatuh Tempo</th>
        <th>Total</th><th>Status</th><th>Bank</th><th>Receipt</th><th class="text-end">Action</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$data): ?>
      <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada tagihan yang cocok.</td></tr>
    <?php else: foreach ($data as $r): ?>
      <tr>
        <td><?= e($r['student_code']) ?></td>
        <td><strong><?= e($r['nama_lengkap']) ?></strong></td>
        <td><?= e($r['nama_kelas']) ?: '-' ?></td>
        <td class="text-nowrap">
          <?= tgl($r['periode']) ?>
          <?php if ($r['status'] !== 'lunas' && $r['periode'] < $hari_ini): ?><span class="badge badge-late">Terlambat</span><?php endif; ?>
        </td>
        <td><?= rupiah($r['jumlah_tagihan']) ?></td>
        <td><?= badge_bayar($r['status']) ?></td>
        <td><?= e($r['bank']) ?: '-' ?></td>
        <td>
          <?php if ($r['file_bukti']): ?><a href="receipt.php?id=<?= $r['id'] ?>" target="_blank">Lihat bukti</a><?php endif; ?>
          <?php if ($r['no_referensi']): ?><div class="small text-muted"><?= e($r['no_referensi']) ?></div><?php endif; ?>
          <?php if (!$r['file_bukti'] && !$r['no_referensi']): ?>-<?php endif; ?>
        </td>
        <td class="text-end text-nowrap">
          <a href="payment_form.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Update</a>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include "includes/foot.php"; ?>
