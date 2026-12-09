```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();


// =====================================================
// ADMIN ONLY
// =====================================================

if (currentUserRole() !== 'Admin') {

    header("Location: /inventory_system/dashboard/index.php");
    exit;

}


// =====================================================
// GET USER ID
// =====================================================

$userId = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;

$currentUserId = (int)($_SESSION['user_id'] ?? 0);


// =====================================================
// VALIDATE
// =====================================================

if ($userId <= 0) {

    header("Location: /inventory_system/users/index.php");
    exit;

}


// =====================================================
// PREVENT SELF DEACTIVATION
// =====================================================

if ($userId === $currentUserId) {

    header(
        "Location: /inventory_system/users/index.php?error=self_status"
    );

    exit;
}


try {

    // =================================================
    // GET CURRENT STATUS
    // =================================================

    $stmt = $pdo->prepare("
        SELECT
            id,
            username,
            status
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $userId
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$user) {

        header(
            "Location: /inventory_system/users/index.php?error=notfound"
        );

        exit;
    }


    // =================================================
    // TOGGLE STATUS
    // =================================================

    $newStatus =
        $user['status'] === 'Active'
            ? 'Inactive'
            : 'Active';


    $stmt = $pdo->prepare("
        UPDATE users
        SET status = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $newStatus,
        $userId
    ]);


    // =================================================
    // AUDIT LOG
    // =================================================

    try {

        $auditStmt = $pdo->prepare("
            INSERT INTO audit_logs (
                user_id,
                action,
                module,
                record_id,
                description,
                ip_address
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $auditStmt->execute([
            $currentUserId ?: null,
            'UPDATE',
            'Users',
            $userId,
            'Changed user "' . $user['username'] .
            '" status to ' . $newStatus,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);

    } catch (Throwable $auditError) {

        // Do not stop the status update
        // if audit logging fails.

    }


    // =================================================
    // REDIRECT
    // =================================================

    header(
        "Location: /inventory_system/users/index.php?success=status"
    );

    exit;


} catch (PDOException $e) {

    header(
        "Location: /inventory_system/users/index.php?error=status_failed"
    );

    exit;
}