<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db    = getDB();
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';

    if ($action === 'add_to_menu') {
        $itemIds = $_POST['item_ids'] ?? [];
        if (empty($itemIds)) {
            setFlash('error', 'Select at least one item.');
        } else {
            $added = 0;
            foreach ($itemIds as $itemId) {
                $itemId = (int)$itemId;
                $exists = $db->prepare("SELECT id FROM menu WHERE item_id=? AND date_added=?");
                $exists->execute([$itemId, $today]);
                if (!$exists->fetch()) {
                    $db->prepare("INSERT INTO menu (item_id, date_added) VALUES (?,?)")->execute([$itemId, $today]);
                    $added++;
                }
            }
            setFlash($added > 0 ? 'success' : 'error', $added > 0 ? "$added item(s) added to today's menu." : 'Selected items already in menu.');
        }
    } elseif ($action === 'stockout') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        $db->prepare("UPDATE menu SET status='UNAVAILABLE' WHERE id=? AND date_added=?")->execute([$menuId, $today]);
        setFlash('success', 'Item marked as stock out.');
    } elseif ($action === 'restock') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        $db->prepare("UPDATE menu SET status='AVAILABLE' WHERE id=? AND date_added=?")->execute([$menuId, $today]);
        setFlash('success', 'Item marked as available.');
    } elseif ($action === 'remove_from_menu') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        $db->prepare("DELETE FROM menu WHERE id=? AND date_added=?")->execute([$menuId, $today]);
        setFlash('success', 'Item removed from today\'s menu.');
    }
    redirect('admin/prepare_menu.php');
}

$todaysMenu = $db->prepare("
    SELECT m.id AS menu_id, m.status, i.id AS item_id, i.name, i.image, c.name AS cat_name
    FROM menu m JOIN items i ON m.item_id=i.id JOIN categories c ON i.category_id=c.id
    WHERE m.date_added=? ORDER BY c.name, i.name
");
$todaysMenu->execute([$today]);
$todaysMenu = $todaysMenu->fetchAll();

$addedIds = array_column($todaysMenu, 'item_id');
$placeholders = $addedIds ? implode(',', array_fill(0, count($addedIds), '?')) : 'NULL';
$availItems = $addedIds
    ? $db->prepare("SELECT i.*, c.name AS cat_name FROM items i JOIN categories c ON i.category_id=c.id WHERE i.id NOT IN ($placeholders) ORDER BY c.name, i.name")
    : $db->prepare("SELECT i.*, c.name AS cat_name FROM items i JOIN categories c ON i.category_id=c.id ORDER BY c.name, i.name");
$addedIds ? $availItems->execute($addedIds) : $availItems->execute([]);
$availItems = $availItems->fetchAll();

$activeNav = 'menu';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Prepare Menu — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
  <style>
    .menu-item-row { display:flex;align-items:center;gap:12px;padding:0.7rem 0;border-bottom:1px solid var(--border); }
    .menu-item-row:last-child { border-bottom:none; }
    .menu-img { width:40px;height:40px;border-radius:8px;background:var(--bg);overflow:hidden;display:grid;place-items:center;font-size:1.2rem;flex-shrink:0; }
    .menu-img img { width:100%;height:100%;object-fit:cover; }
    .menu-item-info { flex:1; }
    .menu-item-name { font-weight:600;font-size:0.865rem; }
    .menu-item-cat  { font-size:0.7rem;color:var(--muted); }
    .avail-item-row { display:flex;align-items:center;gap:10px;padding:0.5rem 0;border-bottom:1px solid var(--border); }
    .avail-item-row:last-child { border-bottom:none; }
    .cb-label { display:flex;align-items:center;gap:8px;cursor:pointer;flex:1; }
    .cb-label input[type=checkbox] { accent-color:var(--accent); width:16px;height:16px; }
  </style>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Prepare Menu</div><div class="topbar-breadcrumb">CampusEats › Admin › <?= date('d M Y') ?></div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;align-items:start;">

      <!-- Today's Menu -->
      <div class="table-card">
        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1rem;margin-bottom:1rem;">Today's Menu (<?= count($todaysMenu) ?> items)</div>
        <?php if (empty($todaysMenu)): ?>
          <div class="no-data">No items added yet.</div>
        <?php else: ?>
        <?php foreach ($todaysMenu as $entry): ?>
          <div class="menu-item-row">
            <div class="menu-img">
              <?php if ($entry['image']): ?>
                <img src="../uploads/items/<?= e($entry['image']) ?>" alt=""/>
              <?php else: ?>🍽<?php endif; ?>
            </div>
            <div class="menu-item-info">
              <div class="menu-item-name"><?= e($entry['name']) ?></div>
              <div class="menu-item-cat"><?= e($entry['cat_name']) ?></div>
            </div>
            <span class="badge badge-<?= $entry['status']==='AVAILABLE'?'confirmed':'cancelled' ?>"><?= $entry['status'] ?></span>
            <div style="display:flex;gap:5px;">
              <?php if ($entry['status']==='AVAILABLE'): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action"  value="stockout"/>
                  <input type="hidden" name="menu_id" value="<?= $entry['menu_id'] ?>"/>
                  <button type="submit" class="btn-secondary" style="font-size:0.72rem;padding:0.25rem 0.6rem;">Stock Out</button>
                </form>
              <?php else: ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="action"  value="restock"/>
                  <input type="hidden" name="menu_id" value="<?= $entry['menu_id'] ?>"/>
                  <button type="submit" class="btn-primary" style="font-size:0.72rem;padding:0.25rem 0.6rem;">Restock</button>
                </form>
              <?php endif; ?>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Remove from menu?')">
                <input type="hidden" name="action"  value="remove_from_menu"/>
                <input type="hidden" name="menu_id" value="<?= $entry['menu_id'] ?>"/>
                <button type="submit" class="btn-danger" style="font-size:0.72rem;padding:0.25rem 0.6rem;">×</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Available Items to Add -->
      <div class="table-card">
        <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:1rem;margin-bottom:1rem;">Add Items to Menu</div>
        <?php if (empty($availItems)): ?>
          <div class="no-data">All items are already in today's menu.</div>
        <?php else: ?>
        <form method="POST">
          <input type="hidden" name="action" value="add_to_menu"/>
          <?php foreach ($availItems as $item): ?>
          <div class="avail-item-row">
            <label class="cb-label">
              <input type="checkbox" name="item_ids[]" value="<?= $item['id'] ?>"/>
              <div class="menu-img" style="width:32px;height:32px;border-radius:6px;">
                <?php if ($item['image']): ?>
                  <img src="../uploads/items/<?= e($item['image']) ?>" alt=""/>
                <?php else: ?>🍽<?php endif; ?>
              </div>
              <div>
                <div style="font-size:0.855rem;font-weight:500;"><?= e($item['name']) ?></div>
                <div style="font-size:0.68rem;color:var(--muted);"><?= e($item['cat_name']) ?> · ₹<?= number_format($item['price'],2) ?></div>
              </div>
            </label>
          </div>
          <?php endforeach; ?>
          <div style="margin-top:1rem;display:flex;gap:8px;">
            <button type="button" class="btn-secondary" style="font-size:0.78rem;padding:0.4rem 0.8rem;" onclick="toggleAll(true)">Select All</button>
            <button type="button" class="btn-secondary" style="font-size:0.78rem;padding:0.4rem 0.8rem;" onclick="toggleAll(false)">Deselect</button>
            <button type="submit" class="btn-primary" style="font-size:0.78rem;">Add to Menu</button>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</div>
<script>
function toggleAll(state) {
  document.querySelectorAll('input[type=checkbox]').forEach(cb => cb.checked = state);
}
</script>
</body>
</html>
