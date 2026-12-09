<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Products";


// =====================================================
// SEARCH & FILTER
// =====================================================

$search = trim($_GET['search'] ?? '');

$categoryId = filter_input(
    INPUT_GET,
    'category_id',
    FILTER_VALIDATE_INT
);


// =====================================================
// GET CATEGORIES FOR FILTER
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
// GET PRODUCTS
// =====================================================

$sql = "
    SELECT
        p.id,
        p.product_code,
        p.product_name,
        p.category_id,
        p.unit,
        p.buying_price,
        p.selling_price,
        p.quantity,
        p.reorder_level,
        p.product_image,
        p.created_at,
        c.category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    WHERE 1 = 1
";

$params = [];


// =====================================================
// SEARCH
// =====================================================

if ($search !== '') {

    $sql .= "
        AND (
            p.product_name LIKE ?
            OR p.product_code LIKE ?
        )
    ";

    $searchValue = '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
}


// =====================================================
// CATEGORY FILTER
// =====================================================

if ($categoryId) {

    $sql .= "
        AND p.category_id = ?
    ";

    $params[] = $categoryId;
}


$sql .= "
    ORDER BY p.id DESC
";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalProducts = count($products);

$totalStockValue = 0;

$lowStockCount = 0;


foreach ($products as $product) {

    $totalStockValue +=
        (float)$product['buying_price'] *
        (int)$product['quantity'];


    if (
        (int)$product['quantity'] <=
        (int)$product['reorder_level']
    ) {

        $lowStockCount++;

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
                    Products
                </h2>

                <p class="text-muted mb-0">
                    Manage your inventory products and stock levels.
                </p>

            </div>


            <a
                href="/inventory_system/products/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-plus-lg me-2"></i>

                Add Product

            </a>

        </div>


        <!-- =================================================
             SUCCESS MESSAGES
             ================================================= -->

        <?php if (isset($_GET['success'])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                Product added successfully.

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['updated'])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                Product updated successfully.

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET['deleted'])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                Product deleted successfully.

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY CARDS
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- PRODUCTS -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Products
                                </div>

                                <div class="stat-value">
                                    <?= $totalProducts ?>
                                </div>

                            </div>


                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-box-seam"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- STOCK VALUE -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Stock Value
                                </div>

                                <div class="stat-value">
                                    KES <?= number_format($totalStockValue, 2) ?>
                                </div>

                            </div>


                            <div class="stat-card-icon bg-success bg-opacity-10 text-success">

                                <i class="bi bi-cash-stack"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- LOW STOCK -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Low Stock Items
                                </div>

                                <div class="stat-value">
                                    <?= $lowStockCount ?>
                                </div>

                            </div>


                            <div class="stat-card-icon bg-warning bg-opacity-10 text-warning">

                                <i class="bi bi-exclamation-triangle"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             SEARCH & FILTER
             ================================================= -->

        <div class="card stat-card mb-4">

            <div class="card-body">

                <form
                    method="GET"
                    class="row g-3"
                >


                    <!-- SEARCH -->

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Search
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">

                                <i class="bi bi-search"></i>

                            </span>

                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search product name or code..."
                                value="<?= htmlspecialchars($search) ?>"
                            >

                        </div>

                    </div>


                    <!-- CATEGORY -->

                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Category
                        </label>

                        <select
                            name="category_id"
                            class="form-select"
                        >

                            <option value="">
                                All Categories
                            </option>


                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int)$category['id'] ?>"
                                    <?= $categoryId == $category['id'] ? 'selected' : '' ?>
                                >

                                    <?= htmlspecialchars($category['category_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- BUTTONS -->

                    <div class="col-md-2 d-flex align-items-end">

                        <div class="d-flex gap-2 w-100">

                            <button
                                type="submit"
                                class="btn btn-primary flex-fill"
                            >

                                <i class="bi bi-search"></i>

                            </button>


                            <a
                                href="/inventory_system/products/index.php"
                                class="btn btn-outline-secondary"
                            >

                                <i class="bi bi-arrow-clockwise"></i>

                            </a>

                        </div>

                    </div>


                </form>

            </div>

        </div>


        <!-- =================================================
             PRODUCTS TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Product List
                        </h5>

                        <small class="text-muted">
                            <?= $totalProducts ?> product(s) displayed
                        </small>

                    </div>


                    <a
                        href="/inventory_system/products/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-plus-lg me-1"></i>

                        Add Product

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Product</th>

                                <th>Code</th>

                                <th>Category</th>

                                <th>Unit</th>

                                <th>Buying Price</th>

                                <th>Selling Price</th>

                                <th>Quantity</th>

                                <th>Status</th>

                                <th class="text-end">
                                    Actions
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($products)): ?>

                                <tr>

                                    <td
                                        colspan="10"
                                        class="text-center py-5"
                                    >

                                        <i
                                            class="bi bi-box-seam fs-1 text-muted"
                                        ></i>

                                        <p class="text-muted mt-3 mb-0">

                                            No products found.

                                        </p>


                                        <a
                                            href="/inventory_system/products/create.php"
                                            class="btn btn-primary btn-sm mt-3"
                                        >

                                            <i class="bi bi-plus-lg me-1"></i>

                                            Add Your First Product

                                        </a>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($products as $index => $product): ?>


                                    <?php

                                    $quantity =
                                        (int)$product['quantity'];

                                    $reorderLevel =
                                        (int)$product['reorder_level'];

                                    $isLowStock =
                                        $quantity <= $reorderLevel;

                                    ?>


                                    <tr>


                                        <!-- NUMBER -->

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>


                                        <!-- PRODUCT -->

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars($product['product_name']) ?>
                                            </strong>

                                        </td>


                                        <!-- CODE -->

                                        <td>

                                            <span class="badge bg-light text-dark border">

                                                <?= htmlspecialchars($product['product_code']) ?>

                                            </span>

                                        </td>


                                        <!-- CATEGORY -->

                                        <td>

                                            <?php if ($product['category_name']): ?>

                                                <?= htmlspecialchars($product['category_name']) ?>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    Uncategorized
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- UNIT -->

                                        <td>

                                            <span class="badge bg-light text-dark border">

                                                <?= htmlspecialchars($product['unit'] ?: 'Piece') ?>

                                            </span>

                                        </td>


                                        <!-- BUYING PRICE -->

                                        <td>

                                            KES
                                            <?= number_format(
                                                (float)$product['buying_price'],
                                                2
                                            ) ?>

                                        </td>


                                        <!-- SELLING PRICE -->

                                        <td>

                                            KES
                                            <?= number_format(
                                                (float)$product['selling_price'],
                                                2
                                            ) ?>

                                        </td>


                                        <!-- QUANTITY -->

                                        <td>

                                            <strong>
                                                <?= $quantity ?>
                                            </strong>

                                        </td>


                                        <!-- STATUS -->

                                        <td>

                                            <?php if ($quantity <= 0): ?>

                                                <span class="badge bg-danger">
                                                    Out of Stock
                                                </span>

                                            <?php elseif ($isLowStock): ?>

                                                <span class="badge bg-warning text-dark">
                                                    Low Stock
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-success">
                                                    In Stock
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- ACTIONS -->

                                        <td class="text-end">

                                            <a
                                                href="/inventory_system/products/edit.php?id=<?= (int)$product['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit"
                                            >

                                                <i class="bi bi-pencil"></i>

                                            </a>


                                            <a
                                                href="/inventory_system/products/delete.php?id=<?= (int)$product['id'] ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete"
                                                onclick="return confirm('Are you sure you want to delete this product?');"
                                            >

                                                <i class="bi bi-trash"></i>

                                            </a>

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