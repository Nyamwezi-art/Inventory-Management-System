<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Customers";


// =====================================================
// GET CUSTOMERS
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        customer_name,
        phone,
        email,
        address,
        customer_type,
        credit_limit,
        balance,
        created_at
    FROM customers
    ORDER BY id DESC
");

$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalCustomers = count($customers);

$businessCustomers = 0;
$regularCustomers = 0;
$totalBalance = 0;

foreach ($customers as $customer) {

    if ($customer['customer_type'] === 'Business') {
        $businessCustomers++;
    }

    if ($customer['customer_type'] === 'Regular') {
        $regularCustomers++;
    }

    $totalBalance += (float)$customer['balance'];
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
                    Customers
                </h2>

                <p class="text-muted mb-0">
                    Manage your customers and their account information.
                </p>

            </div>


            <a
                href="/inventory_system/customers/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-person-plus me-2"></i>

                Add Customer

            </a>

        </div>


        <!-- =================================================
             SUCCESS MESSAGE
             ================================================= -->

        <?php if (isset($_GET['success'])): ?>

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
             SUMMARY CARDS
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- TOTAL CUSTOMERS -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Customers
                                </div>

                                <div class="stat-value">
                                    <?= $totalCustomers ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-people"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- REGULAR -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Regular
                                </div>

                                <div class="stat-value">
                                    <?= $regularCustomers ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-success bg-opacity-10 text-success">

                                <i class="bi bi-person-check"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- BUSINESS -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Business
                                </div>

                                <div class="stat-value">
                                    <?= $businessCustomers ?>
                                </div>

                            </div>

                            <div class="stat-card-icon bg-info bg-opacity-10 text-info">

                                <i class="bi bi-building"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- BALANCE -->

            <div class="col-md-3">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Customer Balance
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $totalBalance,
                                        2
                                    ) ?>

                                </div>

                            </div>

                            <div class="stat-card-icon bg-warning bg-opacity-10 text-warning">

                                <i class="bi bi-wallet2"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             CUSTOMER TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Customer List
                        </h5>

                        <small class="text-muted">
                            <?= $totalCustomers ?> customer(s) registered
                        </small>

                    </div>


                    <a
                        href="/inventory_system/customers/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-person-plus me-1"></i>

                        Add Customer

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Customer</th>

                                <th>Phone</th>

                                <th>Email</th>

                                <th>Type</th>

                                <th>Credit Limit</th>

                                <th>Balance</th>

                                <th>Added</th>

                                <th>Actions</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (empty($customers)): ?>

                                <tr>

                                    <td
                                        colspan="9"
                                        class="text-center py-5"
                                    >

                                        <i
                                            class="bi bi-people fs-1 text-muted"
                                        ></i>

                                        <p class="text-muted mt-3 mb-0">

                                            No customers registered yet.

                                        </p>


                                        <a
                                            href="/inventory_system/customers/create.php"
                                            class="btn btn-primary btn-sm mt-3"
                                        >

                                            <i class="bi bi-person-plus me-1"></i>

                                            Add First Customer

                                        </a>

                                    </td>

                                </tr>


                            <?php else: ?>


                                <?php foreach ($customers as $index => $customer): ?>

                                    <tr>


                                        <!-- NUMBER -->

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>


                                        <!-- CUSTOMER -->

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars(
                                                    $customer['customer_name']
                                                ) ?>
                                            </strong>

                                            <?php if (!empty($customer['address'])): ?>

                                                <br>

                                                <small class="text-muted">

                                                    <?= htmlspecialchars(
                                                        $customer['address']
                                                    ) ?>

                                                </small>

                                            <?php endif; ?>

                                        </td>


                                        <!-- PHONE -->

                                        <td>

                                            <?= !empty($customer['phone'])
                                                ? htmlspecialchars($customer['phone'])
                                                : '<span class="text-muted">—</span>'
                                            ?>

                                        </td>


                                        <!-- EMAIL -->

                                        <td>

                                            <?= !empty($customer['email'])
                                                ? htmlspecialchars($customer['email'])
                                                : '<span class="text-muted">—</span>'
                                            ?>

                                        </td>


                                        <!-- TYPE -->

                                        <td>

                                            <?php if ($customer['customer_type'] === 'Business'): ?>

                                                <span class="badge bg-info">
                                                    Business
                                                </span>

                                            <?php elseif ($customer['customer_type'] === 'Regular'): ?>

                                                <span class="badge bg-success">
                                                    Regular
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-secondary">
                                                    Walk-in
                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- CREDIT LIMIT -->

                                        <td>

                                            KES
                                            <?= number_format(
                                                (float)$customer['credit_limit'],
                                                2
                                            ) ?>

                                        </td>


                                        <!-- BALANCE -->

                                        <td>

                                            <?php if ((float)$customer['balance'] > 0): ?>

                                                <strong class="text-danger">

                                                    KES
                                                    <?= number_format(
                                                        (float)$customer['balance'],
                                                        2
                                                    ) ?>

                                                </strong>

                                            <?php else: ?>

                                                <span class="text-success">

                                                    KES 0.00

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                        <!-- DATE -->

                                        <td>

                                            <?= htmlspecialchars(
                                                date(
                                                    'd M Y',
                                                    strtotime(
                                                        $customer['created_at']
                                                    )
                                                )
                                            ) ?>

                                        </td>


                                        <!-- ACTIONS -->

                                        <td>

                                            <div class="btn-group">

                                                <a
                                                    href="/inventory_system/customers/edit.php?id=<?= (int)$customer['id'] ?>"
                                                    class="btn btn-sm btn-outline-primary"
                                                    title="Edit Customer"
                                                >

                                                    <i class="bi bi-pencil"></i>

                                                </a>


                                                <a
                                                    href="/inventory_system/customers/delete.php?id=<?= (int)$customer['id'] ?>"
                                                    class="btn btn-sm btn-outline-danger"
                                                    title="Delete Customer"
                                                    onclick="return confirm('Are you sure you want to delete this customer?');"
                                                >

                                                    <i class="bi bi-trash"></i>

                                                </a>

                                            </div>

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