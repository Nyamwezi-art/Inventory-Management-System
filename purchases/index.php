<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Purchases";


// =====================================================
// GET PURCHASES
// =====================================================

$stmt = $pdo->query("
    SELECT
        p.id,
        p.purchase_no,
        p.total_amount,
        p.paid_amount,
        p.payment_status,
        p.status,
        p.purchase_date,
        s.supplier_name
    FROM purchases p
    LEFT JOIN suppliers s
        ON p.supplier_id = s.id
    ORDER BY p.id DESC
");

$purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalPurchases = count($purchases);

$totalAmount = 0;
$totalPaid = 0;
$totalPending = 0;

foreach ($purchases as $purchase) {

    $totalAmount += (float)$purchase['total_amount'];
    $totalPaid += (float)$purchase['paid_amount'];

}

$totalPending = $totalAmount - $totalPaid;


// =====================================================
// LAYOUT
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

?>

<div class="main-content">

    <main class="content-area">

        <!-- PAGE HEADER -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Purchases
                </h2>

                <p class="text-muted mb-0">
                    Manage stock purchases from suppliers.
                </p>

            </div>

            <a
                href="/inventory_system/purchases/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-plus-lg me-2"></i>

                New Purchase

            </a>

        </div>


        <!-- SUMMARY CARDS -->

        <div class="row g-4 mb-4">

            <!-- TOTAL PURCHASES -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Purchases
                                </div>

                                <div class="stat-value">
                                    <?= $totalPurchases ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-cart-plus"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TOTAL AMOUNT -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Purchased
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format($totalAmount, 2) ?>

                                </div>

                            </div>

                            <div class="stat-card-icon bg-success bg-opacity-10 text-success">

                                <i class="bi bi-cash-stack"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- BALANCE -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Outstanding
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format($totalPending, 2) ?>

                                </div>

                            </div>

                            <div class="stat-card-icon bg-warning bg-opacity-10 text-warning">

                                <i class="bi bi-wallet2"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- PURCHASE TABLE -->

        <div class="card stat-card">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Purchase History
                        </h5>

                        <small class="text-muted">
                            <?= $totalPurchases ?> purchase(s) recorded
                        </small>

                    </div>

                    <a
                        href="/inventory_system/purchases/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-plus-lg me-1"></i>

                        New Purchase

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Purchase No.</th>

                                <th>Supplier</th>

                                <th>Total</th>

                                <th>Paid</th>

                                <th>Payment</th>

                                <th>Status</th>

                                <th>Date</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (empty($purchases)): ?>

                            <tr>

                                <td
                                    colspan="9"
                                    class="text-center py-5"
                                >

                                    <i class="bi bi-cart-x fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">

                                        No purchases recorded yet.

                                    </p>

                                    <a
                                        href="/inventory_system/purchases/create.php"
                                        class="btn btn-primary btn-sm mt-3"
                                    >

                                        <i class="bi bi-plus-lg me-1"></i>

                                        Create First Purchase

                                    </a>

                                </td>

                            </tr>

                        <?php else: ?>


                            <?php foreach ($purchases as $index => $purchase): ?>

                                <tr>

                                    <!-- NUMBER -->

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <!-- PURCHASE NUMBER -->

                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= htmlspecialchars(
                                                $purchase['purchase_no']
                                            ) ?>

                                        </span>

                                    </td>


                                    <!-- SUPPLIER -->

                                    <td>

                                        <?php if (!empty($purchase['supplier_name'])): ?>

                                            <?= htmlspecialchars(
                                                $purchase['supplier_name']
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                No Supplier
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- TOTAL -->

                                    <td>

                                        <strong>

                                            KES
                                            <?= number_format(
                                                (float)$purchase['total_amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- PAID -->

                                    <td>

                                        KES
                                        <?= number_format(
                                            (float)$purchase['paid_amount'],
                                            2
                                        ) ?>

                                    </td>


                                    <!-- PAYMENT STATUS -->

                                    <td>

                                        <?php

                                        $paymentStatus =
                                            $purchase['payment_status'];

                                        if ($paymentStatus === 'Paid'):

                                        ?>

                                            <span class="badge bg-success">
                                                Paid
                                            </span>

                                        <?php elseif ($paymentStatus === 'Partial'): ?>

                                            <span class="badge bg-warning text-dark">
                                                Partial
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-danger">
                                                Pending
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- PURCHASE STATUS -->

                                    <td>

                                        <?php

                                        $status =
                                            $purchase['status'];

                                        if ($status === 'Received'):

                                        ?>

                                            <span class="badge bg-success">
                                                Received
                                            </span>

                                        <?php elseif (
                                            $status === 'Partially Received'
                                        ): ?>

                                            <span class="badge bg-warning text-dark">
                                                Partially Received
                                            </span>

                                        <?php elseif (
                                            $status === 'Cancelled'
                                        ): ?>

                                            <span class="badge bg-danger">
                                                Cancelled
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Pending
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $purchase['purchase_date']
                                                )
                                            )
                                        ) ?>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <a
                                            href="/inventory_system/purchases/view.php?id=<?= (int)$purchase['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                            title="View Purchase"
                                        >

                                            <i class="bi bi-eye"></i>

                                        </a>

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


<?php

require_once __DIR__ . '/../includes/footer.php';

?>