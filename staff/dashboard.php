<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStaff();

$db     = getDB();
$today  = date('Y-m-d');
$userId = (int)$_SESSION['user_id'];

$menuCount    = (int)$db->query("SELECT COUNT(*) FROM menu WHERE date_added='$today'")->fetchColumn();
$totalOrders  = (int)$db->query("SELECT COUNT(*) FROM orders WHERE date='$today' AND status NOT IN ('CANCELLED','REJECTED')")->fetchColumn();
$pendingOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE date='$today' AND status='PENDING'")->fetchColumn();
$completedOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE date='$today' AND status IN ('COMPLETED','DELIVERED')")->fetchColumn();
$recentOrders = $db->query("SELECT o.id, o.status, o.total_amount, o.ordered_at, u.name AS student_name FROM orders o JOIN users u ON o.user_id=u.id WHERE o.date='$today' ORDER BY o.ordered_at DESC LIMIT 5")->fetchAll();

$activeNav = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Staff Dashboard — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/staff_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Staff Dashboard</div><div class="topbar-breadcrumb"><?= date('l, d F Y') ?></div></div>
    </div>
    <div class="topbar-right">
      <span class="topbar-badge">STAFF</span>
    </div>
  </div>
  <div class="content">
    <div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);">
      <div class="kpi-card accent"><div class="kpi-icon">✦</div><div class="kpi-value"><?= $menuCount ?></div><div class="kpi-label">Menu Items</div></div>
      <div class="kpi-card"><div class="kpi-icon">≡</div><div class="kpi-value"><?= $totalOrders ?></div><div class="kpi-label">Total Orders</div></div>
      <div class="kpi-card"><div class="kpi-icon">⧖</div><div class="kpi-value"><?= $pendingOrders ?></div><div class="kpi-label">Pending</div></div>
      <div class="kpi-card"><div class="kpi-icon">✓</div><div class="kpi-value"><?= $completedOrders ?></div><div class="kpi-label">Completed</div></div>
    </div>

    <div class="table-card">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.95rem;">Recent Orders (Today)</div>
        <a href="orders.php" class="btn-primary" style="font-size:0.77rem;padding:0.38rem 0.8rem;">Manage All →</a>
      </div>
      <?php if (empty($recentOrders)): ?>
        <div class="no-data">No orders yet today.</div>
      <?php else: ?>
      <table class="data-table">
        <thead><tr><th>#</th><th>Student</th><th>Time</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">#<?= $o['id'] ?></td>
            <td style="font-weight:500;"><?= e($o['student_name']) ?></td>
            <td style="font-size:0.8rem;color:var(--muted);"><?= date('h:i A', strtotime($o['ordered_at'])) ?></td>
            <td style="font-family:'Syne',sans-serif;font-weight:700;">₹<?= number_format($o['total_amount'],2) ?></td>
            <td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
</div>
</div>
</body>
</html>
