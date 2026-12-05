<?php // Tab di atas halaman Payments. Set $tab = 'monitoring' atau 'history' sebelum include. ?>
<ul class="nav nav-pills mb-4">
  <li class="nav-item"><a class="nav-link <?= $tab === 'monitoring' ? 'active' : '' ?>" href="payments.php">Payment Monitoring</a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'history' ? 'active' : '' ?>" href="payment_history.php">Student Payment History</a></li>
</ul>
