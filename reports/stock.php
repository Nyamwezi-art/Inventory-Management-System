<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Stock Report";


// =====================================================
// STOCK SUMMARY
// =====================================================

$stmt = $pdo->query("
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(quantity), 0) AS total_units,
        COALESCE(
            SUM(quantity * buying_price),
            0
        ) AS stock_value
    FROM products
");

$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$totalProducts = (int)($summary['total_products'] ?? 0);
$totalUnits    = (int)($summary['total_units'] ?? 0);
$stockValue    = (float)($summary['stock_value'] ?? 0);


// =====================================================
// LOW STOCK
// =====================================================

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE quantity > 0
      AND quantity <= 5
");

$lowStock = (int)$stmt->fetchColumn();


// =====================================================
// OUT OF STOCK
// =====================================================

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM products
    WHERE quantity <= 0
");

$outOfStock = (int)$stmt->fetchColumn();


// =====================================================
// PRODUCTS
// =====================================================

$stmt = $pdo->query("
    SELECT
        p.id,
        p.product_code,
        p.product_name,
        p.quantity,
        p.buying_price,
        p.selling_price,
        COALESCE(
            c.category_name,
            'Uncategorized'
        ) AS category_name
    FROM products p

    LEFT JOIN categories c
        ON p.category_id = c.id

    ORDER BY p.product_name ASC
");

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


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
                    Stock Report
                </h2>

                <p class="text-muted mb-0">
                    Current inventory and stock valuation.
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


        <!-- SUMMARY -->

        <div class="row g-4 mb-4">


            <!-- PRODUCTS -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Products
                        </div>

                        <div class="stat-value">

                            <?= number_format(
                                $totalProducts
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- UNITS -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Total Units
                        </div>

                        <div class="stat-value">

                            <?= number_format(
                                $totalUnits
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- STOCK VALUE -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Stock Value
                        </div>

                        <div class="stat-value text-success">

                            KES
                            <?= number_format(
                                $stockValue,
                                2
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>


            <!-- LOW / OUT -->

            <div class="col-md-6 col-xl-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="stat-label">
                            Stock Alerts
                        </div>

                        <div class="stat-value text-warning">

                            <?= number_format(
                                $lowStock + $outOfStock
                            ) ?>

                        </div>

                        <small class="text-muted">

                            <?= $lowStock ?>
                            low stock /

                            <?= $outOfStock ?>
                            out of stock

                        </small>

                    </div>

                </div>

            </div>

        </div>


        <!-- STOCK TABLE -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Current Stock
                        </h5>

                        <small class="text-muted">
                            <?= $totalProducts ?> product(s)
                        </small>

                    </div>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>
                                <th>Code</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Buying Price</th>
                                <th>Selling Price</th>
                                <th>Stock Value</th>
                                <th>Status</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($products)): ?>

                            <tr>

                                <td
                                    colspan="9"
                                    class="text-center py-5"
                                >

                                    <i class="bi bi-box fs-1 text-muted"></i>

                                    <p class="text-muted mt-3 mb-0">
                                        No products found.
                                    </p>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $products as $index => $product
                            ): ?>

                                <?php

                                $quantity =
                                    (int)$product['quantity'];

                                $buyingPrice =
                                    (float)$product['buying_price'];

                                $sellingPrice =
                                    (float)$product['selling_price'];

                                $value =
                                    $quantity * $buyingPrice;

                                ?>


                                <tr>

                                    <!-- NUMBER -->

                                    <td>
                                        <?= $index + 1 ?>
                                    </td>


                                    <!-- CODE -->

                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= htmlspecialchars(
                                                $product['product_code']
                                            ) ?>

                                        </span>

                                    </td>


                                    <!-- PRODUCT -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $product['product_name']
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- CATEGORY -->

                                    <td>

                                        <?= htmlspecialchars(
                                            $product['category_name']
                                        ) ?>

                                    </td>


                                    <!-- QUANTITY -->

                                    <td class="fw-bold">

                                        <?= number_format(
                                            $quantity
                                        ) ?>

                                    </td>


                                    <!-- BUYING -->

                                    <td>

                                        KES
                                        <?= number_format(
                                            $buyingPrice,
                                            2
                                        ) ?>

                                    </td>


                                    <!-- SELLING -->

                                    <td>

                                        KES
                                        <?= number_format(
                                            $sellingPrice,
                                            2
                                        ) ?>

                                    </td>


                                    <!-- VALUE -->

                                    <td>

                                        <strong>

                                            KES
                                            <?= number_format(
                                                $value,
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <?php if ($quantity <= 0): ?>

                                            <span class="badge bg-danger">
                                                Out of Stock
                                            </span>

                                        <?php elseif ($quantity <= 5): ?>

                                            <span class="badge bg-warning text-dark">
                                                Low Stock
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-success">
                                                In Stock
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>


                            <!-- TOTAL -->

                            <tr class="table-light">

                                <td
                                    colspan="4"
                                    class="text-end fw-bold"
                                >
                                    TOTAL
                                </td>

                                <td class="fw-bold">

                                    <?= number_format(
                                        $totalUnits
                                    ) ?>

                                </td>

                                <td colspan="2"></td>

                                <td class="fw-bold text-success">

                                    KES
                                    <?= number_format(
                                        $stockValue,
                                        2
                                    ) ?>

                                </td>

                                <td></td>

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
    .btn {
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