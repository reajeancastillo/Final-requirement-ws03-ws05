<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "My Cart";

$userId = $_SESSION['user_id'];
$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $cartId = intval($_POST['cart_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($cartId <= 0) {
        $error = "Invalid cart item selected.";
    } else {
        $stmt = $pdo->prepare("
            SELECT c.*, i.stock
            FROM cart c
            INNER JOIN items i ON c.item_id = i.id
            WHERE c.id = ?
            AND c.user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$cartId, $userId]);
        $cartItem = $stmt->fetch();

        if (!$cartItem) {
            $error = "Cart item not found.";
        } elseif ($action === 'update') {
            $quantity = intval($_POST['quantity'] ?? 1);

            if ($quantity <= 0) {
                $error = "Quantity must be at least 1.";
            } elseif ($quantity > $cartItem['stock']) {
                $error = "Quantity exceeds available stock.";
            } else {
                $update = $pdo->prepare("
                    UPDATE cart
                    SET quantity = ?
                    WHERE id = ?
                    AND user_id = ?
                ");
                $update->execute([$quantity, $cartId, $userId]);

                $success = "Cart quantity updated successfully.";
            }
        } elseif ($action === 'remove') {
            $delete = $pdo->prepare("
                DELETE FROM cart
                WHERE id = ?
                AND user_id = ?
            ");
            $delete->execute([$cartId, $userId]);

            $success = "Item removed from cart.";
        } else {
            $error = "Invalid action.";
        }
    }
}

$stmt = $pdo->prepare("
    SELECT c.*, i.item_name, i.description, i.price, i.stock, i.image_path, i.status, i.approval_status
    FROM cart c
    INNER JOIN items i ON c.item_id = i.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$total = 0;

foreach ($cartItems as $cartItem) {
    if (
        $cartItem['status'] === 'active' &&
        $cartItem['approval_status'] === 'approved' &&
        $cartItem['stock'] > 0
    ) {
        $total += $cartItem['price'] * $cartItem['quantity'];
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>My Cart</h2>
            <p>Review your selected items before checkout.</p>
        </div>

        <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($cartItems) > 0): ?>
                    <?php foreach ($cartItems as $index => $cartItem): ?>
                        <?php
                        $isAvailable = (
                            $cartItem['status'] === 'active' &&
                            $cartItem['approval_status'] === 'approved' &&
                            $cartItem['stock'] > 0
                        );

                        $subtotal = $cartItem['price'] * $cartItem['quantity'];
                        ?>

                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <?php if (!empty($cartItem['image_path'])): ?>
                                    <img src="../<?= e($cartItem['image_path']) ?>" alt="Item Image" style="width:70px;height:70px;object-fit:cover;border-radius:8px;">
                                <?php else: ?>
                                    <span class="text-muted">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($cartItem['item_name']) ?></strong><br>
                                <span class="text-muted"><?= e($cartItem['description']) ?></span>
                            </td>
                            <td>₱<?= number_format($cartItem['price'], 2) ?></td>
                            <td><?= e($cartItem['stock']) ?></td>
                            <td>
                                <?php if ($isAvailable): ?>
                                    <form method="POST" class="table-actions">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="cart_id" value="<?= e($cartItem['id']) ?>">
                                        <input type="hidden" name="action" value="update">

                                        <input type="number" name="quantity" min="1" max="<?= e($cartItem['stock']) ?>" value="<?= e($cartItem['quantity']) ?>" style="width: 90px;" required>

                                        <button type="submit" class="btn btn-warning btn-sm">
                                            Update
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <?= e($cartItem['quantity']) ?>
                                <?php endif; ?>
                            </td>
                            <td>₱<?= number_format($subtotal, 2) ?></td>
                            <td>
                                <?php if ($isAvailable): ?>
                                    <span class="badge badge-success">Available</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Unavailable</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Remove this item from cart?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="cart_id" value="<?= e($cartItem['id']) ?>">
                                    <input type="hidden" name="action" value="remove">

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">
                            Your cart is empty.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (count($cartItems) > 0): ?>
        <div class="card mt-2">
            <div class="card-header">
                <div>
                    <h3>Total Amount</h3>
                    <p class="product-price">₱<?= number_format($total, 2) ?></p>
                </div>

                <?php if ($total > 0): ?>
                    <a href="checkout.php" class="btn btn-success">Proceed to Checkout</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>