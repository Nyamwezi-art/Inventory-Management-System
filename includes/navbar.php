```php
<?php

// =====================================================
// NOTIFICATION COUNT
// =====================================================

$notificationCount = 0;

try {

    $notificationStmt = $pdo->query("
        SELECT COUNT(*)
        FROM products
        WHERE status = 'Active'
          AND quantity <= reorder_level
    ");

    $notificationCount =
        (int)$notificationStmt->fetchColumn();

} catch (Throwable $e) {

    $notificationCount = 0;

}

?>

<nav class="top-navbar">

    <div class="navbar-left">

        <button
            type="button"
            class="sidebar-toggle"
            id="sidebarToggle"
        >

            <i class="bi bi-list"></i>

        </button>


        <div class="page-heading">

            <?= isset($pageTitle)
                ? htmlspecialchars($pageTitle)
                : 'Dashboard'
            ?>

        </div>

    </div>


    <div class="navbar-right">


        <!-- =================================================
             NOTIFICATIONS
             ================================================= -->

        <a
            href="/inventory_system/notifications/index.php"
            class="notification-icon text-decoration-none position-relative"
            title="Notifications"
        >

            <i class="bi bi-bell"></i>


            <?php if ($notificationCount > 0): ?>

                <span
                    class="notification-dot"
                    style="
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        min-width:18px;
                        height:18px;
                        padding:0 5px;
                        font-size:10px;
                        color:white;
                        background:#dc3545;
                        border-radius:50%;
                        position:absolute;
                        top:-5px;
                        right:-8px;
                    "
                >

                    <?= $notificationCount > 99
                        ? '99+'
                        : $notificationCount
                    ?>

                </span>

            <?php endif; ?>


        </a>



        <!-- =================================================
             USER MENU
             ================================================= -->

        <div class="dropdown">


            <button
                type="button"
                class="navbar-user btn border-0 bg-transparent p-0"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >


                <!-- AVATAR -->

                <div class="navbar-avatar">

                    <?= strtoupper(
                        substr(
                            currentUserName(),
                            0,
                            1
                        )
                    ) ?>

                </div>



                <!-- USER INFO -->

                <div class="navbar-user-info">

                    <strong>

                        <?= htmlspecialchars(
                            currentUserName()
                        ) ?>

                    </strong>


                    <small>

                        <?= htmlspecialchars(
                            currentUserRole()
                        ) ?>

                    </small>

                </div>


                <i class="bi bi-chevron-down ms-2"></i>


            </button>



            <!-- =================================================
                 USER DROPDOWN
                 ================================================= -->

            <ul class="dropdown-menu dropdown-menu-end shadow-sm">


                <li>

                    <h6 class="dropdown-header">

                        <?= htmlspecialchars(
                            currentUserName()
                        ) ?>

                        <br>

                        <small class="text-muted">

                            <?= htmlspecialchars(
                                currentUserRole()
                            ) ?>

                        </small>

                    </h6>

                </li>


                <li>

                    <hr class="dropdown-divider">

                </li>



                <!-- PROFILE -->

                <li>

                    <a
                        class="dropdown-item"
                        href="/inventory_system/profile/index.php"
                    >

                        <i class="bi bi-person me-2"></i>

                        My Profile

                    </a>

                </li>



                <!-- CHANGE PASSWORD -->

                <li>

                    <a
                        class="dropdown-item"
                        href="/inventory_system/profile/password.php"
                    >

                        <i class="bi bi-key me-2"></i>

                        Change Password

                    </a>

                </li>



                <!-- SETTINGS -->

                <?php if (
                    currentUserRole() === 'Admin'
                ): ?>

                    <li>

                        <a
                            class="dropdown-item"
                            href="/inventory_system/settings/index.php"
                        >

                            <i class="bi bi-gear me-2"></i>

                            Settings

                        </a>

                    </li>

                <?php endif; ?>



                <li>

                    <hr class="dropdown-divider">

                </li>



                <!-- LOGOUT -->

                <li>

                    <a
                        class="dropdown-item text-danger"
                        href="/inventory_system/logout.php"
                        onclick="return confirm('Are you sure you want to logout?');"
                    >

                        <i class="bi bi-box-arrow-right me-2"></i>

                        Logout

                    </a>

                </li>


            </ul>


        </div>


    </div>

</nav>
```
