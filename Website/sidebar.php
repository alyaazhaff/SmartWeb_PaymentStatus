<?php
// Menu navigasi. Variabel $active menentukan menu yang sedang dibuka.
$menu = [
  "dashboard" => ["Dashboard", "dashboard.php"],
  "students"  => ["Students", "students.php"],
  "programs"  => ["Programs & Classes", "#"],
  "payments"  => ["Payments", "payments.php"],
  "reports"   => ["Reports", "#"],
  "archive"   => ["Student Archive", "archive.php"],
  "settings"  => ["Settings", "#"],
];
?>
<aside class="sidebar">
  <div class="brand"><span class="logo-badge sm">SF</span> <strong>SF Admin</strong></div>
  <nav>
    <?php foreach ($menu as $key => $m): ?>
      <a href="<?= $m[1] ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>"><?= $m[0] ?></a>
    <?php endforeach; ?>
  </nav>
  <a href="logout.php" class="logout">Logout</a>
</aside>
