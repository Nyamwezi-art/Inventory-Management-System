<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Returns Report";

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate   = $_GET['to_date'] ?? date('Y-m-d');


// =====================================================
// RETURNS SUMMARY
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_returns,
        COALESCE(SUM(total_amount), 0) AS total_amount
    FROM returns
    WHERE status = 'Completed'
      AND DATE(return_date) BETWEEN ? AND ?
");

$stmt->execute([
    $fromDate,
    $toDate
]);

$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$totalReturns = (int)($summary['total_returns'] ?? 0);
$totalAmount  = (float)($summary['total_amount'] ?? 0);


// =====================================================
// RETURNS
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        r.id,
        r.return_no,
        r.return_type,
        r.sale_id,
        r.purchase_id,
        r.total_amount,
        r.reason,
        r.return_date,
        r.status,
        COALESCE(
            c.customer_name,
            'Walk-in Customer'
        ) AS customer_name,
        s.invoice_number
    FROM returns r

    LEFT JOIN customers c
        ON r.customer_id = c.id

    LEFT JOIN sales s
        ON r.sale_id = s.id

    WHERE r.status = 'Completed'
      AND DATE(r.return_date) BETWEEN ? AND ?

    ORDER BY r.return_date DESC, r.id DESC
");

$stmt->execute([
    $fromDate,
    $toDate
]);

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


        <!-- HEADER -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Returns Report
                </h2>

                <p class="text-muted mb-0">
                    View completed product returns for a selected period.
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
                            Total Returns
                        </div>

                        <div class="stat-value">

                            <?= number_format(
                                $totalReturns
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Return Value
                        </div>

                        <div class="stat-value text-danger">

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


        <!-- RETURNS TABLE -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Return Transactions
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
                                <th>Return No.</th>
                                <th>Type</th>
                                <th>Customer</th>
                                <th>Invoice</th>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Date</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($returns)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center py-5"
                                >

                                    <i class="bi bi-arrow-return-left fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">

                                        No returns found
                                        for this period.

                                    </p>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $returns as $index => $return
                            ): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $return['return_no']
                                            ) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= htmlspecialchars(
                                                $return['return_type']
                                            ) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $return['customer_name']
                                        ) ?>

                                    </td>


                                    <td>

                                        <?php if (
                                            !empty(
                                                $return['invoice_number']
                                            )
                                        ): ?>

                                            <?= htmlspecialchars(
                                                $return['invoice_number']
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <strong class="text-danger">

                                            KES
                                            <?= number_format(
                                                (float)$return['total_amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $return['reason']
                                            ?? '—'
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $return['return_date']
                                                )
                                            )
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>


                            <tr class="table-light">

                                <td
                                    colspan="5"
                                    class="text-end fw-bold"
                                >
                                    TOTAL
                                </td>

                                <td class="fw-bold text-danger">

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