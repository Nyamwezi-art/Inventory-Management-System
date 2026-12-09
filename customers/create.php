# `customers/create.php`

```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Add Customer";

$error = '';


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $customerName = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $customerType = trim($_POST['customer_type'] ?? 'Walk-in');
    $creditLimit = (float)($_POST['credit_limit'] ?? 0);


    // =================================================
    // VALIDATION
    // =================================================

    if ($customerName === '') {

        $error = "Customer name is required.";

    } elseif (
        !in_array(
            $customerType,
            ['Walk-in', 'Regular', 'Business'],
            true
        )
    ) {

        $error = "Invalid customer type.";

    } elseif ($creditLimit < 0) {

        $error = "Credit limit cannot be negative.";

    } elseif (
        $email !== '' &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = "Please enter a valid email address.";

    } else {

        try {

            // =========================================
            // INSERT CUSTOMER
            // =========================================

            $stmt = $pdo->prepare("
                INSERT INTO customers (
                    customer_name,
                    phone,
                    email,
                    address,
                    customer_type,
                    credit_limit,
                    balance
                )
                VALUES (?, ?, ?, ?, ?, ?, 0.00)
            ");

            $stmt->execute([
                $customerName,
                $phone !== '' ? $phone : null,
                $email !== '' ? $email : null,
                $address !== '' ? $address : null,
                $customerType,
                $creditLimit
            ]);


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/customers/index.php?success="
                . urlencode("Customer added successfully.")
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
                    Add Customer
                </h2>

                <p class="text-muted mb-0">
                    Register a new customer.
                </p>

            </div>


            <a
                href="/inventory_system/customers/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Back to Customers

            </a>

        </div>


        <!-- =================================================
             CUSTOMER FORM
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
                        Customer Information
                    </h5>


                    <div class="row g-4">


                        <!-- CUSTOMER NAME -->

                        <div class="col-md-6">

                            <label
                                for="customer_name"
                                class="form-label fw-semibold"
                            >

                                Customer Name
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="customer_name"
                                id="customer_name"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['customer_name'] ?? ''
                                ) ?>"
                                placeholder="Enter customer name"
                                maxlength="150"
                                required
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
                                placeholder="e.g. 0712345678"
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
                                    $_POST['email'] ?? ''
                                ) ?>"
                                placeholder="customer@example.com"
                                maxlength="100"
                            >

                        </div>


                        <!-- CUSTOMER TYPE -->

                        <div class="col-md-6">

                            <label
                                for="customer_type"
                                class="form-label fw-semibold"
                            >

                                Customer Type

                            </label>

                            <select
                                name="customer_type"
                                id="customer_type"
                                class="form-select"
                            >

                                <option
                                    value="Walk-in"
                                    <?= (
                                        ($_POST['customer_type'] ?? 'Walk-in')
                                        === 'Walk-in'
                                    ) ? 'selected' : '' ?>
                                >
                                    Walk-in
                                </option>

                                <option
                                    value="Regular"
                                    <?= (
                                        ($_POST['customer_type'] ?? '')
                                        === 'Regular'
                                    ) ? 'selected' : '' ?>
                                >
                                    Regular
                                </option>

                                <option
                                    value="Business"
                                    <?= (
                                        ($_POST['customer_type'] ?? '')
                                        === 'Business'
                                    ) ? 'selected' : '' ?>
                                >
                                    Business
                                </option>

                            </select>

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
                                placeholder="Enter customer address"
                            ><?= htmlspecialchars(
                                $_POST['address'] ?? ''
                            ) ?></textarea>

                        </div>


                    </div>


                    <!-- =================================================
                         CREDIT INFORMATION
                         ================================================= -->

                    <h5 class="fw-bold mt-5 mb-3">
                        Credit Information
                    </h5>


                    <div class="row g-4">


                        <!-- CREDIT LIMIT -->

                        <div class="col-md-6">

                            <label
                                for="credit_limit"
                                class="form-label fw-semibold"
                            >

                                Credit Limit

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    KES
                                </span>

                                <input
                                    type="number"
                                    name="credit_limit"
                                    id="credit_limit"
                                    class="form-control"
                                    value="<?= htmlspecialchars(
                                        $_POST['credit_limit'] ?? '0'
                                    ) ?>"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                >

                            </div>

                            <small class="text-muted">
                                Leave as 0 if the customer does not use credit.
                            </small>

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

                            <i class="bi bi-person-plus me-2"></i>

                            Save Customer

                        </button>


                        <a
                            href="/inventory_system/customers/index.php"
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
