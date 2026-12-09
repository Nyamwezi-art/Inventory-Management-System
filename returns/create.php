```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "New Return";

$error = '';


// =====================================================
// PROCESS RETURN
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $saleId = filter_input(
        INPUT_POST,
        'sale_id',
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

    $reason = trim(
        $_POST['reason'] ?? ''
    );


    // =================================================
    // VALIDATION
    // =================================================

    if (!$saleId) {

        $error = "Please select a sale/invoice.";

    } elseif (!$productId) {

        $error = "Please select a product.";

    } elseif (!$quantity || $quantity < 1) {

        $error = "Enter a valid return quantity.";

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
            // START TRANSACTION
            // =========================================

            $pdo->beginTransaction();


            // =========================================
            // GET SALE
            // =========================================

            $saleStmt = $pdo->prepare("
                SELECT
                    id,
                    customer_id,
                    invoice_number,
                    status
                FROM sales
                WHERE id = ?
                FOR UPDATE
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


            if ($sale['status'] !== 'Completed') {

                throw new Exception(
                    "Only completed sales can be returned."
                );

            }


            // =========================================
            // GET SOLD PRODUCT
            // =========================================

            $itemStmt = $pdo->prepare("
                SELECT
                    si.id,
                    si.product_id,
                    si.quantity,
                    si.unit_price,
                    si.subtotal,
                    p.product_name,
                    p.quantity AS current_stock
                FROM sale_items si
                INNER JOIN products p
                    ON si.product_id = p.id
                WHERE si.sale_id = ?
                  AND si.product_id = ?
                FOR UPDATE
            ");

            $itemStmt->execute([
                $saleId,
                $productId
            ]);

            $saleItem = $itemStmt->fetch(
                PDO::FETCH_ASSOC
            );


            if (!$saleItem) {

                throw new Exception(
                    "This product was not found in the selected sale."
                );

            }


            // =========================================
            // CHECK PREVIOUS RETURNS
            // =========================================

            $soldQuantity =
                (int)$saleItem['quantity'];


            $returnedStmt = $pdo->prepare("
                SELECT
                    COALESCE(SUM(ri.quantity), 0)
                FROM return_items ri
                INNER JOIN returns r
                    ON ri.return_id = r.id
                WHERE r.sale_id = ?
                  AND ri.product_id = ?
                  AND r.status != 'Cancelled'
            ");

            $returnedStmt->execute([
                $saleId,
                $productId
            ]);

            $alreadyReturned =
                (int)$returnedStmt->fetchColumn();


            $remainingQuantity =
                $soldQuantity - $alreadyReturned;


            if ($remainingQuantity <= 0) {

                throw new Exception(
                    "This product has already been fully returned."
                );

            }


            if ($quantity > $remainingQuantity) {

                throw new Exception(
                    "You can only return "
                    . $remainingQuantity
                    . " unit(s) of this product."
                );

            }


            // =========================================
            // CALCULATE RETURN VALUE
            // =========================================

            $unitPrice =
                (float)$saleItem['unit_price'];

            $returnAmount =
                $unitPrice * $quantity;


            // =========================================
            // GENERATE RETURN NUMBER
            // =========================================

            do {

                $returnNo =
                    'RET-' .
                    date('YmdHis') .
                    '-' .
                    random_int(100, 999);

                $checkStmt = $pdo->prepare("
                    SELECT id
                    FROM returns
                    WHERE return_no = ?
                    LIMIT 1
                ");

                $checkStmt->execute([
                    $returnNo
                ]);

            } while ($checkStmt->fetch());


            // =========================================
            // INSERT RETURN HEADER
            // =========================================

            $returnStmt = $pdo->prepare("
                INSERT INTO returns (
                    return_no,
                    return_type,
                    sale_id,
                    customer_id,
                    total_amount,
                    reason,
                    return_date,
                    user_id,
                    status
                )
                VALUES (
                    ?,
                    'Customer Return',
                    ?,
                    ?,
                    ?,
                    ?,
                    NOW(),
                    ?,
                    'Completed'
                )
            ");

            $returnStmt->execute([
                $returnNo,
                $saleId,
                $sale['customer_id'] ?: null,
                $returnAmount,
                $reason !== '' ? $reason : null,
                $userId
            ]);


            $returnId =
                $pdo->lastInsertId();


            // =========================================
            // INSERT RETURN ITEM
            // =========================================

            $returnItemStmt = $pdo->prepare("
                INSERT INTO return_items (
                    return_id,
                    product_id,
                    quantity,
                    unit_price,
                    total
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $returnItemStmt->execute([
                $returnId,
                $productId,
                $quantity,
                $unitPrice,
                $returnAmount
            ]);


            // =========================================
            // ADD RETURNED STOCK
            // =========================================

            $stockStmt = $pdo->prepare("
                UPDATE products
                SET quantity = quantity + ?
                WHERE id = ?
            ");

            $stockStmt->execute([
                $quantity,
                $productId
            ]);


            // =========================================
            // RECORD STOCK TRANSACTION
            // =========================================

            $transactionStmt = $pdo->prepare("
                INSERT INTO stock_transactions (
                    product_id,
                    type,
                    quantity,
                    reason,
                    reference_no,
                    user_id,
                    transaction_date,
                    notes
                )
                VALUES (
                    ?,
                    'IN',
                    ?,
                    'Customer Return',
                    ?,
                    ?,
                    NOW(),
                    ?
                )
            ");

            $referenceNo =
                'RETURN-' . $returnId;


            $transactionStmt->execute([
                $productId,
                $quantity,
                $referenceNo,
                $userId,
                'Customer return for invoice '
                . $sale['invoice_number']
            ]);


            // =========================================
            // UPDATE CUSTOMER BALANCE
            // =========================================

            if (!empty($sale['customer_id'])) {

                $customerStmt = $pdo->prepare("
                    UPDATE customers
                    SET balance =
                        GREATEST(balance - ?, 0)
                    WHERE id = ?
                ");

                $customerStmt->execute([
                    $returnAmount,
                    $sale['customer_id']
                ]);

            }


            // =========================================
            // COMMIT
            // =========================================

            $pdo->commit();


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/returns/index.php?success=1&return="
                . urlencode($returnNo)
            );

            exit;


        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {

                $pdo->rollBack();

            }

            $error = $e->getMessage();

        }

    }

}


// =====================================================
// GET COMPLETED SALES
// =====================================================

$salesStmt = $pdo->query("
    SELECT
        s.id,
        s.invoice_number,
        s.customer_id,
        s.total_amount,
        s.sale_date,
        c.customer_name
    FROM sales s
    LEFT JOIN customers c
        ON s.customer_id = c.id
    WHERE s.status = 'Completed'
    ORDER BY s.id DESC
");

$sales = $salesStmt->fetchAll(
    PDO::FETCH_ASSOC
);


// =====================================================
// GET PRODUCTS
// =====================================================

$productsStmt = $pdo->query("
    SELECT
        id,
        product_code,
        product_name,
        selling_price,
        quantity
    FROM products
    ORDER BY product_name ASC
");

$products = $productsStmt->fetchAll(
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
                    New Return
                </h2>

                <p class="text-muted mb-0">
                    Record a customer product return.
                </p>

            </div>


            <a
                href="/inventory_system/returns/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Returns History

            </a>

        </div>


        <!-- FORM CARD -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">


                    <!-- SALE -->

                    <div class="mb-4">

                        <label
                            for="sale_id"
                            class="form-label fw-semibold"
                        >

                            Sale / Invoice
                            <span class="text-danger">*</span>

                        </label>


                        <select
                            name="sale_id"
                            id="sale_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select the original sale
                            </option>


                            <?php foreach ($sales as $sale): ?>

                                <option
                                    value="<?= (int)$sale['id'] ?>"
                                >

                                    <?= htmlspecialchars(
                                        $sale['invoice_number']
                                    ) ?>

                                    —

                                    <?= htmlspecialchars(
                                        $sale['customer_name']
                                        ?? 'Walk-in Customer'
                                    ) ?>

                                    —

                                    KES
                                    <?= number_format(
                                        (float)$sale['total_amount'],
                                        2
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>


                        <small class="text-muted">

                            Select the original invoice containing
                            the product being returned.

                        </small>

                    </div>


                    <!-- PRODUCT -->

                    <div class="mb-4">

                        <label
                            for="product_id"
                            class="form-label fw-semibold"
                        >

                            Product
                            <span class="text-danger">*</span>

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

                                </option>

                            <?php endforeach; ?>

                        </select>


                        <small
                            class="text-muted"
                            id="productMessage"
                        >

                            Select the original sale first.

                        </small>

                    </div>


                    <!-- QUANTITY / PRICE / TOTAL -->

                    <div class="row g-4">

                        <div class="col-md-4">

                            <label
                                for="quantity"
                                class="form-label fw-semibold"
                            >

                                Return Quantity
                                <span class="text-danger">*</span>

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

                        </div>


                        <div class="col-md-4">

                            <label
                                class="form-label fw-semibold"
                            >

                                Unit Price

                            </label>


                            <div
                                class="form-control bg-light"
                                id="unitPrice"
                            >

                                KES 0.00

                            </div>

                        </div>


                        <div class="col-md-4">

                            <label
                                class="form-label fw-semibold"
                            >

                                Return Value

                            </label>


                            <div
                                class="form-control bg-light fw-bold text-danger"
                                id="returnTotal"
                            >

                                KES 0.00

                            </div>

                        </div>

                    </div>


                    <!-- REASON -->

                    <div class="mt-4">

                        <label
                            for="reason"
                            class="form-label fw-semibold"
                        >

                            Reason

                        </label>


                        <select
                            name="reason"
                            id="reason"
                            class="form-select"
                        >

                            <option value="">
                                Select reason
                            </option>

                            <option value="Defective">
                                Defective
                            </option>

                            <option value="Wrong Product">
                                Wrong Product
                            </option>

                            <option value="Damaged">
                                Damaged
                            </option>

                            <option value="Customer Changed Mind">
                                Customer Changed Mind
                            </option>

                            <option value="Wrong Size">
                                Wrong Size
                            </option>

                            <option value="Other">
                                Other
                            </option>

                        </select>

                    </div>


                    <!-- INFORMATION -->

                    <div class="alert alert-info mt-4">

                        <i class="bi bi-info-circle me-2"></i>

                        Completing this return will automatically:

                        <ul class="mb-0 mt-2">

                            <li>
                                Add the returned quantity back to stock.
                            </li>

                            <li>
                                Record a Customer Return stock transaction.
                            </li>

                            <li>
                                Record the return against the original invoice.
                            </li>

                        </ul>

                    </div>


                    <!-- BUTTONS -->

                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-arrow-return-left me-2"></i>

                            Complete Return

                        </button>


                        <a
                            href="/inventory_system/returns/index.php"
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

const returnTotal =
    document.getElementById('returnTotal');


function calculateReturn()
{

    const option =
        productSelect.options[
            productSelect.selectedIndex
        ];


    const price =
        parseFloat(
            option?.dataset.price || 0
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


    returnTotal.textContent =
        'KES ' +
        (price * quantity).toFixed(2);

}


productSelect.addEventListener(
    'change',
    calculateReturn
);


quantityInput.addEventListener(
    'input',
    calculateReturn
);


calculateReturn();

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>
```
