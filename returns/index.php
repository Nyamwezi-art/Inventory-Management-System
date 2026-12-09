```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Returns";


// =====================================================
// GET RETURNS
// =====================================================

$stmt = $pdo->query("
    SELECT
        r.id,
        r.return_no,
        r.return_type,
        r.sale_id,
        r.purchase_id,
        r.customer_id,
        r.supplier_id,
        r.total_amount,
        r.reason,
        r.return_date,
        r.status,
        r.user_id,

        c.customer_name,
        s.supplier_name

    FROM returns r

    LEFT JOIN customers c
        ON c.id = r.customer_id

    LEFT JOIN suppliers s
        ON s.id = r.supplier_id

    ORDER BY r.id DESC
");

$returns = $stmt->fetchAll(PDO::FETCH_ASSOC);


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
                    Returns
                </h2>

                <p class="text-muted mb-0">
                    Manage customer and supplier returns.
                </p>

            </div>


            <a
                href="/inventory_system/returns/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-arrow-return-left me-2"></i>

                New Return

            </a>

        </div>


        <!-- =================================================
             RETURNS CARD
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if (isset($_GET['success'])): ?>

                    <div class="alert alert-success">

                        <i class="bi bi-check-circle me-2"></i>

                        Return processed successfully.

                    </div>

                <?php endif; ?>


                <?php if (empty($returns)): ?>

                    <div class="text-center py-5">

                        <i
                            class="bi bi-arrow-return-left fs-1 text-muted"
                        ></i>

                        <h5 class="mt-3">
                            No returns found
                        </h5>

                        <p class="text-muted">
                            No customer or supplier returns have been recorded yet.
                        </p>

                        <a
                            href="/inventory_system/returns/create.php"
                            class="btn btn-primary"
                        >
                            Create First Return
                        </a>

                    </div>

                <?php else: ?>


                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>#</th>

                                    <th>Return No.</th>

                                    <th>Type</th>

                                    <th>Customer / Supplier</th>

                                    <th>Amount</th>

                                    <th>Status</th>

                                    <th>Date</th>

                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php foreach ($returns as $return): ?>

                                    <tr>

                                        <!-- NUMBER -->

                                        <td>
                                            <?= (int)$return['id'] ?>
                                        </td>


                                        <!-- RETURN NUMBER -->

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $return['return_no']
                                                ) ?>
                                            </strong>

                                        </td>


                                        <!-- TYPE -->

                                        <td>

                                            <?php if (
                                                $return['return_type']
                                                === 'Customer Return'
                                            ): ?>

                                                <span class="badge bg-warning text-dark">

                                                    <i class="bi bi-person me-1"></i>

                                                    Customer Return

                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-info">

                                                    <i class="bi bi-truck me-1"></i>

                                                    Supplier Return

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- CUSTOMER / SUPPLIER -->

                                        <td>

                                            <?php if (
                                                $return['return_type']
                                                === 'Customer Return'
                                            ): ?>

                                                <?= htmlspecialchars(
                                                    $return['customer_name']
                                                    ?? 'Walk-in Customer'
                                                ) ?>

                                            <?php else: ?>

                                                <?= htmlspecialchars(
                                                    $return['supplier_name']
                                                    ?? 'Unknown Supplier'
                                                ) ?>

                                            <?php endif; ?>

                                        </td>


                                        <!-- AMOUNT -->

                                        <td>

                                            <strong>

                                                KES
                                                <?= number_format(
                                                    (float)$return['total_amount'],
                                                    2
                                                ) ?>

                                            </strong>

                                        </td>


                                        <!-- STATUS -->

                                        <td>

                                            <?php

                                            $status = $return['status'];

                                            if ($status === 'Completed') {

                                                $badge = 'bg-success';

                                            } elseif ($status === 'Pending') {

                                                $badge = 'bg-warning text-dark';

                                            } else {

                                                $badge = 'bg-danger';

                                            }

                                            ?>

                                            <span class="badge <?= $badge ?>">

                                                <?= htmlspecialchars($status) ?>

                                            </span>

                                        </td>


                                        <!-- DATE -->

                                        <td>

                                            <?= date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $return['return_date']
                                                )
                                            ) ?>

                                        </td>


                                        <!-- ACTION -->

                                        <td>

                                            <a
                                                href="/inventory_system/returns/view.php?id=<?= (int)$return['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                            >

                                                <i class="bi bi-eye"></i>

                                                View

                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>


            </div>

        </div>


    </main>

</div>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>
```
