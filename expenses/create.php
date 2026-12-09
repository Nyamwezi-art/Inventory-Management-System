```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$pageTitle = "Add Expense";

$error = '';


// =====================================================
// PROCESS EXPENSE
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

    $paymentMethod = trim(
        $_POST['payment_method'] ?? 'Cash'
    );

    $expenseDate = trim(
        $_POST['expense_date'] ?? date('Y-m-d\TH:i')
    );

    $notes = trim(
        $_POST['notes'] ?? ''
    );


    // =================================================
    // VALIDATION
    // =================================================

    if ($description === '') {

        $error = "Please enter an expense description.";

    } elseif (
        $amount === false ||
        $amount === null ||
        $amount <= 0
    ) {

        $error = "Please enter a valid expense amount.";

    } elseif (
        !in_array(
            $paymentMethod,
            ['Cash', 'M-Pesa', 'Card', 'Bank'],
            true
        )
    ) {

        $error = "Invalid payment method.";

    } else {

        try {

            // =========================================
            // CURRENT USER
            // =========================================

            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {

                throw new Exception(
                    "User session could not be identified."
                );

            }


            // =========================================
            // CONVERT DATE
            // =========================================

            $dateObject = DateTime::createFromFormat(
                'Y-m-d\TH:i',
                $expenseDate
            );

            if (!$dateObject) {

                throw new Exception(
                    "Invalid expense date."
                );

            }

            $formattedDate =
                $dateObject->format('Y-m-d H:i:s');


            // =========================================
            // VERIFY CATEGORY
            // =========================================

            if ($categoryId) {

                $categoryStmt = $pdo->prepare("
                    SELECT id
                    FROM expense_categories
                    WHERE id = ?
                    LIMIT 1
                ");

                $categoryStmt->execute([
                    $categoryId
                ]);

                if (!$categoryStmt->fetch()) {

                    throw new Exception(
                        "Selected expense category was not found."
                    );

                }

            } else {

                $categoryId = null;

            }


            // =========================================
            // INSERT EXPENSE
            // =========================================

            $stmt = $pdo->prepare("
                INSERT INTO expenses (
                    expense_category_id,
                    description,
                    amount,
                    payment_method,
                    expense_date,
                    user_id,
                    notes
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $categoryId,
                $description,
                $amount,
                $paymentMethod,
                $formattedDate,
                $userId,
                $notes !== '' ? $notes : null
            ]);


            // =========================================
            // REDIRECT
            // =========================================

            header(
                "Location: /inventory_system/expenses/index.php?success="
                . urlencode("Expense recorded successfully.")
            );

            exit;


        } catch (Throwable $e) {

            $error = $e->getMessage();

        }

    }

}


// =====================================================
// GET EXPENSE CATEGORIES
// =====================================================

$stmt = $pdo->query("
    SELECT
        id,
        category_name,
        description
    FROM expense_categories
    ORDER BY category_name ASC
");

$categories = $stmt->fetchAll(
    PDO::FETCH_ASSOC
);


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
                    Add Expense
                </h2>

                <p class="text-muted mb-0">
                    Record a business expense.
                </p>

            </div>


            <a
                href="/inventory_system/expenses/index.php"
                class="btn btn-outline-secondary"
            >

                <i class="bi bi-arrow-left me-2"></i>

                Expenses

            </a>

        </div>


        <!-- =================================================
             FORM CARD
             ================================================= -->

        <div class="card stat-card">

            <div class="card-body">


                <?php if ($error !== ''): ?>

                    <div class="alert alert-danger">

                        <i class="bi bi-exclamation-triangle me-2"></i>

                        <?= htmlspecialchars($error) ?>

                    </div>

                <?php endif; ?>


                <form method="POST" autocomplete="off">


                    <!-- =================================================
                         DESCRIPTION / CATEGORY
                         ================================================= -->

                    <div class="row g-4">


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
                                maxlength="255"
                                placeholder="e.g. Electricity bill"
                                value="<?= htmlspecialchars(
                                    $_POST['description'] ?? ''
                                ) ?>"
                                required
                            >

                        </div>


                        <!-- CATEGORY -->

                        <div class="col-md-6">

                            <label
                                for="expense_category_id"
                                class="form-label fw-semibold"
                            >

                                Expense Category

                            </label>


                            <select
                                name="expense_category_id"
                                id="expense_category_id"
                                class="form-select"
                            >

                                <option value="">
                                    Select category
                                </option>


                                <?php foreach (
                                    $categories
                                    as $category
                                ): ?>

                                    <option
                                        value="<?= (int)$category['id'] ?>"
                                        <?= (
                                            isset(
                                                $_POST[
                                                    'expense_category_id'
                                                ]
                                            )
                                            &&
                                            (int)$_POST[
                                                'expense_category_id'
                                            ]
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


                            <?php if (empty($categories)): ?>

                                <small class="text-danger">

                                    No expense categories found.

                                </small>

                            <?php endif; ?>

                        </div>


                    </div>


                    <!-- =================================================
                         AMOUNT / PAYMENT
                         ================================================= -->

                    <div class="row g-4 mt-1">


                        <!-- AMOUNT -->

                        <div class="col-md-6">

                            <label
                                for="amount"
                                class="form-label fw-semibold"
                            >

                                Amount
                                <span class="text-danger">*</span>

                            </label>


                            <div class="input-group">

                                <span class="input-group-text">
                                    KES
                                </span>

                                <input
                                    type="number"
                                    name="amount"
                                    id="amount"
                                    class="form-control"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="0.00"
                                    value="<?= htmlspecialchars(
                                        $_POST['amount'] ?? ''
                                    ) ?>"
                                    required
                                >

                            </div>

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

                                <option
                                    value="Cash"
                                    <?= (
                                        ($_POST['payment_method'] ?? 'Cash')
                                        === 'Cash'
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Cash
                                </option>

                                <option
                                    value="M-Pesa"
                                    <?= (
                                        ($_POST['payment_method'] ?? '')
                                        === 'M-Pesa'
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    M-Pesa
                                </option>

                                <option
                                    value="Card"
                                    <?= (
                                        ($_POST['payment_method'] ?? '')
                                        === 'Card'
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Card
                                </option>

                                <option
                                    value="Bank"
                                    <?= (
                                        ($_POST['payment_method'] ?? '')
                                        === 'Bank'
                                    )
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Bank
                                </option>

                            </select>

                        </div>


                    </div>


                    <!-- =================================================
                         DATE
                         ================================================= -->

                    <div class="row g-4 mt-1">


                        <div class="col-md-6">

                            <label
                                for="expense_date"
                                class="form-label fw-semibold"
                            >

                                Expense Date

                            </label>


                            <input
                                type="datetime-local"
                                name="expense_date"
                                id="expense_date"
                                class="form-control"
                                value="<?= htmlspecialchars(
                                    $_POST['expense_date']
                                    ?? date('Y-m-d\TH:i')
                                ) ?>"
                                required
                            >

                        </div>


                    </div>


                    <!-- =================================================
                         NOTES
                         ================================================= -->

                    <div class="mt-4">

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
                            placeholder="Optional additional information..."
                        ><?= htmlspecialchars(
                            $_POST['notes'] ?? ''
                        ) ?></textarea>

                    </div>


                    <!-- =================================================
                         BUTTONS
                         ================================================= -->

                    <div class="mt-4 pt-3 border-top">


                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            <i class="bi bi-check-circle me-2"></i>

                            Save Expense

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
