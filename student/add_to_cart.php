<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStudent();

header('Content-Type: application/json');
$db     = getDB();
$userId = (int)$_SESSION['user_id'];
$today  = date('Y-m-d');

$itemId = (int)($_POST['item_id'] ?? 0);
$action = $_POST['action'] ?? 'add';

if (!$itemId) {
    echo json_encode(['error' => 'Invalid item']);
    exit;
}

// Verify item is in today's menu and available
$stmt = $db->prepare("SELECT id FROM menu WHERE item_id = ? AND date_added = ? AND status = 'AVAILABLE'");
$stmt->execute([$itemId, $today]);
$menuEntry = $stmt->fetch();

if (!$menuEntry && $action !== 'remove') {
    echo json_encode(['error' => 'Item not available today']);
    exit;
}

// Get or create cart
$cartId = getOrCreateCart($userId);

// Find existing cart item
$stmt = $db->prepare("SELECT ci.id, ci.quantity, ci.price FROM cart_items ci WHERE ci.cart_id = ? AND ci.item_id = ? AND ci.order_id IS NULL");
$stmt->execute([$cartId, $itemId]);
$existing = $stmt->fetch();

if ($action === 'remove') {
    if ($existing) {
        $db->prepare("DELETE FROM cart_items WHERE id = ?")->execute([$existing['id']]);
    }
    echo json_encode(['success' => true, 'cart_count' => getCartCount($userId)]);
    exit;
}

if ($action === 'decrement' && $existing) {
    if ($existing['quantity'] <= 1) {
        $db->prepare("DELETE FROM cart_items WHERE id = ?")->execute([$existing['id']]);
        echo json_encode(['success' => true, 'removed' => true, 'cart_count' => getCartCount($userId)]);
        exit;
    }
    $newQty  = $existing['quantity'] - 1;
    $subtotal = $existing['price'] * $newQty;
    $db->prepare("UPDATE cart_items SET quantity=?, subtotal=? WHERE id=?")->execute([$newQty, $subtotal, $existing['id']]);
    echo json_encode(['success' => true, 'quantity' => $newQty, 'cart_count' => getCartCount($userId)]);
    exit;
}

// Increment or new add
if ($existing) {
    $newQty   = $existing['quantity'] + 1;
    $subtotal = $existing['price'] * $newQty;
    $db->prepare("UPDATE cart_items SET quantity=?, subtotal=? WHERE id=?")->execute([$newQty, $subtotal, $existing['id']]);
    echo json_encode(['success' => true, 'quantity' => $newQty, 'cart_count' => getCartCount($userId)]);
} else {
    // Get item price
    $priceStmt = $db->prepare("SELECT price FROM items WHERE id = ?");
    $priceStmt->execute([$itemId]);
    $item = $priceStmt->fetch();
    if (!$item) { echo json_encode(['error' => 'Item not found']); exit; }
    $price = (float)$item['price'];
    $db->prepare("INSERT INTO cart_items (cart_id, item_id, price, quantity, subtotal) VALUES (?,?,?,1,?)")
       ->execute([$cartId, $itemId, $price, $price]);
    echo json_encode(['success' => true, 'quantity' => 1, 'cart_count' => getCartCount($userId)]);
}
