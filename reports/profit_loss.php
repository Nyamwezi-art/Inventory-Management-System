<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Profit & Loss";


// =====================================================
// DATE FILTER
// =====================================================

$period = $_GET['period'] ?? 'month';

$today = date('Y-m-d');

switch ($period) {

    case 'today':

        $startDate = $today;
        $endDate = $today;

        break;


    case 'week':

        $startDate = date(
            'Y-m-d',
            strtotime('monday this week')
        );

        $endDate = $today;

        break;


    case 'month':

        $startDate = date('Y-m-01');
        $endDate = $today;

        break;


    case 'custom':

        $startDate = $_GET['start_date'] ?? $today;
        $endDate = $_GET['end_date'] ?? $today;

        break;


    default:

        $period = 'month';

        $startDate = date('Y-m-01');
        $endDate = $today;

        break;
}


// =====================================================
// VALIDATE DATES
// =====================================================

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-01');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = $today;
}


// =====================================================
// REVENUE
// =====================================================

$revenue = 0;

$salesCount = 0;

try {

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS sales_count,
            COALESCE(SUM(total_amount), 0) AS revenue
        FROM sales
        WHERE DATE(sale_date) BETWEEN ? AND ?
          AND status = 'Completed'
    ");

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $salesSummary = $stmt->fetch(PDO::FETCH_ASSOC);

    $revenue = (float)(
        $salesSummary['revenue'] ?? 0
    );

    $salesCount = (int)(
        $salesSummary['sales_count'] ?? 0
    );

} catch (Throwable $e) {

    $revenue = 0;
    $salesCount = 0;

}


// =====================================================
// COST OF GOODS SOLD
// =====================================================

$cogs = 0;

try {

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(
                SUM(
                    si.buying_price * si.quantity
                ),
                0
            ) AS cogs
        FROM sales_items si

        INNER JOIN sales s
            ON s.id = si.sale_id

        WHERE DATE(s.sale_date) BETWEEN ? AND ?

          AND s.status = 'Completed'
    ");

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $cogs = (float)(
        $stmt->fetchColumn() ?? 0
    );

} catch (Throwable $e) {

    $cogs = 0;

}


// =====================================================
// GROSS PROFIT
// =====================================================

$grossProfit =
    $revenue -
    $cogs;


// =====================================================
// EXPENSES
// =====================================================

$expenses = 0;

$expenseCount = 0;

try {

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS expense_count,
            COALESCE(SUM(amount), 0) AS expenses
        FROM expenses
        WHERE DATE(expense_date) BETWEEN ? AND ?
    ");

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $expenseSummary =
        $stmt->fetch(PDO::FETCH_ASSOC);

    $expenses = (float)(
        $expenseSummary['expenses'] ?? 0
    );

    $expenseCount = (int)(
        $expenseSummary['expense_count'] ?? 0
    );

} catch (Throwable $e) {

    $expenses = 0;
    $expenseCount = 0;

}


// =====================================================
// NET PROFIT
// =====================================================

$netProfit =
    $grossProfit -
    $expenses;


// =====================================================
// MARGINS
// =====================================================

$grossMargin = 0;

$netMargin = 0;

if ($revenue > 0) {

    $grossMargin =
        ($grossProfit / $revenue) * 100;

    $netMargin =
        ($netProfit / $revenue) * 100;
}


// =====================================================
// EXPENSE BREAKDOWN
// =====================================================

$expenseBreakdown = [];

try {

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(
                ec.category_name,
                'Uncategorized'
            ) AS category_name,

            COUNT(e.id) AS expense_count,

            COALESCE(
                SUM(e.amount),
                0
            ) AS total_amount

        FROM expenses e

        LEFT JOIN expense_categories ec
            ON ec.id = e.expense_category_id

        WHERE DATE(e.expense_date)
              BETWEEN ? AND ?

        GROUP BY e.expense_category_id,
                 ec.category_name

        ORDER BY total_amount DESC
    ");

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $expenseBreakdown =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    $expenseBreakdown = [];

}


// =====================================================
// RECENT SALES FOR PERIOD
// =====================================================

$recentSales = [];

try {

    $stmt = $pdo->prepare("
        SELECT
            id,
            invoice_number,
            customer_name,
            total_amount,
            sale_date
        FROM sales
        WHERE DATE(sale_date) BETWEEN ? AND ?
          AND status = 'Completed'
        ORDER BY sale_date DESC
        LIMIT 10
    ");

    $stmt->execute([
        $startDate,
        $endDate
    ]);

    $recentSales =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    $recentSales = [];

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
                    Profit & Loss
                </h2>

                <p class="text-muted mb-0">
                    Analyse revenue, cost of goods, expenses and profit.
                </p>

            </div>


            <button
                type="button"
                class="btn btn-outline-secondary"
                onclick="window.print()"
            >

                <i class="bi bi-printer me-2"></i>

                Print Report

            </button>

        </div>


        <!-- =================================================
             DATE FILTER
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <form
                    method="GET"
                    class="row g-3 align-items-end"
                >


                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Report Period
                        </label>

                        <select
                            name="period"
                            id="period"
                            class="form-select"
                            onchange="toggleCustomDates()"
                        >

                            <option
                                value="today"
                                <?= $period === 'today'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Today
                            </option>

                            <option
                                value="week"
                                <?= $period === 'week'
                                    ? 'selected'
                                    : '' ?>
                            >
                                This Week
                            </option>

                            <option
                                value="month"
                                <?= $period === 'month'
                                    ? 'selected'
                                    : '' ?>
                            >
                                This Month
                            </option>

                            <option
                                value="custom"
                                <?= $period === 'custom'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Custom Range
                            </option>

                        </select>

                    </div>


                    <div
                        class="col-md-3"
                        id="startDateBox"
                    >

                        <label class="form-label fw-semibold">
                            Start Date
                        </label>

                        <input
                            type="date"
                            name="start_date"
                            class="form-control"
                            value="<?= htmlspecialchars($startDate) ?>"
                        >

                    </div>


                    <div
                        class="col-md-3"
                        id="endDateBox"
                    >

                        <label class="form-label fw-semibold">
                            End Date
                        </label>

                        <input
                            type="date"
                            name="end_date"
                            class="form-control"
                            value="<?= htmlspecialchars($endDate) ?>"
                        >

                    </div>


                    <div class="col-md-2">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >

                            <i class="bi bi-bar-chart me-2"></i>

                            Generate

                        </button>

                    </div>


                </form>

            </div>

        </div>


        <!-- =================================================
             PERIOD
             ================================================= -->

        <div class="alert alert-light border mb-4">

            <i class="bi bi-calendar3 me-2"></i>

            Showing results from

            <strong>
                <?= date(
                    'd M Y',
                    strtotime($startDate)
                ) ?>
            </strong>

            to

            <strong>
                <?= date(
                    'd M Y',
                    strtotime($endDate)
                ) ?>
            </strong>

        </div>


        <!-- =================================================
             FINANCIAL SUMMARY
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- REVENUE -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Revenue
                        </div>

                        <div class="stat-value text-primary">

                            KES
                            <?= number_format(
                                $revenue,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= number_format($salesCount) ?>
                            completed sale(s)

                        </small>

                    </div>

                </div>

            </div>


            <!-- COGS -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Cost of Goods Sold
                        </div>

                        <div class="stat-value text-danger">

                            KES
                            <?= number_format(
                                $cogs,
                                2
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- GROSS PROFIT -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Gross Profit
                        </div>

                        <div class="stat-value text-success">

                            KES
                            <?= number_format(
                                $grossProfit,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= number_format(
                                $grossMargin,
                                1
                            ) ?>% margin

                        </small>

                    </div>

                </div>

            </div>


            <!-- NET PROFIT -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Net Profit
                        </div>

                        <div class="stat-value <?= $netProfit >= 0
                            ? 'text-success'
                            : 'text-danger' ?>">

                            KES
                            <?= number_format(
                                $netProfit,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= number_format(
                                $netMargin,
                                1
                            ) ?>% net margin

                        </small>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             PROFIT CALCULATION
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <h5 class="fw-bold mb-4">

                    <i class="bi bi-calculator me-2"></i>

                    Profit Calculation

                </h5>


                <div class="row">


                    <div class="col-md-3">

                        <div class="text-muted">
                            Revenue
                        </div>

                        <h4 class="fw-bold">

                            KES
                            <?= number_format(
                                $revenue,
                                2
                            ) ?>

                        </h4>

                    </div>


                    <div class="col-md-1 text-center fs-3">
                        −
                    </div>


                    <div class="col-md-3">

                        <div class="text-muted">
                            Cost of Goods Sold
                        </div>

                        <h4 class="fw-bold text-danger">

                            KES
                            <?= number_format(
                                $cogs,
                                2
                            ) ?>

                        </h4>

                    </div>


                    <div class="col-md-1 text-center fs-3">
                        =
                    </div>


                    <div class="col-md-4">

                        <div class="text-muted">
                            Gross Profit
                        </div>

                        <h4 class="fw-bold text-success">

                            KES
                            <?= number_format(
                                $grossProfit,
                                2
                            ) ?>

                        </h4>

                    </div>

                </div>


                <hr class="my-4">


                <div class="row">


                    <div class="col-md-3">

                        <div class="text-muted">
                            Gross Profit
                        </div>

                        <h4 class="fw-bold">

                            KES
                            <?= number_format(
                                $grossProfit,
                                2
                            ) ?>

                        </h4>

                    </div>


                    <div class="col-md-1 text-center fs-3">
                        −
                    </div>


                    <div class="col-md-3">

                        <div class="text-muted">
                            Operating Expenses
                        </div>

                        <h4 class="fw-bold text-danger">

                            KES
                            <?= number_format(
                                $expenses,
                                2
                            ) ?>

                        </h4>

                    </div>


                    <div class="col-md-1 text-center fs-3">
                        =
                    </div>


                    <div class="col-md-4">

                        <div class="text-muted">
                            Net Profit
                        </div>

                        <h4 class="fw-bold <?= $netProfit >= 0
                            ? 'text-success'
                            : 'text-danger' ?>">

                            KES
                            <?= number_format(
                                $netProfit,
                                2
                            ) ?>

                        </h4>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             EXPENSE BREAKDOWN
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Expense Breakdown
                        </h5>

                        <small class="text-muted">
                            <?= number_format($expenseCount) ?>
                            expense record(s)
                        </small>

                    </div>

                    <strong class="text-danger">

                        KES
                        <?= number_format(
                            $expenses,
                            2
                        ) ?>

                    </strong>

                </div>


                <?php if (empty($expenseBreakdown)): ?>

                    <div class="text-center text-muted py-4">

                        <i class="bi bi-receipt fs-1"></i>

                        <p class="mt-2 mb-0">
                            No expenses recorded for this period.
                        </p>

                    </div>

                <?php else: ?>


                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>
                                        Category
                                    </th>

                                    <th>
                                        Transactions
                                    </th>

                                    <th class="text-end">
                                        Amount
                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php foreach (
                                $expenseBreakdown
                                as $expense
                            ): ?>

                                <tr>

                                    <td>

                                        <strong>
                                            <?= htmlspecialchars(
                                                $expense['category_name']
                                            ) ?>
                                        </strong>

                                    </td>

                                    <td>

                                        <?= number_format(
                                            (int)$expense['expense_count']
                                        ) ?>

                                    </td>

                                    <td class="text-end text-danger fw-bold">

                                        KES
                                        <?= number_format(
                                            (float)$expense['total_amount'],
                                            2
                                        ) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <!-- =================================================
             RECENT SALES
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">

                <h5 class="fw-bold mb-1">
                    Sales Included in Report
                </h5>

                <small class="text-muted">
                    Recent completed sales within the selected period.
                </small>


                <div class="table-responsive mt-3">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>
                                    Invoice
                                </th>

                                <th>
                                    Customer
                                </th>

                                <th>
                                    Date
                                </th>

                                <th class="text-end">
                                    Amount
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (empty($recentSales)): ?>

                            <tr>

                                <td
                                    colspan="4"
                                    class="text-center text-muted py-4"
                                >

                                    No completed sales found.

                                </td>

                            </tr>

                        <?php else: ?>


                            <?php foreach (
                                $recentSales
                                as $sale
                            ): ?>

                                <tr>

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
                                            ?: 'Walk-in Customer'
                                        ) ?>

                                    </td>


                                    <td>

                                        <small>

                                            <?= date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $sale['sale_date']
                                                )
                                            ) ?>

                                        </small>

                                    </td>


                                    <td class="text-end fw-bold">

                                        KES
                                        <?= number_format(
                                            (float)$sale['total_amount'],
                                            2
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


<script>

function toggleCustomDates() {

    const period =
        document.getElementById('period').value;

    const startBox =
        document.getElementById('startDateBox');

    const endBox =
        document.getElementById('endDateBox');


    if (period === 'custom') {

        startBox.style.display = 'block';
        endBox.style.display = 'block';

    } else {

        startBox.style.display = 'none';
        endBox.style.display = 'none';

    }

}


document.addEventListener(
    'DOMContentLoaded',
    toggleCustomDates
);

</script>


<style>

@media print {

    .sidebar,
    .top-navbar,
    .btn,
    form {
        display: none !important;
    }

    .main-content {
        margin: 0 !important;
        padding: 0 !important;
    }

    .content-area {
        padding: 20px !important;
    }

    .card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }

}

</style>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>