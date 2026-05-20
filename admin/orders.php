<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Orders";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $orderId = intval($_POST['order_id'] ?? 0);
    $status = $_POST['order_status'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($orderId <= 0) {
        $error = "Invalid order selected.";
    } elseif (!in_array($status, ['pending', 'completed', 'cancelled'])) {
        $error = "Invalid order status.";
    } else {
        $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
        $success = "Order status updated successfully.";
    }
}

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT o.*, u.fullname, u.username, u.email
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        WHERE u.fullname LIKE ?
        OR u.username LIKE ?
        OR u.email LIKE ?
        OR o.order_status LIKE ?
        ORDER BY o.created_at DESC
    ");
    $keyword = "%{$search}%";
    $stmt->execute([$keyword, $keyword, $keyword, $keyword]);
} else {
    $stmt = $pdo->prepare("
        SELECT o.*, u.fullname, u.username, u.email
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute();
}

$orders = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Orders</h2>
            <p>View and update customer order status.</p>
        </div>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search by customer or status..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="orders.php" class="btn btn-light">Clear</a>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Update</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($orders) > 0): ?>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $itemStmt = $pdo->prepare("
                            SELECT oi.*, i.item_name
                            FROM order_items oi
                            LEFT JOIN items i ON oi.item_id = i.id
                            WHERE oi.order_id = ?
                        ");
                        $itemStmt->execute([$order['id']]);
                        $orderItems = $itemStmt->fetchAll();
                        ?>

                        <tr>
                            <td>#<?= e($order['id']) ?></td>
                            <td>
                                <?= e($order['fullname'] ?? 'Unknown') ?><br>
                                <span class="text-muted"><?= e($order['email'] ?? '') ?></span>
                            </td>
                            <td>₱<?= number_format($order['total_amount'], 2) ?></td>
                            <td>
                                <?php if ($order['order_status'] === 'completed'): ?>
                                    <span class="badge badge-success">Completed</span>
                                <?php elseif ($order['order_status'] === 'cancelled'): ?>
                                    <span class="badge badge-danger">Cancelled</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date("M d, Y h:i A", strtotime($order['created_at']))) ?></td>
                            <td>
                                <?php if (count($orderItems) > 0): ?>
                                    <?php foreach ($orderItems as $orderItem): ?>
                                        <div>
                                            <?= e($orderItem['item_name'] ?? 'Item removed') ?>
                                            x <?= e($orderItem['quantity']) ?>
                                            — ₱<?= number_format($orderItem['price'], 2) ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">No items found.</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">

                                    <div class="table-actions">
                                        <select name="order_status" required>
                                            <option value="pending" <?= $order['order_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                            <option value="completed" <?= $order['order_status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                            <option value="cancelled" <?= $order['order_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                        </select>

                                        <button type="submit" class="btn btn-primary btn-sm">
                                            Save
                                        </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>