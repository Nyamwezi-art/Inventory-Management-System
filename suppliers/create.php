# `suppliers/create.php`

```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Add Supplier";

$error = '';


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $supplierName = trim($_POST['supplier_name'] ?? '');
    $companyName  = trim($_POST['company_name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $taxPin       = trim($_POST['tax_pin'] ?? '');
    $notes        = trim($_POST['notes'] ?? '');


    // =================================================
    // VALIDATION
    // =================================================

    if ($supplierName === '') {

        $error = "Supplier name is required.";

    } elseif (
        $email !== '' &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = "Please enter a valid email address.";

    } else {

        try {

            // =========================================
            // INSERT SUPPLIER
            // =========================================

            $stmt = $pdo->prepare("
                INSERT INTO suppliers (
                    supplier_name,
                    company_name,
                    phone,
                    email,
                    address,
                    tax_pin,
                    notes
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $supplierName,
                $companyName !== '' ? $companyName : null,
                $phone !== '' ? $phone : null,
                $email !== '' ? $email : null,
                $address !== '' ? $address : null,
                $taxPin !== '' ? $taxPin : null,
                $notes !== '' ? $notes : null
            ]);


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/suppliers/index.php?success="
                . urlencode("Supplier added successfully.")
            );

            exit;


        } catch (Throwable $e) {

            $error = $e->getMessage();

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

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Add Supplier
                </h2>

                <p class="text-muted mb-0">
                    Register a new supplier.
                </p>

            </div>


            <a
                href="/inventory_system/suppliers/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Back to Suppliers

            </a>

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


                    <!-- =================================================
                         BASIC INFORMATION
                         ================================================= -->

                    <h5 class="fw-bold mb-3">
                        Supplier Information
                    </h5>


                    <div class="row g-4">


                        <!-- SUPPLIER NAME -->

                        <div class="col-md-6">

                            <label
                                for="supplier_name"
                                class="form-label fw-semibold"
                            >

                                Supplier Name
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="supplier_name"
                                id="supplier_name"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['supplier_name'] ?? ''
                                ) ?>"
                                maxlength="150"
                                placeholder="Enter supplier name"
                                required
                            >

                        </div>


                        <!-- COMPANY -->

                        <div class="col-md-6">

                            <label
                                for="company_name"
                                class="form-label fw-semibold"
                            >

                                Company Name

                            </label>

                            <input
                                type="text"
                                name="company_name"
                                id="company_name"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['company_name'] ?? ''
                                ) ?>"
                                maxlength="150"
                                placeholder="Enter company name"
                            >

                        </div>


                        <!-- PHONE -->

                        <div class="col-md-6">

                            <label
                                for="phone"
                                class="form-label fw-semibold"
                            >

                                Phone Number

                            </label>

                            <input
                                type="text"
                                name="phone"
                                id="phone"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['phone'] ?? ''
                                ) ?>"
                                maxlength="30"
                                placeholder="e.g. 0712345678"
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="col-md-6">

                            <label
                                for="email"
                                class="form-label fw-semibold"
                            >

                                Email Address

                            </label>

                            <input
                                type="email"
                                name="email"
                                id="email"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['email'] ?? ''
                                ) ?>"
                                maxlength="100"
                                placeholder="supplier@example.com"
                            >

                        </div>


                        <!-- ADDRESS -->

                        <div class="col-12">

                            <label
                                for="address"
                                class="form-label fw-semibold"
                            >

                                Address

                            </label>

                            <textarea
                                name="address"
                                id="address"
                                class="form-control"
                                rows="3"
                                placeholder="Enter supplier address"
                            ><?= htmlspecialchars(
                                $_POST['address'] ?? ''
                            ) ?></textarea>

                        </div>


                        <!-- TAX PIN -->

                        <div class="col-md-6">

                            <label
                                for="tax_pin"
                                class="form-label fw-semibold"
                            >

                                Tax PIN

                            </label>

                            <input
                                type="text"
                                name="tax_pin"
                                id="tax_pin"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['tax_pin'] ?? ''
                                ) ?>"
                                maxlength="50"
                                placeholder="Enter supplier tax PIN"
                            >

                        </div>


                        <!-- NOTES -->

                        <div class="col-12">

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
                                rows="4"
                                placeholder="Additional supplier notes..."
                            ><?= htmlspecialchars(
                                $_POST['notes'] ?? ''
                            ) ?></textarea>

                        </div>


                    </div>


                    <!-- =================================================
                         BUTTONS
                         ================================================= -->

                    <div class="mt-5 pt-3 border-top">


                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-truck me-2"></i>

                            Save Supplier

                        </button>


                        <a
                            href="/inventory_system/suppliers/index.php"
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


<?php

require_once __DIR__ . '/../includes/footer.php';

?>
```
