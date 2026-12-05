<?php
require "includes/init.php";
$judul = "Student Archive";
$active = "archive";

$cari = trim($_GET['q'] ?? '');
$sql = "SELECT s.*, p.nama_program
        FROM students s
        JOIN programs p ON p.id = s.program_id
        WHERE s.status = 'tidak_aktif'";
if ($cari !== '') {
    $like = "%" . $cari . "%";
    $data = rows(q($conn, $sql . " AND (s.nama_lengkap LIKE ? OR s.student_code LIKE ?) ORDER BY s.nama_lengkap", "ss", [$like, $like]));
} else {
    $data = rows(q($conn, $sql . " ORDER BY s.nama_lengkap"));
}

include "includes/head.php";
?>
<div class="mb-4">
  <h3 class="mb-0">Student Archive</h3>
  <small class="text-muted">Siswa yang sudah tidak aktif. Riwayat pembayaran tetap tersimpan.</small>
</div>

<div class="card-box">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-6"><input type="text" name="q" value="<?= e($cari) ?>" class="form-control" placeholder="Cari nama siswa atau Student ID..."></div>
    <div class="col-auto"><button class="btn btn-primary">Cari</button></div>
    <?php if ($cari !== ''): ?><div class="col-auto"><a href="archive.php" class="btn btn-outline-secondary">Reset</a></div><?php endif; ?>
  </form>

  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead><tr><th>Student ID</th><th>Nama</th><th>Program / Kelas</th><th>Tahun Masuk</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
    <?php if (!$data): ?>
      <tr><td colspan="5" class="text-center text-muted py-4">Archive masih kosong.</td></tr>
    <?php else: foreach ($data as $s): ?>
      <tr>
        <td><?= e($s['student_code']) ?></td>
        <td><strong><?= e($s['nama_lengkap']) ?></strong></td>
        <td><?= e($s['nama_program']) ?><?= $s['nama_kelas'] ? ' / ' . e($s['nama_kelas']) : '' ?></td>
        <td><?= e($s['tahun_masuk']) ?></td>
        <td class="text-end text-nowrap">
          <a href="student_detail.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
          <form method="post" action="student_status.php" class="d-inline">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <input type="hidden" name="aksi" value="aktif">
            <button class="btn btn-sm btn-outline-success">Aktifkan</button>
          </form>
          <form method="post" action="student_status.php" class="d-inline"
                onsubmit="return confirm('Hapus PERMANEN <?= e(addslashes($s['nama_lengkap'])) ?>? Tidak bisa dibatalkan.');">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <input type="hidden" name="aksi" value="hapus">
            <button class="btn btn-sm btn-outline-danger">Hapus</button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include "includes/foot.php"; ?>
