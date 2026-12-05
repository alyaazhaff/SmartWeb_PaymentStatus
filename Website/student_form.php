<?php
require "includes/init.php";
$active = "students";

$id = (int)($_GET['id'] ?? 0);
$edit = $id > 0;
$judul = $edit ? "Edit Siswa" : "Tambah Siswa";

$f = [
    'student_code' => '', 'nama_lengkap' => '', 'telp_ortu' => '',
    'tanggal_masuk' => date('Y-m-d'), 'tanggal_kelas_pertama' => '',
    'program_id' => '', 'nama_kelas' => '', 'spp_bulanan' => '', 'deskripsi' => '',
];
$lama = null;

if ($edit) {
    $lama = one(q($conn, "SELECT * FROM students WHERE id = ?", "i", [$id]));
    if (!$lama) { flash("Siswa tidak ditemukan.", "error"); header("Location: students.php"); exit; }
    $f = array_merge($f, $lama);
}

$programs = rows(q($conn, "SELECT * FROM programs ORDER BY id"));
// Saran nama kelas dari kelas yang pernah diketik sebelumnya
$saran = rows(q($conn, "SELECT DISTINCT nama_kelas FROM students WHERE nama_kelas IS NOT NULL AND nama_kelas <> '' ORDER BY nama_kelas"));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['student_code','nama_lengkap','telp_ortu','tanggal_masuk','tanggal_kelas_pertama','program_id','nama_kelas','spp_bulanan','deskripsi'] as $k) {
        $f[$k] = trim($_POST[$k] ?? '');
    }

    if ($f['student_code'] === '')  $errors[] = "Student ID wajib diisi.";
    if ($f['nama_lengkap'] === '')  $errors[] = "Nama lengkap wajib diisi.";
    if ($f['tanggal_masuk'] === '' || !strtotime($f['tanggal_masuk'])) $errors[] = "Tanggal masuk wajib diisi.";
    if ($f['program_id'] === '')    $errors[] = "Program wajib dipilih.";
    if ($f['spp_bulanan'] === '' || !ctype_digit($f['spp_bulanan'])) $errors[] = "SPP bulanan harus berupa angka (tanpa titik).";

    if (!$errors) {
        $dup = one(q($conn, "SELECT id FROM students WHERE student_code = ? AND id <> ?", "si", [$f['student_code'], $id]));
        if ($dup) $errors[] = "Student ID sudah dipakai siswa lain.";
    }

    if (!$errors) {
        $tahun  = (int)date('Y', strtotime($f['tanggal_masuk']));
        $kelasP = $f['tanggal_kelas_pertama'] !== '' ? $f['tanggal_kelas_pertama'] : null;
        $kelas  = $f['nama_kelas'] !== '' ? $f['nama_kelas'] : null;
        $prog   = (int)$f['program_id'];
        $spp    = (int)$f['spp_bulanan'];

        if ($edit) {
            q($conn, "UPDATE students SET student_code=?, nama_lengkap=?, telp_ortu=?, tanggal_masuk=?, tahun_masuk=?,
                      tanggal_kelas_pertama=?, program_id=?, nama_kelas=?, spp_bulanan=?, deskripsi=? WHERE id=?",
              "ssssisisisi",
              [$f['student_code'], $f['nama_lengkap'], $f['telp_ortu'], $f['tanggal_masuk'], $tahun, $kelasP, $prog, $kelas, $spp, $f['deskripsi'], $id]);

            // Tagihan yang belum dibayar mengikuti perubahan tanggal masuk / SPP
            if ($f['tanggal_masuk'] !== $lama['tanggal_masuk']) {
                q($conn, "DELETE FROM payments WHERE student_id = ? AND status = 'belum_bayar'", "i", [$id]);
            } elseif ($spp !== (int)$lama['spp_bulanan']) {
                q($conn, "UPDATE payments SET jumlah_tagihan = ? WHERE student_id = ? AND status = 'belum_bayar'", "ii", [$spp, $id]);
            }
            flash("Data siswa berhasil diperbarui.");
        } else {
            q($conn, "INSERT INTO students (student_code, nama_lengkap, telp_ortu, tanggal_masuk, tahun_masuk,
                      tanggal_kelas_pertama, program_id, nama_kelas, spp_bulanan, deskripsi) VALUES (?,?,?,?,?,?,?,?,?,?)",
              "ssssisisis",
              [$f['student_code'], $f['nama_lengkap'], $f['telp_ortu'], $f['tanggal_masuk'], $tahun, $kelasP, $prog, $kelas, $spp, $f['deskripsi']]);
            flash("Siswa baru berhasil ditambahkan.");
        }
        header("Location: students.php");
        exit;
    }
}

include "includes/head.php";
?>
<div class="mb-4">
  <h3 class="mb-0"><?= e($judul) ?></h3>
  <small class="text-muted"><a href="students.php">&larr; Kembali ke daftar siswa</a></small>
</div>

<div class="card-box" style="max-width: 760px;">
  <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form method="post" class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Student ID <span class="text-danger">*</span></label>
      <input type="text" name="student_code" class="form-control" value="<?= e($f['student_code']) ?>" required>
      <div class="form-text">ID resmi dari Smart and Fun.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
      <input type="text" name="nama_lengkap" class="form-control" value="<?= e($f['nama_lengkap']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Nomor Telepon Orang Tua</label>
      <input type="text" name="telp_ortu" class="form-control" value="<?= e($f['telp_ortu']) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Tanggal Masuk / Pembayaran Pertama <span class="text-danger">*</span></label>
      <input type="date" name="tanggal_masuk" class="form-control" value="<?= e($f['tanggal_masuk']) ?>" required>
      <div class="form-text">Ini patokan jatuh tempo. Contoh 10 Januari, maka jatuh tempo berikutnya tiap tanggal 10. Tahun masuk terisi otomatis.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Tanggal Kelas Pertama</label>
      <input type="date" name="tanggal_kelas_pertama" class="form-control" value="<?= e($f['tanggal_kelas_pertama']) ?>">
      <div class="form-text">Hanya catatan kapan siswa mulai ikut kelas. Tidak memengaruhi jatuh tempo.</div>
    </div>
    <div class="col-md-6">
      <label class="form-label">Program <span class="text-danger">*</span></label>
      <select name="program_id" id="program" class="form-select" required>
        <option value="">-- Pilih program --</option>
        <?php foreach ($programs as $p): ?>
          <option value="<?= $p['id'] ?>" data-spp="<?= $p['spp_standar'] ?>" <?= (string)$f['program_id'] === (string)$p['id'] ? 'selected' : '' ?>>
            <?= e($p['nama_program']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Nama Kelas</label>
      <input type="text" name="nama_kelas" class="form-control" list="daftar-kelas" value="<?= e($f['nama_kelas']) ?>" placeholder="Contoh: Cupcake, Pancake" autocomplete="off">
      <datalist id="daftar-kelas">
        <?php foreach ($saran as $sr): ?><option value="<?= e($sr['nama_kelas']) ?>"><?php endforeach; ?>
      </datalist>
    </div>
    <div class="col-md-6">
      <label class="form-label">SPP Bulanan (Rp) <span class="text-danger">*</span></label>
      <input type="number" min="0" step="1000" name="spp_bulanan" id="spp" class="form-control" value="<?= e($f['spp_bulanan']) ?>" required>
      <div class="form-text">Terisi otomatis dari harga program, tapi boleh diubah (siswa private / harga khusus).</div>
    </div>
    <div class="col-12">
      <label class="form-label">Deskripsi</label>
      <textarea name="deskripsi" rows="3" class="form-control"><?= e($f['deskripsi']) ?></textarea>
    </div>
    <div class="col-12 d-flex gap-2">
      <button class="btn btn-primary">Simpan</button>
      <a href="students.php" class="btn btn-outline-secondary">Batal</a>
    </div>
  </form>
</div>

<script>
// Isi SPP otomatis dari harga standar program yang dipilih (tetap bisa diubah manual)
const program = document.getElementById('program');
const spp     = document.getElementById('spp');
program.addEventListener('change', () => {
  const opt = program.options[program.selectedIndex];
  if (opt && opt.dataset.spp) spp.value = opt.dataset.spp;
});
</script>
<?php include "includes/foot.php"; ?>
