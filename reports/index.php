```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Reports";


// =====================================================
// DATE FILTER
// =====================================================

$fromDate = $_GET['from'] ?? date('Y-m-01');
$toDate   = $_GET['to'] ?? date('Y-m-d');


// =====================================================
// SUMMARY DATA
// =====================================================

try {

    // -------------------------------------------------
    // SALES
    // -------------------------------------------------

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_sales,
            COALESCE(SUM(total_amount), 0) AS sales_amount
        FROM sales
        WHERE status = 'Completed'
          AND DATE(sale_date) BETWEEN ? AND ?
    ");

    $stmt->execute([
        $fromDate,
        $toDate
    ]);

    $salesSummary = $stmt->fetch(PDO::FETCH_ASSOC);


    // -------------------------------------------------
    // RETURNS
    // -------------------------------------------------

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_returns,
            COALESCE(SUM(total_amount), 0) AS return_amount
        FROM returns
        WHERE status = 'Completed'
          AND DATE(return_date) BETWEEN ? AND ?
    ");

    $stmt->execute([
        $fromDate,
        $toDate
    ]);

    $returnSummary = $stmt->fetch(PDO::FETCH_ASSOC);


    // -------------------------------------------------
    // EXPENSES
    // -------------------------------------------------

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_expenses,
            COALESCE(SUM(amount), 0) AS expense_amount
        FROM expenses
        WHERE DATE(expense_date) BETWEEN ? AND ?
    ");

    $stmt->execute([
        $fromDate,
        $toDate
    ]);

    $expenseSummary = $stmt->fetch(PDO::FETCH_ASSOC);


    // -------------------------------------------------
    // PURCHASES
    // -------------------------------------------------

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_purchases,
            COALESCE(SUM(total_amount), 0) AS purchase_amount
        FROM purchases
        WHERE DATE(purchase_date) BETWEEN ? AND ?
    ");

    $stmt->execute([
        $fromDate,
        $toDate
    ]);

    $purchaseSummary = $stmt->fetch(PDO::FETCH_ASSOC);


    // -------------------------------------------------
    // STOCK VALUE
    // -------------------------------------------------

    $stmt = $pdo->query("
        SELECT
            COALESCE(
                SUM(quantity * buying_price),
                0
            )
        FROM products
    ");

    $stockValue = (float)$stmt->fetchColumn();


    // -------------------------------------------------
    // LOW STOCK
    // -------------------------------------------------

    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM products
        WHERE quantity <= 5
    ");

    $lowStock = (int)$stmt->fetchColumn();


    // -------------------------------------------------
    // SALES LIST
    // -------------------------------------------------

    $stmt = $pdo->prepare("
        SELECT
            s.id,
            s.invoice_number,
            s.total_amount,
            s.sale_date,
            COALESCE(
                c.customer_name,
                'Walk-in Customer'
            ) AS customer_name
        FROM sales s
        LEFT JOIN customers c
            ON s.customer_id = c.id
        WHERE s.status = 'Completed'
          AND DATE(s.sale_date) BETWEEN ? AND ?
        ORDER BY s.sale_date DESC
        LIMIT 20
    ");

    $stmt->execute([
        $fromDate,
        $toDate
    ]);

    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // -------------------------------------------------
    // EXPENSE LIST
    // -------------------------------------------------

    $stmt = $pdo->prepare("
        SELECT
            e.id,
            e.description,
            e.amount,
            e.payment_method,
            e.expense_date,
            ec.category_name
        FROM expenses e
        LEFT JOIN expense_categories ec
            ON e.expense_category_id = ec.id
        WHERE DATE(e.expense_date) BETWEEN ? AND ?
        ORDER BY e.expense_date DESC
        LIMIT 20
    ");

    $stmt->execute([
        $fromDate,
        $toDate
    ]);

    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // -------------------------------------------------
    // LOW STOCK PRODUCTS
    // -------------------------------------------------

    $stmt = $pdo->query("
        SELECT
            product_code,
            product_name,
            quantity,
            buying_price
        FROM products
        WHERE quantity <= 5
        ORDER BY quantity ASC, product_name ASC
        LIMIT 20
    ");

    $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    die(
        "Reports database error: "
        . htmlspecialchars($e->getMessage())
    );

}


// =====================================================
// CALCULATIONS
// =====================================================

$salesAmount =
    (float)($salesSummary['sales_amount'] ?? 0);

$returnAmount =
    (float)($returnSummary['return_amount'] ?? 0);

$expenseAmount =
    (float)($expenseSummary['expense_amount'] ?? 0);

$purchaseAmount =
    (float)($purchaseSummary['purchase_amount'] ?? 0);

$netSales =
    $salesAmount - $returnAmount;

$estimatedProfit =
    $netSales - $expenseAmount;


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
                    Reports
                </h2>

                <p class="text-muted mb-0">
                    View sales, purchases, expenses, returns and inventory reports.
                </p>

            </div>

            <button
                type="button"
                onclick="window.print()"
                class="btn btn-outline-dark"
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

                        <label
                            for="from"
                            class="form-label fw-semibold"
                        >
                            From Date
                        </label>

                        <input
                            type="date"
                            name="from"
                            id="from"
                            class="form-control"
                            value="<?= htmlspecialchars($fromDate) ?>"
                            required
                        >

                    </div>


                    <div class="col-md-4">

                        <label
                            for="to"
                            class="form-label fw-semibold"
                        >
                            To Date
                        </label>

                        <input
                            type="date"
                            name="to"
                            id="to"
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


        <!-- =================================================
             SUMMARY
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- SALES -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Sales
                        </div>

                        <div class="stat-value text-success">

                            KES
                            <?= number_format(
                                $salesAmount,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= (int)$salesSummary['total_sales'] ?>
                            completed sale(s)

                        </small>

                    </div>

                </div>

            </div>


            <!-- RETURNS -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Returns
                        </div>

                        <div class="stat-value text-danger">

                            KES
                            <?= number_format(
                                $returnAmount,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= (int)$returnSummary['total_returns'] ?>
                            return(s)

                        </small>

                    </div>

                </div>

            </div>


            <!-- EXPENSES -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Expenses
                        </div>

                        <div class="stat-value text-warning">

                            KES
                            <?= number_format(
                                $expenseAmount,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= (int)$expenseSummary['total_expenses'] ?>
                            expense(s)

                        </small>

                    </div>

                </div>

            </div>


            <!-- NET -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Net Sales
                        </div>

                        <div class="stat-value">

                            KES
                            <?= number_format(
                                $netSales,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">
                            Sales minus returns
                        </small>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FINANCIAL OVERVIEW
             ================================================= -->

        <div class="row g-4 mb-4">


            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Purchases
                        </div>

                        <div class="stat-value">

                            KES
                            <?= number_format(
                                $purchaseAmount,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= (int)$purchaseSummary['total_purchases'] ?>
                            purchase(s)

                        </small>

                    </div>

                </div>

            </div>


            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Estimated Result
                        </div>

                        <div class="stat-value <?= $estimatedProfit >= 0 ? 'text-success' : 'text-danger' ?>">

                            KES
                            <?= number_format(
                                $estimatedProfit,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">
                            Net sales minus expenses
                        </small>

                    </div>

                </div>

            </div>


            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Current Stock Value
                        </div>

                        <div class="stat-value">

                            KES
                            <?= number_format(
                                $stockValue,
                                2
                            ) ?>

                        </div>

                        <small class="text-muted">
                            Based on buying price
                        </small>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             SALES REPORT
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <h5 class="fw-bold mb-3">
                    Sales Report
                </h5>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Date</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (empty($sales)): ?>

                            <tr>

                                <td
                                    colspan="4"
                                    class="text-center text-muted py-4"
                                >
                                    No sales found for this period.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($sales as $sale): ?>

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
                                        ) ?>
                                    </td>

                                    <td class="fw-bold text-success">

                                        KES
                                        <?= number_format(
                                            (float)$sale['total_amount'],
                                            2
                                        ) ?>

                                    </td>

                                    <td>

                                        <?= date(
                                            'd M Y, H:i',
                                            strtotime(
                                                $sale['sale_date']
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


        <!-- =================================================
             EXPENSE REPORT
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <h5 class="fw-bold mb-3">
                    Expense Report
                </h5>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>Description</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Payment</th>
                                <th>Date</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (empty($expenses)): ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="text-center text-muted py-4"
                                >
                                    No expenses found for this period.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($expenses as $expense): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars(
                                            $expense['description']
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $expense['category_name']
                                            ?? 'Uncategorized'
                                        ) ?>
                                    </td>

                                    <td class="fw-bold text-danger">

                                        KES
                                        <?= number_format(
                                            (float)$expense['amount'],
                                            2
                                        ) ?>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $expense['payment_method']
                                        ) ?>
                                    </td>

                                    <td>

                                        <?= date(
                                            'd M Y, H:i',
                                            strtotime(
                                                $expense['expense_date']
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


        <!-- =================================================
             LOW STOCK REPORT
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h5 class="fw-bold mb-0">
                        Low Stock Report
                    </h5>

                    <span class="badge bg-warning text-dark">
                        <?= $lowStock ?> item(s)
                    </span>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>Code</th>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Buying Price</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (empty($lowStockProducts)): ?>

                            <tr>

                                <td
                                    colspan="4"
                                    class="text-center text-success py-4"
                                >
                                    No low-stock products.
                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach (
                                $lowStockProducts
                                as $product
                            ): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars(
                                            $product['product_code']
                                        ) ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $product['product_name']
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>

                                        <?php if (
                                            (int)$product['quantity'] <= 0
                                        ): ?>

                                            <span class="badge bg-danger">
                                                Out of stock
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">

                                                <?= number_format(
                                                    (int)$product['quantity']
                                                ) ?>

                                                left

                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        KES
                                        <?= number_format(
                                            (float)$product['buying_price'],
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


<style>

@media print {

    .sidebar,
    .navbar,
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


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
