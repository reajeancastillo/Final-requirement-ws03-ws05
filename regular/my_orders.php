<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "My Orders";

$userId = $_SESSION['user_id'];
$success = "";

if (isset($_GET['checkout']) && $_GET['checkout'] === 'success') {
    $success = "Order placed successfully.";
}

$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>My Orders</h2>
            <p>View your order history and order status.</p>
        </div>

        <a href="shop.php" class="btn btn-primary">Shop More</a>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Total Amount</th>
                    <th>Status</th>
                    <th>Date Ordered</th>
                    <th>Items</th>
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
                                    <?php foreach ($orderItems as $item): ?>
                                        <div>
                                            <?= e($item['item_name'] ?? 'Item removed') ?>
                                            x <?= e($item['quantity']) ?>
                                            — ₱<?= number_format($item['price'], 2) ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-muted">No items found.</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted">
                            You have no orders yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>