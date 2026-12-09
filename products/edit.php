<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Edit Product";

$error = '';


// =====================================================
// GET PRODUCT ID
// =====================================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {

    header("Location: /inventory_system/products/index.php");
    exit;

}


// =====================================================
// GET PRODUCT
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        product_code,
        product_name,
        unit,
        category_id,
        buying_price,
        selling_price,
        quantity,
        reorder_level
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$product = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$product) {

    header("Location: /inventory_system/products/index.php");
    exit;

}


// =====================================================
// GET CATEGORIES
// =====================================================

$categoryStmt = $pdo->query("
    SELECT
        id,
        category_name
    FROM categories
    ORDER BY category_name ASC
");

$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// FORM SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $productCode  = trim($_POST['product_code'] ?? '');
    $productName  = trim($_POST['product_name'] ?? '');
    $unit         = trim($_POST['unit'] ?? '');

    $categoryId = filter_input(
        INPUT_POST,
        'category_id',
        FILTER_VALIDATE_INT
    );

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

    } elseif ($unit === '') {

        $error = "Unit of measure is required.";

    } elseif (!$categoryId) {

        $error = "Please select a category.";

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
        // CHECK DUPLICATE PRODUCT CODE
        // =============================================

        $check = $pdo->prepare("
            SELECT id
            FROM products
            WHERE product_code = ?
            AND id != ?
            LIMIT 1
        ");

        $check->execute([
            $productCode,
            $id
        ]);


        if ($check->fetch()) {

            $error = "Another product already uses this product code.";

        } else {


            // =========================================
            // UPDATE PRODUCT
            // =========================================

            $update = $pdo->prepare("
                UPDATE products
                SET
                    product_code = ?,
                    product_name = ?,
                    unit = ?,
                    category_id = ?,
                    buying_price = ?,
                    selling_price = ?,
                    quantity = ?,
                    reorder_level = ?
                WHERE id = ?
            ");

            $update->execute([
                $productCode,
                $productName,
                $unit,
                $categoryId,
                $buyingPrice,
                $sellingPrice,
                $quantity,
                $reorderLevel,
                $id
            ]);


            header(
                "Location: /inventory_system/products/index.php?updated=1"
            );

            exit;

        }

    }


    // Keep submitted values
    $product['product_code']  = $productCode;
    $product['product_name']  = $productName;
    $product['unit']          = $unit;
    $product['category_id']   = $categoryId;
    $product['buying_price']  = $buyingPrice;
    $product['selling_price'] = $sellingPrice;
    $product['quantity']      = $quantity;
    $product['reorder_level'] = $reorderLevel;

}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

?>


<div class="main-content">

    <main class="content-area">


        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                Edit Product
            </h2>

            <p class="text-muted mb-0">
                Update product or construction material information.
            </p>

        </div>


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
                                value="<?= htmlspecialchars($product['product_code']) ?>"
                                required
                            >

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
                                value="<?= htmlspecialchars($product['product_name']) ?>"
                                required
                            >

                        </div>


                        <!-- UNIT -->

                        <div class="col-md-6">

                            <label
                                for="unit"
                                class="form-label fw-semibold"
                            >
                                Unit of Measure
                                <span class="text-danger">*</span>
                            </label>

                            <?php

                            $units = [
                                'Pieces',
                                'Bags',
                                'Tonnes',
                                'Kilograms',
                                'Litres',
                                'Metres',
                                'Boxes',
                                'Rolls',
                                'Packets',
                                'Sets'
                            ];

                            ?>

                            <select
                                name="unit"
                                id="unit"
                                class="form-select"
                                required
                            >

                                <?php foreach ($units as $unitOption): ?>

                                    <option
                                        value="<?= htmlspecialchars($unitOption) ?>"
                                        <?= $product['unit'] === $unitOption ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars($unitOption) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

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
                                        <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>
                                    >

                                        <?= htmlspecialchars($category['category_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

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
                                    value="<?= htmlspecialchars($product['buying_price']) ?>"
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
                                    value="<?= htmlspecialchars($product['selling_price']) ?>"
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
                                Quantity
                                <span class="text-danger">*</span>
                            </label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                min="0"
                                step="1"
                                value="<?= htmlspecialchars($product['quantity']) ?>"
                                required
                            >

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
                                value="<?= htmlspecialchars($product['reorder_level']) ?>"
                                required
                            >

                        </div>


                    </div>


                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-check-lg me-2"></i>

                            Update Product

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