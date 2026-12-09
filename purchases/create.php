```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "New Purchase";

$error = '';


// =====================================================
// PROCESS PURCHASE
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $supplierId = filter_input(
        INPUT_POST,
        'supplier_id',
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

    $paidAmount = isset($_POST['paid_amount'])
        ? (float) $_POST['paid_amount']
        : 0;

    $notes = trim($_POST['notes'] ?? '');


    // =================================================
    // VALIDATION
    // =================================================

    if (!$productId) {

        $error = "Please select a product.";

    } elseif (!$quantity || $quantity < 1) {

        $error = "Enter a valid quantity.";

    } elseif ($paidAmount < 0) {

        $error = "Paid amount cannot be negative.";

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
            // GET SUPPLIER
            // =========================================

            $supplier = null;

            if ($supplierId) {

                $supplierStmt = $pdo->prepare("
                    SELECT
                        id,
                        supplier_name
                    FROM suppliers
                    WHERE id = ?
                    LIMIT 1
                ");

                $supplierStmt->execute([
                    $supplierId
                ]);

                $supplier = $supplierStmt->fetch(
                    PDO::FETCH_ASSOC
                );


                if (!$supplier) {

                    throw new Exception(
                        "Selected supplier was not found."
                    );

                }

            }


            // =========================================
            // CALCULATE TOTAL
            // =========================================

            $unitPrice = (float) $product['buying_price'];

            $total = $unitPrice * $quantity;


            // =========================================
            // CHECK PAYMENT
            // =========================================

            if ($paidAmount > $total) {

                throw new Exception(
                    "Paid amount cannot be greater than the purchase total."
                );

            }


            // =========================================
            // PAYMENT STATUS
            // =========================================

            if ($paidAmount <= 0) {

                $paymentStatus = 'Pending';

            } elseif ($paidAmount >= $total) {

                $paymentStatus = 'Paid';

            } else {

                $paymentStatus = 'Partial';

            }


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
            // GENERATE UNIQUE PURCHASE NUMBER
            // =========================================

            do {

                $purchaseNo =
                    'PUR-' .
                    date('YmdHis') .
                    '-' .
                    random_int(100, 999);

                $checkPurchase = $pdo->prepare("
                    SELECT id
                    FROM purchases
                    WHERE purchase_no = ?
                    LIMIT 1
                ");

                $checkPurchase->execute([
                    $purchaseNo
                ]);

            } while ($checkPurchase->fetch());


            // =========================================
            // INSERT PURCHASE
            // =========================================

            $purchaseStmt = $pdo->prepare("
                INSERT INTO purchases (
                    purchase_no,
                    supplier_id,
                    total_amount,
                    paid_amount,
                    payment_status,
                    status,
                    purchase_date,
                    user_id,
                    notes
                )
                VALUES (
                    ?, ?, ?, ?, ?, 'Received',
                    NOW(), ?, ?
                )
            ");

            $purchaseStmt->execute([
                $purchaseNo,
                $supplierId ?: null,
                $total,
                $paidAmount,
                $paymentStatus,
                $userId,
                $notes ?: null
            ]);


            $purchaseId = $pdo->lastInsertId();


            // =========================================
            // INSERT PURCHASE ITEM
            // =========================================

            $itemStmt = $pdo->prepare("
                INSERT INTO purchase_items (
                    purchase_id,
                    product_id,
                    quantity,
                    unit_price,
                    total
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $itemStmt->execute([
                $purchaseId,
                $productId,
                $quantity,
                $unitPrice,
                $total
            ]);


            // =========================================
            // AUTOMATICALLY INCREASE STOCK
            // =========================================

            $updateStock = $pdo->prepare("
                UPDATE products
                SET quantity = quantity + ?
                WHERE id = ?
            ");

            $updateStock->execute([
                $quantity,
                $productId
            ]);


            // =========================================
            // RECORD STOCK TRANSACTION
            // =========================================

            $stockTransaction = $pdo->prepare("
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
                    ?, 'IN', ?, 'Purchase', ?, ?, NOW(), ?
                )
            ");

            $stockTransaction->execute([
                $productId,
                $quantity,
                $purchaseNo,
                $userId,
                $notes ?: 'Stock received from purchase.'
            ]);


            // =========================================
            // RECORD STOCK HISTORY
            // =========================================

            $stockHistory = $pdo->prepare("
                INSERT INTO stock_history (
                    product_id,
                    transaction_type,
                    quantity,
                    buying_price,
                    supplier,
                    reference,
                    created_at
                )
                VALUES (
                    ?, 'IN', ?, ?, ?, ?, NOW()
                )
            ");

            $stockHistory->execute([
                $productId,
                $quantity,
                $unitPrice,
                $supplier['supplier_name'] ?? null,
                $purchaseNo
            ]);


            // =========================================
            // COMMIT
            // =========================================

            $pdo->commit();


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/purchases/index.php?success="
                . urlencode(
                    "Purchase {$purchaseNo} recorded successfully. Stock increased by {$quantity}."
                )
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
        buying_price,
        quantity
    FROM products
    ORDER BY product_name ASC
");

$products = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


// =====================================================
// GET SUPPLIERS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        supplier_name,
        company_name,
        phone
    FROM suppliers
    ORDER BY supplier_name ASC
");

$suppliers = $stmt->fetchAll(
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
                    New Purchase
                </h2>

                <p class="text-muted mb-0">
                    Receive stock from a supplier.
                </p>

            </div>


            <a
                href="/inventory_system/purchases/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-bag me-2"></i>

                Purchase History

            </a>

        </div>


        <!-- FORM CARD -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">


                    <!-- SUPPLIER -->

                    <div class="mb-4">

                        <label
                            for="supplier_id"
                            class="form-label fw-semibold"
                        >

                            Supplier

                        </label>


                        <select
                            name="supplier_id"
                            id="supplier_id"
                            class="form-select"
                        >

                            <option value="">
                                Select Supplier
                            </option>


                            <?php foreach ($suppliers as $supplier): ?>

                                <option
                                    value="<?= (int) $supplier['id'] ?>"
                                >

                                    <?= htmlspecialchars(
                                        $supplier['supplier_name']
                                    ) ?>

                                    <?php if (!empty($supplier['company_name'])): ?>

                                        -
                                        <?= htmlspecialchars(
                                            $supplier['company_name']
                                        ) ?>

                                    <?php endif; ?>

                                    <?php if (!empty($supplier['phone'])): ?>

                                        -
                                        <?= htmlspecialchars(
                                            $supplier['phone']
                                        ) ?>

                                    <?php endif; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- PRODUCT -->

                    <div class="mb-4">

                        <label
                            for="product_id"
                            class="form-label fw-semibold"
                        >

                            Product

                        </label>


                        <select
                            name="product_id"
                            id="product_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Product
                            </option>


                            <?php foreach ($products as $product): ?>

                                <option
                                    value="<?= (int) $product['id'] ?>"
                                    data-price="<?= htmlspecialchars(
                                        $product['buying_price']
                                    ) ?>"
                                    data-stock="<?= (int) $product['quantity'] ?>"
                                >

                                    <?= htmlspecialchars(
                                        $product['product_name']
                                    ) ?>

                                    -

                                    <?= htmlspecialchars(
                                        $product['product_code']
                                    ) ?>

                                    -

                                    KES
                                    <?= number_format(
                                        (float) $product['buying_price'],
                                        2
                                    ) ?>

                                    -

                                    Current Stock:
                                    <?= (int) $product['quantity'] ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- QUANTITY / PRICE / TOTAL -->

                    <div class="row g-4">


                        <div class="col-md-4">

                            <label
                                for="quantity"
                                class="form-label fw-semibold"
                            >

                                Quantity Received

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

                                Buying Price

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

                                Purchase Total

                            </label>


                            <div
                                class="form-control bg-light fw-bold"
                                id="total"
                            >

                                KES 0.00

                            </div>

                        </div>


                    </div>


                    <!-- PAID AMOUNT -->

                    <div class="mt-4">

                        <label
                            for="paid_amount"
                            class="form-label fw-semibold"
                        >

                            Amount Paid

                        </label>


                        <input
                            type="number"
                            name="paid_amount"
                            id="paid_amount"
                            class="form-control"
                            min="0"
                            step="0.01"
                            value="0"
                        >

                        <small class="text-muted">
                            Leave as 0 if the supplier has not been paid.
                        </small>

                    </div>


                    <!-- NOTES -->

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
                            rows="3"
                            placeholder="Optional purchase notes..."
                        ></textarea>

                    </div>


                    <!-- BUTTONS -->

                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-box-arrow-in-down me-2"></i>

                            Receive Stock

                        </button>


                        <a
                            href="/inventory_system/purchases/index.php"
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

const total =
    document.getElementById('total');


function calculatePurchase()
{

    const option =
        productSelect.options[
            productSelect.selectedIndex
        ];


    const price =
        parseFloat(
            option?.dataset.price || 0
        );


    const quantity =
        parseInt(
            quantityInput.value || 0
        );


    unitPrice.textContent =
        'KES ' + price.toFixed(2);


    total.textContent =
        'KES ' +
        (price * quantity).toFixed(2);

}


productSelect.addEventListener(
    'change',
    calculatePurchase
);


quantityInput.addEventListener(
    'input',
    calculatePurchase
);


calculatePurchase();

</script>


<?php

require_once __DIR__ . '/../includes/footer.php';

?>
```
