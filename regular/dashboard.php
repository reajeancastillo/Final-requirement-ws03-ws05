<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "User Dashboard";
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE added_by = ? AND status = 'active'");
$stmt->execute([$userId]);
$myItems = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE added_by = ? AND approval_status = 'pending' AND status = 'active'");
$stmt->execute([$userId]);
$pendingItems = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ?");
$stmt->execute([$userId]);
$myOrders = $stmt->fetchColumn();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>
<!-- <div class="card">
    <div class="card-header">
        <div>
            <h2>Welcome, Regular User</h2>
            <p>You can browse products, add items to cart, checkout, and submit your own items for approval.</p>
        </div>
    </div>

    <div class="alert alert-info">
        Items submitted by regular users must be approved by the admin before they appear in the shop.
    </div>
</div> -->

<div class="dashboard-grid">
    <div class="stat-card">
        <h3>My Items</h3>
        <p><?= e($myItems) ?></p>
    </div>

    <div class="stat-card">
        <h3>Pending Items</h3>
        <p><?= e($pendingItems) ?></p>
    </div>

    <div class="stat-card">
        <h3>Cart Items</h3>
        <p><?= e($cartItems) ?></p>
    </div>

    <div class="stat-card">
        <h3>My Orders</h3>
        <p><?= e($myOrders) ?></p>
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
        <a href="shop.php" class="btn btn-primary">Go to Shop</a>
        <a href="add_item.php" class="btn btn-success">Add Item</a>
        <a href="my_items.php" class="btn btn-secondary">My Items</a>
        <a href="cart.php" class="btn btn-warning">My Cart</a>
        <a href="my_orders.php" class="btn btn-light">My Orders</a>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>