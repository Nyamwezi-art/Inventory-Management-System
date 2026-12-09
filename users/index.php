```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

if (currentUserRole() !== 'Admin') {
    header("Location: /inventory_system/dashboard/index.php");
    exit;
}

$pageTitle = "Users";


// =====================================================
// GET USERS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        full_name,
        username,
        role,
        status,
        created_at,
        updated_at
    FROM users
    ORDER BY id DESC
");

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalUsers = count($users);
$activeUsers = 0;
$inactiveUsers = 0;
$adminUsers = 0;

foreach ($users as $user) {

    if ($user['status'] === 'Active') {
        $activeUsers++;
    } else {
        $inactiveUsers++;
    }

    if ($user['role'] === 'Admin') {
        $adminUsers++;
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
                    Users
                </h2>

                <p class="text-muted mb-0">
                    Manage system users, roles and account status.
                </p>

            </div>

            <a
                href="/inventory_system/users/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-person-plus me-2"></i>

                Add User

            </a>

        </div>


        <!-- =================================================
             MESSAGES
             ================================================= -->

        <?php if (isset($_GET['success'])): ?>

            <?php if ($_GET['success'] === 'updated'): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    <i class="bi bi-check-circle me-2"></i>

                    User updated successfully.

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php elseif ($_GET['success'] === 'deleted'): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    <i class="bi bi-check-circle me-2"></i>

                    User deleted successfully.

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php elseif ($_GET['success'] === 'status'): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    <i class="bi bi-check-circle me-2"></i>

                    User status updated successfully.

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php endif; ?>

        <?php endif; ?>


        <?php if (isset($_GET['error'])): ?>

            <?php

            $errorMessage = 'Something went wrong.';

            switch ($_GET['error']) {

                case 'self_delete':
                    $errorMessage =
                        'You cannot delete your own account.';
                    break;

                case 'self_status':
                    $errorMessage =
                        'You cannot deactivate your own account.';
                    break;

                case 'notfound':
                    $errorMessage =
                        'The selected user was not found.';
                    break;

                case 'delete_failed':
                    $errorMessage =
                        'The user could not be deleted. They may be linked to existing records.';
                    break;

                case 'status_failed':
                    $errorMessage =
                        'The user status could not be updated.';
                    break;
            }

            ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-triangle me-2"></i>

                <?= htmlspecialchars($errorMessage) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY
             ================================================= -->

        <div class="row g-4 mb-4">


            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Users
                        </div>

                        <div class="stat-value">
                            <?= number_format($totalUsers) ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Active Users
                        </div>

                        <div class="stat-value text-success">
                            <?= number_format($activeUsers) ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Inactive Users
                        </div>

                        <div class="stat-value text-danger">
                            <?= number_format($inactiveUsers) ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Administrators
                        </div>

                        <div class="stat-value text-primary">
                            <?= number_format($adminUsers) ?>
                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             USERS TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            System Users
                        </h5>

                        <small class="text-muted">
                            Manage registered users and permissions.
                        </small>

                    </div>


                    <a
                        href="/inventory_system/users/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-person-plus me-1"></i>

                        Add User

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>
                                <th>Full Name</th>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($users)): ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center py-5"
                                >

                                    <i class="bi bi-people fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">
                                        No users found.
                                    </p>

                                    <a
                                        href="/inventory_system/users/create.php"
                                        class="btn btn-primary btn-sm mt-3"
                                    >

                                        <i class="bi bi-person-plus me-1"></i>

                                        Create First User

                                    </a>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $users as $index => $user
                            ): ?>

                                <?php

                                $isCurrentUser =
                                    (int)$user['id'] ===
                                    (int)($_SESSION['user_id'] ?? 0);

                                ?>


                                <tr>


                                    <!-- NUMBER -->

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <!-- FULL NAME -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $user['full_name']
                                            ) ?>

                                        </strong>

                                        <?php if ($isCurrentUser): ?>

                                            <span class="badge bg-light text-primary border ms-1">
                                                You
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- USERNAME -->

                                    <td>

                                        <code>

                                            <?= htmlspecialchars(
                                                $user['username']
                                            ) ?>

                                        </code>

                                    </td>


                                    <!-- ROLE -->

                                    <td>

                                        <?php if (
                                            $user['role'] === 'Admin'
                                        ): ?>

                                            <span class="badge bg-primary">

                                                <i class="bi bi-shield-check me-1"></i>

                                                Admin

                                            </span>

                                        <?php elseif (
                                            $user['role'] === 'Manager'
                                        ): ?>

                                            <span class="badge bg-info text-dark">
                                                Manager
                                            </span>

                                        <?php elseif (
                                            $user['role'] === 'Cashier'
                                        ): ?>

                                            <span class="badge bg-success">
                                                Cashier
                                            </span>

                                        <?php elseif (
                                            $user['role'] === 'Storekeeper'
                                        ): ?>

                                            <span class="badge bg-warning text-dark">
                                                Storekeeper
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">

                                                <?= htmlspecialchars(
                                                    $user['role']
                                                ) ?>

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <?php if (
                                            $user['status'] === 'Active'
                                        ): ?>

                                            <span class="badge bg-success">

                                                <i class="bi bi-check-circle me-1"></i>

                                                Active

                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">

                                                <i class="bi bi-x-circle me-1"></i>

                                                Inactive

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- CREATED -->

                                    <td>

                                        <small>

                                            <?= date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $user['created_at']
                                                )
                                            ) ?>

                                        </small>

                                    </td>


                                    <!-- ACTIONS -->

                                    <td>

                                        <div class="d-flex gap-1">


                                            <!-- EDIT -->

                                            <a
                                                href="/inventory_system/users/edit.php?id=<?= (int)$user['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit User"
                                            >

                                                <i class="bi bi-pencil"></i>

                                            </a>


                                            <!-- ACTIVATE / DEACTIVATE -->

                                            <?php if (!$isCurrentUser): ?>

                                                <?php if (
                                                    $user['status'] === 'Active'
                                                ): ?>

                                                    <a
                                                        href="/inventory_system/users/toggle_status.php?id=<?= (int)$user['id'] ?>"
                                                        class="btn btn-sm btn-outline-warning"
                                                        title="Deactivate User"
                                                        onclick="return confirm('Deactivate this user? They will no longer be able to log in.');"
                                                    >

                                                        <i class="bi bi-person-x"></i>

                                                    </a>

                                                <?php else: ?>

                                                    <a
                                                        href="/inventory_system/users/toggle_status.php?id=<?= (int)$user['id'] ?>"
                                                        class="btn btn-sm btn-outline-success"
                                                        title="Activate User"
                                                        onclick="return confirm('Activate this user?');"
                                                    >

                                                        <i class="bi bi-person-check"></i>

                                                    </a>

                                                <?php endif; ?>

                                            <?php endif; ?>


                                            <!-- DELETE -->

                                            <?php if (!$isCurrentUser): ?>

                                                <a
                                                    href="/inventory_system/users/delete.php?id=<?= (int)$user['id'] ?>"
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Delete User"
                                                    onclick="return confirm('Are you sure you want to permanently delete this user?');"
                                                >

                                                    <i class="bi bi-trash"></i>

                                                </a>

                                            <?php endif; ?>


                                        </div>

                                    </td>


                                </tr>

                            <?php endforeach; ?>


                        <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </div>

        </div>


    </main>

</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
