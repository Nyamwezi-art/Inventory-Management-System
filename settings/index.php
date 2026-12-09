```php
<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

if (currentUserRole() !== 'Admin') {
    header("Location: /inventory_system/dashboard/index.php");
    exit;
}

$pageTitle = "Settings";

$error = '';
$success = '';


// =====================================================
// LOAD SETTINGS
// =====================================================

function getSetting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("
        SELECT setting_value
        FROM settings
        WHERE setting_key = ?
        LIMIT 1
    ");

    $stmt->execute([$key]);

    $value = $stmt->fetchColumn();

    return $value !== false
        ? (string)$value
        : $default;
}


// =====================================================
// SAVE SETTING
// =====================================================

function saveSetting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare("
        INSERT INTO settings (
            setting_key,
            setting_value
        )
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE
            setting_value = VALUES(setting_value)
    ");

    $stmt->execute([
        $key,
        $value
    ]);
}


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $businessName =
        trim($_POST['business_name'] ?? '');

    $businessPhone =
        trim($_POST['business_phone'] ?? '');

    $businessEmail =
        trim($_POST['business_email'] ?? '');

    $businessAddress =
        trim($_POST['business_address'] ?? '');

    $currency =
        trim($_POST['currency'] ?? 'KES');

    $taxEnabled =
        isset($_POST['tax_enabled'])
            ? '1'
            : '0';

    $taxRate =
        trim($_POST['tax_rate'] ?? '0');

    $lowStockThreshold =
        trim($_POST['low_stock_threshold'] ?? '5');

    $receiptFooter =
        trim($_POST['receipt_footer'] ?? '');


    // =================================================
    // VALIDATION
    // =================================================

    if ($businessName === '') {

        $error = "Business name is required.";

    } elseif (
        $businessEmail !== '' &&
        !filter_var(
            $businessEmail,
            FILTER_VALIDATE_EMAIL
        )
    ) {

        $error = "Please enter a valid business email.";

    } elseif (
        !is_numeric($taxRate) ||
        (float)$taxRate < 0 ||
        (float)$taxRate > 100
    ) {

        $error = "Tax rate must be between 0 and 100.";

    } elseif (
        !ctype_digit($lowStockThreshold) ||
        (int)$lowStockThreshold < 0
    ) {

        $error = "Low-stock threshold must be a valid number.";

    } else {

        try {

            $pdo->beginTransaction();


            // =============================================
            // SAVE BUSINESS INFORMATION
            // =============================================

            saveSetting(
                $pdo,
                'business_name',
                $businessName
            );

            saveSetting(
                $pdo,
                'business_phone',
                $businessPhone
            );

            saveSetting(
                $pdo,
                'business_email',
                $businessEmail
            );

            saveSetting(
                $pdo,
                'business_address',
                $businessAddress
            );


            // =============================================
            // SAVE SYSTEM SETTINGS
            // =============================================

            saveSetting(
                $pdo,
                'currency',
                $currency
            );

            saveSetting(
                $pdo,
                'tax_enabled',
                $taxEnabled
            );

            saveSetting(
                $pdo,
                'tax_rate',
                number_format(
                    (float)$taxRate,
                    2,
                    '.',
                    ''
                )
            );

            saveSetting(
                $pdo,
                'low_stock_threshold',
                (string)(int)$lowStockThreshold
            );


            // =============================================
            // RECEIPT
            // =============================================

            saveSetting(
                $pdo,
                'receipt_footer',
                $receiptFooter
            );


            // =============================================
            // AUDIT LOG
            // =============================================

            try {

                $auditStmt = $pdo->prepare("
                    INSERT INTO audit_logs (
                        user_id,
                        action,
                        module,
                        description,
                        ip_address
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $auditStmt->execute([
                    $_SESSION['user_id'] ?? null,
                    'UPDATE',
                    'Settings',
                    'Updated system settings',
                    $_SERVER['REMOTE_ADDR'] ?? null
                ]);

            } catch (Throwable $auditError) {

                // Settings should still save
                // if audit logging fails.

            }


            $pdo->commit();

            $success =
                "Settings saved successfully.";


        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error =
                "Unable to save settings: " .
                $e->getMessage();
        }
    }
}


// =====================================================
// LOAD CURRENT VALUES
// =====================================================

$businessName = getSetting(
    $pdo,
    'business_name',
    'My Business'
);

$businessPhone = getSetting(
    $pdo,
    'business_phone'
);

$businessEmail = getSetting(
    $pdo,
    'business_email'
);

$businessAddress = getSetting(
    $pdo,
    'business_address'
);

$currency = getSetting(
    $pdo,
    'currency',
    'KES'
);

$taxEnabled = getSetting(
    $pdo,
    'tax_enabled',
    '0'
);

$taxRate = getSetting(
    $pdo,
    'tax_rate',
    '0'
);

$lowStockThreshold = getSetting(
    $pdo,
    'low_stock_threshold',
    '5'
);

$receiptFooter = getSetting(
    $pdo,
    'receipt_footer',
    'Thank you for your business.'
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
             HEADER
             ================================================= -->

        <div class="mb-4">

            <h2 class="fw-bold mb-1">
                System Settings
            </h2>

            <p class="text-muted mb-0">
                Configure your business, inventory and receipt settings.
            </p>

        </div>


        <!-- =================================================
             ALERTS
             ================================================= -->

        <?php if ($success !== ''): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                <?= htmlspecialchars($success) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <?php if ($error !== ''): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-triangle me-2"></i>

                <?= htmlspecialchars($error) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                ></button>

            </div>

        <?php endif; ?>


        <form method="POST">


            <!-- =================================================
                 BUSINESS INFORMATION
                 ================================================= -->

            <div class="card stat-card mb-4">

                <div class="card-body">

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-building me-2"></i>

                            Business Information

                        </h5>

                        <small class="text-muted">
                            Information displayed on invoices, receipts and reports.
                        </small>

                    </div>


                    <div class="row g-4">


                        <!-- BUSINESS NAME -->

                        <div class="col-md-6">

                            <label
                                for="business_name"
                                class="form-label fw-semibold"
                            >

                                Business Name
                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="business_name"
                                id="business_name"
                                class="form-control"
                                value="<?= htmlspecialchars($businessName) ?>"
                                maxlength="150"
                                required
                            >

                        </div>


                        <!-- PHONE -->

                        <div class="col-md-6">

                            <label
                                for="business_phone"
                                class="form-label fw-semibold"
                            >

                                Business Phone

                            </label>

                            <input
                                type="text"
                                name="business_phone"
                                id="business_phone"
                                class="form-control"
                                placeholder="e.g. 0712345678"
                                value="<?= htmlspecialchars($businessPhone) ?>"
                                maxlength="30"
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="col-md-6">

                            <label
                                for="business_email"
                                class="form-label fw-semibold"
                            >

                                Business Email

                            </label>

                            <input
                                type="email"
                                name="business_email"
                                id="business_email"
                                class="form-control"
                                placeholder="business@example.com"
                                value="<?= htmlspecialchars($businessEmail) ?>"
                                maxlength="150"
                            >

                        </div>


                        <!-- ADDRESS -->

                        <div class="col-md-6">

                            <label
                                for="business_address"
                                class="form-label fw-semibold"
                            >

                                Business Address

                            </label>

                            <textarea
                                name="business_address"
                                id="business_address"
                                class="form-control"
                                rows="3"
                                placeholder="Enter business address"
                            ><?= htmlspecialchars($businessAddress) ?></textarea>

                        </div>


                    </div>

                </div>

            </div>


            <!-- =================================================
                 INVENTORY SETTINGS
                 ================================================= -->

            <div class="card stat-card mb-4">

                <div class="card-body">

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-box-seam me-2"></i>

                            Inventory Settings

                        </h5>

                        <small class="text-muted">
                            Configure stock warning behaviour.
                        </small>

                    </div>


                    <div class="row g-4">


                        <!-- LOW STOCK -->

                        <div class="col-md-6">

                            <label
                                for="low_stock_threshold"
                                class="form-label fw-semibold"
                            >

                                Low Stock Threshold

                            </label>

                            <input
                                type="number"
                                name="low_stock_threshold"
                                id="low_stock_threshold"
                                class="form-control"
                                min="0"
                                value="<?= htmlspecialchars($lowStockThreshold) ?>"
                                required
                            >

                            <small class="text-muted">
                                Products at or below this quantity will trigger a low-stock warning.
                            </small>

                        </div>


                        <!-- CURRENCY -->

                        <div class="col-md-6">

                            <label
                                for="currency"
                                class="form-label fw-semibold"
                            >

                                Currency

                            </label>

                            <select
                                name="currency"
                                id="currency"
                                class="form-select"
                            >

                                <option
                                    value="KES"
                                    <?= $currency === 'KES'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    KES - Kenyan Shilling
                                </option>

                                <option
                                    value="USD"
                                    <?= $currency === 'USD'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    USD - US Dollar
                                </option>

                                <option
                                    value="EUR"
                                    <?= $currency === 'EUR'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    EUR - Euro
                                </option>

                                <option
                                    value="GBP"
                                    <?= $currency === 'GBP'
                                        ? 'selected'
                                        : '' ?>
                                >
                                    GBP - British Pound
                                </option>

                            </select>

                        </div>


                    </div>

                </div>

            </div>


            <!-- =================================================
                 TAX SETTINGS
                 ================================================= -->

            <div class="card stat-card mb-4">

                <div class="card-body">

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-percent me-2"></i>

                            Tax Settings

                        </h5>

                        <small class="text-muted">
                            Configure tax calculations for sales.
                        </small>

                    </div>


                    <div class="row g-4 align-items-end">


                        <!-- TAX ENABLE -->

                        <div class="col-md-6">

                            <div class="form-check form-switch">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="tax_enabled"
                                    id="tax_enabled"
                                    <?= $taxEnabled === '1'
                                        ? 'checked'
                                        : '' ?>
                                >

                                <label
                                    class="form-check-label fw-semibold"
                                    for="tax_enabled"
                                >

                                    Enable Tax

                                </label>

                            </div>

                            <small class="text-muted">
                                Enable tax calculations when processing sales.
                            </small>

                        </div>


                        <!-- TAX RATE -->

                        <div class="col-md-6">

                            <label
                                for="tax_rate"
                                class="form-label fw-semibold"
                            >

                                Tax Rate (%)

                            </label>

                            <input
                                type="number"
                                name="tax_rate"
                                id="tax_rate"
                                class="form-control"
                                min="0"
                                max="100"
                                step="0.01"
                                value="<?= htmlspecialchars($taxRate) ?>"
                            >

                        </div>


                    </div>

                </div>

            </div>


            <!-- =================================================
                 RECEIPT SETTINGS
                 ================================================= -->

            <div class="card stat-card mb-4">

                <div class="card-body">

                    <div class="mb-4">

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-receipt me-2"></i>

                            Receipt & Invoice Settings

                        </h5>

                        <small class="text-muted">
                            Customize the message printed at the bottom of receipts.
                        </small>

                    </div>


                    <label
                        for="receipt_footer"
                        class="form-label fw-semibold"
                    >

                        Receipt Footer

                    </label>

                    <textarea
                        name="receipt_footer"
                        id="receipt_footer"
                        class="form-control"
                        rows="3"
                        maxlength="255"
                        placeholder="Thank you for your business."
                    ><?= htmlspecialchars($receiptFooter) ?></textarea>


                    <small class="text-muted">
                        This message can appear on printed receipts.
                    </small>

                </div>

            </div>


            <!-- =================================================
                 SYSTEM INFORMATION
                 ================================================= -->

            <div class="card stat-card mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-3">

                        <i class="bi bi-info-circle me-2"></i>

                        System Information

                    </h5>


                    <div class="row g-3">

                        <div class="col-md-4">

                            <div class="border rounded p-3">

                                <small class="text-muted d-block">
                                    Application
                                </small>

                                <strong>
                                    Inventory Management System
                                </strong>

                            </div>

                        </div>


                        <div class="col-md-4">

                            <div class="border rounded p-3">

                                <small class="text-muted d-block">
                                    Environment
                                </small>

                                <strong>
                                    Local / XAMPP
                                </strong>

                            </div>

                        </div>


                        <div class="col-md-4">

                            <div class="border rounded p-3">

                                <small class="text-muted d-block">
                                    Currency
                                </small>

                                <strong>
                                    <?= htmlspecialchars($currency) ?>
                                </strong>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 SAVE
                 ================================================= -->

            <div class="d-flex justify-content-end mb-4">

                <button
                    type="submit"
                    class="btn btn-primary px-4"
                >

                    <i class="bi bi-check-lg me-2"></i>

                    Save Settings

                </button>

            </div>


        </form>


    </main>

</div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```
