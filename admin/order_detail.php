<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db      = getDB();
$orderId = (int)($_GET['id'] ?? 0);

if (!$orderId) { echo '<p style="color:#ff5c5c;">Invalid order.</p>'; exit; }

$order = $db->prepare("
    SELECT o.*, u.name AS student_name, u.admission_number,
           s.name AS staff_name
    FROM orders o
    JOIN users u ON o.user_id=u.id
    LEFT JOIN users s ON o.accepted_by=s.id
    WHERE o.id=?
");
$order->execute([$orderId]);
$order = $order->fetch();

if (!$order) { echo '<p style="color:#ff5c5c;">Order not found.</p>'; exit; }

$items = $db->prepare("
    SELECT ci.quantity, ci.price, ci.subtotal, i.name AS item_name, c.name AS cat_name
    FROM cart_items ci JOIN items i ON ci.item_id=i.id JOIN categories c ON i.category_id=c.id
    WHERE ci.order_id=?
");
$items->execute([$orderId]);
$items = $items->fetchAll();
?>
<div style="font-size:0.82rem;color:var(--muted);display:grid;grid-template-columns:1fr 1fr;gap:0.3rem;margin-bottom:1rem;">
  <div>Student: <strong style="color:var(--text);"><?= e($order['student_name']) ?></strong></div>
  <div>Admission: <strong style="color:var(--text);"><?= e($order['admission_number'] ?? '—') ?></strong></div>
  <div>Ordered: <strong style="color:var(--text);"><?= date('d M Y, h:i A', strtotime($order['ordered_at'])) ?></strong></div>
  <div>Staff: <strong style="color:var(--text);"><?= e($order['staff_name'] ?? '—') ?></strong></div>
</div>
<div style="margin-bottom:0.5rem;display:flex;align-items:center;gap:8px;">
  Status: <span class="badge badge-<?= strtolower($order['status']) ?>"><?= $order['status'] ?></span>
</div>
<?php if ($order['rejected_reason']): ?>
  <div style="background:rgba(255,92,92,0.08);border:1px solid rgba(255,92,92,0.2);border-radius:8px;padding:0.5rem 0.8rem;font-size:0.8rem;color:#ff5c5c;margin-bottom:0.8rem;">
    Reason: <?= e($order['rejected_reason']) ?>
  </div>
<?php endif; ?>
<table style="width:100%;border-collapse:collapse;margin-top:0.5rem;">
  <thead><tr>
    <th style="text-align:left;font-size:0.7rem;color:var(--muted);padding:0 0 0.5rem;text-transform:uppercase;letter-spacing:0.07em;">Item</th>
    <th style="text-align:left;font-size:0.7rem;color:var(--muted);padding:0 0 0.5rem;text-transform:uppercase;letter-spacing:0.07em;">Qty</th>
    <th style="text-align:left;font-size:0.7rem;color:var(--muted);padding:0 0 0.5rem;text-transform:uppercase;letter-spacing:0.07em;">Price</th>
    <th style="text-align:left;font-size:0.7rem;color:var(--muted);padding:0 0 0.5rem;text-transform:uppercase;letter-spacing:0.07em;">Total</th>
  </tr></thead>
  <tbody>
  <?php foreach ($items as $it): ?>
    <tr>
      <td style="padding:0.4rem 0;border-bottom:1px solid var(--border);font-size:0.855rem;"><?= e($it['item_name']) ?> <span style="font-size:0.7rem;color:var(--muted);">(<?= e($it['cat_name']) ?>)</span></td>
      <td style="padding:0.4rem 0;border-bottom:1px solid var(--border);font-size:0.855rem;"><?= $it['quantity'] ?></td>
      <td style="padding:0.4rem 0;border-bottom:1px solid var(--border);font-size:0.855rem;">₹<?= number_format($it['price'],2) ?></td>
      <td style="padding:0.4rem 0;border-bottom:1px solid var(--border);font-family:'Syne',sans-serif;font-weight:700;">₹<?= number_format($it['subtotal'],2) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<div style="display:flex;justify-content:space-between;font-family:'Syne',sans-serif;font-weight:800;margin-top:0.8rem;font-size:1rem;">
  <span>Grand Total</span>
  <span style="color:var(--accent);">₹<?= number_format($order['total_amount'],2) ?></span>
</div>
