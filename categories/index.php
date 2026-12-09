<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Categories";

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';


// Get all categories
$stmt = $pdo->query("
    SELECT 
        id,
        category_name,
        description
    FROM categories
    ORDER BY id DESC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="main-content">

    <main class="content-area">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Categories
                </h2>

                <p class="text-muted mb-0">
                    Manage your product categories.
                </p>

            </div>


            <a
                href="/inventory_system/categories/create.php"
                class="btn btn-primary"
            >
                <i class="bi bi-plus-lg me-2"></i>
                Add Category
            </a>

        </div>


        <!-- Categories Card -->
        <div class="card stat-card">

            <div class="card-body">

                <?php if (isset($_GET['success'])): ?>

                    <div class="alert alert-success alert-dismissible fade show">

                        <i class="bi bi-check-circle me-2"></i>

                        Category added successfully.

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

        Category updated successfully.
        <?php if (isset($_GET['error']) && $_GET['error'] === 'used'): ?>

    <div class="alert alert-warning alert-dismissible fade show">

        <i class="bi bi-exclamation-triangle me-2"></i>

        This category cannot be deleted because it has products assigned to it.

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
        ></button>

    </div>

<?php endif; ?>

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

                        Category deleted successfully.

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                        ></button>

                    </div>

                <?php endif; ?>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Category Name</th>

                                <th>Description</th>

                                <th class="text-end">
                                    Actions
                                </th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php if (empty($categories)): ?>

                                <tr>

                                    <td
                                        colspan="4"
                                        class="text-center py-5"
                                    >

                                        <i
                                            class="bi bi-tags fs-1 text-muted"
                                        ></i>

                                        <p class="text-muted mt-3 mb-0">
                                            No categories found.
                                        </p>

                                        <a
                                            href="/inventory_system/categories/create.php"
                                            class="btn btn-primary btn-sm mt-3"
                                        >
                                            <i class="bi bi-plus-lg me-1"></i>
                                            Add Your First Category
                                        </a>

                                    </td>

                                </tr>

                            <?php else: ?>


                                <?php foreach ($categories as $index => $category): ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>


                                        <td>

                                            <strong>
                                                <?= htmlspecialchars($category['category_name']) ?>
                                            </strong>

                                        </td>


                                        <td>

                                            <?=
                                                !empty($category['description'])
                                                ? htmlspecialchars($category['description'])
                                                : '<span class="text-muted">No description</span>'
                                            ?>

                                        </td>


                                        <td class="text-end">

                                            <a
                                                href="/inventory_system/categories/edit.php?id=<?= (int)$category['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit"
                                            >
                                                <i class="bi bi-pencil"></i>
                                            </a>


                                            <a
                                                href="/inventory_system/categories/delete.php?id=<?= (int)$category['id'] ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete"
                                                onclick="return confirm('Are you sure you want to delete this category?');"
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