<?php

// =========================================================
// INVENTORY MANAGEMENT SYSTEM
// Database Configuration
// =========================================================

$host = "localhost";
$dbname = "inventory_system";
$username = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3308;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Enable PDO exceptions
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Return database results as associative arrays
    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {

    die(
        "Database connection failed: " .
        $e->getMessage()
    );
}
?>
