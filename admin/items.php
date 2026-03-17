<?php
require_once __DIR__ . '/../includes/helpers.php';
requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action']      ?? '';
    $name       = trim($_POST['name']   ?? '');
    $categoryId = (int)($_POST['category'] ?? 0);
    $desc       = trim($_POST['description'] ?? '');
    $price      = $_POST['price'] ?? '';
    $itemId     = (int)($_POST['item_id'] ?? 0);

    if (!$name || !$categoryId || $price === '') {
        setFlash('error', 'Name, category and price are required.');
    } elseif (!is_numeric($price) || (float)$price < 0) {
        setFlash('error', 'Enter a valid price.');
    } else {
        $catCheck = $db->prepare("SELECT id FROM categories WHERE id = ?");
        $catCheck->execute([$categoryId]);
        if (!$catCheck->fetch()) {
            setFlash('error', 'Invalid category.');
        } elseif ($action === 'add') {
            $imageFile = handleImageUpload('image');
            $db->prepare("INSERT INTO items (name, category_id, description, price, image) VALUES (?,?,?,?,?)")
               ->execute([$name, $categoryId, $desc, (float)$price, $imageFile]);
            setFlash('success', "\"$name\" added successfully.");
        } elseif ($action === 'edit') {
            $item = $db->prepare("SELECT image FROM items WHERE id=?");
            $item->execute([$itemId]);
            $item = $item->fetch();
            $newImage = handleImageUpload('image');
            if ($newImage && $item && $item['image'] && file_exists(UPLOAD_DIR . $item['image'])) {
                unlink(UPLOAD_DIR . $item['image']);
            }
            $imgToSave = $newImage ?: ($item['image'] ?? null);
            $db->prepare("UPDATE items SET name=?, category_id=?, description=?, price=?, image=? WHERE id=?")
               ->execute([$name, $categoryId, $desc, (float)$price, $imgToSave, $itemId]);
            setFlash('success', "\"$name\" updated successfully.");
        } elseif ($action === 'delete') {
            $item = $db->prepare("SELECT name, image FROM items WHERE id=?");
            $item->execute([$itemId]);
            $item = $item->fetch();
            if ($item) {
                if ($item['image'] && file_exists(UPLOAD_DIR . $item['image'])) unlink(UPLOAD_DIR . $item['image']);
                $db->prepare("DELETE FROM items WHERE id=?")->execute([$itemId]);
                setFlash('success', "\"" . $item['name'] . "\" deleted.");
            }
        }
    }
    redirect('admin/items.php');
}

$items      = $db->query("SELECT i.*, c.name AS cat_name FROM items i JOIN categories c ON i.category_id=c.id ORDER BY i.created_at DESC")->fetchAll();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$activeNav  = 'items';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Items — CampusEats Admin</title>
  <link rel="stylesheet" href="../assets/css/main.css"/>
</head>
<body class="dark-theme">
<div class="layout">
<?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:0.8rem;">
      <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
      <div class="topbar-left"><div class="topbar-title">Items</div><div class="topbar-breadcrumb">CampusEats › Admin › Items</div></div>
    </div>
  </div>
  <div class="content">
    <?= renderFlash() ?>
    <div class="page-head">
      <div class="page-title">Manage Items</div>
      <button class="btn-primary" onclick="openAdd()">+ Add Item</button>
    </div>

    <div class="table-card">
      <table class="data-table">
        <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="5" class="no-data">No items yet.</td></tr>
        <?php else: ?>
        <?php foreach ($items as $item): ?>
          <tr>
            <td>
              <div style="width:40px;height:40px;border-radius:8px;overflow:hidden;background:var(--bg);display:grid;place-items:center;font-size:1.2rem;">
                <?php if ($item['image']): ?>
                  <img src="../uploads/items/<?= e($item['image']) ?>" style="width:100%;height:100%;object-fit:cover;" alt=""/>
                <?php else: ?>🍽<?php endif; ?>
              </div>
            </td>
            <td style="font-weight:500;"><?= e($item['name']) ?></td>
            <td><span class="badge badge-pending"><?= e($item['cat_name']) ?></span></td>
            <td style="font-family:'Syne',sans-serif;font-weight:700;color:var(--accent);">₹<?= number_format((float)$item['price'],2) ?></td>
            <td>
              <button class="btn-secondary" style="font-size:0.77rem;padding:0.3rem 0.8rem;" onclick="openEdit(<?= htmlspecialchars(json_encode($item), ENT_QUOTES) ?>)">Edit</button>
              <form method="POST" style="display:inline;" onsubmit="return confirm('Delete item?')">
                <input type="hidden" name="action"  value="delete"/>
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>"/>
                <button type="submit" class="btn-danger" style="font-size:0.77rem;padding:0.3rem 0.8rem;">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="itemModal">
  <div class="modal" style="max-width:520px;">
    <div class="modal-title" id="itemModalTitle">Add Item</div>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="action"  id="itemAction"  value="add"/>
      <input type="hidden" name="item_id" id="itemId"      value=""/>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.8rem;">
        <div class="form-group" style="grid-column:span 2;">
          <label class="form-label">Item Name</label>
          <input class="form-input" type="text" name="name" id="itemName" required placeholder="e.g. Masala Chai"/>
        </div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select class="form-input form-select" name="category" id="itemCat" required>
            <option value="">Select category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Price (₹)</label>
          <input class="form-input" type="number" name="price" id="itemPrice" step="0.01" min="0" required placeholder="0.00"/>
        </div>
        <div class="form-group" style="grid-column:span 2;">
          <label class="form-label">Description</label>
          <textarea class="form-input form-textarea" name="description" id="itemDesc" rows="2" placeholder="Brief description..."></textarea>
        </div>
        <div class="form-group" style="grid-column:span 2;">
          <label class="form-label">Image (optional)</label>
          <input class="form-input" type="file" name="image" accept="image/*"/>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
        <button type="submit" class="btn-primary">Save Item</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAdd() {
  document.getElementById('itemModalTitle').textContent = 'Add Item';
  document.getElementById('itemAction').value = 'add';
  document.getElementById('itemId').value     = '';
  document.getElementById('itemName').value   = '';
  document.getElementById('itemCat').value    = '';
  document.getElementById('itemPrice').value  = '';
  document.getElementById('itemDesc').value   = '';
  document.getElementById('itemModal').classList.add('show');
}
function openEdit(item) {
  document.getElementById('itemModalTitle').textContent = 'Edit Item';
  document.getElementById('itemAction').value  = 'edit';
  document.getElementById('itemId').value      = item.id;
  document.getElementById('itemName').value    = item.name;
  document.getElementById('itemCat').value     = item.category_id;
  document.getElementById('itemPrice').value   = item.price;
  document.getElementById('itemDesc').value    = item.description || '';
  document.getElementById('itemModal').classList.add('show');
}
function closeModal() { document.getElementById('itemModal').classList.remove('show'); }
document.getElementById('itemModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeModal(); });
</script>
</body>
</html>
