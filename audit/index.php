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

$pageTitle = "Audit Log";


// =====================================================
// GET AUDIT LOGS
// =====================================================

$stmt = $pdo->query("
    SELECT
        a.id,
        a.user_id,
        a.action,
        a.module,
        a.record_id,
        a.description,
        a.ip_address,
        a.created_at,

        COALESCE(
            u.full_name,
            'System'
        ) AS user_name,

        COALESCE(
            u.username,
            'system'
        ) AS username

    FROM audit_logs a

    LEFT JOIN users u
        ON a.user_id = u.id

    ORDER BY a.id DESC

    LIMIT 200
");

$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalLogs = count($logs);

$todayLogs = 0;
$createLogs = 0;
$updateLogs = 0;
$deleteLogs = 0;

$today = date('Y-m-d');


foreach ($logs as $log) {

    if (
        date(
            'Y-m-d',
            strtotime($log['created_at'])
        ) === $today
    ) {

        $todayLogs++;

    }


    switch (strtoupper($log['action'])) {

        case 'CREATE':
        case 'INSERT':
            $createLogs++;
            break;

        case 'UPDATE':
            $updateLogs++;
            break;

        case 'DELETE':
            $deleteLogs++;
            break;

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
                    Audit Log
                </h2>

                <p class="text-muted mb-0">
                    Track important activities performed in the system.
                </p>

            </div>

        </div>


        <!-- =================================================
             SUMMARY
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- TOTAL -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Logs
                        </div>

                        <div class="stat-value">
                            <?= number_format($totalLogs) ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- TODAY -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Today
                        </div>

                        <div class="stat-value text-primary">
                            <?= number_format($todayLogs) ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- UPDATES -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Updates
                        </div>

                        <div class="stat-value text-warning">
                            <?= number_format($updateLogs) ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- DELETES -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Deletions
                        </div>

                        <div class="stat-value text-danger">
                            <?= number_format($deleteLogs) ?>
                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             AUDIT TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            System Activity
                        </h5>

                        <small class="text-muted">
                            Showing the latest <?= number_format(count($logs)) ?> activities.
                        </small>

                    </div>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>User</th>

                                <th>Action</th>

                                <th>Module</th>

                                <th>Record</th>

                                <th>Description</th>

                                <th>IP Address</th>

                                <th>Date</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($logs)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center py-5"
                                >

                                    <i class="bi bi-shield-check fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">
                                        No audit activity recorded yet.
                                    </p>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $logs as $index => $log
                            ): ?>

                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?= $index + 1 ?>

                                    </td>


                                    <!-- USER -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $log['user_name']
                                            ) ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            @<?= htmlspecialchars(
                                                $log['username']
                                            ) ?>

                                        </small>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <?php

                                        $action =
                                            strtoupper(
                                                $log['action']
                                            );

                                        ?>


                                        <?php if (
                                            in_array(
                                                $action,
                                                ['CREATE', 'INSERT'],
                                                true
                                            )
                                        ): ?>

                                            <span class="badge bg-success">

                                                <i class="bi bi-plus-circle me-1"></i>

                                                Create

                                            </span>


                                        <?php elseif (
                                            $action === 'UPDATE'
                                        ): ?>

                                            <span class="badge bg-warning text-dark">

                                                <i class="bi bi-pencil me-1"></i>

                                                Update

                                            </span>


                                        <?php elseif (
                                            $action === 'DELETE'
                                        ): ?>

                                            <span class="badge bg-danger">

                                                <i class="bi bi-trash me-1"></i>

                                                Delete

                                            </span>


                                        <?php else: ?>

                                            <span class="badge bg-secondary">

                                                <?= htmlspecialchars(
                                                    $log['action']
                                                ) ?>

                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- MODULE -->

                                    <td>

                                        <?php if (
                                            !empty($log['module'])
                                        ): ?>

                                            <span class="badge bg-light text-dark border">

                                                <?= htmlspecialchars(
                                                    $log['module']
                                                ) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- RECORD -->

                                    <td>

                                        <?php if (
                                            !empty($log['record_id'])
                                        ): ?>

                                            #<?= (int)$log['record_id'] ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- DESCRIPTION -->

                                    <td>

                                        <?php if (
                                            !empty($log['description'])
                                        ): ?>

                                            <?= htmlspecialchars(
                                                $log['description']
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- IP -->

                                    <td>

                                        <code>

                                            <?= htmlspecialchars(
                                                $log['ip_address']
                                                ?? '—'
                                            ) ?>

                                        </code>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <small>

                                            <?= date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $log['created_at']
                                                )
                                            ) ?>

                                        </small>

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
