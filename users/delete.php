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
// VALIDATE ID
// =====================================================

if ($userId <= 0) {
    header("Location: /inventory_system/users/index.php");
    exit;
}


// =====================================================
// PREVENT SELF DELETE
// =====================================================

if ($userId === $currentUserId) {
    header(
        "Location: /inventory_system/users/index.php?error=self_delete"
    );
    exit;
}


try {

    // =================================================
    // GET USER
    // =================================================

    $stmt = $pdo->prepare("
        SELECT
            id,
            full_name,
            username,
            role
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
    // DELETE USER
    // =================================================

    $stmt = $pdo->prepare("
        DELETE FROM users
        WHERE id = ?
    ");

    $stmt->execute([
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
            'DELETE',
            'Users',
            $userId,
            'Deleted user account: ' . $user['username'],
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);

    } catch (Throwable $auditError) {

        // User deletion should still succeed
        // if audit logging fails.

    }


    // =================================================
    // SUCCESS
    // =================================================

    header(
        "Location: /inventory_system/users/index.php?success=deleted"
    );

    exit;


} catch (PDOException $e) {

    // =================================================
    // FOREIGN KEY / DATABASE ERROR
    // =================================================

    header(
        "Location: /inventory_system/users/index.php?error=delete_failed"
    );

    exit;
}