<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();


// =====================================================
// GET CUSTOMER ID
// =====================================================

$customerId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$customerId) {

    header(
        "Location: /inventory_system/customers/index.php"
    );

    exit;
}


try {

    // =================================================
    // CHECK CUSTOMER EXISTS
    // =================================================

    $stmt = $pdo->prepare("
        SELECT
            id,
            customer_name
        FROM customers
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$customerId]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$customer) {

        header(
            "Location: /inventory_system/customers/index.php?success="
            . urlencode("Customer not found.")
        );

        exit;
    }


    // =================================================
    // CHECK IF CUSTOMER HAS SALES
    // =================================================

    $saleCheck = $pdo->prepare("
        SELECT COUNT(*)
        FROM sales
        WHERE customer_id = ?
    ");

    $saleCheck->execute([$customerId]);

    $saleCount = (int)$saleCheck->fetchColumn();


    if ($saleCount > 0) {

        header(
            "Location: /inventory_system/customers/index.php?success="
            . urlencode(
                "Customer cannot be deleted because they have sales records. You can edit the customer instead."
            )
        );

        exit;
    }


    // =================================================
    // DELETE CUSTOMER
    // =================================================

    $delete = $pdo->prepare("
        DELETE FROM customers
        WHERE id = ?
    ");

    $delete->execute([$customerId]);


    // =================================================
    // REDIRECT
    // =================================================

    header(
        "Location: /inventory_system/customers/index.php?success="
        . urlencode("Customer deleted successfully.")
    );

    exit;


} catch (Throwable $e) {

    header(
        "Location: /inventory_system/customers/index.php?success="
        . urlencode("Unable to delete customer: " . $e->getMessage())
    );

    exit;
}