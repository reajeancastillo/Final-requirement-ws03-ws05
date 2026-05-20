<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Admin Dashboard";

$totalItems = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'active'")->fetchColumn();
$pendingItems = $pdo->query("SELECT COUNT(*) FROM items WHERE approval_status = 'pending' AND status = 'active'")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'regular' AND status = 'active'")->fetchColumn();
$totalOrders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<!-- <div class="card">
    <div class="card-header">
        <div>
            <h2>Welcome, Admin</h2>
            <p>Manage items, approve user-submitted products, manage regular users, and view orders.</p>
        </div>
    </div>

    <div class="alert alert-info">
        Admin is not allowed to buy products, add items to cart, or checkout.
    </div>
</div> -->

<div class="dashboard-grid">
    <div class="stat-card">
        <h3>Total Items</h3>
        <p><?= e($totalItems) ?></p>
    </div>

    <div class="stat-card">
        <h3>Pending Items</h3>
        <p><?= e($pendingItems) ?></p>
    </div>

    <div class="stat-card">
        <h3>Regular Users</h3>
        <p><?= e($totalUsers) ?></p>
    </div>

    <div class="stat-card">
        <h3>Orders</h3>
        <p><?= e($totalOrders) ?></p>
    </div>
</div>



<div class="card">
    <div class="card-header">
        <div>
            <h3>Quick Actions</h3>
            <p>Select an action below.</p>
        </div>
    </div>

    <div class="table-actions">
        <a href="add_item.php" class="btn btn-primary">Add Item</a>
        <a href="manage_items.php" class="btn btn-secondary">Manage Items</a>
        <a href="approve_items.php" class="btn btn-warning">Approve Items</a>
        <a href="add_user.php" class="btn btn-success">Add User</a>
        <a href="manage_users.php" class="btn btn-light">Manage Users</a>
        <a href="orders.php" class="btn btn-secondary">View Orders</a>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>