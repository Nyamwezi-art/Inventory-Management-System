<?php

// Start session if it has not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// =========================================================
// CHECK LOGIN
// =========================================================

function requireLogin()
{
    if (!isset($_SESSION['user_id'])) {

        header("Location: /inventory_system/auth/login.php");

        exit;
    }
}


// =========================================================
// CHECK ROLE
// =========================================================

function requireRole($allowedRoles = [])
{
    requireLogin();

    if (!isset($_SESSION['role'])) {

        session_unset();
        session_destroy();

        header("Location: /inventory_system/auth/login.php");

        exit;
    }

    if (
        !empty($allowedRoles) &&
        !in_array($_SESSION['role'], $allowedRoles)
    ) {

        http_response_code(403);

        echo "<h1>403 - Access Denied</h1>";
        echo "<p>You do not have permission to access this page.</p>";

        exit;
    }
}


// =========================================================
// CHECK IF LOGGED IN
// =========================================================

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}


// =========================================================
// CURRENT USER ID
// =========================================================

function currentUserId()
{
    return $_SESSION['user_id'] ?? null;
}


// =========================================================
// CURRENT USER NAME
// =========================================================

function currentUserName()
{
    return $_SESSION['full_name'] ?? '';
}


// =========================================================
// CURRENT USER ROLE
// =========================================================

function currentUserRole()
{
    return $_SESSION['role'] ?? '';
}

?>