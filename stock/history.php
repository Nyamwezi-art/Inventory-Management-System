<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Stock History";


// =====================================================
// GET STOCK HISTORY
// =====================================================

$stmt = $pdo->query("
    SELECT
        h.id,
        h.transaction_type,
        h.quantity,
        h.buying_price,
        h.supplier,
        h.reference,
        h.created_at,
        p.product_name,
        p.product_code
    FROM stock_history h
    LEFT JOIN products p
        ON h.product_id = p.id
    ORDER BY h.id DESC
");

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalTransactions = count($history);

$totalStockIn = 0;
$totalStockOut = 0;

foreach ($history as $record) {

    if ($record['transaction_type'] === 'STOCK IN') {

        $totalStockIn += (int)$record['quantity'];

    } elseif ($record['transaction_type'] === 'STOCK OUT') {

        $totalStockOut += (int)$record['quantity'];

    }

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


        <!-- PAGE HEADER -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Stock History
                </h2>

                <p class="text-muted mb-0">
                    View all stock movements in your inventory.
                </p>

            </div>

        </div>


        <!-- SUMMARY CARDS -->

        <div class="row g-4 mb-4">


            <!-- TRANSACTIONS -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Transactions
                                </div>

                                <div class="stat-value">
                                    <?= $totalTransactions ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-clock-history"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- STOCK IN -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Stock In
                                </div>

                                <div class="stat-value">
                                    <?= $totalStockIn ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-success bg-opacity-10 text-success">

                                <i class="bi bi-box-arrow-in-down"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- STOCK OUT -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Stock Out
                                </div>

                                <div class="stat-value">
                                    <?= $totalStockOut ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-danger bg-opacity-10 text-danger">

                                <i class="bi bi-box-arrow-up"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- HISTORY TABLE -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Stock Movements
                        </h5>

                        <small class="text-muted">
                            Complete record of inventory movements
                        </small>

                    </div>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Date</th>

                                <th>Product</th>

                                <th>Type</th>

                                <th>Quantity</th>

                                <th>Price</th>

                                <th>Supplier / Reason</th>

                                <th>Reference</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($history)): ?>

                                <tr>

                                    <td
                                        colspan="8"
                                        class="text-center py-5"
                                    >

                                        <i
                                            class="bi bi-clock-history fs-1 text-muted"
                                        ></i>

                                        <p class="text-muted mt-3 mb-0">

                                            No stock movements recorded yet.

                                        </p>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($history as $index => $record): ?>


                                    <tr>


                                        <!-- NUMBER -->

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>


                                        <!-- DATE -->

                                        <td>

                                            <?= date(
                                                'd M Y, H:i',
                                                strtotime($record['created_at'])
                                            ) ?>

                                        </td>


                                        <!-- PRODUCT -->

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $record['product_name'] ?? 'Unknown Product'
                                                ) ?>
                                            </strong>

                                            <br>

                                            <small class="text-muted">

                                                <?= htmlspecialchars(
                                                    $record['product_code'] ?? ''
                                                ) ?>

                                            </small>

                                        </td>


                                        <!-- TYPE -->

                                        <td>

                                            <?php if (
                                                $record['transaction_type']
                                                === 'STOCK IN'
                                            ): ?>

                                                <span class="badge bg-success">

                                                    <i class="bi bi-arrow-down me-1"></i>

                                                    STOCK IN

                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger">

                                                    <i class="bi bi-arrow-up me-1"></i>

                                                    STOCK OUT

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- QUANTITY -->

                                        <td>

                                            <?php if (
                                                $record['transaction_type']
                                                === 'STOCK IN'
                                            ): ?>

                                                <strong class="text-success">

                                                    +<?= (int)$record['quantity'] ?>

                                                </strong>

                                            <?php else: ?>

                                                <strong class="text-danger">

                                                    -<?= (int)$record['quantity'] ?>

                                                </strong>

                                            <?php endif; ?>

                                        </td>


                                        <!-- PRICE -->

                                        <td>

                                            KES
                                            <?= number_format(
                                                (float)$record['buying_price'],
                                                2
                                            ) ?>

                                        </td>


                                        <!-- SUPPLIER / REASON -->

                                        <td>

                                            <?= htmlspecialchars(
                                                $record['supplier'] ?? '-'
                                            ) ?>

                                        </td>


                                        <!-- REFERENCE -->

                                        <td>

                                            <?php if (!empty($record['reference'])): ?>

                                                <span class="badge bg-light text-dark border">

                                                    <?= htmlspecialchars(
                                                        $record['reference']
                                                    ) ?>

                                                </span>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    -
                                                </span>

                                            <?php endif; ?>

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