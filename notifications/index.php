```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Notifications";


// =====================================================
// LOW STOCK NOTIFICATIONS
// =====================================================

$lowStock = [];

try {

    $stmt = $pdo->query("
        SELECT
            id,
            product_name,
            quantity,
            reorder_level
        FROM products
        WHERE status = 'Active'
          AND quantity <= reorder_level
        ORDER BY quantity ASC, product_name ASC
    ");

    $lowStock = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    $lowStock = [];

}


// =====================================================
// RECENT SALES
// =====================================================

$recentSales = [];

try {

    $stmt = $pdo->query("
        SELECT
            id,
            invoice_number,
            customer_name,
            total_amount,
            payment_method,
            sale_date,
            status
        FROM sales
        WHERE status = 'Completed'
        ORDER BY id DESC
        LIMIT 10
    ");

    $recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {

    $recentSales = [];

}


// =====================================================
// COUNTS
// =====================================================

$lowStockCount = count($lowStock);

$recentSalesCount = count($recentSales);

$totalNotifications =
    $lowStockCount +
    $recentSalesCount;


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
                    Notifications
                </h2>

                <p class="text-muted mb-0">
                    Important updates from your inventory system.
                </p>

            </div>


            <div class="badge bg-primary fs-6 px-3 py-2">

                <i class="bi bi-bell me-1"></i>

                <?= number_format($totalNotifications) ?>

            </div>

        </div>



        <!-- =================================================
             SUMMARY CARDS
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- LOW STOCK -->

            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>

                                <small class="text-muted">
                                    Low Stock Alerts
                                </small>

                                <h3 class="fw-bold text-danger mb-0">

                                    <?= number_format(
                                        $lowStockCount
                                    ) ?>

                                </h3>

                            </div>


                            <div class="text-danger fs-2">

                                <i class="bi bi-exclamation-triangle"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>



            <!-- RECENT SALES -->

            <div class="col-md-6">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>

                                <small class="text-muted">
                                    Recent Sales
                                </small>

                                <h3 class="fw-bold text-success mb-0">

                                    <?= number_format(
                                        $recentSalesCount
                                    ) ?>

                                </h3>

                            </div>


                            <div class="text-success fs-2">

                                <i class="bi bi-cart-check"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


        </div>



        <!-- =================================================
             LOW STOCK ALERTS
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-exclamation-triangle text-danger me-2"></i>

                            Low Stock Alerts

                        </h5>

                        <small class="text-muted">

                            Products that have reached or fallen below
                            their reorder level.

                        </small>

                    </div>


                    <span class="badge bg-danger">

                        <?= number_format(
                            $lowStockCount
                        ) ?>

                    </span>

                </div>



                <?php if (empty($lowStock)): ?>


                    <!-- NO LOW STOCK -->

                    <div class="text-center py-5">

                        <i class="bi bi-check-circle text-success fs-1"></i>

                        <h6 class="fw-bold mt-3">
                            Inventory Looks Good
                        </h6>

                        <p class="text-muted mb-0">

                            No products currently require
                            restocking.

                        </p>

                    </div>


                <?php else: ?>


                    <!-- LOW STOCK TABLE -->

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">


                            <thead>

                                <tr>

                                    <th>#</th>

                                    <th>
                                        Product
                                    </th>

                                    <th>
                                        Current Stock
                                    </th>

                                    <th>
                                        Reorder Level
                                    </th>

                                    <th>
                                        Status
                                    </th>

                                    <th>
                                        Action
                                    </th>

                                </tr>

                            </thead>


                            <tbody>


                            <?php foreach (
                                $lowStock
                                as $index => $product
                            ): ?>


                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?= $index + 1 ?>

                                    </td>



                                    <!-- PRODUCT -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $product['product_name']
                                            ) ?>

                                        </strong>

                                    </td>



                                    <!-- CURRENT STOCK -->

                                    <td>

                                        <span class="fw-bold text-danger">

                                            <?= number_format(
                                                (int)$product['quantity']
                                            ) ?>

                                        </span>

                                    </td>



                                    <!-- REORDER LEVEL -->

                                    <td>

                                        <?= number_format(
                                            (int)$product['reorder_level']
                                        ) ?>

                                    </td>



                                    <!-- STATUS -->

                                    <td>


                                        <?php if (
                                            (int)$product['quantity'] <= 0
                                        ): ?>


                                            <span class="badge bg-danger">

                                                <i class="bi bi-x-circle me-1"></i>

                                                Out of Stock

                                            </span>


                                        <?php else: ?>


                                            <span class="badge bg-warning text-dark">

                                                <i class="bi bi-exclamation-circle me-1"></i>

                                                Low Stock

                                            </span>


                                        <?php endif; ?>


                                    </td>



                                    <!-- ACTION -->

                                    <td>

                                        <a
                                            href="/inventory_system/products/edit.php?id=<?= (int)$product['id'] ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >

                                            <i class="bi bi-pencil me-1"></i>

                                            Manage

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



        <!-- =================================================
             RECENT SALES
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center">

                    <div>

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-cart-check text-success me-2"></i>

                            Recent Sales

                        </h5>

                        <small class="text-muted">

                            Latest completed sales recorded
                            in the system.

                        </small>

                    </div>


                    <span class="badge bg-success">

                        <?= number_format(
                            $recentSalesCount
                        ) ?>

                    </span>

                </div>



                <div class="table-responsive mt-4">

                    <table class="table table-hover align-middle">


                        <thead>

                            <tr>

                                <th>
                                    Sale #
                                </th>

                                <th>
                                    Invoice
                                </th>

                                <th>
                                    Customer
                                </th>

                                <th>
                                    Amount
                                </th>

                                <th>
                                    Payment
                                </th>

                                <th>
                                    Date
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($recentSales)): ?>


                            <tr>

                                <td
                                    colspan="6"
                                    class="text-center text-muted py-5"
                                >

                                    <i class="bi bi-cart-x fs-2"></i>

                                    <p class="mt-2 mb-0">

                                        No completed sales found.

                                    </p>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $recentSales
                                as $sale
                            ): ?>


                                <tr>


                                    <!-- SALE ID -->

                                    <td>

                                        <strong>

                                            #<?= (int)$sale['id'] ?>

                                        </strong>

                                    </td>



                                    <!-- INVOICE -->

                                    <td>

                                        <code>

                                            <?= htmlspecialchars(
                                                $sale['invoice_number']
                                            ) ?>

                                        </code>

                                    </td>



                                    <!-- CUSTOMER -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $sale['customer_name']
                                            ?: 'Walk-in Customer'
                                        ) ?>

                                    </td>



                                    <!-- AMOUNT -->

                                    <td>

                                        <strong class="text-success">

                                            KES
                                            <?= number_format(
                                                (float)$sale['total_amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>



                                    <!-- PAYMENT -->

                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= htmlspecialchars(
                                                $sale['payment_method']
                                            ) ?>

                                        </span>

                                    </td>



                                    <!-- DATE -->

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
