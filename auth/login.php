<?php

session_start();

require_once __DIR__ . '/../config/db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "Please enter your username and password.";

    } else {

        $stmt = $pdo->prepare("
            SELECT
                id,
                full_name,
                username,
                password,
                role,
                status
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);


        // =================================================
        // INVALID LOGIN
        // =================================================

        if (!$user || !password_verify($password, $user["password"])) {

            // Record failed login attempt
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
                    $user['id'] ?? null,
                    'LOGIN_FAILED',
                    'Authentication',
                    $user['id'] ?? null,
                    'Failed login attempt for username: ' . $username,
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $e) {
                // Do not expose audit errors during login.
            }


            $error = "Invalid username or password.";

        }


        // =================================================
        // INACTIVE ACCOUNT
        // =================================================

        elseif ($user["status"] !== "Active") {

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
                    $user['id'],
                    'LOGIN_BLOCKED',
                    'Authentication',
                    $user['id'],
                    'Login blocked because account is inactive.',
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $e) {
                // Ignore audit failure.
            }


            $error = "Your account has been deactivated.";

        }


        // =================================================
        // SUCCESSFUL LOGIN
        // =================================================

        else {

            session_regenerate_id(true);


            $_SESSION["user_id"] = $user["id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role"] = $user["role"];


            // =================================================
            // UPDATE LAST LOGIN
            // =================================================

            try {

                $updateStmt = $pdo->prepare("
                    UPDATE users
                    SET last_login = NOW()
                    WHERE id = ?
                ");

                $updateStmt->execute([
                    $user["id"]
                ]);

            } catch (Throwable $e) {
                // Do not prevent login if this fails.
            }


            // =================================================
            // AUDIT SUCCESSFUL LOGIN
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
                    VALUES (?, ?, ?, ?, ?,
                 ?)
                ");

                $auditStmt->execute([
                    $user["id"],
                    'LOGIN',
                    'Authentication',
                    $user["id"],
                    'Successful login.',
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $e) {
                // Do not prevent login if audit logging fails.
            }


            header("Location: ../dashboard/index.php");
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Login | Inventory Management System</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            min-height: 100vh;
            background: #f4f6f9;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.10);
        }

        .login-header {
            text-align: center;
            padding: 30px 20px 10px;
        }

        .login-icon {
            width: 70px;
            height: 70px;
            margin: auto;
            border-radius: 50%;
            background: #0d6efd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            font-weight: bold;
        }

        .login-title {
            margin-top: 15px;
            font-weight: 700;
        }

        .login-subtitle {
            color: #6c757d;
        }

        .form-control {
            padding: 12px;
        }

        .btn-login {
            padding: 12px;
            font-weight: 600;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="card login-card mx-auto">

        <div class="login-header">

            <div class="login-icon">
                IMS
            </div>

            <h3 class="login-title">
                Inventory Management System
            </h3>

            <p class="login-subtitle">
                Sign in to continue
            </p>

        </div>


        <div class="card-body p-4">

            <?php if ($error !== ""): ?>

                <div class="alert alert-danger">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    <?= htmlspecialchars($error) ?>

                </div>

            <?php endif; ?>


            <form method="POST">

                <div class="mb-3">

                    <label class="form-label">
                        Username
                    </label>

                    <input
                        type="text"
                        name="username"
                        class="form-control"
                        placeholder="Email or username"
                        autocomplete="username"
                        required
                        autofocus
                    >

                </div>


                <div class="mb-4">

                    <label class="form-label">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        required
                    >

                </div>


                <button
                    type="submit"
                    class="btn btn-primary w-100 btn-login"
                >

                    <i class="bi bi-box-arrow-in-right me-2"></i>

                    Login

                </button>

            </form>

        </div>


        <div class="card-footer text-center text-muted py-3">

            Inventory Management System

        </div>

    </div>

</div>

</body>

</html>
