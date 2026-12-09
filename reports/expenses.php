<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Expense Report";

$fromDate = $_GET['from_date'] ?? date('Y-m-01');
$toDate   = $_GET['to_date'] ?? date('Y-m-d');


// =====================================================
// SUMMARY
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_expenses,
        COALESCE(SUM(amount), 0) AS total_amount
    FROM expenses
    WHERE DATE(expense_date) BETWEEN ? AND ?
");

$stmt->execute([
    $fromDate,
    $toDate
]);

$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$totalExpenses = (int)($summary['total_expenses'] ?? 0);
$totalAmount   = (float)($summary['total_amount'] ?? 0);


// =====================================================
// EXPENSES
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        e.id,
        e.description,
        e.amount,
        e.payment_method,
        e.expense_date,
        e.notes,
        COALESCE(
            ec.category_name,
            'Uncategorized'
        ) AS category_name
    FROM expenses e

    LEFT JOIN expense_categories ec
        ON e.expense_category_id = ec.id

    WHERE DATE(e.expense_date) BETWEEN ? AND ?

    ORDER BY e.expense_date DESC, e.id DESC
");

$stmt->execute([
    $fromDate,
    $toDate
]);

$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);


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
                    Expense Report
                </h2>

                <p class="text-muted mb-0">
                    View business expenses for a selected period.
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
                            Total Expenses
                        </div>

                        <div class="stat-value">
                            <?= number_format($totalExpenses) ?>
                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Expense Amount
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


        <!-- EXPENSE TABLE -->

        <div class="card stat-card">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Expense Transactions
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
                                <th>Description</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Date</th>
                                <th>Notes</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($expenses)): ?>

                            <tr>

                                <td
                                    colspan="7"
                                    class="text-center py-5"
                                >

                                    <i class="bi bi-wallet fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">

                                        No expenses found
                                        for this period.

                                    </p>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $expenses as $index => $expense
                            ): ?>

                                <tr>

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $expense['description']
                                            ) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= htmlspecialchars(
                                                $expense['category_name']
                                            ) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <strong class="text-danger">

                                            KES
                                            <?= number_format(
                                                (float)$expense['amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            $expense['payment_method']
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $expense['expense_date']
                                                )
                                            )
                                        ) ?>

                                    </td>


                                    <td>

                                        <?php if (
                                            !empty($expense['notes'])
                                        ): ?>

                                            <?= htmlspecialchars(
                                                $expense['notes']
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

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

                                <td class="fw-bold text-danger">

                                    KES
                                    <?= number_format(
                                        $totalAmount,
                                        2
                                    ) ?>

                                </td>

                                <td colspan="3"></td>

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