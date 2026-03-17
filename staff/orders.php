<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStaff();

$db      = getDB();
$today   = date('Y-m-d');
$userId  = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id']   ?? 0);
    $action  = $_POST['action']           ?? '';
    $reason  = trim($_POST['reason']      ?? '');

    $order = $db->prepare("SELECT * FROM orders WHERE id=?");
    $order->execute([$orderId]);
    $order = $order->fetch();

    if (!$order) {
        setFlash('error', 'Order not found.');
        redirect('staff/orders.php');
    }

    switch ($action) {
        case 'confirm':
            $db->prepare("UPDATE orders SET status='CONFIRMED', accepted_by=? WHERE id=?")->execute([$userId, $orderId]);
            setFlash('success', "Order #$orderId confirmed.");
            break;

        case 'reject':
            // Full refund
            $refundAmount = (float)$order['total_amount'];
            $prevBal      = getWalletBalance($order['user_id']);
            $newBal       = $prevBal + $refundAmount;
            $db->prepare("UPDATE orders SET status='REJECTED', accepted_by=?, rejected_reason=? WHERE id=?")->execute([$userId, $reason ?: 'Order rejected by staff.', $orderId]);
            $db->prepare("INSERT INTO wallet (user_id, balance, amount, transaction_type, order_id) VALUES (?,?,?,'RETURN',?)")->execute([$order['user_id'], $newBal, $refundAmount, $orderId]);
            setFlash('success', "Order #$orderId rejected. ₹" . number_format($refundAmount, 2) . " refunded.");
            break;

        case 'preparing':
            $db->prepare("UPDATE orders SET status='PREPARING' WHERE id=?")->execute([$orderId]);
            setFlash('success', "Order #$orderId marked as Preparing.");
            break;

        case 'ready':
            $db->prepare("UPDATE orders SET status='READY' WHERE id=?")->execute([$orderId]);
            setFlash('success', "Order #$orderId is Ready for pickup.");
            break;

        case 'delivered':
            $db->prepare("UPDATE orders SET status='DELIVERED', delivered_at=NOW() WHERE id=?")->execute([$orderId]);
            setFlash('success', "Order #$orderId marked as Delivered.");
            break;

        case 'cancel':
            $refundAmount2 = (float)$order['total_amount'];
            $prevBal2      = getWalletBalance($order['user_id']);
            $newBal2       = $prevBal2 + $refundAmount2;
            $db->prepare("UPDATE orders SET status='CANCELLED' WHERE id=?")->execute([$orderId]);
            $db->prepare("INSERT INTO wallet (user_id, balance, amount, transaction_type, order_id) VALUES (?,?,?,'RETURN',?)")->execute([$order['user_id'], $newBal2, $refundAmount2, $orderId]);
            setFlash('success', "Order #$orderId cancelled. Amount refunded.");
            break;
    }
    redirect('staff/orders.php');
}

// Active orders (not completed/cancelled/rejected/delivered)
$orders = $db->query("
    SELECT o.*, u.name AS student_name, u.admission_number
    FROM orders o JOIN users u ON o.user_id=u.id
    WHERE o.status NOT IN ('COMPLETED','CANCELLED','REJECTED','DELIVERED')
    ORDER BY o.ordered_at ASC
")->fetchAll();

foreach ($orders as &$o) {
    $stmt = $db->prepare("SELECT ci.quantity, ci.subtotal, i.name AS item_name FROM cart_items ci JOIN items i ON ci.item_id=i.id WHERE ci.order_id=?");
    $stmt->execute([$o['id']]);
    $o['items'] = $stmt->fetchAll();
}
unset($o);

$activeNav = 'orders';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Orders — CampusEats Staff</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
  <style>
    .order-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }
    .staff-order-card { background: var(--card); border: 1px solid var(--border); border-radius: 16px; padding: 1.1rem; transition: border-color 0.2s; }
    .staff-order-card:hover { border-color: var(--muted2); }
    .order-actions { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 1rem; padding-top: 0.8rem; border-top: 1px solid var(--border); }
    .action-btn { flex: 1; padding: 0.5rem 0.5rem; border-radius: 8px; border: none; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.75rem; cursor: pointer; transition: opacity 0.2s; min-width: 60px; text-align: center; }
    .action-btn:hover { opacity: 0.85; }
    .action-confirm  { background: rgba(76,175,125,0.15); color: #4caf7d; border: 1px solid rgba(76,175,125,0.3); }
    .action-reject   { background: rgba(255,92,92,0.1);   color: #ff5c5c;  border: 1px solid rgba(255,92,92,0.3); }
    .action-prepare  { background: rgba(212,82,26,0.12);  color: #d4521a;  border: 1px solid rgba(212,82,26,0.3); }
    .action-ready    { background: rgba(126,200,227,0.12); color: #7ec8e3; border: 1px solid rgba(126,200,227,0.3); }
    .action-deliver  { background: linear-gradient(135deg,var(--accent),var(--accent2)); color: #0b0b0a; }
    .action-receipt  { background: transparent; color: var(--muted); border: 1px solid var(--border); }
    .elapsed { font-size: 0.7rem; color: var(--accent); font-weight: 600; }
  </style>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/staff_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left">
        <div class="topbar-title">Manage Orders</div>
        <div class="topbar-breadcrumb"><?= count($orders) ?> active order<?= count($orders) !== 1 ? 's' : '' ?></div>
      </div>
    </div>
    <div class="topbar-right">
      <button class="btn-secondary" style="font-size:0.78rem;padding:0.4rem 0.9rem;" onclick="location.reload()">↻ Refresh</button>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>

    <?php if (empty($orders)): ?>
      <div class="no-menu"><div class="no-menu-icon">✓</div><div class="no-menu-title">No active orders</div><div class="no-menu-sub">All caught up! New orders will appear here automatically.</div></div>
    <?php else: ?>
    <div class="order-grid">
      <?php foreach ($orders as $o): ?>
      <div class="staff-order-card">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:0.7rem;">
          <div>
            <div style="font-family:'Syne',sans-serif;font-weight:800;font-size:1rem;color:var(--accent);">#<?= $o['id'] ?></div>
            <div style="font-weight:600;font-size:0.875rem;margin-top:1px;"><?= e($o['student_name']) ?></div>
            <div style="font-size:0.7rem;color:var(--muted);"><?= e($o['admission_number'] ?? '') ?></div>
          </div>
          <span class="badge badge-<?= strtolower($o['status']) ?>"><?= $o['status'] ?></span>
        </div>

        <div style="font-size:0.72rem;color:var(--muted);margin-bottom:0.8rem;" class="elapsed" id="elapsed-<?= $o['id'] ?>" data-ts="<?= strtotime($o['ordered_at']) ?>">
          Ordered at <?= date('h:i A', strtotime($o['ordered_at'])) ?>
        </div>

        <div style="border-top:1px solid var(--border);padding-top:0.7rem;">
          <?php foreach ($o['items'] as $it): ?>
            <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:3px;">
              <span><?= (int)$it['quantity'] ?>× <?= e($it['item_name']) ?></span>
              <span style="color:var(--muted);">₹<?= number_format($it['subtotal'],2) ?></span>
            </div>
          <?php endforeach; ?>
          <div style="display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-weight:700;margin-top:0.5rem;padding-top:0.5rem;border-top:1px solid var(--border);">
            <span>Total</span>
            <span>₹<?= number_format($o['total_amount'],2) ?></span>
          </div>
        </div>

        <div class="order-actions">
          <?php if ($o['status'] === 'PENDING'): ?>
            <form method="POST" style="flex:1;">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>"/>
              <input type="hidden" name="action"   value="confirm"/>
              <button type="submit" class="action-btn action-confirm" style="width:100%;">✓ Accept</button>
            </form>
            <button class="action-btn action-reject" style="flex:1;" onclick="openReject(<?= $o['id'] ?>)">✕ Reject</button>
          <?php elseif ($o['status'] === 'CONFIRMED'): ?>
            <form method="POST" style="flex:1;">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>"/>
              <input type="hidden" name="action"   value="preparing"/>
              <button type="submit" class="action-btn action-prepare" style="width:100%;">▶ Preparing</button>
            </form>
          <?php elseif ($o['status'] === 'PREPARING'): ?>
            <form method="POST" style="flex:1;">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>"/>
              <input type="hidden" name="action"   value="ready"/>
              <button type="submit" class="action-btn action-ready" style="width:100%;">◆ Ready</button>
            </form>
          <?php elseif ($o['status'] === 'READY'): ?>
            <form method="POST" style="flex:1;">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>"/>
              <input type="hidden" name="action"   value="delivered"/>
              <button type="submit" class="action-btn action-deliver" style="width:100%;">✓ Delivered</button>
            </form>
          <?php endif; ?>
          <a href="receipt.php?id=<?= $o['id'] ?>" target="_blank" class="action-btn action-receipt">🖶 Receipt</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>

<!-- Reject Modal -->
<div class="modal-overlay" id="rejectModal">
  <div class="modal" style="max-width:400px;">
    <div class="modal-title">Reject Order</div>
    <form method="POST">
      <input type="hidden" name="order_id" id="rejectOrderId"/>
      <input type="hidden" name="action"   value="reject"/>
      <div class="form-group">
        <label class="form-label">Reason (optional)</label>
        <textarea class="form-input form-textarea" name="reason" placeholder="e.g. Item out of stock" rows="3"></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeReject()">Cancel</button>
        <button type="submit" class="btn-danger">Confirm Reject</button>
      </div>
    </form>
  </div>
</div>

<script>
function openReject(id) {
  document.getElementById('rejectOrderId').value = id;
  document.getElementById('rejectModal').classList.add('show');
}
function closeReject() { document.getElementById('rejectModal').classList.remove('show'); }
document.getElementById('rejectModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeReject(); });

// Live elapsed timers
function updateElapsed() {
  document.querySelectorAll('.elapsed[data-ts]').forEach(el => {
    const secs = Math.floor(Date.now()/1000) - parseInt(el.dataset.ts);
    const m = Math.floor(secs/60);
    const s = secs % 60;
    const display = m > 0 ? `${m}m ${s}s ago` : `${s}s ago`;
    if (!el.dataset.orig) el.dataset.orig = el.textContent;
    el.textContent = '⏱ ' + display;
  });
}
updateElapsed();
setInterval(updateElapsed, 5000);

// Auto-refresh every 60 seconds
setInterval(() => location.reload(), 60000);
</script>
</body>
</html>
