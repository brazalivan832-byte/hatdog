<?php
require 'db_connect.php';

$name = trim($_POST['name']);
$category = trim($_POST['category']);
$quantity = intval($_POST['quantity']);
$price = floatval($_POST['price']);
$sku = trim($_POST['sku']);

if ($name==='' || $category==='') {
    header("Location: index.php?err=" . urlencode("Name and category required"));
    exit;
}

// Limit 999 items
$res = $conn->query("SELECT COUNT(*) AS c FROM items");
$cnt = $res->fetch_assoc()['c'];
if ($cnt >= 999) {
    header("Location: index.php?err=" . urlencode("Max 999 items reached"));
    exit;
}

$stmt = $conn->prepare("INSERT INTO items (name, category, quantity, price, sku) VALUES (?,?,?,?,?)");
$stmt->bind_param("ssids", $name, $category, $quantity, $price, $sku);
$ok = $stmt->execute();
$stmt->close();

header("Location: index.php?msg=" . urlencode($ok?"Item added":"Failed to add"));
exit;
?>
