```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Change Password";

$userId = (int)($_SESSION['user_id'] ?? 0);

$error = '';
$success = '';


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $currentPassword =
        $_POST['current_password'] ?? '';

    $newPassword =
        $_POST['new_password'] ?? '';

    $confirmPassword =
        $_POST['confirm_password'] ?? '';


    // =================================================
    // VALIDATION
    // =================================================

    if ($currentPassword === '') {

        $error = "Enter your current password.";

    } elseif ($newPassword === '') {

        $error = "Enter a new password.";

    } elseif (strlen($newPassword) < 6) {

        $error = "New password must contain at least 6 characters.";

    } elseif ($newPassword !== $confirmPassword) {

        $error = "New passwords do not match.";

    } elseif ($currentPassword === $newPassword) {

        $error = "Your new password must be different from your current password.";

    } else {

        try {

            // =============================================
            // GET CURRENT PASSWORD
            // =============================================

            $stmt = $pdo->prepare("
                SELECT password
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([$userId]);

            $storedPassword = $stmt->fetchColumn();


            if (!$storedPassword) {

                throw new Exception(
                    "User account could not be found."
                );

            }


            // =============================================
            // VERIFY CURRENT PASSWORD
            // =============================================

            if (!password_verify(
                $currentPassword,
                $storedPassword
            )) {

                throw new Exception(
                    "Current password is incorrect."
                );

            }


            // =============================================
            // HASH NEW PASSWORD
            // =============================================

            $hashedPassword =
                password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );


            // =============================================
            // UPDATE PASSWORD
            // =============================================

            $updateStmt = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
            ");

            $updateStmt->execute([
                $hashedPassword,
                $userId
            ]);


            // =============================================
            // AUDIT LOG
            // =============================================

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
                    $userId,
                    'UPDATE',
                    'Profile',
                    $userId,
                    'Changed account password',
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $auditError) {

                // Do not block password change
                // if audit logging fails.

            }


            $success =
                "Password changed successfully.";


        } catch (Throwable $e) {

            $error = $e->getMessage();

        }

    }

}


// =====================================================
// LAYOUT
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

?>

<div class="main-content">

    <main class="content-area">


        <!-- =================================================
             HEADER
             ================================================= -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Change Password
                </h2>

                <p class="text-muted mb-0">
                    Keep your account secure by using a strong password.
                </p>

            </div>


            <a
                href="/inventory_system/profile/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Back to Profile

            </a>

        </div>


        <!-- =================================================
             ALERTS
             ================================================= -->

        <?php if ($success !== ''): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle me-2"></i>

                <?= htmlspecialchars($success) ?>

            </div>

        <?php endif; ?>


        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-triangle me-2"></i>

                <?= htmlspecialchars($error) ?>

            </div>

        <?php endif; ?>


        <div class="row justify-content-center">

            <div class="col-lg-7">


                <div class="card stat-card">

                    <div class="card-body p-4">


                        <!-- =================================================
                             SECURITY HEADER
                             ================================================= -->

                        <div class="text-center mb-4">

                            <div
                                class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3"
                                style="width:80px;height:80px;font-size:2rem;"
                            >

                                <i class="bi bi-shield-lock"></i>

                            </div>


                            <h4 class="fw-bold">
                                Update Your Password
                            </h4>

                            <p class="text-muted mb-0">
                                Enter your current password and choose a new one.
                            </p>

                        </div>


                        <form method="POST">


                            <!-- =================================================
                                 CURRENT PASSWORD
                                 ================================================= -->

                            <div class="mb-4">

                                <label
                                    for="current_password"
                                    class="form-label fw-semibold"
                                >

                                    Current Password

                                </label>


                                <div class="input-group">

                                    <input
                                        type="password"
                                        name="current_password"
                                        id="current_password"
                                        class="form-control"
                                        placeholder="Enter current password"
                                        autocomplete="current-password"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        onclick="togglePassword('current_password', this)"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                            </div>


                            <!-- =================================================
                                 NEW PASSWORD
                                 ================================================= -->

                            <div class="mb-4">

                                <label
                                    for="new_password"
                                    class="form-label fw-semibold"
                                >

                                    New Password

                                </label>


                                <div class="input-group">

                                    <input
                                        type="password"
                                        name="new_password"
                                        id="new_password"
                                        class="form-control"
                                        placeholder="Enter new password"
                                        minlength="6"
                                        autocomplete="new-password"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        onclick="togglePassword('new_password', this)"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>


                                <small class="text-muted">
                                    Minimum 6 characters.
                                </small>

                            </div>


                            <!-- =================================================
                                 CONFIRM PASSWORD
                                 ================================================= -->

                            <div class="mb-4">

                                <label
                                    for="confirm_password"
                                    class="form-label fw-semibold"
                                >

                                    Confirm New Password

                                </label>


                                <div class="input-group">

                                    <input
                                        type="password"
                                        name="confirm_password"
                                        id="confirm_password"
                                        class="form-control"
                                        placeholder="Confirm new password"
                                        minlength="6"
                                        autocomplete="new-password"
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary"
                                        onclick="togglePassword('confirm_password', this)"
                                    >

                                        <i class="bi bi-eye"></i>

                                    </button>

                                </div>

                            </div>


                            <!-- =================================================
                                 SECURITY INFO
                                 ================================================= -->

                            <div class="alert alert-info">

                                <i class="bi bi-info-circle me-2"></i>

                                Use a password that is difficult for other people
                                to guess. Do not share your password with anyone.

                            </div>


                            <!-- =================================================
                                 BUTTONS
                                 ================================================= -->

                            <div class="d-flex justify-content-end gap-2">

                                <a
                                    href="/inventory_system/profile/index.php"
                                    class="btn btn-outline-secondary"
                                >

                                    Cancel

                                </a>


                                <button
                                    type="submit"
                                    class="btn btn-primary"
                                >

                                    <i class="bi bi-key me-2"></i>

                                    Change Password

                                </button>

                            </div>


                        </form>


                    </div>

                </div>


            </div>

        </div>


    </main>

</div>


<script>

function togglePassword(id, button) {

    const input = document.getElementById(id);

    const icon = button.querySelector('i');


    if (input.type === 'password') {

        input.type = 'text';

        icon.classList.remove('bi-eye');

        icon.classList.add('bi-eye-slash');

    } else {

        input.type = 'password';

        icon.classList.remove('bi-eye-slash');

        icon.classList.add('bi-eye');

    }

}

</script>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
