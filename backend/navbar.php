<?php
// navbar.php — shared navigation bar
if (session_status() === PHP_SESSION_NONE) session_start();
$user_name   = $_SESSION['user_name'] ?? 'User';
$current     = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
  <ul>
    <li class="navbar-brand"><span class="brand-text">Inventory Forecast</span></li>
    <li><a href="dashboard.php"  <?= $current==='dashboard.php'  ? 'class="active"':'' ?>>Dashboard</a></li>
    <li><a href="upload_data.php"<?= $current==='upload_data.php'? 'class="active"':'' ?>>Upload Data</a></li>
    <li><a href="results.php"    <?= $current==='results.php'    ? 'class="active"':'' ?>>View Results</a></li>
    <li><a href="inventory_status.php" <?= $current==='inventory_status.php' ? 'class="active"':'' ?>>Inventory Status</a></li>
    <li><a href="history.php"    <?= $current==='history.php'    ? 'class="active"':'' ?>>History</a></li>
    <li><a href="profile.php"    <?= $current==='profile.php'    ? 'class="active"':'' ?>>Profile</a></li>
    <li class="logout"><a href="logout.php">Logout (<?= htmlspecialchars($user_name) ?>)</a></li>
  </ul>
</nav>