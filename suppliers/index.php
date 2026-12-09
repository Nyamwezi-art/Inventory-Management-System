# `suppliers/index.php`

```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Suppliers";


// =====================================================
// GET SUPPLIERS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        supplier_name,
        company_name,
        phone,
        email,
        address,
        tax_pin,
        notes,
        created_at
    FROM suppliers
    ORDER BY id DESC
");

$suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalSuppliers = count($suppliers);

?>

<?php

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
                    Suppliers
                </h2>

                <p class="text-muted mb-0">
                    Manage your suppliers and supplier information.
                </p>

            </div>


            <a
                href="/inventory_system/suppliers/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-plus-lg me-2"></i>

                Add Supplier

            </a>

        </div>


        <!-- =================================================
             SUCCESS MESSAGE
             ================================================= -->

        <?php if (!empty($_GET['success'])): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                <?= htmlspecialchars($_GET['success']) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <!-- =================================================
             SUMMARY
             ================================================= -->

        <div class="row g-4 mb-4">

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Suppliers
                                </div>

                                <div class="stat-value">
                                    <?= $totalSuppliers ?>
                                </div>

                            </div>


                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-truck"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             SUPPLIERS TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Supplier List
                        </h5>

                        <small class="text-muted">
                            <?= $totalSuppliers ?> supplier(s) registered
                        </small>

                    </div>


                    <a
                        href="/inventory_system/suppliers/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-plus-lg me-1"></i>

                        Add Supplier

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Supplier</th>

                                <th>Company</th>

                                <th>Phone</th>

                                <th>Email</th>

                                <th>Tax PIN</th>

                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($suppliers)): ?>

                                <tr>

                                    <td
                                        colspan="7"
                                        class="text-center py-5"
                                    >

                                        <i
                                            class="bi bi-truck fs-1 text-muted"
                                        ></i>

                                        <p class="text-muted mt-3 mb-0">
                                            No suppliers registered yet.
                                        </p>


                                        <a
                                            href="/inventory_system/suppliers/create.php"
                                            class="btn btn-primary btn-sm mt-3"
                                        >

                                            <i class="bi bi-plus-lg me-1"></i>

                                            Add First Supplier

                                        </a>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($suppliers as $index => $supplier): ?>

                                    <tr>


                                        <!-- NUMBER -->

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>


                                        <!-- SUPPLIER -->

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $supplier['supplier_name']
                                                ) ?>
                                            </strong>

                                        </td>


                                        <!-- COMPANY -->

                                        <td>

                                            <?php if (!empty($supplier['company_name'])): ?>

                                                <?= htmlspecialchars(
                                                    $supplier['company_name']
                                                ) ?>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    —
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- PHONE -->

                                        <td>

                                            <?php if (!empty($supplier['phone'])): ?>

                                                <?= htmlspecialchars(
                                                    $supplier['phone']
                                                ) ?>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    —
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- EMAIL -->

                                        <td>

                                            <?php if (!empty($supplier['email'])): ?>

                                                <?= htmlspecialchars(
                                                    $supplier['email']
                                                ) ?>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    —
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- TAX PIN -->

                                        <td>

                                            <?php if (!empty($supplier['tax_pin'])): ?>

                                                <span class="badge bg-light text-dark border">

                                                    <?= htmlspecialchars(
                                                        $supplier['tax_pin']
                                                    ) ?>

                                                </span>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    —
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- ACTIONS -->

                                        <td>

                                            <a
                                                href="/inventory_system/suppliers/edit.php?id=<?= (int)$supplier['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit Supplier"
                                            >

                                                <i class="bi bi-pencil"></i>

                                            </a>


                                            <a
                                                href="/inventory_system/suppliers/delete.php?id=<?= (int)$supplier['id'] ?>"
                                                class="btn btn-sm btn-outline-danger ms-1"
                                                title="Delete Supplier"
                                                onclick="return confirm('Are you sure you want to delete this supplier?');"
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
```
