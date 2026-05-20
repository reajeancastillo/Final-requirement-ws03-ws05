<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "Checkout";

$userId = $_SESSION['user_id'];
$error = "";
$success = "";
$csrf = generateCSRFToken();

$stmt = $pdo->prepare("
    SELECT c.*, i.item_name, i.price, i.stock, i.status, i.approval_status
    FROM cart c
    INNER JOIN items i ON c.item_id = i.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$validItems = [];
$total = 0;

foreach ($cartItems as $cartItem) {
    if (
        $cartItem['status'] === 'active' &&
        $cartItem['approval_status'] === 'approved' &&
        $cartItem['stock'] > 0 &&
        $cartItem['quantity'] <= $cartItem['stock']
    ) {
        $validItems[] = $cartItem;
        $total += $cartItem['price'] * $cartItem['quantity'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif (count($validItems) <= 0) {
        $error = "No valid items to checkout.";
    } else {
        try {
            $pdo->beginTransaction();

            foreach ($validItems as $cartItem) {
                $check = $pdo->prepare("
                    SELECT stock
                    FROM items
                    WHERE id = ?
                    AND status = 'active'
                    AND approval_status = 'approved'
                    FOR UPDATE
                ");
                $check->execute([$cartItem['item_id']]);
                $itemStock = $check->fetch();

                if (!$itemStock || $itemStock['stock'] < $cartItem['quantity']) {
                    throw new Exception("Insufficient stock for " . $cartItem['item_name']);
                }
            }

            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount, order_status)
                VALUES (?, ?, 'pending')
            ");
            $orderStmt->execute([$userId, $total]);

            $orderId = $pdo->lastInsertId();

            foreach ($validItems as $cartItem) {
                $orderItemStmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, item_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");
                $orderItemStmt->execute([
                    $orderId,
                    $cartItem['item_id'],
                    $cartItem['quantity'],
                    $cartItem['price']
                ]);

                $stockStmt = $pdo->prepare("
                    UPDATE items
                    SET stock = stock - ?
                    WHERE id = ?
                ");
                $stockStmt->execute([
                    $cartItem['quantity'],
                    $cartItem['item_id']
                ]);

                $removeCartStmt = $pdo->prepare("
                    DELETE FROM cart
                    WHERE id = ?
                    AND user_id = ?
                ");
                $removeCartStmt->execute([
                    $cartItem['id'],
                    $userId
                ]);
            }

            $pdo->commit();

            header("Location: my_orders.php?checkout=success");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Checkout failed. " . $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Checkout</h2>
            <p>Confirm your order before placing it.</p>
        </div>

        <a href="cart.php" class="btn btn-secondary">Back to Cart</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (count($validItems) > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($validItems as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($item['item_name']) ?></td>
                            <td>₱<?= number_format($item['price'], 2) ?></td>
                            <td><?= e($item['quantity']) ?></td>
                            <td>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card mt-2">
            <div class="card-header">
                <div>
                    <h3>Total Amount</h3>
                    <p class="product-price">₱<?= number_format($total, 2) ?></p>
                </div>

                <form method="POST" onsubmit="return confirm('Place this order?');">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn btn-success">
                        Place Order
                    </button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <p class="text-center text-muted">
            No valid items available for checkout.
        </p>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>