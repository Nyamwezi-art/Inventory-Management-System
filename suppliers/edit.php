```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Edit Supplier";

$error = '';


// =====================================================
// GET SUPPLIER ID
// =====================================================

$supplierId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$supplierId) {

    header(
        "Location: /inventory_system/suppliers/index.php"
    );

    exit;
}


// =====================================================
// GET SUPPLIER
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        supplier_name,
        company_name,
        phone,
        email,
        address,
        tax_pin,
        notes
    FROM suppliers
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$supplierId]);

$supplier = $stmt->fetch(PDO::FETCH_ASSOC);


if (!$supplier) {

    header(
        "Location: /inventory_system/suppliers/index.php?success="
        . urlencode("Supplier not found.")
    );

    exit;
}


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
            // UPDATE SUPPLIER
            // =========================================

            $update = $pdo->prepare("
                UPDATE suppliers
                SET
                    supplier_name = ?,
                    company_name = ?,
                    phone = ?,
                    email = ?,
                    address = ?,
                    tax_pin = ?,
                    notes = ?
                WHERE id = ?
            ");

            $update->execute([
                $supplierName,
                $companyName !== '' ? $companyName : null,
                $phone !== '' ? $phone : null,
                $email !== '' ? $email : null,
                $address !== '' ? $address : null,
                $taxPin !== '' ? $taxPin : null,
                $notes !== '' ? $notes : null,
                $supplierId
            ]);


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/suppliers/index.php?success="
                . urlencode("Supplier updated successfully.")
            );

            exit;


        } catch (Throwable $e) {

            $error = $e->getMessage();

        }
    }


    // =================================================
    // KEEP FORM VALUES AFTER ERROR
    // =================================================

    $supplier['supplier_name'] = $supplierName;
    $supplier['company_name']  = $companyName;
    $supplier['phone']         = $phone;
    $supplier['email']         = $email;
    $supplier['address']       = $address;
    $supplier['tax_pin']      = $taxPin;
    $supplier['notes']         = $notes;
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
                    Edit Supplier
                </h2>

                <p class="text-muted mb-0">
                    Update supplier information.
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
                                    $supplier['supplier_name']
                                ) ?>"
                                maxlength="150"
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
                                    $supplier['company_name'] ?? ''
                                ) ?>"
                                maxlength="150"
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
                                    $supplier['phone'] ?? ''
                                ) ?>"
                                maxlength="30"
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
                                    $supplier['email'] ?? ''
                                ) ?>"
                                maxlength="100"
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
                            ><?= htmlspecialchars(
                                $supplier['address'] ?? ''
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
                                    $supplier['tax_pin'] ?? ''
                                ) ?>"
                                maxlength="50"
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
                            ><?= htmlspecialchars(
                                $supplier['notes'] ?? ''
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

                            <i class="bi bi-save me-2"></i>

                            Update Supplier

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
