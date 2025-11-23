<?php
require 'db_connect.php';

// helper
function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// GET params
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$editId = isset($_GET['edit']) ? intval($_GET['edit']) : 0;

// Stats
$statsStmt = $conn->prepare("
  SELECT 
    (SELECT COUNT(*) FROM items) AS total_items,
    (SELECT COUNT(DISTINCT category) FROM items) AS total_categories,
    (SELECT IFNULL(SUM(quantity*price),0) FROM items) AS total_value,
    (SELECT COUNT(*) FROM items WHERE quantity < 10) AS low_stock
");
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

// Query list
$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = "(name LIKE ? OR category LIKE ? OR sku LIKE ?)";
    $s = "%{$search}%";
    $params = [$s, $s, $s];
    $types = 'sss';
}

if ($filter === 'low-stock') {
    $where[] = "quantity < 10";
}

$sql = "SELECT * FROM items";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if ($types !== '') $stmt->bind_param($types, ...$params);

$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Edit mode
$editingItem = null;
if ($editId > 0) {
    $stmt2 = $conn->prepare("SELECT * FROM items WHERE id = ?");
    $stmt2->bind_param("i", $editId);
    $stmt2->execute();
    $editingItem = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Inventory Manager</title>

<style>
  
reset * {
  box-sizing: border-box;
}
html, body {
  height: 100%;
  margin: 0;
  padding: 0;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  background: #0761bbff;
  color: #1a202c;
  overflow-x: hidden;
}

/* Container */
.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 32px 24px;
  min-height: 100%;
}

/* Header */
.header {
  margin-bottom: 32px;
}
.header h1 {
  font-size: 36px;
  font-weight: 700;
  margin: 0 0 8px 0;
  color: #1a202c;
}
.header p {
  font-size: 16px;
  color: #4a5568;
  margin: 0;
}

/* Stats */
.stats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 32px;
}
.stat-card {
  background: #ffffff;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.stat-card h3 {
  font-size: 14px;
  font-weight: 600;
  color: #718096;
  margin: 0 0 8px 0;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.stat-card .value {
  font-size: 32px;
  font-weight: 700;
  color: #2d3748;
  margin: 0;
}

/* Controls */
.controls {
  display: flex;
  gap: 16px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}
.search-box {
  flex: 1;
  min-width: 250px;
}
.search-box input {
  width: 100%;
  padding: 12px 16px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 16px;
  background: #ffffff;
}
.search-box input:focus {
  outline: none;
  border-color: #4299e1;
}

.filter-group {
  display: flex;
  gap: 8px;
}
.filter-btn {
  padding: 10px 20px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  background: #ffffff;
  color: #4a5568;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
}
.filter-btn.active {
  background: #4299e1;
  color: #fff;
  border-color: #4299e1;
}

/* Add / Edit Section */
.add-section {
  background: #ffffff;
  padding: 24px;
  border-radius: 12px;
  margin-bottom: 24px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}
.add-section h2 {
  font-size: 20px;
  font-weight: 700;
  margin: 0 0 20px 0;
  color: #2d3748;
}
.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 16px;
}
.form-group {
  display: flex;
  flex-direction: column;
}
.form-group label {
  font-size: 14px;
  font-weight: 600;
  color: #4a5568;
  margin-bottom: 6px;
}
.form-group input, .form-group select {
  padding: 10px 12px;
  border: 2px solid #e2e8f0;
  border-radius: 8px;
  font-size: 16px;
  background: #fff;
}
.form-group input:focus {
  outline: none;
  border-color: #4299e1;
}

.btn-primary {
  padding: 12px 24px;
  background: #48bb78;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
}
.btn-primary:hover {
  background: #38a169;
}

/* Inventory Table */
.inventory-table {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  overflow: hidden;
}
.table-header {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1fr 1.5fr 120px;
  gap: 16px;
  padding: 16px 24px;
  background: #f7fafc;
  border-bottom: 2px solid #e2e8f0;
  font-weight: 700;
  font-size: 14px;
  color: #4a5568;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.inventory-list {
  max-height: 500px;
  overflow-y: auto;
}
.inventory-item {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1fr 1.5fr 120px;
  gap: 16px;
  padding: 20px 24px;
  border-bottom: 1px solid #e2e8f0;
  align-items: center;
}
.inventory-item:hover {
  background: #f7fafc;
}
.item-name {
  font-weight: 600;
  color: #2d3748;
  font-size: 16px;
}
.item-category {
  display: inline-block;
  padding: 4px 12px;
  background: #edf2f7;
  color: #4a5568;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
}
.item-quantity {
  font-weight: 700;
  font-size: 18px;
  color: #2d3748;
}
.quantity-low {
  color: #e53e3e;
}
.item-price {
  font-weight: 600;
  color: #2d3748;
}
.item-sku {
  font-family: 'Courier New', monospace;
  color: #718096;
  font-size: 14px;
}
.item-actions {
  display: flex;
  gap: 8px;
}
.btn-icon {
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
}
.btn-edit {
  background: #4299e1;
  color: #fff;
}
.btn-delete {
  background: #fc8181;
  color: #fff;
}
.empty-state {
  padding: 60px 24px;
  text-align: center;
  color: #718096;
}

/* Toast Notifications */
.toast {
  position: fixed;
  bottom: 24px;
  right: 24px;
  background: #2d3748;
  color: #fff;
  padding: 16px 24px;
  border-radius: 8px;
  display: none;
  z-index: 1000;
}
.toast.show {
  display: block;
}
.toast.error {
  background: #e53e3e;
}

/* Responsive */
@media (max-width:768px) {
  .table-header, .inventory-item {
    grid-template-columns: 1fr;
  }
  .filter-group {
    flex-direction: column;
    width: 100%;
  }
  .form-grid {
    grid-template-columns: 1fr;
  }
}

</style>

</head>
<body>
<div class="container">

<!-- HEADER -->
<header class="header">
  <h1>Inventory Manager</h1>
  <p>Track and manage your inventory with ease</p>
</header>

<!-- STATS -->
<div class="stats">
  <div class="stat-card"><h3>Total Items</h3><p class="value"><?= $stats['total_items'] ?></p></div>
  <div class="stat-card"><h3>Categories</h3><p class="value"><?= $stats['total_categories'] ?></p></div>
  <div class="stat-card"><h3>Total Value</h3><p class="value">$<?= number_format($stats['total_value'],2) ?></p></div>
  <div class="stat-card"><h3>Low Stock</h3><p class="value"><?= $stats['low_stock'] ?></p></div>
</div>

<!-- ADD / EDIT -->
<div class="add-section">
  <h2><?= $editingItem ? 'Edit Item' : 'Add New Item' ?></h2>

  <form method="POST" action="<?= $editingItem ? 'update.php' : 'create.php' ?>">
    <div class="form-grid">

      <div class="form-group">
        <label>Item Name</label>
        <input name="name" required value="<?= $editingItem ? h($editingItem['name']) : '' ?>">
      </div>

      <div class="form-group">
        <label>Category</label>
        <input name="category" required value="<?= $editingItem ? h($editingItem['category']) : '' ?>">
      </div>

      <div class="form-group">
        <label>Quantity</label>
        <input name="quantity" type="number" min="0" required value="<?= $editingItem ? $editingItem['quantity'] : 0 ?>">
      </div>

      <div class="form-group">
        <label>Price</label>
        <input name="price" type="number" min="0" step="0.01" required value="<?= $editingItem ? $editingItem['price'] : '' ?>">
      </div>

      <div class="form-group">
        <label>SKU</label>
        <input name="sku" value="<?= $editingItem ? h($editingItem['sku']) : '' ?>">
      </div>

    </div>

    <?php if ($editingItem): ?>
      <input type="hidden" name="id" value="<?= $editingItem['id'] ?>">
      <button class="btn-primary">Update Item</button>
      <a href="index.php">Cancel</a>
    <?php else: ?>
      <button class="btn-primary">Add Item</button>
    <?php endif; ?>

  </form>
</div>

<!-- SEARCH + FILTERS -->
<div class="controls">

  <div class="search-box">
    <form method="GET">
      <input type="text" name="q" placeholder="Search items..." value="<?= h($search) ?>">
    </form>
  </div>

  <div class="filter-group">
    <a class="filter-btn <?= $filter==='all'?'active':'' ?>" href="index.php?filter=all<?= $search?'&q='.urlencode($search):'' ?>">All</a>
    <a class="filter-btn <?= $filter==='low-stock'?'active':'' ?>" href="index.php?filter=low-stock<?= $search?'&q='.urlencode($search):'' ?>">Low Stock</a>
  </div>

</div>

<!-- TABLE -->
<div class="inventory-table">
  <div class="table-header">
    <div>Item</div><div>Category</div><div>Qty</div><div>Price</div><div>SKU</div><div>Actions</div>
  </div>

  <div class="inventory-list">
    <?php if (!$items): ?>
      <div class="empty-state">No items found</div>
    <?php else: foreach ($items as $it): ?>
      <div class="inventory-item">
        <div class="item-name"><?= h($it['name']) ?></div>
        <div><span class="item-category"><?= h($it['category']) ?></span></div>
        <div class="item-quantity <?= $it['quantity']<10?'quantity-low':'' ?>"><?= $it['quantity'] ?></div>
        <div>$<?= number_format($it['price'],2) ?></div>
        <div><?= h($it['sku']) ?></div>
        <div class="item-actions">
          <a class="btn-edit" href="index.php?edit=<?= $it['id'] ?>">Edit</a>
          <form method="POST" action="delete.php" style="display:inline;">
            <input type="hidden" name="id" value="<?= $it['id'] ?>">
            <button class="btn-delete" onclick="return confirm('Delete?')">Delete</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

</div>
</body>
</html>
