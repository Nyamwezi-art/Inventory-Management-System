```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Dashboard";


// =====================================================
// DASHBOARD DATA
// =====================================================

try {

    // TOTAL PRODUCTS
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM products
    ");

    $totalProducts = (int)$stmt->fetchColumn();


    // STOCK VALUE
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(quantity * buying_price), 0)
        FROM products
    ");

    $stockValue = (float)$stmt->fetchColumn();


    // LOW STOCK
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM products
        WHERE quantity > 0
          AND quantity <= 5
    ");

    $lowStock = (int)$stmt->fetchColumn();


    // TODAY'S SALES
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total_amount), 0)
        FROM sales
        WHERE status = 'Completed'
          AND DATE(sale_date) = CURDATE()
    ");

    $todaySales = (float)$stmt->fetchColumn();


    // TODAY'S RETURNS
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total_amount), 0)
        FROM returns
        WHERE status = 'Completed'
          AND DATE(return_date) = CURDATE()
    ");

    $todayReturns = (float)$stmt->fetchColumn();


    // TODAY'S EXPENSES
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(amount), 0)
        FROM expenses
        WHERE DATE(expense_date) = CURDATE()
    ");

    $todayExpenses = (float)$stmt->fetchColumn();


    // OUT OF STOCK
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM products
        WHERE quantity <= 0
    ");

    $outOfStock = (int)$stmt->fetchColumn();


    // TOTAL CATEGORIES
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM categories
    ");

    $totalCategories = (int)$stmt->fetchColumn();


    // MONTHLY SALES
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(total_amount), 0)
        FROM sales
        WHERE status = 'Completed'
          AND MONTH(sale_date) = MONTH(CURDATE())
          AND YEAR(sale_date) = YEAR(CURDATE())
    ");

    $monthlySales = (float)$stmt->fetchColumn();


    // =================================================
    // RECENT STOCK TRANSACTIONS
    // =================================================

    $stmt = $pdo->query("
        SELECT
            st.id,
            st.type,
            st.quantity,
            st.reason,
            st.reference_no,
            st.transaction_date,
            p.product_name
        FROM stock_transactions st
        INNER JOIN products p
            ON st.product_id = p.id
        ORDER BY st.id DESC
        LIMIT 8
    ");

    $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =================================================
    // LOW STOCK PRODUCTS
    // =================================================

    $stmt = $pdo->query("
        SELECT
            id,
            product_name,
            product_code,
            quantity
        FROM products
        WHERE quantity <= 5
        ORDER BY quantity ASC, product_name ASC
        LIMIT 8
    ");

    $lowStockProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =================================================
    // RECENT SALES
    // =================================================

    $stmt = $pdo->query("
        SELECT
            s.id,
            s.invoice_number,
            s.total_amount,
            s.sale_date,
            COALESCE(
                c.customer_name,
                'Walk-in Customer'
            ) AS customer_name
        FROM sales 
        LEFT JOIN customers c
            ON s.customer_id = c.id
        WHERE s.status = 'Completed'
        ORDER BY s.id DESC
        LIMIT 5
    ");

    $recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // =================================================
    // RECENT RETURNS
    // =================================================

    $stmt = $pdo->query("
        SELECT
            r.id,
            r.return_no,
            r.total_amount,
            r.return_date,
            COALESCE(
                c.customer_name,
                'Walk-in Customer'
            ) AS customer_name
        FROM returns r
        LEFT JOIN customers c
            ON r.customer_id = c.id
        WHERE r.status = 'Completed'
        ORDER BY r.id DESC
        LIMIT 5
    ");

    $recentReturns = $stmt->fetchAll(PDO::FETCH_ASSOC);


} catch (PDOException $e) {

    die(
        "Dashboard database error: "
        . htmlspecialchars($e->getMessage())
    );

}


require_once __DIR__ . '/../includes/header.php';

require_once __DIR__ . '/../includes/sidebar.php';

require_once __DIR__ . '/../includes/navbar.php';

?>


<div class="main-content">

    <main class="content-area">


        <!-- =================================================
             WELCOME
             ================================================= -->

        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                Dashboard
            </h2>

            <p class="text-muted mb-0">

                Welcome back,

                <strong>
                    <?= htmlspecialchars(currentUserName()) ?>
                </strong>.

                Here's what's happening with your inventory.

            </p>

        </div>


        <!-- =================================================
             MAIN STATISTICS
             ================================================= -->

        <div class="row g-4">


            <!-- TOTAL PRODUCTS -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>

                                <div class="stat-label">
                                    Total Products
                                </div>

                                <div class="stat-value">
                                    <?= number_format($totalProducts) ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-box-seam"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- STOCK VALUE -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>

                                <div class="stat-label">
                                    Stock Value
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format($stockValue, 2) ?>

                                </div>

                            </div>

                            <div class="stat-card-icon bg-success bg-opacity-10 text-success">

                                <i class="bi bi-cash-stack"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- LOW STOCK -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>

                                <div class="stat-label">
                                    Low Stock Items
                                </div>

                                <div class="stat-value">
                                    <?= number_format($lowStock) ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-warning bg-opacity-10 text-warning">

                                <i class="bi bi-exclamation-triangle"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TODAY'S SALES -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-start">

                            <div>

                                <div class="stat-label">
                                    Today's Sales
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format($todaySales, 2) ?>

                                </div>

                            </div>

                            <div class="stat-card-icon bg-info bg-opacity-10 text-info">

                                <i class="bi bi-cart-check"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             SECONDARY STATISTICS
             ================================================= -->

        <div class="row g-4 mt-1">


            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Monthly Sales
                        </div>

                        <div class="stat-value">

                            KES
                            <?= number_format($monthlySales, 2) ?>

                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Today's Returns
                        </div>

                        <div class="stat-value text-danger">

                            KES
                            <?= number_format($todayReturns, 2) ?>

                        </div>

                    </div>

                </div>

            </div>


            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Today's Expenses
                        </div>

                        <div class="stat-value text-warning">

                            KES
                            <?= number_format($todayExpenses, 2) ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             RECENT TRANSACTIONS + LOW STOCK
             ================================================= -->

        <div class="row g-4 mt-1">


            <!-- RECENT TRANSACTIONS -->

            <div class="col-xl-8">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <h5 class="fw-bold mb-0">
                                Recent Transactions
                            </h5>

                            <a
                                href="/inventory_system/stock/history.php"
                                class="btn btn-sm btn-outline-primary"
                            >
                                View All
                            </a>

                        </div>


                        <?php if (empty($recentTransactions)): ?>

                            <div class="text-center py-5">

                                <i class="bi bi-inbox fs-1 text-muted"></i>

                                <p class="text-muted mt-3 mb-0">
                                    No transactions recorded yet.
                                </p>

                            </div>

                        <?php else: ?>

                            <div class="table-responsive">

                                <table class="table align-middle">

                                    <thead>

                                        <tr>

                                            <th>Product</th>

                                            <th>Type</th>

                                            <th>Quantity</th>

                                            <th>Reason</th>

                                            <th>Date</th>

                                        </tr>

                                    </thead>

                                    <tbody>

                                        <?php foreach ($recentTransactions as $transaction): ?>

                                            <tr>

                                                <td>

                                                    <strong>
                                                        <?= htmlspecialchars(
                                                            $transaction['product_name']
                                                        ) ?>
                                                    </strong>

                                                    <br>

                                                    <small class="text-muted">

                                                        <?= htmlspecialchars(
                                                            $transaction['reference_no'] ?? ''
                                                        ) ?>

                                                    </small>

                                                </td>

                                                <td>

                                                    <?php if ($transaction['type'] === 'IN'): ?>

                                                        <span class="badge bg-success">

                                                            <i class="bi bi-arrow-down me-1"></i>

                                                            Stock IN

                                                        </span>

                                                    <?php else: ?>

                                                        <span class="badge bg-danger">

                                                            <i class="bi bi-arrow-up me-1"></i>

                                                            Stock OUT

                                                        </span>

                                                    <?php endif; ?>

                                                </td>

                                                <td class="fw-bold">

                                                    <?= number_format(
                                                        (int)$transaction['quantity']
                                                    ) ?>

                                                </td>

                                                <td>

                                                    <?= htmlspecialchars(
                                                        $transaction['reason']
                                                    ) ?>

                                                </td>

                                                <td>

                                                    <small>

                                                        <?= date(
                                                            'd M Y, H:i',
                                                            strtotime(
                                                                $transaction['transaction_date']
                                                            )
                                                        ) ?>

                                                    </small>

                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <!-- LOW STOCK -->

            <div class="col-xl-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center mb-3">

                            <h5 class="fw-bold mb-0">
                                Low Stock Alert
                            </h5>

                            <a
                                href="/inventory_system/products/index.php"
                                class="btn btn-sm btn-outline-warning"
                            >
                                Products
                            </a>

                        </div>


                        <?php if (empty($lowStockProducts)): ?>

                            <div class="text-center py-5">

                                <i class="bi bi-check-circle fs-1 text-success"></i>

                                <p class="text-muted mt-3 mb-0">
                                    No low-stock products.
                                </p>

                            </div>

                        <?php else: ?>

                            <?php foreach ($lowStockProducts as $product): ?>

                                <div class="d-flex justify-content-between align-items-center border-bottom py-3">

                                    <div>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $product['product_name']
                                            ) ?>

                                        </strong>

                                        <br>

                                        <small class="text-muted">

                                            <?= htmlspecialchars(
                                                $product['product_code']
                                            ) ?>

                                        </small>

                                    </div>


                                    <?php if ((int)$product['quantity'] <= 0): ?>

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

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             RECENT SALES
             ================================================= -->

        <div class="card stat-card mt-4">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h5 class="fw-bold mb-0">
                        Recent Sales
                    </h5>

                    <a
                        href="/inventory_system/sales/index.php"
                        class="btn btn-sm btn-outline-primary"
                    >
                        View All
                    </a>

                </div>


                <?php if (empty($recentSales)): ?>

                    <div class="text-center py-4">

                        <i class="bi bi-receipt fs-1 text-muted"></i>

                        <p class="text-muted mt-3 mb-0">
                            No sales recorded yet.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>

                                <tr>

                                    <th>Invoice</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Date</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($recentSales as $sale): ?>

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

                                        <td class="fw-bold">

                                            KES
                                            <?= number_format(
                                                (float)$sale['total_amount'],
                                                2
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

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </div>

        </div>


        <!-- =================================================
             RECENT RETURNS
             ================================================= -->

        <div class="card stat-card mt-4">

            <div class="card-body">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h5 class="fw-bold mb-0">
                        Recent Returns
                    </h5>

                    <a
                        href="/inventory_system/returns/index.php"
                        class="btn btn-sm btn-outline-danger"
                    >
                        View All
                    </a>

                </div>


                <?php if (empty($recentReturns)): ?>

                    <div class="text-center py-4">

                        <i class="bi bi-arrow-return-left fs-1 text-muted"></i>

                        <p class="text-muted mt-3 mb-0">
                            No returns recorded yet.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>

                                <tr>

                                    <th>Return No.</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Date</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php foreach ($recentReturns as $return): ?>

                                    <tr>

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $return['return_no']
                                                ) ?>
                                            </strong>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars(
                                                $return['customer_name']
                                            ) ?>

                                        </td>

                                        <td class="fw-bold text-danger">

                                            KES
                                            <?= number_format(
                                                (float)$return['total_amount'],
                                                2
                                            ) ?>

                                        </td>

                                        <td>

                                            <small>

                                                <?= date(
                                                    'd M Y, H:i',
                                                    strtotime(
                                                        $return['return_date']
                                                    )
                                                ) ?>

                                            </small>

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
             QUICK ACTIONS
             ================================================= -->

        <div class="card stat-card mt-4">

            <div class="card-body">

                <h5 class="fw-bold mb-3">
                    Quick Actions
                </h5>


                <div class="row g-3">


                    <div class="col-md-3">

                        <a
                            href="/inventory_system/products/index.php"
                            class="btn btn-outline-primary w-100 py-3"
                        >

                            <i class="bi bi-plus-circle me-2"></i>

                            Add Product

                        </a>

                    </div>


                    <div class="col-md-3">

                        <a
                            href="/inventory_system/stock/stock_in.php"
                            class="btn btn-outline-success w-100 py-3"
                        >

                            <i class="bi bi-box-arrow-in-down me-2"></i>

                            Stock In

                        </a>

                    </div>


                    <div class="col-md-3">

                        <a
                            href="/inventory_system/sales/create.php"
                            class="btn btn-outline-info w-100 py-3"
                        >

                            <i class="bi bi-cart-plus me-2"></i>

                            New Sale

                        </a>

                    </div>


                    <div class="col-md-3">

                        <a
                            href="/inventory_system/returns/create.php"
                            class="btn btn-outline-danger w-100 py-3"
                        >

                            <i class="bi bi-arrow-return-left me-2"></i>

                            New Return

                        </a>

                    </div>

                </div>

            </div>

        </div>


    </main>

</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
