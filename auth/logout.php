<?php

session_start();

require_once __DIR__ . '/../config/db.php';


// =====================================================
// GET CURRENT USER
// =====================================================

$userId = $_SESSION['user_id'] ?? null;


// =====================================================
// AUDIT LOG
// =====================================================

if ($userId) {

    try {

        $stmt = $pdo->prepare("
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

        $stmt->execute([
            $userId,
            'LOGOUT',
            'Authentication',
            $userId,
            'User logged out.',
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);

    } catch (Throwable $e) {
        // Logout must continue even if audit logging fails.
    }
}


// =====================================================
// DESTROY SESSION
// =====================================================

$_SESSION = [];


// Remove session cookie
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}


session_destroy();


// =====================================================
// REDIRECT
// =====================================================

header("Location: /inventory_system/auth/login.php?logout=1");

exit;