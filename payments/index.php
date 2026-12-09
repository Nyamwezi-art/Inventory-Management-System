```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Payments";


// =====================================================
// GET PAYMENTS
// =====================================================

$stmt = $pdo->query("
    SELECT
        p.id,
        p.customer_id,
        p.sale_id,
        p.amount,
        p.payment_method,
        p.payment_reference,
        p.payment_date,
        p.user_id,
        p.notes,

        c.customer_name,

        s.invoice_number

    FROM payments p

    LEFT JOIN customers c
        ON p.customer_id = c.id

    LEFT JOIN sales s
        ON p.sale_id = s.id

    ORDER BY p.payment_date DESC, p.id DESC
");

$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalPayments = count($payments);

$totalAmount = 0;

$todayAmount = 0;

$monthAmount = 0;

$today = date('Y-m-d');

$currentMonth = date('Y-m');


foreach ($payments as $payment) {

    $amount = (float)$payment['amount'];

    $totalAmount += $amount;


    if (
        date(
            'Y-m-d',
            strtotime($payment['payment_date'])
        ) === $today
    ) {

        $todayAmount += $amount;

    }


    if (
        date(
            'Y-m',
            strtotime($payment['payment_date'])
        ) === $currentMonth
    ) {

        $monthAmount += $amount;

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


        <!-- =================================================
             PAGE HEADER
             ================================================= -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Payments
                </h2>

                <p class="text-muted mb-0">
                    View and manage customer payments.
                </p>

            </div>


            <a
                href="/inventory_system/payments/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-plus-lg me-2"></i>

                Record Payment

            </a>

        </div>


        <!-- =================================================
             SUMMARY CARDS
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- TOTAL -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Payments
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $totalAmount,
                                        2
                                    ) ?>

                                </div>

                            </div>


                            <div class="stat-card-icon bg-success bg-opacity-10 text-success">

                                <i class="bi bi-cash-stack"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- THIS MONTH -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    This Month
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $monthAmount,
                                        2
                                    ) ?>

                                </div>

                            </div>


                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-calendar-month"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TODAY -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Today
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $todayAmount,
                                        2
                                    ) ?>

                                </div>

                            </div>


                            <div class="stat-card-icon bg-warning bg-opacity-10 text-warning">

                                <i class="bi bi-calendar-day"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             PAYMENTS TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Payment History
                        </h5>

                        <small class="text-muted">

                            <?= $totalPayments ?>
                            payment(s) recorded

                        </small>

                    </div>


                    <a
                        href="/inventory_system/payments/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-plus-lg me-1"></i>

                        Record Payment

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Customer</th>

                                <th>Invoice</th>

                                <th>Amount</th>

                                <th>Payment Method</th>

                                <th>Reference</th>

                                <th>Date</th>

                                <th>Notes</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($payments)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center py-5"
                                >

                                    <i
                                        class="bi bi-cash-stack fs-1 text-muted"
                                    ></i>


                                    <p class="text-muted mt-3 mb-0">

                                        No payments recorded yet.

                                    </p>


                                    <a
                                        href="/inventory_system/payments/create.php"
                                        class="btn btn-primary btn-sm mt-3"
                                    >

                                        <i class="bi bi-plus-lg me-1"></i>

                                        Record First Payment

                                    </a>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $payments
                                as $index => $payment
                            ): ?>

                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?= $index + 1 ?>

                                    </td>


                                    <!-- CUSTOMER -->

                                    <td>

                                        <?php if (
                                            !empty(
                                                $payment['customer_name']
                                            )
                                        ): ?>

                                            <?= htmlspecialchars(
                                                $payment['customer_name']
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Walk-in Customer
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- INVOICE -->

                                    <td>

                                        <?php if (
                                            !empty(
                                                $payment['invoice_number']
                                            )
                                        ): ?>

                                            <span class="badge bg-light text-dark border">

                                                <?= htmlspecialchars(
                                                    $payment['invoice_number']
                                                ) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- AMOUNT -->

                                    <td>

                                        <strong class="text-success">

                                            KES
                                            <?= number_format(
                                                (float)$payment['amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- PAYMENT METHOD -->

                                    <td>

                                        <?php

                                        $method =
                                            $payment['payment_method'];

                                        if ($method === 'M-Pesa'):

                                        ?>

                                            <span class="badge bg-success">
                                                M-Pesa
                                            </span>

                                        <?php elseif (
                                            $method === 'Card'
                                        ): ?>

                                            <span class="badge bg-primary">
                                                Card
                                            </span>

                                        <?php elseif (
                                            $method === 'Bank'
                                        ): ?>

                                            <span class="badge bg-info text-dark">
                                                Bank
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Cash
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- REFERENCE -->

                                    <td>

                                        <?php if (
                                            !empty(
                                                $payment[
                                                    'payment_reference'
                                                ]
                                            )
                                        ): ?>

                                            <?= htmlspecialchars(
                                                $payment[
                                                    'payment_reference'
                                                ]
                                            ) ?>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $payment[
                                                        'payment_date'
                                                    ]
                                                )
                                            )
                                        ) ?>

                                    </td>


                                    <!-- NOTES -->

                                    <td>

                                        <?php if (
                                            !empty(
                                                $payment['notes']
                                            )
                                        ): ?>

                                            <span
                                                title="<?= htmlspecialchars(
                                                    $payment['notes']
                                                ) ?>"
                                            >

                                                <?= htmlspecialchars(
                                                    mb_strimwidth(
                                                        $payment['notes'],
                                                        0,
                                                        25,
                                                        '...'
                                                    )
                                                ) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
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
```
