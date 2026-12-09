```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id) {
    header("Location: /inventory_system/expenses/index.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT id
    FROM expenses
    WHERE id = ?
");

$stmt->execute([$id]);

if (!$stmt->fetch()) {
    header(
        "Location: /inventory_system/expenses/index.php?error=not_found"
    );
    exit;
}

try {

    $deleteStmt = $pdo->prepare("
        DELETE FROM expenses
        WHERE id = ?
    ");

    $deleteStmt->execute([$id]);

    header(
        "Location: /inventory_system/expenses/index.php?deleted=1"
    );

    exit;

} catch (Throwable $e) {

    header(
        "Location: /inventory_system/expenses/index.php?error=delete_failed"
    );

    exit;
}