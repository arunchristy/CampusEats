<?php
require_once __DIR__ . '/../includes/helpers.php';
requireStaff();

$db    = getDB();
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';

    if ($action === 'add_to_menu') {
        $itemIds = $_POST['item_ids'] ?? [];
        $added = 0;
        foreach ($itemIds as $iid) {
            $iid = (int)$iid;
            $ex  = $db->prepare("SELECT id FROM menu WHERE item_id=? AND date_added=?");
            $ex->execute([$iid, $today]);
            if (!$ex->fetch()) {
                $db->prepare("INSERT INTO menu (item_id, date_added) VALUES (?,?)")->execute([$iid, $today]);
                $added++;
            }
        }
        setFlash($added > 0 ? 'success' : 'error', $added > 0 ? "$added item(s) added." : 'Items already in menu.');
    } elseif ($action === 'stockout') {
        $menuId = (int)$_POST['menu_id'];
        $db->prepare("UPDATE menu SET status='UNAVAILABLE' WHERE id=?")->execute([$menuId]);
        setFlash('success', 'Marked as stock out.');
    } elseif ($action === 'restock') {
        $menuId = (int)$_POST['menu_id'];
        $db->prepare("UPDATE menu SET status='AVAILABLE' WHERE id=?")->execute([$menuId]);
        setFlash('success', 'Restocked.');
    }
    redirect('staff/prepare_menu.php');
}

$todaysMenu = $db->prepare("SELECT m.id AS menu_id, m.status, i.id AS item_id, i.name, i.image, c.name AS cat_name FROM menu m JOIN items i ON m.item_id=i.id JOIN categories c ON i.category_id=c.id WHERE m.date_added=? ORDER BY c.name, i.name");
$todaysMenu->execute([$today]);
$todaysMenu = $todaysMenu->fetchAll();

$addedIds = array_column($todaysMenu, 'item_id');
if ($addedIds) {
    $ph   = implode(',', array_fill(0, count($addedIds), '?'));
    $avail = $db->prepare("SELECT i.*, c.name AS cat_name FROM items i JOIN categories c ON i.category_id=c.id WHERE i.id NOT IN ($ph) ORDER BY c.name, i.name");
    $avail->execute($addedIds);
} else {
    $avail = $db->query("SELECT i.*, c.name AS cat_name FROM items i JOIN categories c ON i.category_id=c.id ORDER BY c.name, i.name");
}
$availItems = $avail->fetchAll();

$activeNav = 'menu';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Prepare Menu — CampusEats Staff</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
  <style>
    .menu-item-row { display:flex;align-items:center;gap:12px;padding:0.65rem 0;border-bottom:1px solid var(--border); }
    .menu-item-row:last-child { border-bottom:none; }
    .menu-img { width:38px;height:38px;border-radius:8px;background:var(--bg);overflow:hidden;display:grid;place-items:center;font-size:1rem;flex-shrink:0; }
    .menu-img img { width:100%;height:100%;object-fit:cover; }
    .avail-item-row { display:flex;align-items:center;gap:10px;padding:0.45rem 0;border-bottom:1px solid var(--border); }
    .avail-item-row:last-child { border-bottom:none; }
    .cb-lbl { display:flex;align-items:center;gap:8px;cursor:pointer;flex:1; }
    .cb-lbl input { accent-color:var(--accent);width:16px;height:16px; }
  </style>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/staff_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Prepare Menu</div><div class="topbar-breadcrumb"><?= date('d M Y') ?></div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.4rem;align-items:start;">
      <div class="table-card">
        <div style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:0.9rem;">Today's Menu (<?= count($todaysMenu) ?>)</div>
        <?php if (empty($todaysMenu)): ?>
          <div class="no-data">No items added yet.</div>
        <?php else: ?>
        <?php foreach ($todaysMenu as $e): ?>
          <div class="menu-item-row">
            <div class="menu-img"><?php if ($e['image']): ?><img src="../uploads/items/<?= e($e['image']) ?>" alt=""/><?php else: ?>🍽<?php endif; ?></div>
            <div style="flex:1;"><div style="font-weight:500;font-size:0.855rem;"><?= e($e['name']) ?></div><div style="font-size:0.7rem;color:var(--muted);"><?= e($e['cat_name']) ?></div></div>
            <span class="badge badge-<?= $e['status']==='AVAILABLE'?'confirmed':'cancelled' ?>" style="font-size:0.65rem;"><?= $e['status'] ?></span>
            <?php if ($e['status']==='AVAILABLE'): ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action"  value="stockout"/>
                <input type="hidden" name="menu_id" value="<?= $e['menu_id'] ?>"/>
                <button type="submit" class="btn-secondary" style="font-size:0.7rem;padding:0.22rem 0.55rem;">Stock Out</button>
              </form>
            <?php else: ?>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action"  value="restock"/>
                <input type="hidden" name="menu_id" value="<?= $e['menu_id'] ?>"/>
                <button type="submit" class="btn-primary" style="font-size:0.7rem;padding:0.22rem 0.55rem;">Restock</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="table-card">
        <div style="font-family:'Syne',sans-serif;font-weight:700;margin-bottom:0.9rem;">Add Items</div>
        <?php if (empty($availItems)): ?>
          <div class="no-data">All items are already in today's menu.</div>
        <?php else: ?>
        <form method="POST">
          <input type="hidden" name="action" value="add_to_menu"/>
          <?php foreach ($availItems as $item): ?>
          <div class="avail-item-row">
            <label class="cb-lbl">
              <input type="checkbox" name="item_ids[]" value="<?= $item['id'] ?>"/>
              <div class="menu-img" style="width:30px;height:30px;border-radius:6px;"><?php if ($item['image']): ?><img src="../uploads/items/<?= e($item['image']) ?>" alt=""/><?php else: ?>🍽<?php endif; ?></div>
              <div><div style="font-size:0.845rem;font-weight:500;"><?= e($item['name']) ?></div><div style="font-size:0.68rem;color:var(--muted);"><?= e($item['cat_name']) ?> · ₹<?= number_format($item['price'],2) ?></div></div>
            </label>
          </div>
          <?php endforeach; ?>
          <div style="margin-top:1rem;display:flex;gap:6px;">
            <button type="button" class="btn-secondary" style="font-size:0.75rem;padding:0.35rem 0.7rem;" onclick="document.querySelectorAll('input[type=checkbox]').forEach(c=>c.checked=true)">All</button>
            <button type="button" class="btn-secondary" style="font-size:0.75rem;padding:0.35rem 0.7rem;" onclick="document.querySelectorAll('input[type=checkbox]').forEach(c=>c.checked=false)">None</button>
            <button type="submit" class="btn-primary" style="font-size:0.75rem;">Add to Menu</button>
          </div>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
</div>
</body>
</html>
