<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db       = getDB();
$today    = date('Y-m-d');
$search   = trim($_GET['q']         ?? '');
$filter   = $_GET['filter']         ?? 'all';
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to']   ?? '');

$base = "SELECT o.*, u.name AS student_name, u.admission_number FROM orders o JOIN users u ON o.user_id=u.id";
$conditions = [];
$params     = [];

if ($filter === 'today') { $conditions[] = 'o.date = ?'; $params[] = $today; }
elseif ($filter === 'week') { $conditions[] = 'o.date >= ?'; $conditions[] = 'o.date <= ?'; $params[] = date('Y-m-d', strtotime('monday this week')); $params[] = $today; }
elseif ($filter === 'month') { $conditions[] = 'o.date >= ?'; $conditions[] = 'o.date <= ?'; $params[] = date('Y-m-01'); $params[] = $today; }
elseif ($filter === 'custom' && $dateFrom && $dateTo) { $conditions[] = 'o.date >= ?'; $conditions[] = 'o.date <= ?'; $params[] = $dateFrom; $params[] = $dateTo; }

if ($search) {
    $conditions[] = '(o.id LIKE ? OR u.admission_number LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%";
}

$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$stmt  = $db->prepare("$base$where ORDER BY o.ordered_at DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

$activeNav = 'orders';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Order History — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Order History</div><div class="topbar-breadcrumb">CampusEats › Admin › Orders</div></div>
    </div>
  </div>
  <div class="content">
    <!-- Search & filters -->
    <div style="display:flex;align-items:center;gap:0.7rem;flex-wrap:wrap;margin-bottom:1.2rem;">
      <form method="GET" style="display:flex;gap:8px;flex:1;min-width:260px;">
        <?php if ($filter !== 'all'): ?><input type="hidden" name="filter" value="<?= e($filter) ?>"/><?php endif; ?>
        <input class="search-input" type="text" name="q" value="<?= e($search) ?>" placeholder="Search by order # or admission no."/>
        <button type="submit" class="btn-primary" style="font-size:0.8rem;">Search</button>
      </form>
      <div style="display:flex;gap:5px;">
        <?php foreach (['all'=>'All','today'=>'Today','week'=>'Week','month'=>'Month'] as $k=>$l): ?>
          <a href="?filter=<?= $k ?><?= $search ? '&q='.urlencode($search) : '' ?>" style="padding:0.35rem 0.8rem;border-radius:20px;border:1px solid var(--border);font-size:0.75rem;text-decoration:none;color:<?= $filter===$k?'#0b0b0a':'var(--muted)' ?>;background:<?= $filter===$k?'var(--accent)':'transparent' ?>;"><?= $l ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>#</th><th>Student</th><th>Date</th><th>Total</th><th>Status</th><th>Details</th></tr></thead>
        <tbody>
        <?php if (empty($orders)): ?>
          <tr><td colspan="6" class="no-data">No orders found.</td></tr>
        <?php else: ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">#<?= $o['id'] ?></td>
            <td>
              <div style="font-weight:500;"><?= e($o['student_name']) ?></div>
              <div style="font-size:0.7rem;color:var(--muted);"><?= e($o['admission_number'] ?? '') ?></div>
            </td>
            <td style="font-size:0.8rem;color:var(--muted);"><?= date('d M Y, h:i A', strtotime($o['ordered_at'])) ?></td>
            <td style="font-family:'Syne',sans-serif;font-weight:700;">₹<?= number_format($o['total_amount'],2) ?></td>
            <td><span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span></td>
            <td><button class="btn-secondary" style="font-size:0.72rem;padding:0.25rem 0.7rem;" onclick="viewOrder(<?= $o['id'] ?>)">View</button></td>
          </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>

<!-- Order Detail Modal -->
<div class="modal-overlay" id="orderModal">
  <div class="modal" style="max-width:520px;">
    <div class="modal-title" id="orderModalTitle">Order Details</div>
    <div id="orderModalBody" style="min-height:80px;"></div>
    <div class="modal-footer">
      <button type="button" class="btn-secondary" onclick="closeOrderModal()">Close</button>
    </div>
  </div>
</div>

<script>
function viewOrder(orderId) {
  document.getElementById('orderModalTitle').textContent = 'Order #' + orderId;
  document.getElementById('orderModalBody').innerHTML = '<div style="color:var(--muted);text-align:center;padding:1rem;">Loading…</div>';
  document.getElementById('orderModal').classList.add('show');
  fetch('order_detail.php?id=' + orderId)
    .then(r => r.text())
    .then(html => { document.getElementById('orderModalBody').innerHTML = html; });
}
function closeOrderModal() { document.getElementById('orderModal').classList.remove('show'); }
document.getElementById('orderModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeOrderModal(); });
</script>
</body>
</html>
