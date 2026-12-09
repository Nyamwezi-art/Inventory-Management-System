```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Record Payment";

$error = '';


// =====================================================
// PROCESS PAYMENT
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customerId = filter_input(
        INPUT_POST,
        'customer_id',
        FILTER_VALIDATE_INT
    );

    $saleId = filter_input(
        INPUT_POST,
        'sale_id',
        FILTER_VALIDATE_INT
    );

    $amount = filter_input(
        INPUT_POST,
        'amount',
        FILTER_VALIDATE_FLOAT
    );

    $paymentMethod = trim(
        $_POST['payment_method'] ?? 'Cash'
    );

    $paymentReference = trim(
        $_POST['payment_reference'] ?? ''
    );

    $paymentDate = trim(
        $_POST['payment_date'] ?? date('Y-m-d\TH:i')
    );

    $notes = trim(
        $_POST['notes'] ?? ''
    );


    // =================================================
    // VALIDATION
    // =================================================

    if (
        $amount === false ||
        $amount === null ||
        $amount <= 0
    ) {

        $error = "Please enter a valid payment amount.";

    } elseif (
        !in_array(
            $paymentMethod,
            ['Cash', 'M-Pesa', 'Card', 'Bank'],
            true
        )
    ) {

        $error = "Invalid payment method.";

    } else {

        try {

            // =========================================
            // CURRENT USER
            // =========================================

            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {

                throw new Exception(
                    "User session could not be identified."
                );

            }


            // =========================================
            // CONVERT DATE
            // =========================================

            $dateObject = DateTime::createFromFormat(
                'Y-m-d\TH:i',
                $paymentDate
            );

            if (!$dateObject) {

                throw new Exception(
                    "Invalid payment date."
                );

            }

            $formattedDate =
                $dateObject->format('Y-m-d H:i:s');


            // =========================================
            // NORMALIZE EMPTY VALUES
            // =========================================

            $customerId =
                $customerId ?: null;

            $saleId =
                $saleId ?: null;

            $paymentReference =
                $paymentReference !== ''
                    ? $paymentReference
                    : null;

            $notes =
                $notes !== ''
                    ? $notes
                    : null;


            // =========================================
            // VERIFY CUSTOMER
            // =========================================

            if ($customerId) {

                $customerStmt = $pdo->prepare("
                    SELECT id
                    FROM customers
                    WHERE id = ?
                    LIMIT 1
                ");

                $customerStmt->execute([
                    $customerId
                ]);

                if (!$customerStmt->fetch()) {

                    throw new Exception(
                        "Selected customer was not found."
                    );

                }

            }


            // =========================================
            // VERIFY SALE
            // =========================================

            if ($saleId) {

                $saleStmt = $pdo->prepare("
                    SELECT
                        id,
                        customer_id,
                        invoice_number,
                        total_amount
                    FROM sales
                    WHERE id = ?
                    LIMIT 1
                ");

                $saleStmt->execute([
                    $saleId
                ]);

                $sale = $saleStmt->fetch(
                    PDO::FETCH_ASSOC
                );


                if (!$sale) {

                    throw new Exception(
                        "Selected sale was not found."
                    );

                }


                // If no customer was selected,
                // automatically use the sale customer.

                if (
                    !$customerId &&
                    !empty($sale['customer_id'])
                ) {

                    $customerId =
                        (int)$sale['customer_id'];

                }

            }


            // =========================================
            // INSERT PAYMENT
            // =========================================

            $stmt = $pdo->prepare("
                INSERT INTO payments (
                    customer_id,
                    sale_id,
                    amount,
                    payment_method,
                    payment_reference,
                    payment_date,
                    user_id,
                    notes
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $customerId,
                $saleId,
                $amount,
                $paymentMethod,
                $paymentReference,
                $formattedDate,
                $userId,
                $notes
            ]);


            // =========================================
            // UPDATE CUSTOMER BALANCE
            // =========================================
            //
            // If the payment belongs to a customer,
            // reduce their outstanding balance.
            //

            if ($customerId) {

                $balanceStmt = $pdo->prepare("
                    UPDATE customers
                    SET balance = GREATEST(balance - ?, 0)
                    WHERE id = ?
                ");

                $balanceStmt->execute([
                    $amount,
                    $customerId
                ]);

            }


            // =========================================
            // UPDATE SALE PAID/BALANCE AMOUNTS
            // =========================================
            //
            // Only do this when payment is linked
            // to a sale.
            //

            if ($saleId) {

                $updateSaleStmt = $pdo->prepare("
                    SELECT
                        total_amount,
                        paid_amount
                    FROM sales
                    WHERE id = ?
                    LIMIT 1
                ");

                $updateSaleStmt->execute([
                    $saleId
                ]);

                $saleData =
                    $updateSaleStmt->fetch(
                        PDO::FETCH_ASSOC
                    );


                if ($saleData) {

                    $newPaidAmount =
                        (float)$saleData['paid_amount']
                        + (float)$amount;

                    $totalAmount =
                        (float)$saleData['total_amount'];

                    if ($newPaidAmount > $totalAmount) {

                        $newPaidAmount =
                            $totalAmount;

                    }

                    $newBalance =
                        max(
                            $totalAmount
                            - $newPaidAmount,
                            0
                        );


                    $status = 'Completed';


                    $updateSale = $pdo->prepare("
                        UPDATE sales
                        SET
                            paid_amount = ?,
                            balance_amount = ?
                        WHERE id = ?
                    ");

                    $updateSale->execute([
                        $newPaidAmount,
                        $newBalance,
                        $saleId
                    ]);

                }

            }


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/payments/index.php?success=1"
            );

            exit;


        } catch (Throwable $e) {

            $error = $e->getMessage();

        }

    }

}


// =====================================================
// GET CUSTOMERS
// =====================================================

$customerStmt = $pdo->query("
    SELECT
        id,
        customer_name,
        phone,
        balance
    FROM customers
    ORDER BY customer_name ASC
");

$customers = $customerStmt->fetchAll(
    PDO::FETCH_ASSOC
);


// =====================================================
// GET SALES
// =====================================================

$saleStmt = $pdo->query("
    SELECT
        s.id,
        s.invoice_number,
        s.total_amount,
        s.paid_amount,
        s.balance_amount,
        s.customer_id,
        c.customer_name
    FROM sales s
    LEFT JOIN customers c
        ON s.customer_id = c.id
    WHERE s.status = 'Completed'
    ORDER BY s.id DESC
");

$sales = $saleStmt->fetchAll(
    PDO::FETCH_ASSOC
);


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
                    Record Payment
                </h2>

                <p class="text-muted mb-0">
                    Record a customer payment.
                </p>

            </div>


            <a
                href="/inventory_system/payments/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Payment History

            </a>

        </div>


        <!-- =================================================
             PAYMENT FORM
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST" autocomplete="off">


                    <!-- =================================================
                         CUSTOMER / SALE
                         ================================================= -->

                    <div class="row g-4">


                        <!-- CUSTOMER -->

                        <div class="col-md-6">

                            <label
                                for="customer_id"
                                class="form-label fw-semibold"
                            >

                                Customer

                            </label>


                            <select
                                name="customer_id"
                                id="customer_id"
                                class="form-select"
                            >

                                <option value="">
                                    Walk-in Customer
                                </option>


                                <?php foreach (
                                    $customers
                                    as $customer
                                ): ?>

                                    <option
                                        value="<?= (int)$customer['id'] ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $customer['customer_name']
                                        ) ?>

                                        <?php if (
                                            !empty(
                                                $customer['phone']
                                            )
                                        ): ?>

                                            -
                                            <?= htmlspecialchars(
                                                $customer['phone']
                                            ) ?>

                                        <?php endif; ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- SALE -->

                        <div class="col-md-6">

                            <label
                                for="sale_id"
                                class="form-label fw-semibold"
                            >

                                Sale / Invoice

                            </label>


                            <select
                                name="sale_id"
                                id="sale_id"
                                class="form-select"
                            >

                                <option value="">
                                    No linked sale
                                </option>


                                <?php foreach (
                                    $sales
                                    as $sale
                                ): ?>

                                    <option
                                        value="<?= (int)$sale['id'] ?>"
                                        data-customer="<?= (int)(
                                            $sale['customer_id'] ?? 0
                                        ) ?>"
                                        data-balance="<?= htmlspecialchars(
                                            $sale['balance_amount']
                                        ) ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $sale['invoice_number']
                                        ) ?>

                                        -

                                        KES
                                        <?= number_format(
                                            (float)$sale['total_amount'],
                                            2
                                        ) ?>

                                        -

                                        Balance:
                                        KES
                                        <?= number_format(
                                            (float)$sale['balance_amount'],
                                            2
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                    </div>


                    <!-- =================================================
                         AMOUNT / PAYMENT METHOD
                         ================================================= -->

                    <div class="row g-4 mt-1">


                        <!-- AMOUNT -->

                        <div class="col-md-6">

                            <label
                                for="amount"
                                class="form-label fw-semibold"
                            >

                                Payment Amount
                                <span class="text-danger">*</span>

                            </label>


                            <div class="input-group">

                                <span class="input-group-text">
                                    KES
                                </span>

                                <input
                                    type="number"
                                    name="amount"
                                    id="amount"
                                    class="form-control"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="0.00"
                                    required
                                >

                            </div>


                            <small
                                class="text-muted"
                                id="balanceMessage"
                            >

                                Enter the amount received.

                            </small>

                        </div>


                        <!-- PAYMENT METHOD -->

                        <div class="col-md-6">

                            <label
                                for="payment_method"
                                class="form-label fw-semibold"
                            >

                                Payment Method

                            </label>


                            <select
                                name="payment_method"
                                id="payment_method"
                                class="form-select"
                                required
                            >

                                <option value="Cash">
                                    Cash
                                </option>

                                <option value="M-Pesa">
                                    M-Pesa
                                </option>

                                <option value="Card">
                                    Card
                                </option>

                                <option value="Bank">
                                    Bank
                                </option>

                            </select>

                        </div>


                    </div>


                    <!-- =================================================
                         REFERENCE / DATE
                         ================================================= -->

                    <div class="row g-4 mt-1">


                        <!-- REFERENCE -->

                        <div class="col-md-6">

                            <label
                                for="payment_reference"
                                class="form-label fw-semibold"
                            >

                                Payment Reference

                            </label>


                            <input
                                type="text"
                                name="payment_reference"
                                id="payment_reference"
                                class="form-control"
                                maxlength="100"
                                placeholder="e.g. M-Pesa transaction code"
                            >

                        </div>


                        <!-- DATE -->

                        <div class="col-md-6">

                            <label
                                for="payment_date"
                                class="form-label fw-semibold"
                            >

                                Payment Date

                            </label>


                            <input
                                type="datetime-local"
                                name="payment_date"
                                id="payment_date"
                                class="form-control"
                                value="<?= date(
                                    'Y-m-d\TH:i'
                                ) ?>"
                                required
                            >

                        </div>


                    </div>


                    <!-- =================================================
                         NOTES
                         ================================================= -->

                    <div class="mt-4">

                        <label
                            for="notes"
                            class="form-label fw-semibold"
                        >

                            Notes

                        </label>


                        <textarea
                            name="notes"
                            id="notes"
                            class="form-control"
                            rows="4"
                            placeholder="Optional payment notes..."
                        ></textarea>

                    </div>


                    <!-- =================================================
                         BUTTONS
                         ================================================= -->

                    <div class="mt-4 pt-3 border-top">


                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-cash-coin me-2"></i>

                            Record Payment

                        </button>


                        <a
                            href="/inventory_system/payments/index.php"
                            class="btn btn-outline-secondary ms-2"
                        >

                            Cancel

                        </a>

                    </div>


                </form>


            </div>

        </div>


    </main>

</div>


<script>

const saleSelect =
    document.getElementById('sale_id');

const customerSelect =
    document.getElementById('customer_id');

const amountInput =
    document.getElementById('amount');

const balanceMessage =
    document.getElementById('balanceMessage');


saleSelect.addEventListener('change', function () {

    const option =
        this.options[this.selectedIndex];

    if (!option || !option.value) {

        balanceMessage.textContent =
            'Enter the amount received.';

        amountInput.removeAttribute('max');

        return;

    }


    const balance =
        parseFloat(
            option.dataset.balance || 0
        );


    if (balance > 0) {

        balanceMessage.textContent =
            'Outstanding balance: KES '
            + balance.toFixed(2);

        amountInput.max =
            balance.toFixed(2);

    } else {

        balanceMessage.textContent =
            'This sale has no outstanding balance.';

        amountInput.max = '0';

    }


    const customerId =
        option.dataset.customer || '0';


    if (customerId !== '0') {

        customerSelect.value =
            customerId;

    }

});

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>
```
