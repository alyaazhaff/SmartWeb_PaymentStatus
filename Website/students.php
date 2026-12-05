<?php
require "includes/init.php";
$judul = "Students";
$active = "students";

// READ + cari (nama atau Student ID)
$cari = trim($_GET['q'] ?? '');
$sql = "SELECT s.*, p.nama_program
        FROM students s
        JOIN programs p ON p.id = s.program_id
        WHERE s.status = 'aktif'";
if ($cari !== '') {
    $like = "%" . $cari . "%";
    $data = rows(q($conn, $sql . " AND (s.nama_lengkap LIKE ? OR s.student_code LIKE ?) ORDER BY s.student_code", "ss", [$like, $like]));
} else {
    $data = rows(q($conn, $sql . " ORDER BY s.student_code"));
}

include "includes/head.php";
?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
  <div>
    <h3 class="mb-0">Students</h3>
    <small class="text-muted">Siswa yang masih aktif</small>
  </div>
  <a href="student_form.php" class="btn btn-primary">+ Tambah Siswa</a>
</div>

<div class="card-box">
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-6">
      <input type="text" name="q" value="<?= e($cari) ?>" class="form-control" placeholder="Cari nama siswa atau Student ID...">
    </div>
    <div class="col-auto"><button class="btn btn-primary">Cari</button></div>
    <?php if ($cari !== ''): ?><div class="col-auto"><a href="students.php" class="btn btn-outline-secondary">Reset</a></div><?php endif; ?>
  </form>

  <div class="table-responsive">
  <table class="table align-middle mb-0">
    <thead>
      <tr><th>Student ID</th><th>Nama</th><th>Program / Kelas</th><th>Telp Orang Tua</th><th>SPP</th><th class="text-end">Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$data): ?>
      <tr><td colspan="6" class="text-center text-muted py-4">Belum ada siswa. Klik "Tambah Siswa" untuk memulai.</td></tr>
    <?php else: foreach ($data as $s): ?>
      <tr>
        <td><?= e($s['student_code']) ?></td>
        <td><strong><?= e($s['nama_lengkap']) ?></strong></td>
        <td><?= e($s['nama_program']) ?><?= $s['nama_kelas'] ? ' / ' . e($s['nama_kelas']) : '' ?></td>
        <td><?= e($s['telp_ortu']) ?: '-' ?></td>
        <td><?= rupiah($s['spp_bulanan']) ?></td>
        <td class="text-end text-nowrap">
          <a href="student_detail.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
          <a href="student_form.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
          <form method="post" action="student_status.php" class="d-inline"
                onsubmit="return confirm('Nonaktifkan <?= e(addslashes($s['nama_lengkap'])) ?>? Data dipindah ke Student Archive.');">
            <input type="hidden" name="id" value="<?= $s['id'] ?>">
            <input type="hidden" name="aksi" value="nonaktif">
            <button class="btn btn-sm btn-outline-danger">Nonaktifkan</button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php include "includes/foot.php"; ?>
