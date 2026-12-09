<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Edit Category";

$error = '';


// Get category ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {

    header("Location: /inventory_system/categories/index.php");
    exit;

}


// Get category
$stmt = $pdo->prepare("
    SELECT id, category_name, description
    FROM categories
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$id]);

$category = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$category) {

    header("Location: /inventory_system/categories/index.php");
    exit;

}


// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $categoryName = trim($_POST['category_name'] ?? '');
    $description = trim($_POST['description'] ?? '');


    // Validation
    if ($categoryName === '') {

        $error = "Category name is required.";

    } else {

        // Check duplicate category
        $check = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE category_name = ?
            AND id != ?
            LIMIT 1
        ");

        $check->execute([
            $categoryName,
            $id
        ]);


        if ($check->fetch()) {

            $error = "Another category with this name already exists.";

        } else {

            // Update category
            $update = $pdo->prepare("
                UPDATE categories
                SET
                    category_name = ?,
                    description = ?
                WHERE id = ?
            ");

            $update->execute([
                $categoryName,
                $description,
                $id
            ]);


            header(
                "Location: /inventory_system/categories/index.php?updated=1"
            );

            exit;

        }

    }


    // Keep submitted values if validation fails
    $category['category_name'] = $categoryName;
    $category['description'] = $description;

}


require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

?>


<div class="main-content">

    <main class="content-area">


        <!-- Page Header -->

        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                Edit Category
            </h2>

            <p class="text-muted mb-0">
                Update the category information.
            </p>

        </div>


        <!-- Form Card -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">


                    <!-- Category Name -->

                    <div class="mb-3">

                        <label
                            for="category_name"
                            class="form-label fw-semibold"
                        >

                            Category Name

                            <span class="text-danger">*</span>

                        </label>


                        <input
                            type="text"
                            name="category_name"
                            id="category_name"
                            class="form-control"
                            value="<?= htmlspecialchars($category['category_name']) ?>"
                            required
                        >

                    </div>


                    <!-- Description -->

                    <div class="mb-4">

                        <label
                            for="description"
                            class="form-label fw-semibold"
                        >

                            Description

                        </label>


                        <textarea
                            name="description"
                            id="description"
                            class="form-control"
                            rows="4"
                        ><?= htmlspecialchars($category['description'] ?? '') ?></textarea>

                    </div>


                    <!-- Buttons -->

                    <div class="d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-check-lg me-2"></i>

                            Update Category

                        </button>


                        <a
                            href="/inventory_system/categories/index.php"
                            class="btn btn-outline-secondary"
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