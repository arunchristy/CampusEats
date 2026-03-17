<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStaff();

$db     = getDB();
$userId = (int)$_SESSION['user_id'];

$orders = $db->prepare("
    SELECT o.*, u.name AS student_name, u.admission_number
    FROM orders o JOIN users u ON o.user_id=u.id
    WHERE o.accepted_by = ?
    ORDER BY o.ordered_at DESC
");
$orders->execute([$userId]);
$orders = $orders->fetchAll();

foreach ($orders as &$o) {
    $stmt = $db->prepare("SELECT ci.quantity, ci.subtotal, i.name AS item_name FROM cart_items ci JOIN items i ON ci.item_id=i.id WHERE ci.order_id=?");
    $stmt->execute([$o['id']]);
    $o['items'] = $stmt->fetchAll();
}
unset($o);

$activeNav = 'history';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order History — CampusEats Staff</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/staff_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Order History</div><div class="topbar-breadcrumb">Orders handled by you</div></div>
    </div>
  </div>
  <div class="content">
    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>#</th><th>Student</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="7" class="no-data">No order history yet.</td></tr>
        <?php else: ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">#<?= $o['id'] ?></td>
            <td>
              <div style="font-weight:500;font-size:0.875rem;"><?= e($o['student_name']) ?></div>
              <div style="font-size:0.7rem;color:var(--muted);"><?= e($o['admission_number'] ?? '') ?></div>
            </td>
            <td style="font-size:0.8rem;color:var(--muted);"><?= date('d M Y, h:i A', strtotime($o['ordered_at'])) ?></td>
            <td style="font-size:0.8rem;color:var(--muted);"><?= count($o['items']) ?> item<?= count($o['items']) !== 1 ? 's' : '' ?></td>
            <td style="font-family:'Syne',sans-serif;font-weight:700;">₹<?= number_format($o['total_amount'],2) ?></td>
            <td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td>
            <td><a href="receipt.php?id=<?= $o['id'] ?>" target="_blank" class="btn-secondary" style="font-size:0.72rem;padding:0.25rem 0.65rem;">Receipt</a></td>
          </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>
</body>
</html>
