<?php
require 'db_connect.php';

$id = intval($_POST['id']);

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM items WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: index.php?msg=" . urlencode("Item deleted"));
exit;
?>
