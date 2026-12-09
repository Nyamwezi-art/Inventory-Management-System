<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "New Sale";

$error = '';


// =====================================================
// PROCESS SALE
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customerId = filter_input(
        INPUT_POST,
        'customer_id',
        FILTER_VALIDATE_INT
    );

    $productId = filter_input(
        INPUT_POST,
        'product_id',
        FILTER_VALIDATE_INT
    );

    $quantity = filter_input(
        INPUT_POST,
        'quantity',
        FILTER_VALIDATE_INT
    );

    $paymentMethod = trim(
        $_POST['payment_method'] ?? 'Cash'
    );


    // =================================================
    // VALIDATION
    // =================================================

    if (!$productId) {

        $error = "Please select a product.";

    } elseif (!$quantity || $quantity < 1) {

        $error = "Enter a valid quantity.";

    } elseif (
        !in_array(
            $paymentMethod,
            ['Cash', 'M-Pesa', 'Card'],
            true
        )
    ) {

        $error = "Invalid payment method.";

    } else {

        try {

            // =========================================
            // START TRANSACTION
            // =========================================

            $pdo->beginTransaction();


            // =========================================
            // GET PRODUCT
            // =========================================

            $productStmt = $pdo->prepare("
                SELECT
                    id,
                    product_name,
                    selling_price,
                    buying_price,
                    quantity
                FROM products
                WHERE id = ?
                FOR UPDATE
            ");

            $productStmt->execute([
                $productId
            ]);

            $product = $productStmt->fetch(
                PDO::FETCH_ASSOC
            );


            if (!$product) {

                throw new Exception(
                    "Selected product was not found."
                );

            }


            // =========================================
            // CHECK STOCK
            // =========================================

            $availableStock =
                (int)$product['quantity'];

            if ($availableStock < $quantity) {

                throw new Exception(
                    "Insufficient stock. Available stock: "
                    . $availableStock
                );

            }


            // =========================================
            // CALCULATE TOTAL
            // =========================================

            $unitPrice =
                (float)$product['selling_price'];

            $subtotal =
                $unitPrice * $quantity;


            // =========================================
            // CURRENT USER
            // =========================================

            $userId =
                $_SESSION['user_id'] ?? null;


            if (!$userId) {

                throw new Exception(
                    "User session could not be identified."
                );

            }


            // =========================================
            // GENERATE UNIQUE INVOICE NUMBER
            // =========================================

            do {

                $invoiceNumber =
                    'INV-' .
                    date('YmdHis') .
                    '-' .
                    random_int(100, 999);


                $invoiceCheck = $pdo->prepare("
                    SELECT id
                    FROM sales
                    WHERE invoice_number = ?
                       OR invoice_no = ?
                    LIMIT 1
                ");

                $invoiceCheck->execute([
                    $invoiceNumber,
                    $invoiceNumber
                ]);

            } while ($invoiceCheck->fetch());


            // =========================================
            // INSERT SALE
            // =========================================

            $saleStmt = $pdo->prepare("
                INSERT INTO sales (
                    invoice_number,
                    invoice_no,
                    customer_id,
                    user_id,
                    subtotal,
                    total_amount,
                    paid_amount,
                    balance_amount,
                    payment_method,
                    status
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Completed'
                )
            ");

            $saleStmt->execute([
                $invoiceNumber,
                $invoiceNumber,
                $customerId ?: null,
                $userId,
                $subtotal,
                $subtotal,
                $subtotal,
                0,
                $paymentMethod
            ]);


            $saleId =
                $pdo->lastInsertId();


            // =========================================
            // INSERT SALE ITEM
            // =========================================

            $itemStmt = $pdo->prepare("
                INSERT INTO sale_items (
                    sale_id,
                    product_id,
                    quantity,
                    unit_price,
                    subtotal
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $itemStmt->execute([
                $saleId,
                $productId,
                $quantity,
                $unitPrice,
                $subtotal
            ]);


            // =========================================
            // RECORD STOCK TRANSACTION
            // =========================================

            $stockTransactionStmt = $pdo->prepare("
                INSERT INTO stock_transactions (
                    product_id,
                    type,
                    quantity,
                    reason,
                    reference_no,
                    user_id,
                    notes
                )
                VALUES (?, 'OUT', ?, 'Sale', ?, ?, ?)
            ");

            $stockTransactionStmt->execute([
                $productId,
                $quantity,
                $invoiceNumber,
                $userId,
                'Stock automatically deducted from sale.'
            ]);


            // =========================================
            // DEDUCT STOCK
            // =========================================

            $updateStock = $pdo->prepare("
                UPDATE products
                SET quantity = quantity - ?
                WHERE id = ?
                  AND quantity >= ?
            ");

            $updateStock->execute([
                $quantity,
                $productId,
                $quantity
            ]);


            // =========================================
            // VERIFY STOCK UPDATE
            // =========================================

            if ($updateStock->rowCount() !== 1) {

                throw new Exception(
                    "Stock could not be updated."
                );

            }


            // =========================================
            // COMMIT EVERYTHING
            // =========================================

            $pdo->commit();


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/sales/index.php?success=1&invoice="
                . urlencode($invoiceNumber)
            );

            exit;


        } catch (Throwable $e) {

            // =========================================
            // ROLLBACK
            // =========================================

            if ($pdo->inTransaction()) {

                $pdo->rollBack();

            }

            $error = $e->getMessage();
        }
    }
}


// =====================================================
// GET PRODUCTS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        product_code,
        product_name,
        selling_price,
        quantity
    FROM products
    WHERE quantity > 0
    ORDER BY product_name ASC
");

$products = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


// =====================================================
// GET CUSTOMERS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        customer_name,
        phone
    FROM customers
    ORDER BY customer_name ASC
");

$customers = $stmt->fetchAll(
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

        <!-- PAGE HEADER -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    New Sale
                </h2>

                <p class="text-muted mb-0">
                    Create a new customer sale.
                </p>

            </div>

            <a
                href="/inventory_system/sales/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-receipt me-2"></i>

                Sales History

            </a>

        </div>


        <!-- SALE CARD -->

        <div class="card stat-card">

            <div class="card-body">

                <?php if ($error): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">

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

                                <?php foreach ($customers as $customer): ?>

                                    <option
                                        value="<?= (int)$customer['id'] ?>"
                                    >

                                        <?= htmlspecialchars(
                                            $customer['customer_name']
                                        ) ?>

                                        <?php if (!empty($customer['phone'])): ?>

                                            -
                                            <?= htmlspecialchars(
                                                $customer['phone']
                                            ) ?>

                                        <?php endif; ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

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

                            </select>

                        </div>

                    </div>


                    <!-- PRODUCT -->

                    <div class="mt-4">

                        <label
                            for="product_id"
                            class="form-label fw-semibold"
                        >
                            Select Product
                        </label>

                        <select
                            name="product_id"
                            id="product_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select a product
                            </option>

                            <?php foreach ($products as $product): ?>

                                <option
                                    value="<?= (int)$product['id'] ?>"
                                    data-price="<?= htmlspecialchars(
                                        $product['selling_price']
                                    ) ?>"
                                    data-stock="<?= (int)$product['quantity'] ?>"
                                >

                                    <?= htmlspecialchars(
                                        $product['product_name']
                                    ) ?>

                                    —

                                    <?= htmlspecialchars(
                                        $product['product_code']
                                    ) ?>

                                    —

                                    KES
                                    <?= number_format(
                                        (float)$product['selling_price'],
                                        2
                                    ) ?>

                                    —

                                    Stock:
                                    <?= (int)$product['quantity'] ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- QUANTITY / PRICE / TOTAL -->

                    <div class="row g-4 mt-1">

                        <!-- QUANTITY -->

                        <div class="col-md-4">

                            <label
                                for="quantity"
                                class="form-label fw-semibold"
                            >
                                Quantity
                            </label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                min="1"
                                value="1"
                                required
                            >

                            <small
                                class="text-muted"
                                id="stockMessage"
                            >
                                Select a product to see available stock.
                            </small>

                        </div>


                        <!-- UNIT PRICE -->

                        <div class="col-md-4">

                            <label class="form-label fw-semibold">
                                Unit Price
                            </label>

                            <div
                                class="form-control bg-light"
                                id="unitPrice"
                            >
                                KES 0.00
                            </div>

                        </div>


                        <!-- TOTAL -->

                        <div class="col-md-4">

                            <label class="form-label fw-semibold">
                                Total
                            </label>

                            <div
                                class="form-control bg-light fw-bold"
                                id="subtotal"
                            >
                                KES 0.00
                            </div>

                        </div>

                    </div>


                    <!-- BUTTONS -->

                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-cart-check me-2"></i>

                            Complete Sale

                        </button>

                        <a
                            href="/inventory_system/dashboard/index.php"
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

const productSelect =
    document.getElementById('product_id');

const quantityInput =
    document.getElementById('quantity');

const unitPrice =
    document.getElementById('unitPrice');

const subtotal =
    document.getElementById('subtotal');

const stockMessage =
    document.getElementById('stockMessage');


function calculateSale()
{

    const option =
        productSelect.options[
            productSelect.selectedIndex
        ];


    const price =
        parseFloat(
            option?.dataset.price || 0
        );


    const stock =
        parseInt(
            option?.dataset.stock || 0
        );


    let quantity =
        parseInt(
            quantityInput.value || 0
        );


    if (quantity < 1) {

        quantity = 1;

    }


    unitPrice.textContent =
        'KES ' + price.toFixed(2);


    subtotal.textContent =
        'KES ' +
        (price * quantity).toFixed(2);


    if (option && option.value) {

        stockMessage.textContent =
            'Available stock: ' + stock;

        quantityInput.max = stock;

    } else {

        stockMessage.textContent =
            'Select a product to see available stock.';

        quantityInput.removeAttribute('max');

    }

}


productSelect.addEventListener(
    'change',
    calculateSale
);


quantityInput.addEventListener(
    'input',
    calculateSale
);


calculateSale();

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>