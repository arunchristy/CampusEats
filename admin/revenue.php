<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db       = getDB();
$today    = date('Y-m-d');
$filter   = $_GET['filter']    ?? 'today';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to']   ?? '';

switch ($filter) {
    case 'today': $dFrom = $dTo = $today; break;
    case 'week':  $dFrom = date('Y-m-d', strtotime('monday this week')); $dTo = $today; break;
    case 'month': $dFrom = date('Y-m-01'); $dTo = $today; break;
    case 'custom': $dFrom = $dateFrom ?: $today; $dTo = $dateTo ?: $today; break;
    default: $dFrom = $dTo = $today;
}

$orders = $db->prepare("SELECT id FROM orders WHERE date>=? AND date<=? AND status NOT IN ('CANCELLED','REJECTED')");
$orders->execute([$dFrom, $dTo]);
$orderIds = array_column($orders->fetchAll(), 'id');

$itemSummary   = [];
$totalRevenue  = 0;
$totalOrders   = count($orderIds);
$totalItemsSold = 0;

if ($orderIds) {
    $ph   = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $db->prepare("
        SELECT i.name AS item_name, c.name AS cat_name, ci.price,
               SUM(ci.quantity) AS total_qty, SUM(ci.subtotal) AS total_amount
        FROM cart_items ci JOIN items i ON ci.item_id=i.id JOIN categories c ON i.category_id=c.id
        WHERE ci.order_id IN ($ph)
        GROUP BY ci.item_id, ci.price ORDER BY c.name, i.name
    ");
    $stmt->execute($orderIds);
    $itemSummary = $stmt->fetchAll();
    foreach ($itemSummary as $row) {
        $totalRevenue   += $row['total_amount'];
        $totalItemsSold += $row['total_qty'];
    }
}

$activeNav = 'revenue';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Revenue — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Revenue</div><div class="topbar-breadcrumb">CampusEats › Admin › Revenue</div></div>
    </div>
  </div>
  <div class="content">
    <!-- Filter -->
    <div style="display:flex;align-items:center;gap:0.7rem;flex-wrap:wrap;margin-bottom:1.5rem;">
      <div style="display:flex;gap:5px;">
        <?php foreach (['today'=>'Today','week'=>'This Week','month'=>'This Month'] as $k=>$l): ?>
          <a href="?filter=<?= $k ?>" style="padding:0.38rem 0.9rem;border-radius:20px;border:1px solid var(--border);font-size:0.78rem;text-decoration:none;color:<?= $filter===$k?'#0b0b0a':'var(--muted)' ?>;background:<?= $filter===$k?'var(--accent)':'transparent' ?>;"><?= $l ?></a>
        <?php endforeach; ?>
      </div>
      <form method="GET" style="display:flex;gap:5px;align-items:center;">
        <input type="hidden" name="filter" value="custom"/>
        <input type="date" name="date_from" value="<?= $filter==='custom'?e($dFrom):'' ?>" style="background:var(--card);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:0.78rem;padding:0.38rem 0.65rem;outline:none;"/>
        <span style="color:var(--muted);">→</span>
        <input type="date" name="date_to"   value="<?= $filter==='custom'?e($dTo):'' ?>"   style="background:var(--card);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:0.78rem;padding:0.38rem 0.65rem;outline:none;"/>
        <button type="submit" style="padding:0.38rem 0.85rem;border-radius:8px;border:none;background:linear-gradient(135deg,var(--accent),var(--accent2));color:#0b0b0a;font-family:'Syne',sans-serif;font-weight:700;font-size:0.77rem;cursor:pointer;">Apply</button>
      </form>
    </div>

    <!-- KPI -->
    <div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);">
      <div class="kpi-card accent"><div class="kpi-icon">₹</div><div class="kpi-value">₹<?= number_format($totalRevenue,0) ?></div><div class="kpi-label">Total Revenue</div></div>
      <div class="kpi-card"><div class="kpi-icon">≡</div><div class="kpi-value"><?= $totalOrders ?></div><div class="kpi-label">Orders</div></div>
      <div class="kpi-card"><div class="kpi-icon">▤</div><div class="kpi-value"><?= $totalItemsSold ?></div><div class="kpi-label">Items Sold</div></div>
    </div>

    <div class="table-card">
      <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.95rem;margin-bottom:1rem;">Item-wise Revenue (<?= date('d M', strtotime($dFrom)) ?> — <?= date('d M Y', strtotime($dTo)) ?>)</div>
      <?php if (empty($itemSummary)): ?>
        <div class="no-data">No revenue data in this period.</div>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Item</th><th>Category</th><th>Unit Price</th><th>Qty Sold</th><th>Total</th></tr></thead>
          <tbody>
          <?php foreach ($itemSummary as $row): ?>
            <tr>
              <td style="font-weight:500;"><?= e($row['item_name']) ?></td>
              <td style="font-size:0.8rem;color:var(--muted);"><?= e($row['cat_name']) ?></td>
              <td style="font-size:0.82rem;">₹<?= number_format($row['price'],2) ?></td>
              <td style="font-family:'Syne',sans-serif;font-weight:700;"><?= (int)$row['total_qty'] ?></td>
              <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">₹<?= number_format($row['total_amount'],2) ?></td>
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
