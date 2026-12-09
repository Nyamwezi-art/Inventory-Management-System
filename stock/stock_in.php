<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Stock In";

$error = '';
$success = '';


// =====================================================
// GET PRODUCTS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        product_code,
        product_name,
        quantity,
        buying_price
    FROM products
    ORDER BY product_name ASC
");

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// FORM SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $productId = filter_input(
        INPUT_POST,
        'product_id',
        FILTER_VALIDATE_INT
    );

    $quantity = trim($_POST['quantity'] ?? '');

    $buyingPrice = trim($_POST['buying_price'] ?? '');

    $supplier = trim($_POST['supplier'] ?? '');

    $reference = trim($_POST['reference'] ?? '');


    // =================================================
    // VALIDATION
    // =================================================

    if (!$productId) {

        $error = "Please select a product.";

    } elseif (
        $quantity === '' ||
        !is_numeric($quantity) ||
        $quantity <= 0
    ) {

        $error = "Enter a valid quantity.";

    } elseif (
        $buyingPrice === '' ||
        !is_numeric($buyingPrice) ||
        $buyingPrice < 0
    ) {

        $error = "Enter a valid buying price.";

    } else {

        // =============================================
        // CHECK PRODUCT
        // =============================================

        $check = $pdo->prepare("
            SELECT id
            FROM products
            WHERE id = ?
            LIMIT 1
        ");

        $check->execute([$productId]);

        $product = $check->fetch(PDO::FETCH_ASSOC);


        if (!$product) {

            $error = "Product not found.";

        } else {

            try {

                // =====================================
                // UPDATE PRODUCT STOCK
                // =====================================

                $update = $pdo->prepare("
                    UPDATE products
                    SET
                        quantity = quantity + ?,
                        buying_price = ?
                    WHERE id = ?
                ");

                $update->execute([
                    (int)$quantity,
                    $buyingPrice,
                    $productId
                ]);


                // =====================================
                // CREATE HISTORY TABLE IF NEEDED
                // =====================================

                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS stock_history (

                        id INT AUTO_INCREMENT PRIMARY KEY,

                        product_id INT NOT NULL,

                        transaction_type VARCHAR(20) NOT NULL,

                        quantity INT NOT NULL,

                        buying_price DECIMAL(10,2) NOT NULL DEFAULT 0,

                        supplier VARCHAR(255) NULL,

                        reference VARCHAR(100) NULL,

                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

                    )
                ");


                // =====================================
                // RECORD STOCK HISTORY
                // =====================================

                $history = $pdo->prepare("
                    INSERT INTO stock_history (
                        product_id,
                        transaction_type,
                        quantity,
                        buying_price,
                        supplier,
                        reference
                    )
                    VALUES (?, 'STOCK IN', ?, ?, ?, ?)
                ");

                $history->execute([
                    $productId,
                    (int)$quantity,
                    $buyingPrice,
                    $supplier,
                    $reference
                ]);


                // =====================================
                // REDIRECT
                // =====================================

                header(
                    "Location: /inventory_system/stock/stock_in.php?success=1"
                );

                exit;


            } catch (PDOException $e) {

                $error = "Stock could not be added. " . $e->getMessage();

            }
        }
    }
}


// =====================================================
// SUCCESS
// =====================================================

if (isset($_GET['success'])) {

    $success = "Stock added successfully.";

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

        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                Stock In
            </h2>

            <p class="text-muted mb-0">
                Add received stock to your inventory.
            </p>

        </div>


        <!-- FORM -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($success): ?>

                    <div class="alert alert-success">

                        <i class="bi bi-check-circle me-2"></i>

                        <?= htmlspecialchars($success) ?>

                    </div>

                <?php endif; ?>


                <?php if ($error): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">

                    <div class="row g-4">


                        <!-- PRODUCT -->

                        <div class="col-md-6">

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
                                    Select Product
                                </option>


                                <?php foreach ($products as $product): ?>

                                    <option
                                        value="<?= (int)$product['id'] ?>"
                                    >

                                        <?= htmlspecialchars($product['product_name']) ?>

                                        -
                                        <?= htmlspecialchars($product['product_code']) ?>

                                        (Stock:
                                        <?= (int)$product['quantity'] ?>
                                        )

                                    </option>

                                <?php endforeach; ?>

                            </select>


                            <?php if (empty($products)): ?>

                                <small class="text-danger">

                                    No products found.

                                    <a href="/inventory_system/products/create.php">
                                        Create a product first.
                                    </a>

                                </small>

                            <?php endif; ?>

                        </div>


                        <!-- QUANTITY -->

                        <div class="col-md-6">

                            <label
                                for="quantity"
                                class="form-label fw-semibold"
                            >

                                Quantity Received

                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                min="1"
                                step="1"
                                placeholder="e.g. 20"
                                required
                            >

                        </div>


                        <!-- BUYING PRICE -->

                        <div class="col-md-6">

                            <label
                                for="buying_price"
                                class="form-label fw-semibold"
                            >

                                Buying Price

                                <span class="text-danger">*</span>

                            </label>


                            <div class="input-group">

                                <span class="input-group-text">
                                    KES
                                </span>

                                <input
                                    type="number"
                                    name="buying_price"
                                    id="buying_price"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                    required
                                >

                            </div>

                        </div>


                        <!-- SUPPLIER -->

                        <div class="col-md-6">

                            <label
                                for="supplier"
                                class="form-label fw-semibold"
                            >

                                Supplier

                            </label>


                            <input
                                type="text"
                                name="supplier"
                                id="supplier"
                                class="form-control"
                                placeholder="e.g. Coca Cola Distributors"
                            >

                        </div>


                        <!-- REFERENCE -->

                        <div class="col-md-6">

                            <label
                                for="reference"
                                class="form-label fw-semibold"
                            >

                                Reference / Invoice No.

                            </label>


                            <input
                                type="text"
                                name="reference"
                                id="reference"
                                class="form-control"
                                placeholder="e.g. INV-001"
                            >

                        </div>


                    </div>


                    <!-- BUTTONS -->

                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-success"
                        >

                            <i class="bi bi-box-arrow-in-down me-2"></i>

                            Add Stock

                        </button>


                        <a
                            href="/inventory_system/products/index.php"
                            class="btn btn-outline-secondary ms-2"
                        >

                            <i class="bi bi-arrow-left me-2"></i>

                            Cancel

                        </a>

                    </div>

                </form>

            </div>

        </div>


    </main>

</div>


<?php

require_once __DIR__ . '/../includes/footer.php';

?> 1