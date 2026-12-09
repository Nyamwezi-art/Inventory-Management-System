```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Expenses";


// =====================================================
// GET EXPENSES
// =====================================================

$stmt = $pdo->query("
    SELECT
        e.id,
        e.description,
        e.amount,
        e.payment_method,
        e.expense_date,
        e.notes,
        ec.category_name
    FROM expenses e
    LEFT JOIN expense_categories ec
        ON e.expense_category_id = ec.id
    ORDER BY e.expense_date DESC, e.id DESC
");

$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// SUMMARY
// =====================================================

$totalExpenses = count($expenses);

$totalAmount = 0;

$todayAmount = 0;

$monthAmount = 0;

$today = date('Y-m-d');

$currentMonth = date('Y-m');


foreach ($expenses as $expense) {

    $amount = (float)$expense['amount'];

    $totalAmount += $amount;


    if (
        date(
            'Y-m-d',
            strtotime($expense['expense_date'])
        ) === $today
    ) {

        $todayAmount += $amount;

    }


    if (
        date(
            'Y-m',
            strtotime($expense['expense_date'])
        ) === $currentMonth
    ) {

        $monthAmount += $amount;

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
                    Expenses
                </h2>

                <p class="text-muted mb-0">
                    Track and manage business expenses.
                </p>

            </div>


            <a
                href="/inventory_system/expenses/create.php"
                class="btn btn-primary"
            >

                <i class="bi bi-plus-lg me-2"></i>

                Add Expense

            </a>

        </div>


        <!-- =================================================
             SUMMARY CARDS
             ================================================= -->

        <div class="row g-4 mb-4">


            <!-- TOTAL EXPENSES -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Total Expenses
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $totalAmount,
                                        2
                                    ) ?>

                                </div>

                            </div>


                            <div class="stat-card-icon bg-danger bg-opacity-10 text-danger">

                                <i class="bi bi-wallet2"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- THIS MONTH -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    This Month
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $monthAmount,
                                        2
                                    ) ?>

                                </div>

                            </div>


                            <div class="stat-card-icon bg-warning bg-opacity-10 text-warning">

                                <i class="bi bi-calendar-month"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TODAY -->

            <div class="col-md-4">

                <div class="card stat-card">

                    <div class="card-body">

                        <div class="d-flex justify-content-between">

                            <div>

                                <div class="stat-label">
                                    Today
                                </div>

                                <div class="stat-value">

                                    KES
                                    <?= number_format(
                                        $todayAmount,
                                        2
                                    ) ?>

                                </div>

                            </div>


                            <div class="stat-card-icon bg-primary bg-opacity-10 text-primary">

                                <i class="bi bi-calendar-day"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


        </div>


        <!-- =================================================
             EXPENSE TABLE
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <div class="d-flex justify-content-between align-items-center mb-3">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Expense History
                        </h5>

                        <small class="text-muted">

                            <?= $totalExpenses ?>
                            expense(s) recorded

                        </small>

                    </div>


                    <a
                        href="/inventory_system/expenses/create.php"
                        class="btn btn-sm btn-primary"
                    >

                        <i class="bi bi-plus-lg me-1"></i>

                        Add Expense

                    </a>

                </div>


                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>#</th>

                                <th>Description</th>

                                <th>Category</th>

                                <th>Amount</th>

                                <th>Payment</th>

                                <th>Date</th>

                                <th>Notes</th>

                                <th>Action</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php if (empty($expenses)): ?>

                            <tr>

                                <td
                                    colspan="8"
                                    class="text-center py-5"
                                >

                                    <i
                                        class="bi bi-wallet fs-1 text-muted"
                                    ></i>


                                    <p class="text-muted mt-3 mb-0">

                                        No expenses recorded yet.

                                    </p>


                                    <a
                                        href="/inventory_system/expenses/create.php"
                                        class="btn btn-primary btn-sm mt-3"
                                    >

                                        <i class="bi bi-plus-lg me-1"></i>

                                        Record First Expense

                                    </a>

                                </td>

                            </tr>


                        <?php else: ?>


                            <?php foreach (
                                $expenses
                                as $index => $expense
                            ): ?>

                                <tr>


                                    <!-- NUMBER -->

                                    <td>

                                        <?= $index + 1 ?>

                                    </td>


                                    <!-- DESCRIPTION -->

                                    <td>

                                        <strong>

                                            <?= htmlspecialchars(
                                                $expense['description']
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- CATEGORY -->

                                    <td>

                                        <?php if (
                                            !empty(
                                                $expense['category_name']
                                            )
                                        ): ?>

                                            <span class="badge bg-light text-dark border">

                                                <?= htmlspecialchars(
                                                    $expense['category_name']
                                                ) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                Uncategorized
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- AMOUNT -->

                                    <td>

                                        <strong class="text-danger">

                                            KES
                                            <?= number_format(
                                                (float)$expense['amount'],
                                                2
                                            ) ?>

                                        </strong>

                                    </td>


                                    <!-- PAYMENT -->

                                    <td>

                                        <?php

                                        $payment =
                                            $expense['payment_method'];

                                        if ($payment === 'M-Pesa'):

                                        ?>

                                            <span class="badge bg-success">
                                                M-Pesa
                                            </span>

                                        <?php elseif (
                                            $payment === 'Card'
                                        ): ?>

                                            <span class="badge bg-primary">
                                                Card
                                            </span>

                                        <?php elseif (
                                            $payment === 'Bank'
                                        ): ?>

                                            <span class="badge bg-info text-dark">
                                                Bank
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Cash
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- DATE -->

                                    <td>

                                        <?= htmlspecialchars(
                                            date(
                                                'd M Y, H:i',
                                                strtotime(
                                                    $expense['expense_date']
                                                )
                                            )
                                        ) ?>

                                    </td>


                                    <!-- NOTES -->

                                    <td>

                                        <?php if (
                                            !empty($expense['notes'])
                                        ): ?>

                                            <span
                                                title="<?= htmlspecialchars(
                                                    $expense['notes']
                                                ) ?>"
                                            >

                                                <?= htmlspecialchars(
                                                    mb_strimwidth(
                                                        $expense['notes'],
                                                        0,
                                                        30,
                                                        '...'
                                                    )
                                                ) ?>

                                            </span>

                                        <?php else: ?>

                                            <span class="text-muted">
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- ACTION -->

                                    <td>

                                        <div class="d-flex gap-1">


                                            <a
                                                href="/inventory_system/expenses/edit.php?id=<?= (int)$expense['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Edit Expense"
                                            >

                                                <i class="bi bi-pencil"></i>

                                            </a>


                                            <a
                                                href="/inventory_system/expenses/delete.php?id=<?= (int)$expense['id'] ?>"
                                                class="btn btn-sm btn-outline-danger"
                                                title="Delete Expense"
                                                onclick="return confirm('Are you sure you want to delete this expense?');"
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
```
