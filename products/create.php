<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Add Product";

$error = '';


// =====================================================
// GET CATEGORIES
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        category_name
    FROM categories
    ORDER BY category_name ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// PRODUCT UNITS
// =====================================================

$units = [
    'Piece',
    'Pieces',
    'Box',
    'Boxes',
    'Bag',
    'Bags',
    'Bottle',
    'Bottles',
    'Carton',
    'Cartons',
    'Kg',
    'Grams',
    'Litre',
    'Litres',
    'Pair',
    'Pairs',
    'Dozen',
    'Dozens',
    'Metre',
    'Metres'
];


// =====================================================
// FORM SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $productCode  = trim($_POST['product_code'] ?? '');
    $productName  = trim($_POST['product_name'] ?? '');

    $categoryId = filter_input(
        INPUT_POST,
        'category_id',
        FILTER_VALIDATE_INT
    );

    $unit = trim($_POST['unit'] ?? '');

    $buyingPrice  = trim($_POST['buying_price'] ?? '');
    $sellingPrice = trim($_POST['selling_price'] ?? '');
    $quantity     = trim($_POST['quantity'] ?? '');
    $reorderLevel = trim($_POST['reorder_level'] ?? '');


    // =================================================
    // VALIDATION
    // =================================================

    if ($productCode === '') {

        $error = "Product code is required.";

    } elseif ($productName === '') {

        $error = "Product name is required.";

    } elseif (!$categoryId) {

        $error = "Please select a category.";

    } elseif ($unit === '' || !in_array($unit, $units, true)) {

        $error = "Please select a valid unit.";

    } elseif (
        $buyingPrice === '' ||
        !is_numeric($buyingPrice) ||
        $buyingPrice < 0
    ) {

        $error = "Enter a valid buying price.";

    } elseif (
        $sellingPrice === '' ||
        !is_numeric($sellingPrice) ||
        $sellingPrice < 0
    ) {

        $error = "Enter a valid selling price.";

    } elseif (
        $quantity === '' ||
        !is_numeric($quantity) ||
        $quantity < 0
    ) {

        $error = "Enter a valid quantity.";

    } elseif (
        $reorderLevel === '' ||
        !is_numeric($reorderLevel) ||
        $reorderLevel < 0
    ) {

        $error = "Enter a valid reorder level.";

    } else {


        // =============================================
        // CHECK PRODUCT CODE
        // =============================================

        $check = $pdo->prepare("
            SELECT id
            FROM products
            WHERE product_code = ?
            LIMIT 1
        ");

        $check->execute([
            $productCode
        ]);


        if ($check->fetch()) {

            $error = "A product with this code already exists.";

        } else {


            // =========================================
            // INSERT PRODUCT
            // =========================================

            $insert = $pdo->prepare("
                INSERT INTO products (
                    product_code,
                    product_name,
                    category_id,
                    unit,
                    buying_price,
                    selling_price,
                    quantity,
                    reorder_level
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $insert->execute([
                $productCode,
                $productName,
                $categoryId,
                $unit,
                $buyingPrice,
                $sellingPrice,
                $quantity,
                $reorderLevel
            ]);


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/products/index.php?success=1"
            );

            exit;
        }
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

        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                Add Product
            </h2>

            <p class="text-muted mb-0">
                Add a new product to your inventory.
            </p>

        </div>


        <!-- =================================================
             FORM CARD
             ================================================= -->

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


                        <!-- PRODUCT CODE -->

                        <div class="col-md-6">

                            <label
                                for="product_code"
                                class="form-label fw-semibold"
                            >

                                Product Code

                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="product_code"
                                id="product_code"
                                class="form-control"
                                placeholder="e.g. PROD-001"
                                value="<?= htmlspecialchars($_POST['product_code'] ?? '') ?>"
                                required
                            >

                            <small class="text-muted">
                                A unique code for this product.
                            </small>

                        </div>


                        <!-- PRODUCT NAME -->

                        <div class="col-md-6">

                            <label
                                for="product_name"
                                class="form-label fw-semibold"
                            >

                                Product Name

                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="product_name"
                                id="product_name"
                                class="form-control"
                                placeholder="e.g. Coca Cola 500ml"
                                value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>"
                                required
                            >

                        </div>


                        <!-- CATEGORY -->

                        <div class="col-md-6">

                            <label
                                for="category_id"
                                class="form-label fw-semibold"
                            >

                                Category

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                name="category_id"
                                id="category_id"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    Select Category
                                </option>


                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= (int)$category['id'] ?>"
                                        <?= (
                                            isset($_POST['category_id']) &&
                                            $_POST['category_id'] == $category['id']
                                        ) ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars($category['category_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>


                            <?php if (empty($categories)): ?>

                                <small class="text-danger">

                                    No categories found.

                                    <a
                                        href="/inventory_system/categories/create.php"
                                    >
                                        Create a category first.
                                    </a>

                                </small>

                            <?php endif; ?>

                        </div>


                        <!-- UNIT -->

                        <div class="col-md-6">

                            <label
                                for="unit"
                                class="form-label fw-semibold"
                            >

                                Unit

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                name="unit"
                                id="unit"
                                class="form-select"
                                required
                            >

                                <option value="">
                                    Select Unit
                                </option>


                                <?php foreach ($units as $unitOption): ?>

                                    <option
                                        value="<?= htmlspecialchars($unitOption) ?>"
                                        <?= (
                                            isset($_POST['unit']) &&
                                            $_POST['unit'] === $unitOption
                                        ) ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars($unitOption) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <small class="text-muted">
                                Select how this product is measured or sold.
                            </small>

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
                                    value="<?= htmlspecialchars($_POST['buying_price'] ?? '') ?>"
                                    required
                                >

                            </div>

                        </div>


                        <!-- SELLING PRICE -->

                        <div class="col-md-6">

                            <label
                                for="selling_price"
                                class="form-label fw-semibold"
                            >

                                Selling Price

                                <span class="text-danger">*</span>

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    KES
                                </span>

                                <input
                                    type="number"
                                    name="selling_price"
                                    id="selling_price"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                    value="<?= htmlspecialchars($_POST['selling_price'] ?? '') ?>"
                                    required
                                >

                            </div>

                        </div>


                        <!-- QUANTITY -->

                        <div class="col-md-6">

                            <label
                                for="quantity"
                                class="form-label fw-semibold"
                            >

                                Initial Quantity

                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                min="0"
                                step="1"
                                placeholder="0"
                                value="<?= htmlspecialchars($_POST['quantity'] ?? '0') ?>"
                                required
                            >

                            <small class="text-muted">
                                Starting stock quantity.
                            </small>

                        </div>


                        <!-- REORDER LEVEL -->

                        <div class="col-md-6">

                            <label
                                for="reorder_level"
                                class="form-label fw-semibold"
                            >

                                Reorder Level

                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="number"
                                name="reorder_level"
                                id="reorder_level"
                                class="form-control"
                                min="0"
                                step="1"
                                placeholder="10"
                                value="<?= htmlspecialchars($_POST['reorder_level'] ?? '10') ?>"
                                required
                            >

                            <small class="text-muted">
                                Alert when stock reaches this level.
                            </small>

                        </div>


                    </div>


                    <!-- =================================================
                         BUTTONS
                         ================================================= -->

                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-check-lg me-2"></i>

                            Save Product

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

?>