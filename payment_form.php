<?php
require "includes/init.php";
$active = "payments";

$id = (int)($_GET['id'] ?? 0);
$edit = $id > 0;
$kembali = ($_GET['kembali'] ?? '') === 'history' ? 'history' : '';

$pay = null;
if ($edit) {
    $pay = one(q($conn, "SELECT pay.*, s.nama_lengkap, s.student_code FROM payments pay
                         JOIN students s ON s.id = pay.student_id WHERE pay.id = ?", "i", [$id]));
    if (!$pay) { flash("Data pembayaran tidak ditemukan.", "error"); header("Location: payments.php"); exit; }
}
$judul = $edit ? "Update Pembayaran" : "Catat Pembayaran";

$students = rows(q($conn, "SELECT id, student_code, nama_lengkap, spp_bulanan FROM students WHERE status = 'aktif' ORDER BY nama_lengkap"));
$methods  = rows(q($conn, "SELECT * FROM payment_methods ORDER BY id"));

$f = [
    'student_id' => (int)($_GET['student_id'] ?? 0),
    'periode' => date('Y-m-d'), 'jumlah_tagihan' => '', 'status' => 'lunas',
    'tanggal_bayar' => date('Y-m-d'), 'jumlah_dibayar' => '', 'payment_method_id' => '',
    'no_referensi' => '', 'file_bukti' => '',
];
if ($edit) {
    foreach ($pay as $k => $v) if (array_key_exists($k, $f)) $f[$k] = $v ?? '';
} else {
    foreach ($students as $st) if ((int)$st['id'] === $f['student_id']) $f['jumlah_tagihan'] = $st['spp_bulanan'];
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = $edit ? (int)$pay['student_id'] : (int)($_POST['student_id'] ?? 0);
    foreach (['periode','jumlah_tagihan','status','tanggal_bayar','jumlah_dibayar','payment_method_id','no_referensi'] as $k) {
        $f[$k] = trim($_POST[$k] ?? '');
    }
    $f['student_id'] = $sid;

    if (!$edit && !one(q($conn, "SELECT id FROM students WHERE id = ?", "i", [$sid]))) $errors[] = "Pilih siswa terlebih dahulu.";
    if ($f['periode'] === '' || !strtotime($f['periode'])) $errors[] = "Tanggal jatuh tempo wajib diisi.";
    if ($f['jumlah_tagihan'] === '' || !ctype_digit($f['jumlah_tagihan'])) $errors[] = "Jumlah tagihan harus berupa angka.";
    if (!in_array($f['status'], ['belum_bayar', 'menunggu_verifikasi', 'lunas'], true)) $errors[] = "Status tidak valid.";

    if ($f['status'] !== 'belum_bayar') {
        if ($f['tanggal_bayar'] === '' || !strtotime($f['tanggal_bayar'])) $errors[] = "Tanggal pembayaran diterima wajib diisi.";
        if ($f['jumlah_dibayar'] === '' || !ctype_digit($f['jumlah_dibayar'])) $errors[] = "Nominal pembayaran harus berupa angka.";
        if ($f['status'] === 'lunas' && $f['payment_method_id'] === '') $errors[] = "Bank penerima (BCA / BNI) wajib dipilih untuk status Lunas.";
    }
    if ($f['payment_method_id'] !== '' && !in_array((int)$f['payment_method_id'], array_map(fn($m) => (int)$m['id'], $methods), true)) {
        $errors[] = "Bank tidak valid.";
    }

    if (!$errors) {
        $dup = one(q($conn, "SELECT id FROM payments WHERE student_id = ? AND periode = ? AND id <> ?", "isi", [$sid, $f['periode'], $id]));
        if ($dup) $errors[] = "Siswa ini sudah punya tagihan dengan tanggal jatuh tempo yang sama.";
    }

    // File bukti (opsional): JPG / PNG / PDF, maksimal 2 MB
    $fileBaru = null;
    if (!$errors && isset($_FILES['file_bukti']) && $_FILES['file_bukti']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = $_FILES['file_bukti'];
        if ($up['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Upload bukti gagal. Coba lagi.";
        } elseif ($up['size'] > 2 * 1024 * 1024) {
            $errors[] = "Ukuran file bukti maksimal 2 MB.";
        } else {
            $ext  = strtolower(pathinfo($up['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name']);
            $boleh = ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'pdf' => ['application/pdf']];
            if (!isset($boleh[$ext]) || !in_array($mime, $boleh[$ext], true)) {
                $errors[] = "File bukti harus berformat JPG, PNG, atau PDF.";
            } else {
                $nama = bin2hex(random_bytes(8)) . "." . $ext;
                if (!is_dir(__DIR__ . "/uploads")) mkdir(__DIR__ . "/uploads", 0755, true);
                if (move_uploaded_file($up['tmp_name'], __DIR__ . "/uploads/" . $nama)) $fileBaru = $nama;
                else $errors[] = "File bukti tidak bisa disimpan.";
            }
        }
    }

    if (!$errors) {
        $tagihan = (int)$f['jumlah_tagihan'];
        $status  = $f['status'];
        if ($status === 'belum_bayar') { $dibayar = null; $tglb = null; $method = null; }
        else {
            $dibayar = (int)$f['jumlah_dibayar'];
            $tglb    = $f['tanggal_bayar'];
            $method  = $f['payment_method_id'] !== '' ? (int)$f['payment_method_id'] : null;
        }
        $ref  = $f['no_referensi'] !== '' ? $f['no_referensi'] : null;
        $file = $fileBaru ?? ($edit ? $pay['file_bukti'] : null);

        if ($edit) {
            q($conn, "UPDATE payments SET periode=?, jumlah_tagihan=?, jumlah_dibayar=?, tanggal_bayar=?, payment_method_id=?,
                      no_referensi=?, file_bukti=?, status=? WHERE id=?",
              "siisisssi", [$f['periode'], $tagihan, $dibayar, $tglb, $method, $ref, $file, $status, $id]);
            if ($fileBaru && $pay['file_bukti'] && is_file(__DIR__ . "/uploads/" . basename($pay['file_bukti']))) {
                unlink(__DIR__ . "/uploads/" . basename($pay['file_bukti']));
            }
            flash("Pembayaran berhasil diperbarui.");
        } else {
            q($conn, "INSERT INTO payments (student_id, periode, jumlah_tagihan, jumlah_dibayar, tanggal_bayar,
                      payment_method_id, no_referensi, file_bukti, status) VALUES (?,?,?,?,?,?,?,?,?)",
              "isiisisss", [$sid, $f['periode'], $tagihan, $dibayar, $tglb, $method, $ref, $file, $status]);
            flash("Pembayaran berhasil dicatat.");
        }
        header("Location: " . ($kembali === 'history' ? "payment_history.php?student_id=" . $sid : "payments.php"));
        exit;
    }
}

include "includes/head.php";
?>
<div class="mb-4">
  <h3 class="mb-0"><?= e($judul) ?></h3>
  <small class="text-muted"><a href="<?= $kembali === 'history' ? 'payment_history.php?student_id=' . (int)$f['student_id'] : 'payments.php' ?>">&larr; Kembali</a></small>
</div>

<div class="card-box" style="max-width: 760px;">
  <?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="row g-3">
    <div class="col-12">
      <label class="form-label">Siswa</label>
      <?php if ($edit): ?>
        <input type="text" class="form-control" value="<?= e($pay['student_code'] . ' - ' . $pay['nama_lengkap']) ?>" disabled>
      <?php else: ?>
        <select name="student_id" id="siswa" class="form-select" required>
          <option value="">-- Pilih siswa --</option>
          <?php foreach ($students as $st): ?>
            <option value="<?= $st['id'] ?>" data-spp="<?= $st['spp_bulanan'] ?>" <?= (int)$f['student_id'] === (int)$st['id'] ? 'selected' : '' ?>>
              <?= e($st['student_code'] . ' - ' . $st['nama_lengkap']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
    </div>

    <div class="col-md-6">
      <label class="form-label">Tanggal Jatuh Tempo <span class="text-danger">*</span></label>
      <input type="date" name="periode" class="form-control" value="<?= e($f['periode']) ?>" required>
      <?php if (!$edit): ?><div class="form-text">Untuk mencatat riwayat bulan lalu, isi tanggal jatuh tempo bulan itu.</div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label class="form-label">Total Tagihan (Rp) <span class="text-danger">*</span></label>
      <input type="number" min="0" step="1000" name="jumlah_tagihan" id="tagihan" class="form-control" value="<?= e($f['jumlah_tagihan']) ?>" required>
    </div>

    <div class="col-md-6">
      <label class="form-label">Status <span class="text-danger">*</span></label>
      <select name="status" id="status" class="form-select">
        <option value="belum_bayar" <?= $f['status'] === 'belum_bayar' ? 'selected' : '' ?>>Belum Bayar</option>
        <option value="menunggu_verifikasi" <?= $f['status'] === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
        <option value="lunas" <?= $f['status'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
      </select>
      <div class="form-text">Ubah ke Lunas setelah kamu cek uangnya benar-benar masuk ke rekening.</div>
    </div>

    <div id="bagian-bayar" class="row g-3 m-0 p-0">
      <div class="col-md-6">
        <label class="form-label">Tanggal Pembayaran Diterima</label>
        <input type="date" name="tanggal_bayar" id="tglbayar" class="form-control" value="<?= e($f['tanggal_bayar']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Nominal Pembayaran (Rp)</label>
        <input type="number" min="0" step="1000" name="jumlah_dibayar" id="dibayar" class="form-control" value="<?= e($f['jumlah_dibayar']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Bank Penerima</label>
        <select name="payment_method_id" class="form-select">
          <option value="">-- Pilih bank --</option>
          <?php foreach ($methods as $m): ?>
            <option value="<?= $m['id'] ?>" <?= (string)$f['payment_method_id'] === (string)$m['id'] ? 'selected' : '' ?>><?= e($m['bank']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Nomor Referensi / Info Bukti</label>
        <input type="text" name="no_referensi" class="form-control" value="<?= e($f['no_referensi']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label">File Bukti Pembayaran (opsional)</label>
        <input type="file" name="file_bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
        <div class="form-text">
          JPG, PNG, atau PDF, maksimal 2 MB.
          <?php if ($f['file_bukti'] && $edit): ?>
            Bukti saat ini: <a href="receipt.php?id=<?= $id ?>" target="_blank">lihat</a>. Pilih file baru untuk menggantinya.
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-12 d-flex gap-2">
      <button class="btn btn-primary">Simpan</button>
      <a href="<?= $kembali === 'history' ? 'payment_history.php?student_id=' . (int)$f['student_id'] : 'payments.php' ?>" class="btn btn-outline-secondary">Batal</a>
    </div>
  </form>
</div>

<script>
const status  = document.getElementById('status');
const bagian  = document.getElementById('bagian-bayar');
const tglbayar = document.getElementById('tglbayar');
const dibayar = document.getElementById('dibayar');
const tagihan = document.getElementById('tagihan');
const siswa   = document.getElementById('siswa');

// Bagian "pembayaran diterima" disembunyikan kalau statusnya Belum Bayar
function aturStatus() {
  const bayar = status.value !== 'belum_bayar';
  bagian.style.display = bayar ? '' : 'none';
  if (bayar) {
    if (!tglbayar.value) tglbayar.value = new Date().toISOString().slice(0, 10);
    if (!dibayar.value)  dibayar.value  = tagihan.value;
  }
}
status.addEventListener('change', aturStatus);
if (siswa) siswa.addEventListener('change', () => {
  const opt = siswa.options[siswa.selectedIndex];
  if (opt && opt.dataset.spp) { tagihan.value = opt.dataset.spp; if (status.value !== 'belum_bayar') dibayar.value = opt.dataset.spp; }
});
aturStatus();
</script>
<?php include "includes/foot.php"; ?>
