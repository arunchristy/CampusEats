<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db    = getDB();
$today = date('Y-m-d');

// Date filter
$filter   = $_GET['filter']    ?? 'today';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo   = $_GET['date_to']   ?? '';

switch ($filter) {
    case 'today':  $dFrom = $dTo = $today; break;
    case 'week':   $dFrom = date('Y-m-d', strtotime('monday this week')); $dTo = $today; break;
    case 'month':  $dFrom = date('Y-m-01'); $dTo = $today; break;
    case 'custom':
        $dFrom = $dateFrom ?: $today;
        $dTo   = $dateTo   ?: $today;
        break;
    default: $dFrom = $dTo = $today;
}

// Orders in range
$stmt = $db->prepare("SELECT id, total_amount, status FROM orders WHERE date >= ? AND date <= ? AND status NOT IN ('CANCELLED','REJECTED')");
$stmt->execute([$dFrom, $dTo]);
$ordersInRange = $stmt->fetchAll();
$orderIds      = array_column($ordersInRange, 'id');

$totalRevenue = array_sum(array_column($ordersInRange, 'total_amount'));
$totalOrders  = count($ordersInRange);

// Status counts
$statusCounts = [];
foreach ($ordersInRange as $o) {
    $statusCounts[$o['status']] = ($statusCounts[$o['status']] ?? 0) + 1;
}

// Top products
$topProducts = [];
$topRevProds  = [];
if ($orderIds) {
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
    $stmt = $db->prepare("
        SELECT i.name AS item_name, c.name AS cat_name,
               SUM(ci.quantity) AS total_qty, SUM(ci.subtotal) AS total_rev
        FROM cart_items ci JOIN items i ON ci.item_id=i.id JOIN categories c ON i.category_id=c.id
        WHERE ci.order_id IN ($placeholders)
        GROUP BY ci.item_id ORDER BY total_qty DESC LIMIT 5
    ");
    $stmt->execute($orderIds);
    $topProducts = $stmt->fetchAll();

    $stmt2 = $db->prepare("
        SELECT i.name AS item_name, c.name AS cat_name,
               SUM(ci.quantity) AS total_qty, SUM(ci.subtotal) AS total_rev
        FROM cart_items ci JOIN items i ON ci.item_id=i.id JOIN categories c ON i.category_id=c.id
        WHERE ci.order_id IN ($placeholders)
        GROUP BY ci.item_id ORDER BY total_rev DESC LIMIT 5
    ");
    $stmt2->execute($orderIds);
    $topRevProds = $stmt2->fetchAll();

    // Top combos
    $stmt3 = $db->prepare("
        SELECT ia.name AS item_a, ib.name AS item_b, COUNT(*) AS combo_count
        FROM cart_items a
        JOIN cart_items b ON a.order_id = b.order_id AND a.item_id < b.item_id
        JOIN items ia ON a.item_id = ia.id
        JOIN items ib ON b.item_id = ib.id
        WHERE a.order_id IN ($placeholders)
        GROUP BY a.item_id, b.item_id ORDER BY combo_count DESC LIMIT 5
    ");
    $stmt3->execute($orderIds);
    $topCombos = $stmt3->fetchAll();
} else {
    $topCombos = [];
}

// Fixed stats
$totalStudents    = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='STUDENT'")->fetchColumn();
$totalStaff       = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='STAFF'")->fetchColumn();
$todaysMenuCount  = (int)$db->prepare("SELECT COUNT(*) FROM menu WHERE date_added=?")->execute([$today]) ? (int)$db->query("SELECT COUNT(*) FROM menu WHERE date_added='$today'")->fetchColumn() : 0;

// 7-day trend
$trendData = [];
for ($i = 6; $i >= 0; $i--) {
    $d   = date('Y-m-d', strtotime("-$i days"));
    $rev = $db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE date=? AND status NOT IN ('CANCELLED','REJECTED')");
    $rev->execute([$d]);
    $trendData[] = ['day' => date('D', strtotime($d)), 'revenue' => (float)$rev->fetchColumn()];
}

$activeNav = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left">
        <div class="topbar-title">Admin Dashboard</div>
        <div class="topbar-breadcrumb">CampusEats › Admin</div>
      </div>
    </div>
    <div class="topbar-right">
      <span class="topbar-email"><?= e($_SESSION['user_email'] ?? '') ?></span>
      <span class="topbar-badge">ADMIN</span>
    </div>
  </div>

  <div class="content">
    <?= renderFlash() ?>

    <!-- Filter bar -->
    <div class="dash-filter" style="display:flex;align-items:center;gap:0.8rem;flex-wrap:wrap;margin-bottom:1.5rem;">
      <div style="display:flex;gap:5px;">
        <a href="?filter=today" class="fpill <?= $filter==='today'?'active':'' ?>" style="padding:0.38rem 0.9rem;border-radius:20px;border:1px solid var(--border);background:transparent;color:var(--muted);font-size:0.78rem;text-decoration:none;cursor:pointer;transition:all 0.15s;">Today</a>
        <a href="?filter=week"  class="fpill <?= $filter==='week'?'active':'' ?>"  style="padding:0.38rem 0.9rem;border-radius:20px;border:1px solid var(--border);background:transparent;color:var(--muted);font-size:0.78rem;text-decoration:none;cursor:pointer;">This Week</a>
        <a href="?filter=month" class="fpill <?= $filter==='month'?'active':'' ?>" style="padding:0.38rem 0.9rem;border-radius:20px;border:1px solid var(--border);background:transparent;color:var(--muted);font-size:0.78rem;text-decoration:none;cursor:pointer;">This Month</a>
      </div>
      <form method="GET" style="display:flex;align-items:center;gap:5px;">
        <input type="hidden" name="filter" value="custom"/>
        <input type="date" name="date_from" value="<?= $filter==='custom'?e($dFrom):'' ?>" style="background:var(--card);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:0.78rem;padding:0.38rem 0.65rem;outline:none;"/>
        <span style="font-size:0.72rem;color:var(--muted);">→</span>
        <input type="date" name="date_to"   value="<?= $filter==='custom'?e($dTo):'' ?>"   style="background:var(--card);border:1px solid var(--border);border-radius:8px;color:var(--text);font-size:0.78rem;padding:0.38rem 0.65rem;outline:none;"/>
        <button type="submit" style="padding:0.38rem 0.85rem;border-radius:8px;border:none;background:linear-gradient(135deg,var(--accent),var(--accent2));color:#0b0b0a;font-family:'Syne',sans-serif;font-weight:700;font-size:0.77rem;cursor:pointer;">Apply</button>
      </form>
      <span style="font-size:0.72rem;color:var(--muted);background:var(--card);border:1px solid var(--border);border-radius:8px;padding:0.38rem 0.75rem;"><?= date('d M Y', strtotime($dFrom)) ?> — <?= date('d M Y', strtotime($dTo)) ?></span>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
      <div class="kpi-card accent">
        <div class="kpi-icon">₹</div>
        <div class="kpi-value">₹<?= number_format($totalRevenue, 0) ?></div>
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-sub"><?= $totalOrders ?> order<?= $totalOrders !== 1 ? 's' : '' ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon">≡</div>
        <div class="kpi-value"><?= $totalOrders ?></div>
        <div class="kpi-label">Orders Placed</div>
        <div class="kpi-sub">Excl. cancelled</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon">🎓</div>
        <div class="kpi-value"><?= $totalStudents ?></div>
        <div class="kpi-label">Total Students</div>
        <div class="kpi-sub">Registered</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon">👤</div>
        <div class="kpi-value"><?= $totalStaff ?></div>
        <div class="kpi-label">Staff Members</div>
        <div class="kpi-sub">Active accounts</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon">✦</div>
        <div class="kpi-value"><?= $todaysMenuCount ?></div>
        <div class="kpi-label">Today's Menu</div>
        <div class="kpi-sub">Items available</div>
      </div>
    </div>

    <!-- Charts row -->
    <div class="analytics-grid">
      <!-- Bar chart -->
      <div class="a-card span2">
        <div class="a-card-title"><div class="a-icon">▦</div> 7-Day Revenue Trend</div>
        <div class="bar-chart" id="barChart"></div>
        <div class="bar-labels" id="barLabels"></div>
      </div>
      <!-- Donut -->
      <div class="a-card">
        <div class="a-card-title"><div class="a-icon">◉</div> Order Status</div>
        <canvas id="donutChart" width="180" height="180" style="display:block;margin:0.5rem auto 0;"></canvas>
        <div class="donut-legend" id="donutLegend"></div>
      </div>
    </div>

    <!-- Analytics bottom row -->
    <div class="analytics-grid">
      <!-- Top products -->
      <div class="a-card">
        <div class="a-card-title"><div class="a-icon">⊕</div> Most Ordered Items</div>
        <?php if ($topProducts): ?>
        <div class="rank-list">
          <?php foreach ($topProducts as $i => $p): ?>
          <div class="rank-row">
            <span class="rank-num"><?= $i+1 ?></span>
            <div class="rank-info">
              <div class="rank-name"><?= e($p['item_name']) ?></div>
              <div class="rank-cat"><?= e($p['cat_name']) ?></div>
            </div>
            <div class="rank-right">
              <div class="rank-val"><?= (int)$p['total_qty'] ?> sold</div>
              <div class="rank-bar-wrap"><div class="rank-bar" style="width:<?= min((int)$p['total_qty'] * 8, 80) ?>px;"></div></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="no-data">No orders in this period.</div><?php endif; ?>
      </div>

      <!-- Top revenue -->
      <div class="a-card">
        <div class="a-card-title"><div class="a-icon">◉</div> Top Revenue Items</div>
        <?php if ($topRevProds): ?>
        <div class="rank-list">
          <?php foreach ($topRevProds as $i => $p): ?>
          <div class="rank-row">
            <span class="rank-num"><?= $i+1 ?></span>
            <div class="rank-info">
              <div class="rank-name"><?= e($p['item_name']) ?></div>
              <div class="rank-cat"><?= e($p['cat_name']) ?></div>
            </div>
            <div class="rank-right">
              <div class="rank-val accent-text">₹<?= number_format($p['total_rev'],0) ?></div>
              <div class="rank-sub"><?= (int)$p['total_qty'] ?> sold</div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="no-data">No revenue data.</div><?php endif; ?>
      </div>

      <!-- Popular combos -->
      <div class="a-card">
        <div class="a-card-title"><div class="a-icon">⊞</div> Popular Combos</div>
        <?php if ($topCombos): ?>
        <div class="combo-list">
          <?php foreach ($topCombos as $combo): ?>
          <div class="combo-row">
            <div class="combo-items">
              <span class="combo-item"><?= e($combo['item_a']) ?></span>
              <span class="combo-plus">+</span>
              <span class="combo-item"><?= e($combo['item_b']) ?></span>
            </div>
            <div class="combo-count"><?= (int)$combo['combo_count'] ?>×</div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?><div class="no-data">Not enough orders.</div><?php endif; ?>
      </div>
    </div>
  </div>
</div>
</div>

<style>
.fpill.active { background: var(--accent); border-color: var(--accent); color: #0b0b0a; font-weight: 700; }
</style>
<script>
const trendData = <?= json_encode($trendData) ?>;
const maxRev = Math.max(...trendData.map(d => d.revenue), 1);
const barChart = document.getElementById('barChart');
const barLabels = document.getElementById('barLabels');
trendData.forEach(d => {
  const pct = (d.revenue / maxRev) * 100;
  const col = document.createElement('div');
  col.className = 'bar-col';
  col.style.height = Math.max(pct, 2) + '%';
  col.innerHTML = `<div class="bar-tip">₹${d.revenue.toLocaleString('en-IN')}</div>`;
  barChart.appendChild(col);
  const lbl = document.createElement('div');
  lbl.className = 'bar-lbl';
  lbl.textContent = d.day;
  barLabels.appendChild(lbl);
});

const statusData = <?= json_encode($statusCounts) ?>;
const colors = { PENDING:'#f5a623', CONFIRMED:'#4caf7d', PREPARING:'#d4521a', READY:'#7ec8e3', COMPLETED:'#6b6860', CANCELLED:'#ff5c5c' };
const labels = { PENDING:'Pending', CONFIRMED:'Confirmed', PREPARING:'Preparing', READY:'Ready', COMPLETED:'Completed', CANCELLED:'Cancelled' };
const canvas = document.getElementById('donutChart');
const ctx = canvas.getContext('2d');
const entries = Object.entries(statusData);
const total = entries.reduce((s,[,v]) => s+v, 0);
if (total > 0) {
  let startAngle = -Math.PI/2;
  const cx=90,cy=90,r=70,inner=46;
  entries.forEach(([status,count]) => {
    const slice = (count/total)*Math.PI*2;
    ctx.beginPath(); ctx.moveTo(cx,cy);
    ctx.arc(cx,cy,r,startAngle,startAngle+slice);
    ctx.closePath(); ctx.fillStyle = colors[status]||'#3a3835'; ctx.fill();
    startAngle += slice;
  });
  ctx.beginPath(); ctx.arc(cx,cy,inner,0,Math.PI*2); ctx.fillStyle='#181816'; ctx.fill();
  ctx.fillStyle='#ede9e0'; ctx.font='bold 20px Syne,sans-serif'; ctx.textAlign='center'; ctx.textBaseline='middle';
  ctx.fillText(total,cx,cy-7);
  ctx.font='11px DM Sans,sans-serif'; ctx.fillStyle='#6b6860'; ctx.fillText('orders',cx,cy+10);
} else {
  ctx.fillStyle='#272522'; ctx.beginPath(); ctx.arc(90,90,70,0,Math.PI*2); ctx.fill();
  ctx.beginPath(); ctx.arc(90,90,46,0,Math.PI*2); ctx.fillStyle='#181816'; ctx.fill();
  ctx.fillStyle='#6b6860'; ctx.font='11px DM Sans,sans-serif'; ctx.textAlign='center'; ctx.textBaseline='middle';
  ctx.fillText('No orders',90,90);
}
const legend = document.getElementById('donutLegend');
entries.forEach(([status,count]) => {
  const row = document.createElement('div'); row.className='legend-row';
  row.innerHTML=`<div class="legend-dot" style="background:${colors[status]||'#3a3835'}"></div><span style="flex:1;color:#6b6860">${labels[status]||status}</span><span style="font-family:Syne,sans-serif;font-weight:700;font-size:0.82rem">${count}</span>`;
  legend.appendChild(row);
});
</script>
</body>
</html>
