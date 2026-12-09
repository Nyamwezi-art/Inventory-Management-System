<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();


// =====================================================
// GET PRODUCT ID
// =====================================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {

    header("Location: /inventory_system/products/index.php");
    exit;

}


// =====================================================
// CHECK PRODUCT EXISTS
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        product_name
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$product) {

    header("Location: /inventory_system/products/index.php");
    exit;

}


// =====================================================
// CHECK STOCK TRANSACTIONS
// =====================================================

$transactionCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM stock_transactions
    WHERE product_id = ?
");

$transactionCheck->execute([$id]);

$transactionCount = (int) $transactionCheck->fetchColumn();


// =====================================================
// CHECK SALES ITEMS
// =====================================================

$salesCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM sales_items
    WHERE product_id = ?
");

$salesCheck->execute([$id]);

$salesCount = (int) $salesCheck->fetchColumn();


// =====================================================
// PREVENT DELETION OF USED PRODUCT
// =====================================================

if ($transactionCount > 0 || $salesCount > 0) {

    header(
        "Location: /inventory_system/products/index.php?error=used"
    );

    exit;

}


// =====================================================
// DELETE PRODUCT
// =====================================================

$delete = $pdo->prepare("
    DELETE FROM products
    WHERE id = ?
");

$delete->execute([$id]);


// =====================================================
// REDIRECT
// =====================================================

header(
    "Location: /inventory_system/products/index.php?deleted=1"
);

exit;