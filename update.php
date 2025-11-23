<?php
require 'db_connect.php';

$id = intval($_POST['id']);
$name = trim($_POST['name']);
$category = trim($_POST['category']);
$quantity = intval($_POST['quantity']);
$price = floatval($_POST['price']);
$sku = trim($_POST['sku']);

if ($id <= 0 || $name==='' || $category==='') {
    header("Location: index.php?err=" . urlencode("Invalid data"));
    exit;
}

$stmt = $conn->prepare("
UPDATE items 
SET name=?, category=?, quantity=?, price=?, sku=?, updated_at=NOW() 
WHERE id=?
");
$stmt->bind_param("ssidsi", $name, $category, $quantity, $price, $sku, $id);
$ok = $stmt->execute();
$stmt->close();

header("Location: index.php?msg=" . urlencode($ok?"Item updated":"Update failed"));
exit;
?>
