<?php
/* includes/sidebar.php */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';

function isActive($pageName) {
    global $currentPage;
    return $currentPage === $pageName ? 'active' : '';
}
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <h2>
            <?php if ($role === 'super_admin'): ?>
                <i class="bi bi-shield-lock-fill"></i> Super Admin
            <?php elseif ($role === 'admin'): ?>
                <i class="bi bi-person-gear"></i> Admin Panel
            <?php else: ?>
                <i class="bi bi-person-circle"></i> User Panel
            <?php endif; ?>
        </h2>
        <p><?= e($roleLabel ?? "User") ?></p>
    </div>

    <nav class="sidebar-menu">

        <?php if ($role === 'super_admin'): ?>

            <a href="../super_admin/dashboard.php" class="<?= isActive('dashboard.php') ?>">
                <i class="bi bi-grid-fill"></i>&nbsp; Dashboard
            </a>

            <a href="../super_admin/add_admin.php" class="<?= isActive('add_admin.php') ?>">
                <i class="bi bi-person-plus-fill"></i>&nbsp; Add Admin
            </a>

            <a href="../super_admin/manage_admins.php" class="<?= isActive('manage_admins.php') ?>">
                <i class="bi bi-people-fill"></i>&nbsp; Manage Admins
            </a>

            <a href="../super_admin/reset_admin_password.php" class="<?= isActive('reset_admin_password.php') ?>">
                <i class="bi bi-key-fill"></i>&nbsp; Reset Password
            </a>

            <a href="../super_admin/archived_admins.php" class="<?= isActive('archived_admins.php') ?>">
                <i class="bi bi-archive-fill"></i>&nbsp; Archived Admins
            </a>

            <!-- <a href="../logout.php" class="logout-link">
                <i class="bi bi-box-arrow-right"></i>&nbsp; Logout
            </a> -->

        <?php elseif ($role === 'admin'): ?>

            <a href="../admin/dashboard.php" class="<?= isActive('dashboard.php') ?>">
                <i class="bi bi-grid-fill"></i>&nbsp; Dashboard
            </a>

            <a href="../admin/add_item.php" class="<?= isActive('add_item.php') ?>">
                <i class="bi bi-plus-circle-fill"></i>&nbsp; Add Item
            </a>

            <a href="../admin/manage_items.php" class="<?= isActive('manage_items.php') ?>">
                <i class="bi bi-box-seam-fill"></i>&nbsp; Manage Items
            </a>

            <a href="../admin/archived_items.php" class="<?= isActive('archived_items.php') ?>">
                <i class="bi bi-archive-fill"></i>&nbsp; Archived Items
            </a>

            <a href="../admin/approve_items.php" class="<?= isActive('approve_items.php') ?>">
                <i class="bi bi-check2-square"></i>&nbsp; Approve Items
            </a>

            <a href="../admin/add_user.php" class="<?= isActive('add_user.php') ?>">
                <i class="bi bi-person-plus-fill"></i>&nbsp; Add User
            </a>

            <a href="../admin/manage_users.php" class="<?= isActive('manage_users.php') ?>">
                <i class="bi bi-people-fill"></i>&nbsp; Manage Users
            </a>

            <a href="../admin/reset_user_password.php" class="<?= isActive('reset_user_password.php') ?>">
                <i class="bi bi-key-fill"></i>&nbsp; Reset User Password
            </a>

            <a href="../admin/orders.php" class="<?= isActive('orders.php') ?>">
                <i class="bi bi-bag-check-fill"></i>&nbsp; Orders
            </a>

            <!-- <a href="../logout.php" class="logout-link">
                <i class="bi bi-box-arrow-right"></i>&nbsp; Logout
            </a> -->

        <?php elseif ($role === 'regular'): ?>

            <a href="../regular/dashboard.php" class="<?= isActive('dashboard.php') ?>">
                <i class="bi bi-grid-fill"></i>&nbsp; Dashboard
            </a>

            <a href="../regular/shop.php" class="<?= isActive('shop.php') ?>">
                <i class="bi bi-shop"></i>&nbsp; Shop
            </a>

            <a href="../regular/search_item.php" class="<?= isActive('search_item.php') ?>">
                <i class="bi bi-search"></i>&nbsp; Search Item
            </a>

            <a href="../regular/add_item.php" class="<?= isActive('add_item.php') ?>">
                <i class="bi bi-plus-circle-fill"></i>&nbsp; Sell an Item
            </a>

            <a href="../regular/my_items.php" class="<?= isActive('my_items.php') ?>">
                <i class="bi bi-box-seam-fill"></i>&nbsp; My Items
            </a>

            <a href="../regular/cart.php" class="<?= isActive('cart.php') ?>">
                <i class="bi bi-cart3"></i>&nbsp; My Cart
            </a>

            <a href="../regular/my_orders.php" class="<?= isActive('my_orders.php') ?>">
                <i class="bi bi-receipt-cutoff"></i>&nbsp; My Orders
            </a>

            <!-- <a href="../logout.php" class="logout-link">
                <i class="bi bi-box-arrow-right"></i>&nbsp; Logout
            </a> -->

        <?php endif; ?>

    </nav>
</aside>

<main class="main-content">
    <section class="content-wrapper">