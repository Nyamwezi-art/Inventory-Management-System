```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "My Profile";

$userId = (int)($_SESSION['user_id'] ?? 0);

$error = '';
$success = '';


// =====================================================
// GET CURRENT USER
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        full_name,
        username,
        role,
        status,
        created_at,
        updated_at
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User account could not be found.");
}


// =====================================================
// UPDATE PROFILE
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');

    if ($fullName === '') {

        $error = "Full name is required.";

    } elseif ($username === '') {

        $error = "Username is required.";

    } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {

        $error = "Username can only contain letters, numbers, dots, underscores and hyphens.";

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
                    "That username is already being used."
                );

            }


            // =============================================
            // UPDATE
            // =============================================

            $updateStmt = $pdo->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?
                WHERE id = ?
            ");

            $updateStmt->execute([
                $fullName,
                $username,
                $userId
            ]);


            // =============================================
            // UPDATE SESSION NAME
            // =============================================

            $_SESSION['full_name'] = $fullName;
            $_SESSION['username'] = $username;


            // =============================================
            // AUDIT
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
                    'Updated own profile',
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $auditError) {
                // Do not block profile update.
            }


            $success = "Profile updated successfully.";

            $user['full_name'] = $fullName;
            $user['username'] = $username;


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

        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                My Profile
            </h2>

            <p class="text-muted mb-0">
                View and manage your account information.
            </p>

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


        <div class="row g-4">


            <!-- =================================================
                 PROFILE CARD
                 ================================================= -->

            <div class="col-lg-4">

                <div class="card stat-card">

                    <div class="card-body text-center">


                        <!-- AVATAR -->

                        <div
                            class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3"
                            style="width: 90px; height: 90px; font-size: 2.5rem;"
                        >

                            <?= strtoupper(
                                substr(
                                    $user['full_name'],
                                    0,
                                    1
                                )
                            ) ?>

                        </div>


                        <h4 class="fw-bold mb-1">

                            <?= htmlspecialchars(
                                $user['full_name']
                            ) ?>

                        </h4>


                        <p class="text-muted mb-3">

                            @<?= htmlspecialchars(
                                $user['username']
                            ) ?>

                        </p>


                        <!-- ROLE -->

                        <?php if ($user['role'] === 'Admin'): ?>

                            <span class="badge bg-primary px-3 py-2">

                                <i class="bi bi-shield-check me-1"></i>

                                Administrator

                            </span>

                        <?php else: ?>

                            <span class="badge bg-secondary px-3 py-2">

                                <?= htmlspecialchars(
                                    $user['role']
                                ) ?>

                            </span>

                        <?php endif; ?>


                        <hr>


                        <div class="text-start">


                            <div class="d-flex justify-content-between mb-3">

                                <span class="text-muted">
                                    Account Status
                                </span>

                                <?php if ($user['status'] === 'Active'): ?>

                                    <span class="badge bg-success">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-danger">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </div>


                            <div class="d-flex justify-content-between mb-3">

                                <span class="text-muted">
                                    User ID
                                </span>

                                <strong>
                                    #<?= (int)$user['id'] ?>
                                </strong>

                            </div>


                            <div class="d-flex justify-content-between">

                                <span class="text-muted">
                                    Joined
                                </span>

                                <strong>

                                    <?= date(
                                        'd M Y',
                                        strtotime(
                                            $user['created_at']
                                        )
                                    ) ?>

                                </strong>

                            </div>


                        </div>


                    </div>

                </div>

            </div>


            <!-- =================================================
                 EDIT PROFILE
                 ================================================= -->

            <div class="col-lg-8">

                <div class="card stat-card">

                    <div class="card-body">


                        <h5 class="fw-bold mb-1">
                            Account Information
                        </h5>

                        <p class="text-muted mb-4">
                            Update your personal account details.
                        </p>


                        <form method="POST">


                            <!-- FULL NAME -->

                            <div class="mb-4">

                                <label
                                    for="full_name"
                                    class="form-label fw-semibold"
                                >

                                    Full Name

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

                            <div class="mb-4">

                                <label
                                    for="username"
                                    class="form-label fw-semibold"
                                >

                                    Username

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


                            <!-- ROLE -->

                            <div class="mb-4">

                                <label class="form-label fw-semibold">
                                    Role
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?= htmlspecialchars(
                                        $user['role']
                                    ) ?>"
                                    readonly
                                >

                                <small class="text-muted">
                                    Your role can only be changed by another administrator.
                                </small>

                            </div>


                            <!-- STATUS -->

                            <div class="mb-4">

                                <label class="form-label fw-semibold">
                                    Account Status
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?= htmlspecialchars(
                                        $user['status']
                                    ) ?>"
                                    readonly
                                >

                            </div>


                            <!-- BUTTON -->

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >

                                <i class="bi bi-check-lg me-2"></i>

                                Save Profile

                            </button>


                        </form>


                    </div>

                </div>


                <!-- =================================================
                     SECURITY
                     ================================================= -->

                <div class="card stat-card mt-4">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>

                                <h5 class="fw-bold mb-1">

                                    <i class="bi bi-shield-lock me-2"></i>

                                    Account Security

                                </h5>

                                <p class="text-muted mb-0">
                                    Manage your password and account security.
                                </p>

                            </div>


                            <a
                                href="/inventory_system/profile/password.php"
                                class="btn btn-outline-primary"
                            >

                                <i class="bi bi-key me-2"></i>

                                Change Password

                            </a>

                        </div>

                    </div>

                </div>


            </div>


        </div>


    </main>

</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
