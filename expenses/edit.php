```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Edit Expense";

$error = '';


// =====================================================
// GET EXPENSE ID
// =====================================================

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id) {
    header("Location: /inventory_system/expenses/index.php");
    exit;
}


// =====================================================
// GET EXPENSE
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        expense_category_id,
        description,
        amount,
        payment_method,
        expense_date,
        notes
    FROM expenses
    WHERE id = ?
");

$stmt->execute([$id]);

$expense = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$expense) {
    header("Location: /inventory_system/expenses/index.php");
    exit;
}


// =====================================================
// GET CATEGORIES
// =====================================================

$categoryStmt = $pdo->query("
    SELECT
        id,
        category_name
    FROM expense_categories
    ORDER BY category_name ASC
");

$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// UPDATE EXPENSE
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $categoryId = filter_input(
        INPUT_POST,
        'expense_category_id',
        FILTER_VALIDATE_INT
    );

    $description = trim(
        $_POST['description'] ?? ''
    );

    $amount = filter_input(
        INPUT_POST,
        'amount',
        FILTER_VALIDATE_FLOAT
    );

    $paymentMethod = $_POST['payment_method'] ?? 'Cash';

    $expenseDate = $_POST['expense_date'] ?? '';

    $notes = trim(
        $_POST['notes'] ?? ''
    );


    // =================================================
    // VALIDATION
    // =================================================

    if ($description === '') {

        $error = "Please enter an expense description.";

    } elseif ($amount === false || $amount <= 0) {

        $error = "Please enter a valid expense amount.";

    } elseif (
        !in_array(
            $paymentMethod,
            ['Cash', 'M-Pesa', 'Card', 'Bank'],
            true
        )
    ) {

        $error = "Invalid payment method.";

    } elseif ($expenseDate === '') {

        $error = "Please select an expense date.";

    } else {

        try {

            // =========================================
            // UPDATE
            // =========================================

            $updateStmt = $pdo->prepare("
                UPDATE expenses
                SET
                    expense_category_id = ?,
                    description = ?,
                    amount = ?,
                    payment_method = ?,
                    expense_date = ?,
                    notes = ?
                WHERE id = ?
            ");

            $updateStmt->execute([
                $categoryId ?: null,
                $description,
                $amount,
                $paymentMethod,
                $expenseDate,
                $notes !== '' ? $notes : null,
                $id
            ]);


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/expenses/index.php?updated=1"
            );

            exit;

        } catch (Throwable $e) {

            $error = $e->getMessage();

        }

    }


    // Keep entered values if validation fails

    $expense['expense_category_id'] =
        $categoryId ?: null;

    $expense['description'] =
        $description;

    $expense['amount'] =
        $amount !== false ? $amount : '';

    $expense['payment_method'] =
        $paymentMethod;

    $expense['expense_date'] =
        $expenseDate;

    $expense['notes'] =
        $notes;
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


        <!-- PAGE HEADER -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h2 class="fw-bold mb-1">
                    Edit Expense
                </h2>

                <p class="text-muted mb-0">
                    Update the selected expense.
                </p>

            </div>


            <a
                href="/inventory_system/expenses/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Back to Expenses

            </a>

        </div>


        <!-- FORM -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST">


                    <div class="row g-4">


                        <!-- CATEGORY -->

                        <div class="col-md-6">

                            <label
                                for="expense_category_id"
                                class="form-label fw-semibold"
                            >

                                Category

                            </label>


                            <select
                                name="expense_category_id"
                                id="expense_category_id"
                                class="form-select"
                            >

                                <option value="">
                                    Uncategorized
                                </option>


                                <?php foreach ($categories as $category): ?>

                                    <option
                                        value="<?= (int)$category['id'] ?>"
                                        <?= (
                                            (int)$expense['expense_category_id']
                                            ===
                                            (int)$category['id']
                                        )
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >

                                        <?= htmlspecialchars(
                                            $category['category_name']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- PAYMENT METHOD -->

                        <div class="col-md-6">

                            <label
                                for="payment_method"
                                class="form-label fw-semibold"
                            >

                                Payment Method

                            </label>


                            <select
                                name="payment_method"
                                id="payment_method"
                                class="form-select"
                                required
                            >

                                <?php
                                $methods = [
                                    'Cash',
                                    'M-Pesa',
                                    'Card',
                                    'Bank'
                                ];
                                ?>

                                <?php foreach ($methods as $method): ?>

                                    <option
                                        value="<?= $method ?>"
                                        <?= $expense['payment_method'] === $method
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >

                                        <?= $method ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- DESCRIPTION -->

                        <div class="col-md-6">

                            <label
                                for="description"
                                class="form-label fw-semibold"
                            >

                                Description
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="text"
                                name="description"
                                id="description"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $expense['description']
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- AMOUNT -->

                        <div class="col-md-6">

                            <label
                                for="amount"
                                class="form-label fw-semibold"
                            >

                                Amount (KES)
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="number"
                                name="amount"
                                id="amount"
                                class="form-control"
                                min="0.01"
                                step="0.01"
                                value="<?= htmlspecialchars(
                                    $expense['amount']
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- DATE -->

                        <div class="col-md-6">

                            <label
                                for="expense_date"
                                class="form-label fw-semibold"
                            >

                                Expense Date
                                <span class="text-danger">*</span>

                            </label>


                            <input
                                type="datetime-local"
                                name="expense_date"
                                id="expense_date"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    date(
                                        'Y-m-d\TH:i',
                                        strtotime(
                                            $expense['expense_date']
                                        )
                                    )
                                ) ?>"
                                required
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
                                $expense['notes'] ?? ''
                            ) ?></textarea>

                        </div>


                    </div>


                    <!-- BUTTONS -->

                    <div class="mt-4 pt-3 border-top">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-check-lg me-2"></i>

                            Save Changes

                        </button>


                        <a
                            href="/inventory_system/expenses/index.php"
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
