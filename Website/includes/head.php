<?php
// Bagian atas halaman. Set $judul dan $active sebelum include file ini.
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> - SF</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="layout">
  <?php include __DIR__ . "/../sidebar.php"; ?>
  <main class="content">
    <?php if (!empty($_SESSION['flash'])): [$fm, $ft] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="alert alert-<?= $ft === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show">
        <?= e($fm) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>
