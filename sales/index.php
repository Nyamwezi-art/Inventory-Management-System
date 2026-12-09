<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Sales History";


// =====================================================
// GET SALES
// =====================================================

$stmt = $pdo->query("
    SELECT
        s.id,
        s.invoice_number,
        s.total_amount,
        s.payment_method,
        s.created_at,
        c.customer_name
    FROM sales s
    LEFT JOIN customers c
        ON s.customer_id = c.id
    ORDER BY s.id DESC
");

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalSales = count($sales);

$totalRevenue = 0;

foreach ($sales as $sale) {

    $totalRevenue += (float)$sale['total_amount'];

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
                    Sales History
                </h2>

                <p class="text-muted mb-0">
                    View and manage completed sales.
                </p>

            </div>


            <a
                href="/inventory_system/sales/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-plus-lg me-2"></i>

                New Sale

            </a>

        </div>


        <!-- =================================================
             SUCCESS MESSAGE
             ================================================= -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                Sale completed successfully.

                <?php if (!empty($_GET['invoice'])): ?>

                    Invoice:

                    <strong>
                        <?= htmlspecialchars($_GET['invoice']) ?>
                    </strong>

                <?php endif; ?>


                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- TOTAL SALES -->

            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Sales
                                </div>

                                <div class="stat-value">
                                    <?= $totalSales ?>
                                </div>

                            </div>


                            <div
                                class="stat-card-icon bg-primary bg-opacity-10 text-primary"
                            >

                                <i class="bi bi-receipt"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TOTAL REVENUE -->

            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Revenue
                                </div>

                                <div class="stat-value">
                                    KES
                                    <?= number_format($totalRevenue, 2) ?>
                                </div>

                            </div>


                            <div
                                class="stat-card-icon bg-success bg-opacity-10 text-success"
                            >

                                <i class="bi bi-cash-stack"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             SALES TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div
                    class="d-flex justify-content-between align-items-center mb-3"
                >

                    <div>

                        <h5 class="fw-bold mb-1">
                            Sales List
                        </h5>

                        <small class="text-muted">
                            <?= $totalSales ?> sale(s) recorded
                        </small>

                    </div>


                    <a
                        href="/inventory_system/sales/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-plus-lg me-1"></i>

                        New Sale

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Invoice</th>

                                <th>Customer</th>

                                <th>Total</th>

                                <th>Payment</th>

                                <th>Date</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($sales)): ?>

                                <tr>

                                    <td
                                        colspan="6"
                                        class="text-center py-5"
                                    >

                                        <i
                                            class="bi bi-receipt fs-1 text-muted"
                                        ></i>

                                        <p class="text-muted mt-3 mb-0">

                                            No sales recorded yet.

                                        </p>


                                        <a
                                            href="/inventory_system/sales/create.php"
                                            class="btn btn-primary btn-sm mt-3"
                                        >

                                            <i class="bi bi-plus-lg me-1"></i>

                                            Create First Sale

                                        </a>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($sales as $index => $sale): ?>

                                    <tr>


                                        <!-- NUMBER -->

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>


                                        <!-- INVOICE -->

                                        <td>

                                            <span
                                                class="badge bg-light text-dark border"
                                            >

                                                <?= htmlspecialchars(
                                                    $sale['invoice_number']
                                                ) ?>

                                            </span>

                                        </td>


                                        <!-- CUSTOMER -->

                                        <td>

                                            <?php if (
                                                !empty($sale['customer_name'])
                                            ): ?>

                                                <?= htmlspecialchars(
                                                    $sale['customer_name']
                                                ) ?>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    Walk-in Customer
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- TOTAL -->

                                        <td>

                                            <strong>

                                                KES
                                                <?= number_format(
                                                    (float)$sale['total_amount'],
                                                    2
                                                ) ?>

                                            </strong>

                                        </td>


                                        <!-- PAYMENT -->

                                        <td>

                                            <?php if (
                                                $sale['payment_method'] === 'M-Pesa'
                                            ): ?>

                                                <span class="badge bg-success">
                                                    M-Pesa
                                                </span>

                                            <?php elseif (
                                                $sale['payment_method'] === 'Card'
                                            ): ?>

                                                <span class="badge bg-primary">
                                                    Card
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-secondary">
                                                    Cash
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- DATE -->

                                        <td>

                                            <?= htmlspecialchars(
                                                date(
                                                    'd M Y, H:i',
                                                    strtotime(
                                                        $sale['created_at']
                                                    )
                                                )
                                            ) ?>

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