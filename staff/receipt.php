<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStaff();

$db      = getDB();
$orderId = (int)($_GET['id'] ?? 0);

if (!$orderId) { die('Invalid order.'); }

$order = $db->prepare("
    SELECT o.*, u.name AS student_name, u.admission_number, u.phone,
           s.name AS staff_name
    FROM orders o
    JOIN users u ON o.user_id=u.id
    LEFT JOIN users s ON o.accepted_by=s.id
    WHERE o.id=?
");
$order->execute([$orderId]);
$order = $order->fetch();

if (!$order) { die('Order not found.'); }

$items = $db->prepare("
    SELECT ci.quantity, ci.price, ci.subtotal, i.name AS item_name
    FROM cart_items ci JOIN items i ON ci.item_id=i.id
    WHERE ci.order_id=?
");
$items->execute([$orderId]);
$items = $items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Receipt #<?= $orderId ?> — CampusEats</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
  <style>
    body { background: #fff; color: #1a1815; font-family: 'DM Sans', sans-serif; margin: 0; padding: 0; }
    body::before { display: none; }
    .receipt-wrap { max-width: 420px; margin: 2rem auto; padding: 2rem 1.5rem; }
    .receipt-header { text-align: center; border-bottom: 2px dashed #e0dcD4; padding-bottom: 1.2rem; margin-bottom: 1.2rem; }
    .receipt-logo { font-family: 'Syne', sans-serif; font-weight: 900; font-size: 1.5rem; margin-bottom: 0.2rem; }
    .receipt-logo span { color: #d4521a; }
    .receipt-sub { font-size: 0.75rem; color: #8a847a; }
    .receipt-meta { display: grid; grid-template-columns: auto 1fr; gap: 0.25rem 1rem; font-size: 0.82rem; margin-bottom: 1.2rem; }
    .receipt-meta dt { color: #8a847a; }
    .receipt-meta dd { font-weight: 600; margin: 0; }
    .receipt-table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
    .receipt-table th { text-align: left; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #8a847a; border-bottom: 1px solid #e0dcd4; padding-bottom: 0.4rem; }
    .receipt-table td { padding: 0.4rem 0; border-bottom: 1px solid #f0ece4; font-size: 0.855rem; }
    .receipt-table td:last-child, .receipt-table th:last-child { text-align: right; }
    .receipt-total { display: flex; justify-content: space-between; font-family: 'Syne', sans-serif; font-weight: 900; font-size: 1.1rem; border-top: 2px solid #1a1815; padding-top: 0.7rem; margin-top: 0.3rem; }
    .receipt-footer { text-align: center; font-size: 0.75rem; color: #8a847a; margin-top: 1.5rem; padding-top: 1rem; border-top: 2px dashed #e0dcd4; }
    .status-badge { display: inline-block; background: <?= in_array($order['status'], ['DELIVERED','COMPLETED']) ? '#e8f5ee' : '#fff3e0' ?>; color: <?= in_array($order['status'], ['DELIVERED','COMPLETED']) ? '#2e7d52' : '#d4521a' ?>; border-radius: 6px; padding: 3px 10px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; margin-left: 0.5rem; }
    .print-btn { display: block; width: 100%; max-width: 200px; margin: 1.5rem auto 0; padding: 0.7rem; background: #1a1815; color: #fff; border: none; border-radius: 10px; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.875rem; cursor: pointer; text-align: center; }
    .print-btn:hover { opacity: 0.85; }
    @media print { .no-print { display: none !important; } .receipt-wrap { margin: 0; padding: 1rem; } }
  </style>
</head>
<body>
<div class="receipt-wrap">
  <div class="receipt-header">
    <div class="receipt-logo">Campus<span>Eats</span></div>
    <div class="receipt-sub">Canteen Pre-Order System · Official Receipt</div>
  </div>

  <dl class="receipt-meta">
    <dt>Order #</dt><dd><?= $orderId ?> <span class="status-badge"><?= $order['status'] ?></span></dd>
    <dt>Student</dt><dd><?= e($order['student_name']) ?></dd>
    <?php if ($order['admission_number']): ?><dt>Admission</dt><dd><?= e($order['admission_number']) ?></dd><?php endif; ?>
    <?php if ($order['phone']): ?><dt>Phone</dt><dd><?= e($order['phone']) ?></dd><?php endif; ?>
    <dt>Ordered</dt><dd><?= date('d M Y, h:i A', strtotime($order['ordered_at'])) ?></dd>
    <?php if ($order['delivered_at']): ?><dt>Delivered</dt><dd><?= date('d M Y, h:i A', strtotime($order['delivered_at'])) ?></dd><?php endif; ?>
    <?php if ($order['staff_name']): ?><dt>Served by</dt><dd><?= e($order['staff_name']) ?></dd><?php endif; ?>
  </dl>

  <table class="receipt-table">
    <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['item_name']) ?></td>
        <td><?= (int)$it['quantity'] ?></td>
        <td>₹<?= number_format($it['price'],2) ?></td>
        <td>₹<?= number_format($it['subtotal'],2) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="receipt-total">
    <span>Grand Total</span>
    <span>₹<?= number_format($order['total_amount'],2) ?></span>
  </div>

  <div class="receipt-footer">
    Payment via College Wallet · Thank you for your order!<br/>
    <strong>CampusEats</strong> &mdash; Skip the queue, enjoy your meal.
  </div>

  <button class="print-btn no-print" onclick="window.print()">🖶 Print Receipt</button>
</div>
</body>
</html>
