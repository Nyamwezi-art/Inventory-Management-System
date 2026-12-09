<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();


// Get category ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: /inventory_system/categories/index.php");
    exit;
}


// Check whether category exists
$stmt = $pdo->prepare("
    SELECT category_name
    FROM categories
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header("Location: /inventory_system/categories/index.php");
    exit;
}


// Check whether products are using this category
$checkProducts = $pdo->prepare("
    SELECT COUNT(*)
    FROM products
    WHERE category_id = ?
");

$checkProducts->execute([$id]);

$productCount = (int) $checkProducts->fetchColumn();


// Don't delete a category that has products
if ($productCount > 0) {

    header(
        "Location: /inventory_system/categories/index.php?error=used"
    );

    exit;
}


// Delete category
$delete = $pdo->prepare("
    DELETE FROM categories
    WHERE id = ?
");

$delete->execute([$id]);


// Redirect
header(
    "Location: /inventory_system/categories/index.php?deleted=1"
);

exit;