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


$pageTitle = "Add User";

$error = '';


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = trim($_POST['role'] ?? 'Staff');
    $status = trim($_POST['status'] ?? 'Active');


    // =================================================
    // VALIDATION
    // =================================================

    if ($fullName === '') {

        $error = "Please enter the user's full name.";

    } elseif ($username === '') {

        $error = "Please enter a username.";

    } elseif ($password === '') {

        $error = "Please enter a password.";

    } elseif (strlen($password) < 6) {

        $error = "Password must contain at least 6 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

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

    } else {

        try {

            // =============================================
            // CHECK USERNAME
            // =============================================

            $checkStmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ?
                LIMIT 1
            ");

            $checkStmt->execute([
                $username
            ]);

            if ($checkStmt->fetch()) {

                throw new Exception(
                    "That username is already in use."
                );

            }


            // =============================================
            // HASH PASSWORD
            // =============================================

            $hashedPassword =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            // =============================================
            // INSERT USER
            // =============================================

            $stmt = $pdo->prepare("
                INSERT INTO users (
                    full_name,
                    username,
                    password,
                    role,
                    status
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $fullName,
                $username,
                $hashedPassword,
                $role,
                $status
            ]);


            // =============================================
            // AUDIT LOG
            // =============================================

            $newUserId =
                $pdo->lastInsertId();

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
                    $_SESSION['user_id'] ?? null,
                    'CREATE',
                    'Users',
                    $newUserId,
                    'Created user account: ' . $username,
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $auditError) {

                // Do not prevent user creation
                // if audit logging fails.

            }


            // =============================================
            // SUCCESS
            // =============================================

            header(
                "Location: /inventory_system/users/index.php?success=created"
            );

            exit;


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
                    Add User
                </h2>

                <p class="text-muted mb-0">
                    Create a new system user account.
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
             FORM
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
                         PERSONAL INFORMATION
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
                                placeholder="Enter full name"
                                value="<?= htmlspecialchars(
                                    $_POST['full_name'] ?? ''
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
                                placeholder="Enter username"
                                value="<?= htmlspecialchars(
                                    $_POST['username'] ?? ''
                                ) ?>"
                                maxlength="50"
                                autocomplete="off"
                                required
                            >


                            <small class="text-muted">
                                This username must be unique.
                            </small>

                        </div>


                    </div>


                    <!-- =================================================
                         ACCOUNT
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

                                $selectedRole =
                                    $_POST['role'] ?? 'Staff';

                                ?>


                                <option
                                    value="Admin"
                                    <?= $selectedRole === 'Admin'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Admin
                                </option>


                                <option
                                    value="Manager"
                                    <?= $selectedRole === 'Manager'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Manager
                                </option>


                                <option
                                    value="Cashier"
                                    <?= $selectedRole === 'Cashier'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Cashier
                                </option>


                                <option
                                    value="Storekeeper"
                                    <?= $selectedRole === 'Storekeeper'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Storekeeper
                                </option>


                                <option
                                    value="Staff"
                                    <?= $selectedRole === 'Staff'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Staff
                                </option>

                            </select>


                            <small class="text-muted">
                                Determines what the user can access.
                            </small>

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


                            <?php

                            $selectedStatus =
                                $_POST['status'] ?? 'Active';

                            ?>


                            <select
                                name="status"
                                id="status"
                                class="form-select"
                                required
                            >

                                <option
                                    value="Active"
                                    <?= $selectedStatus === 'Active'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    Active
                                </option>


                                <option
                                    value="Inactive"
                                    <?= $selectedStatus === 'Inactive'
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

                        Password

                    </h5>


                    <div class="row g-4">


                        <!-- PASSWORD -->

                        <div class="col-md-6">

                            <label
                                for="password"
                                class="form-label fw-semibold"
                            >

                                Password
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Enter password"
                                minlength="6"
                                autocomplete="new-password"
                                required
                            >


                            <small class="text-muted">
                                Minimum 6 characters.
                            </small>

                        </div>


                        <!-- CONFIRM PASSWORD -->

                        <div class="col-md-6">

                            <label
                                for="confirm_password"
                                class="form-label fw-semibold"
                            >

                                Confirm Password
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="password"
                                name="confirm_password"
                                id="confirm_password"
                                class="form-control"
                                placeholder="Confirm password"
                                minlength="6"
                                autocomplete="new-password"
                                required
                            >

                        </div>


                    </div>


                    <!-- =================================================
                         ROLE WARNING
                         ================================================= -->

                    <div class="alert alert-info mt-4">

                        <i class="bi bi-info-circle me-2"></i>

                        <strong>Important:</strong>

                        Admin users have access to sensitive
                        system administration functions.

                    </div>


                    <!-- =================================================
                         BUTTONS
                         ================================================= -->

                    <div class="border-top pt-4 mt-4">


                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-person-plus me-2"></i>

                            Create User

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
