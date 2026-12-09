```php
<?php

$currentPage = basename($_SERVER['PHP_SELF']);

?>

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">

        <div class="brand-icon">
            <i class="bi bi-box-seam"></i>
        </div>

        <div>
            <div class="brand-title">
                Inventory
            </div>

            <small>
                Management System
            </small>
        </div>

    </div>


    <div class="sidebar-user">

        <div class="user-avatar">
            <?= strtoupper(substr(currentUserName(), 0, 1)) ?>
        </div>

        <div class="user-info">

            <strong>
                <?= htmlspecialchars(currentUserName()) ?>
            </strong>

            <small>
                <?= htmlspecialchars(currentUserRole()) ?>
            </small>

        </div>

    </div>


    <nav class="sidebar-nav">

        <div class="nav-section-title">
            MAIN
        </div>

        <a
            href="/inventory_system/dashboard/index.php"
            class="nav-link-custom <?= $currentPage === 'index.php' ? 'active' : '' ?>"
        >
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>


        <div class="nav-section-title">
            INVENTORY
        </div>

        <a
            href="/inventory_system/products/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-box"></i>
            <span>Products</span>
        </a>

        <a
            href="/inventory_system/categories/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-tags"></i>
            <span>Categories</span>
        </a>

        <a
            href="/inventory_system/stock/stock_in.php"
            class="nav-link-custom"
        >
            <i class="bi bi-box-arrow-in-down"></i>
            <span>Stock In</span>
        </a>

        <a
            href="/inventory_system/stock/stock_out.php"
            class="nav-link-custom"
        >
            <i class="bi bi-box-arrow-up"></i>
            <span>Stock Out</span>
        </a>

        <a
            href="/inventory_system/stock/history.php"
            class="nav-link-custom"
        >
            <i class="bi bi-clock-history"></i>
            <span>Stock History</span>
        </a>


        <div class="nav-section-title">
            SALES
        </div>

        <a
            href="/inventory_system/sales/create.php"
            class="nav-link-custom"
        >
            <i class="bi bi-cart-plus"></i>
            <span>POS / New Sale</span>
        </a>

        <a
            href="/inventory_system/sales/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-receipt"></i>
            <span>Sales</span>
        </a>

        <!-- RETURNS -->

        <a
            href="/inventory_system/returns/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-arrow-return-left"></i>
            <span>Returns</span>
        </a>

        <a
            href="/inventory_system/customers/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-people"></i>
            <span>Customers</span>
        </a>


        <div class="nav-section-title">
            PURCHASING
        </div>

        <a
            href="/inventory_system/suppliers/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-truck"></i>
            <span>Suppliers</span>
        </a>

        <a
            href="/inventory_system/purchases/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-bag"></i>
            <span>Purchases</span>
        </a>


        <div class="nav-section-title">
            FINANCE
        </div>

        <a
            href="/inventory_system/expenses/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-wallet2"></i>
            <span>Expenses</span>
        </a>


        <div class="nav-section-title">
            REPORTS
        </div>

        <a
            href="/inventory_system/reports/index.php"
            class="nav-link-custom"
        >
            <i class="bi bi-bar-chart"></i>
            <span>Reports</span>
        </a>


        <?php if (currentUserRole() === 'Admin'): ?>

            <div class="nav-section-title">
                ADMINISTRATION
            </div>

            <a
                href="/inventory_system/users/index.php"
                class="nav-link-custom"
            >
                <i class="bi bi-person-gear"></i>
                <span>Users</span>
            </a>

            <a
                href="/inventory_system/audit/index.php"
                class="nav-link-custom"
            >
                <i class="bi bi-shield-check"></i>
                <span>Audit Logs</span>
            </a>

            <a
                href="/inventory_system/settings/index.php"
                class="nav-link-custom"
            >
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </a>

        <?php endif; ?>

    </nav>


    <div class="sidebar-bottom">

        <a
            href="/inventory_system/auth/logout.php"
            class="logout-link"
        >
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>

    </div>

</aside>
```
