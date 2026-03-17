<?php
require_once __DIR__ . '/config.php';

// ── Auth helpers ──────────────────────────────────────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function getRole(): string {
    return $_SESSION['role'] ?? '';
}

function isAdmin(): bool {
    return isLoggedIn() && getRole() === 'ADMIN';
}

function isStaff(): bool {
    return isLoggedIn() && getRole() === 'STAFF';
}

function isStudent(): bool {
    return isLoggedIn() && getRole() === 'STUDENT';
}

function requireAdmin(): void {
    if (!isAdmin()) { redirect('login.php'); }
}

function requireStaff(): void {
    if (!isStaff()) { redirect('login.php'); }
}

function requireStudent(): void {
    if (!isStudent()) { redirect('login.php'); }
}

function requireLogin(): void {
    if (!isLoggedIn()) { redirect('login.php'); }
}

function redirect(string $path): never {
    // Support absolute URLs and relative paths
    if (strpos($path, 'http') === 0) {
        header("Location: $path");
    } else {
        header("Location: " . BASE_URL . "/$path");
    }
    exit;
}

// ── Flash messages ────────────────────────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function renderFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $type  = $flash['type'] === 'success' ? 'success' : 'error';
    $msg   = htmlspecialchars($flash['msg']);
    return "<div class=\"flash flash-{$type}\">{$msg}</div>";
}

// ── Wallet helpers ────────────────────────────────────────────────────────────
function getWalletBalance(int $userId): float {
    $db   = getDB();
    $stmt = $db->prepare("SELECT balance FROM wallet WHERE user_id = ? ORDER BY date DESC, time DESC LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    return $row ? (float)$row['balance'] : 0.0;
}

// ── Cart helpers ──────────────────────────────────────────────────────────────
function getOrCreateCart(int $userId): int {
    $db   = getDB();
    $stmt = $db->prepare("SELECT id FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cart = $stmt->fetch();
    if (!$cart) {
        $db->prepare("INSERT INTO cart (user_id) VALUES (?)")->execute([$userId]);
        return (int)$db->lastInsertId();
    }
    return (int)$cart['id'];
}

function getCartCount(int $userId): int {
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM cart_items ci
        JOIN cart c ON ci.cart_id = c.id
        WHERE c.user_id = ? AND ci.order_id IS NULL
    ");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// ── Sanitize ──────────────────────────────────────────────────────────────────
function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

function slugify(string $str): string {
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9]+/', '-', $str);
    return trim($str, '-');
}

// ── Image upload helper ───────────────────────────────────────────────────────
function handleImageUpload(string $inputName): ?string {
    if (empty($_FILES[$inputName]['name'])) return null;
    $file    = $_FILES[$inputName];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return null;
    if ($file['size'] > 5 * 1024 * 1024) return null; // 5 MB limit
    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('item_', true) . '.' . strtolower($ext);
    $dest     = UPLOAD_DIR . $filename;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $filename;
    }
    return null;
}
