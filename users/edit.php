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


$pageTitle = "Edit User";

$error = '';


// =====================================================
// GET USER ID
// =====================================================

$userId = isset($_GET['id'])
    ? (int)$_GET['id']
    : 0;

if ($userId <= 0) {

    header("Location: /inventory_system/users/index.php");
    exit;

}


// =====================================================
// GET USER
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        full_name,
        username,
        role,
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


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');

    $role = trim(
        $_POST['role'] ?? $user['role']
    );

    $status = trim(
        $_POST['status'] ?? $user['status']
    );

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


    // =================================================
    // VALIDATION
    // =================================================

    if ($fullName === '') {

        $error = "Please enter the user's full name.";

    } elseif ($username === '') {

        $error = "Please enter a username.";

    } elseif (
        !in_array(
            $role,
            [
                'Admin',
                'Manager',
                'Cashier',
                'Storekeeper',
                'Staff'
            ],
            true
        )
    ) {

        $error = "Invalid user role.";

    } elseif (
        !in_array(
            $status,
            [
                'Active',
                'Inactive'
            ],
            true
        )
    ) {

        $error = "Invalid account status.";

    } elseif (
        $password !== ''
        && strlen($password) < 6
    ) {

        $error = "New password must contain at least 6 characters.";

    } elseif (
        $password !== ''
        && $password !== $confirmPassword
    ) {

        $error = "Passwords do not match.";

    } else {

        try {

            // =============================================
            // CHECK USERNAME
            // =============================================

            $checkStmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ?
                  AND id != ?
                LIMIT 1
            ");

            $checkStmt->execute([
                $username,
                $userId
            ]);


            if ($checkStmt->fetch()) {

                throw new Exception(
                    "That username is already being used by another user."
                );

            }


            // =============================================
            // PREVENT ADMIN FROM DEACTIVATING THEMSELVES
            // =============================================

            $currentUserId =
                (int)($_SESSION['user_id'] ?? 0);


            if (
                $userId === $currentUserId
                && $status === 'Inactive'
            ) {

                throw new Exception(
                    "You cannot deactivate your own account."
                );

            }


            // =============================================
            // PREVENT ADMIN FROM REMOVING OWN ADMIN ROLE
            // =============================================

            if (
                $userId === $currentUserId
                && $role !== 'Admin'
            ) {

                throw new Exception(
                    "You cannot remove your own Admin role."
                );

            }


            // =============================================
            // UPDATE WITH PASSWORD
            // =============================================

            if ($password !== '') {

                $hashedPassword =
                    password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );


                $stmt = $pdo->prepare("
                    UPDATE users
                    SET
                        full_name = ?,
                        username = ?,
                        password = ?,
                        role = ?,
                        status = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $fullName,
                    $username,
                    $hashedPassword,
                    $role,
                    $status,
                    $userId
                ]);

            }

            // =============================================
            // UPDATE WITHOUT PASSWORD
            // =============================================

            else {

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET
                        full_name = ?,
                        username = ?,
                        role = ?,
                        status = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $fullName,
                    $username,
                    $role,
                    $status,
                    $userId
                ]);

            }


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

                $description =
                    "Updated user account: "
                    . $username;


                if ($password !== '') {

                    $description .=
                        " and changed password.";

                }


                $auditStmt->execute([
                    $currentUserId ?: null,
                    'UPDATE',
                    'Users',
                    $userId,
                    $description,
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $auditError) {

                // Do not prevent the update
                // if audit logging fails.

            }


            // =============================================
            // SUCCESS
            // =============================================

            header(
                "Location: /inventory_system/users/index.php?success=updated"
            );

            exit;


        } catch (Throwable $e) {

            $error = $e->getMessage();

        }

    }


    // Keep submitted values on validation error

    $user['full_name'] = $fullName;
    $user['username'] = $username;
    $user['role'] = $role;
    $user['status'] = $status;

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
             PAGE HEADER
             ================================================= -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Edit User
                </h2>

                <p class="text-muted mb-0">
                    Update this user's account information and permissions.
                </p>

            </div>


            <a
                href="/inventory_system/users/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Back to Users

            </a>

        </div>


        <!-- =================================================
             FORM CARD
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">


                    <!-- =================================================
                         USER INFORMATION
                         ================================================= -->

                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-person me-2"></i>

                        User Information

                    </h5>


                    <div class="row g-4">


                        <!-- FULL NAME -->

                        <div class="col-md-6">

                            <label
                                for="full_name"
                                class="form-label fw-semibold"
                            >

                                Full Name
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="text"
                                name="full_name"
                                id="full_name"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $user['full_name']
                                ) ?>"
                                maxlength="100"
                                required
                            >

                        </div>


                        <!-- USERNAME -->

                        <div class="col-md-6">

                            <label
                                for="username"
                                class="form-label fw-semibold"
                            >

                                Username
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="text"
                                name="username"
                                id="username"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $user['username']
                                ) ?>"
                                maxlength="50"
                                required
                            >

                        </div>


                    </div>


                    <!-- =================================================
                         ACCOUNT SETTINGS
                         ================================================= -->

                    <hr class="my-4">


                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-shield-lock me-2"></i>

                        Account Settings

                    </h5>


                    <div class="row g-4">


                        <!-- ROLE -->

                        <div class="col-md-6">

                            <label
                                for="role"
                                class="form-label fw-semibold"
                            >

                                Role
                                <span class="text-danger">*</span>

                            </label>


                            <select
                                name="role"
                                id="role"
                                class="form-select"
                                required
                            >

                                <?php
                                $roles = [
                                    'Admin',
                                    'Manager',
                                    'Cashier',
                                    'Storekeeper',
                                    'Staff'
                                ];

                                foreach ($roles as $roleOption):
                                ?>

                                    <option
                                        value="<?= htmlspecialchars(
                                            $roleOption
                                        ) ?>"
                                        <?= $user['role'] === $roleOption
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= htmlspecialchars(
                                            $roleOption
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- STATUS -->

                        <div class="col-md-6">

                            <label
                                for="status"
                                class="form-label fw-semibold"
                            >

                                Account Status
                                <span class="text-danger">*</span>

                            </label>


                            <select
                                name="status"
                                id="status"
                                class="form-select"
                                required
                            >

                                <option
                                    value="Active"
                                    <?= $user['status'] === 'Active'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Active
                                </option>


                                <option
                                    value="Inactive"
                                    <?= $user['status'] === 'Inactive'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Inactive
                                </option>

                            </select>

                        </div>


                    </div>


                    <!-- =================================================
                         PASSWORD
                         ================================================= -->

                    <hr class="my-4">


                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-key me-2"></i>

                        Change Password

                    </h5>


                    <div class="alert alert-light border">

                        <i class="bi bi-info-circle me-2"></i>

                        Leave the password fields empty if you do not want
                        to change the user's current password.

                    </div>


                    <div class="row g-4">


                        <!-- NEW PASSWORD -->

                        <div class="col-md-6">

                            <label
                                for="password"
                                class="form-label fw-semibold"
                            >

                                New Password

                            </label>


                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Leave blank to keep current password"
                                minlength="6"
                                autocomplete="new-password"
                            >

                        </div>


                        <!-- CONFIRM -->

                        <div class="col-md-6">

                            <label
                                for="confirm_password"
                                class="form-label fw-semibold"
                            >

                                Confirm New Password

                            </label>


                            <input
                                type="password"
                                name="confirm_password"
                                id="confirm_password"
                                class="form-control"
                                placeholder="Confirm new password"
                                minlength="6"
                                autocomplete="new-password"
                            >

                        </div>


                    </div>


                    <!-- =================================================
                         USER ID
                         ================================================= -->

                    <div class="mt-4">

                        <small class="text-muted">

                            User ID:
                            <strong>
                                #<?= (int)$user['id'] ?>
                            </strong>

                        </small>

                    </div>


                    <!-- =================================================
                         BUTTONS
                         ================================================= -->

                    <div class="border-top pt-4 mt-4">


                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-check-lg me-2"></i>

                            Save Changes

                        </button>


                        <a
                            href="/inventory_system/users/index.php"
                            class="btn btn-outline-secondary ms-2"
                        >

                            Cancel

                        </a>


                    </div>


                </form>


            </div>

        </div>


    </main>

</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
