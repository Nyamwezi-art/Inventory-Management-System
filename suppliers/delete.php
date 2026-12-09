<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$supplierId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$supplierId) {
    header('Location: /inventory_system/suppliers/index.php');
    exit;
}

try {

    $stmt = $pdo->prepare(
        'SELECT id, supplier_name FROM suppliers WHERE id = ? LIMIT 1'
    );

    $stmt->execute([$supplierId]);

    $supplier = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$supplier) {
        header(
            'Location: /inventory_system/suppliers/index.php?success=' .
            urlencode('Supplier not found.')
        );
        exit;
    }

    $check = $pdo->prepare(
        'SELECT COUNT(*) FROM purchases WHERE supplier_id = ?'
    );

    $check->execute([$supplierId]);

    $purchaseCount = (int) $check->fetchColumn();

    if ($purchaseCount > 0) {

        header(
            'Location: /inventory_system/suppliers/index.php?success=' .
            urlencode(
                'Supplier cannot be deleted because purchase records exist.'
            )
        );

        exit;
    }

    $delete = $pdo->prepare(
        'DELETE FROM suppliers WHERE id = ?'
    );

    $delete->execute([$supplierId]);

    header(
        'Location: /inventory_system/suppliers/index.php?success=' .
        urlencode('Supplier deleted successfully.')
    );

    exit;

} catch (PDOException $e) {

    header(
        'Location: /inventory_system/suppliers/index.php?success=' .
        urlencode('Unable to delete supplier.')
    );

    exit;
}