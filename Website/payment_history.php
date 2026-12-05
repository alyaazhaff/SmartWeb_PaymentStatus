<?php
require "includes/init.php";
sync_bills($conn);

$judul  = "Student Payment History";
$active = "payments";
$tab    = "history";

function bulan_tahun($d) {
    global $BULAN;
    $t = strtotime($d);
    return $BULAN[(int)date('n', $t)] . " " . date('Y', $t);
}

$cari = trim($_GET['q'] ?? '');
$sid  = (int)($_GET['student_id'] ?? 0);
$pilihan = [];

// Cari siswa (aktif maupun tidak aktif) lewat nama atau Student ID
if ($sid === 0 && $cari !== '') {
    $like = "%" . $cari . "%";
    $pilihan = rows(q($conn, "SELECT s.id, s.student_code, s.nama_lengkap, s.status, p.nama_program
                              FROM students s JOIN programs p ON p.id = s.program_id
                              WHERE s.nama_lengkap LIKE ? OR s.student_code LIKE ?
                              ORDER BY s.nama_lengkap LIMIT 50", "ss", [$like, $like]));
    if (count($pilihan) === 1) $sid = (int)$pilihan[0]['id'];
}

$student = null;
$riwayat = [];
if ($sid > 0) {
    $student = one(q($conn, "SELECT s.*, p.nama_program FROM students s JOIN programs p ON p.id = s.program_id WHERE s.id = ?", "i", [$sid]));
    if ($student) {
        $riwayat = rows(q($conn, "SELECT pay.*, pm.bank FROM payments pay
                                  LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
                                  WHERE pay.student_id = ? ORDER BY pay.periode DESC", "i", [$sid]));
    }
}
$total = 0;
foreach ($riwayat as $r) if ($r['status'] === 'lunas') $total += (int)$r['jumlah_dibayar'];

include "includes/head.php";
?>
<div class="mb-3">
  <h3 class="mb-0">Payments</h3>
  <small class="text-muted">Riwayat pembayaran per siswa</small>
</div>

<?php include "includes/payment_tabs.php"; ?>

<div class="card-box mb-4">
  <form method="get" class="row g-2">
    <div class="col-md-6">
      <input type="text" name="q" value="<?= e($cari) ?>" class="form-control" placeholder="Cari nama siswa atau Student ID..." autofocus>
    </div>
    <div class="col-auto"><button class="btn btn-primary">Cari</button></div>
  </form>

  <?php if ($cari !== '' && !$student): ?>
    <?php if (!$pilihan): ?>
      <p class="text-muted mt-3 mb-0">Tidak ada siswa dengan nama atau ID "<?= e($cari) ?>".</p>
    <?php else: ?>
      <p class="mt-3 mb-2">Ditemukan <?= count($pilihan) ?> siswa. Pilih salah satu:</p>
      <div class="list-group">
        <?php foreach ($pilihan as $p): ?>
          <a href="payment_history.php?student_id=<?= $p['id'] ?>" class="list-group-item list-group-item-action">
            <strong><?= e($p['nama_lengkap']) ?></strong>
            <span class="text-muted">&middot; <?= e($p['student_code']) ?> &middot; <?= e($p['nama_program']) ?></span>
            <?php if ($p['status'] !== 'aktif'): ?><span class="badge bg-secondary">Tidak Aktif</span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php elseif (!$student): ?>
    <p class="text-muted mt-3 mb-0">Ketik nama siswa atau Student ID, lalu klik Cari.</p>
  <?php endif; ?>
</div>

<?php if ($student): ?>
<div class="card-box">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h5 class="mb-0"><?= e($student['nama_lengkap']) ?>
        <?php if ($student['status'] !== 'aktif'): ?><span class="badge bg-secondary">Tidak Aktif</span><?php endif; ?>
      </h5>
      <small class="text-muted"><?= e($student['student_code']) ?> &middot; <?= e($student['nama_program']) ?><?= $student['nama_kelas'] ? ' / ' . e($student['nama_kelas']) : '' ?> &middot; SPP <?= rupiah($student['spp_bulanan']) ?></small>
    </div>
    <div class="text-end">
      <div class="small text-muted">Total sudah dibayar</div>
      <div class="fw-bold fs-5"><?= rupiah($total) ?></div>
    </div>
  </div>

  <div class="mb-3">
    <a href="payment_form.php?student_id=<?= $student['id'] ?>&kembali=history" class="btn btn-sm btn-outline-primary">+ Tambah Riwayat</a>
    <a href="student_detail.php?id=<?= $student['id'] ?>" class="btn btn-sm btn-outline-secondary">Data Siswa</a>
  </div>

  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>Bulan</th><th>Nominal</th><th>Tanggal Pembayaran</th><th>Status</th><th>Bank</th><th>Referensi / Bukti</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php if (!$riwayat): ?>
      <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat pembayaran.</td></tr>
    <?php else: foreach ($riwayat as $r): ?>
      <tr>
        <td><?= e(bulan_tahun($r['periode'])) ?><div class="small text-muted">Jatuh tempo <?= tgl($r['periode']) ?></div></td>
        <td>
          <?php if ($r['jumlah_dibayar'] !== null): ?><?= rupiah($r['jumlah_dibayar']) ?>
          <?php else: ?><span class="text-muted"><?= rupiah($r['jumlah_tagihan']) ?> (tagihan)</span><?php endif; ?>
        </td>
        <td><?= tgl($r['tanggal_bayar']) ?></td>
        <td><?= badge_bayar($r['status']) ?></td>
        <td><?= e($r['bank']) ?: '-' ?></td>
        <td>
          <?php if ($r['file_bukti']): ?><a href="receipt.php?id=<?= $r['id'] ?>" target="_blank">Lihat bukti</a><?php endif; ?>
          <?php if ($r['no_referensi']): ?><div class="small text-muted"><?= e($r['no_referensi']) ?></div><?php endif; ?>
          <?php if (!$r['file_bukti'] && !$r['no_referensi']): ?>-<?php endif; ?>
        </td>
        <td class="text-end"><a href="payment_form.php?id=<?= $r['id'] ?>&kembali=history" class="btn btn-sm btn-outline-primary">Update</a></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>
<?php include "includes/foot.php"; ?>
