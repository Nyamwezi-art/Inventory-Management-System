<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Sales Report";

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate   = $_GET['to_date'] ?? date('Y-m-d');


// =====================================================
// SALES SUMMARY
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_sales,
        COALESCE(SUM(total_amount), 0) AS total_amount
    FROM sales
    WHERE status = 'Completed'
      AND DATE(sale_date) BETWEEN ? AND ?
");

$stmt->execute([
    $fromDate,
    $toDate
]);

$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$totalSales  = (int)($summary['total_sales'] ?? 0);
$totalAmount = (float)($summary['total_amount'] ?? 0);


// =====================================================
// SALES
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        s.id,
        s.invoice_number,
        s.total_amount,
        s.sale_date,
        s.payment_method,
        COALESCE(
            c.customer_name,
            'Walk-in Customer'
        ) AS customer_name
    FROM sales s

    LEFT JOIN customers c
        ON s.customer_id = c.id

    WHERE s.status = 'Completed'
      AND DATE(s.sale_date) BETWEEN ? AND ?

    ORDER BY s.sale_date DESC, s.id DESC
");

$stmt->execute([
    $fromDate,
    $toDate
]);

$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// LAYOUT
// =====================================================

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

?>

<div class="main-content">

    <main class="content-area">


        <!-- HEADER -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Sales Report
                </h2>

                <p class="text-muted mb-0">
                    View completed sales for a selected period.
                </p>

            </div>


            <button
                onclick="window.print()"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-printer me-2"></i>

                Print Report

            </button>

        </div>


        <!-- DATE FILTER -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <form
                    method="GET"
                    class="row g-3 align-items-end"
                >

                    <div class="col-md-4">

                        <label
                            for="from_date"
                            class="form-label fw-semibold"
                        >
                            From Date
                        </label>

                        <input
                            type="date"
                            name="from_date"
                            id="from_date"
                            class="form-control"
                            value="<?= htmlspecialchars($fromDate) ?>"
                            required
                        >

                    </div>


                    <div class="col-md-4">

                        <label
                            for="to_date"
                            class="form-label fw-semibold"
                        >
                            To Date
                        </label>

                        <input
                            type="date"
                            name="to_date"
                            id="to_date"
                            class="form-control"
                            value="<?= htmlspecialchars($toDate) ?>"
                            required
                        >

                    </div>


                    <div class="col-md-4">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >

                            <i class="bi bi-search me-2"></i>

                            Generate Report

                        </button>

                    </div>

                </form>

            </div>

        </div>


        <!-- SUMMARY -->

        <div class="row g-4 mb-4">


            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Sales
                        </div>

                        <div class="stat-value">

                            <?= number_format(
                                $totalSales
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Sales Amount
                        </div>

                        <div class="stat-value text-success">

                            KES
                            <?= number_format(
                                $totalAmount,
                                2
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- SALES TABLE -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Sales Transactions
                        </h5>

                        <small class="text-muted">

                            <?= htmlspecialchars($fromDate) ?>

                            to

                            <?= htmlspecialchars($toDate) ?>

                        </small>

                    </div>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Amount</th>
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

                                    <i class="bi bi-receipt fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">

                                        No sales found
                                        for this period.

                                    </p>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $sales as $index => $sale
                            ): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $sale['invoice_number']
                                            ) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $sale['customer_name']
                                        ) ?>

                                    </td>


                                    <td>

                                        <strong class="text-success">

                                            KES
                                            <?= number_format(
                                                (float)$sale['total_amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= htmlspecialchars(
                                                $sale['payment_method']
                                                ?? 'Cash'
                                            ) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $sale['sale_date']
                                                )
                                            )
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>


                            <tr class="table-light">

                                <td
                                    colspan="3"
                                    class="text-end fw-bold"
                                >
                                    TOTAL
                                </td>

                                <td class="fw-bold text-success">

                                    KES
                                    <?= number_format(
                                        $totalAmount,
                                        2
                                    ) ?>

                                </td>

                                <td colspan="2"></td>

                            </tr>


                        <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </div>

        </div>


    </main>

</div>


<style>

@media print {

    .sidebar,
    .navbar,
    .btn,
    form {
        display: none !important;
    }

    .main-content {
        margin-left: 0 !important;
        width: 100% !important;
    }

    .content-area {
        padding: 20px !important;
    }

    .card {
        border: none !important;
        box-shadow: none !important;
    }

}

</style>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>