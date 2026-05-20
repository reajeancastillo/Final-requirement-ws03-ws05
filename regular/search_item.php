<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "Search Item";
$userId = $_SESSION['user_id'];

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $itemId = intval($_POST['item_id'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 1);

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($itemId <= 0) {
        $error = "Invalid item selected.";
    } elseif ($quantity <= 0) {
        $error = "Quantity must be at least 1.";
    } else {
        $stmt = $pdo->prepare("
            SELECT *
            FROM items
            WHERE id = ?
            AND status = 'active'
            AND approval_status = 'approved'
            AND stock > 0
            LIMIT 1
        ");
        $stmt->execute([$itemId]);
        $item = $stmt->fetch();

        if (!$item) {
            $error = "Item is not available.";
        } elseif ($item['added_by'] == $userId) {
            $error = "You cannot buy your own item.";
        } elseif ($quantity > $item['stock']) {
            $error = "Quantity exceeds available stock.";
        } else {
            $cartStmt = $pdo->prepare("
                SELECT *
                FROM cart
                WHERE user_id = ?
                AND item_id = ?
                LIMIT 1
            ");
            $cartStmt->execute([$userId, $itemId]);
            $cartItem = $cartStmt->fetch();

            if ($cartItem) {
                $newQuantity = $cartItem['quantity'] + $quantity;

                if ($newQuantity > $item['stock']) {
                    $error = "Total cart quantity exceeds available stock.";
                } else {
                    $update = $pdo->prepare("
                        UPDATE cart
                        SET quantity = ?
                        WHERE id = ?
                    ");
                    $update->execute([$newQuantity, $cartItem['id']]);

                    $success = "Item quantity updated in cart.";
                }
            } else {
                $insert = $pdo->prepare("
                    INSERT INTO cart (user_id, item_id, quantity)
                    VALUES (?, ?, ?)
                ");
                $insert->execute([$userId, $itemId, $quantity]);

                $success = "Item added to cart successfully.";
            }
        }
    }
}

$search = trim($_GET['search'] ?? '');
$items = [];

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT i.*, u.fullname AS seller_name
        FROM items i
        LEFT JOIN users u ON i.added_by = u.id
        WHERE i.status = 'active'
        AND i.approval_status = 'approved'
        AND i.stock > 0
        AND (
            i.item_name LIKE ?
            OR i.description LIKE ?
            OR u.fullname LIKE ?
        )
        ORDER BY i.created_at DESC
    ");

    $keyword = "%{$search}%";
    $stmt->execute([$keyword, $keyword, $keyword]);
    $items = $stmt->fetchAll();
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Search Item</h2>
            <p>Search approved products by item name, description, or seller.</p>
        </div>

        <a href="shop.php" class="btn btn-secondary">Back to Shop</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search item..." value="<?= e($search) ?>" required>
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="search_item.php" class="btn btn-light">Clear</a>
    </form>

    <?php if ($search === ''): ?>
        <p class="text-center text-muted">Enter a keyword to search.</p>
    <?php elseif (count($items) > 0): ?>
        <div class="product-grid">
            <?php foreach ($items as $item): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if (!empty($item['image_path'])): ?>
                            <img src="../<?= e($item['image_path']) ?>" alt="<?= e($item['item_name']) ?>">
                        <?php else: ?>
                            No Image
                        <?php endif; ?>
                    </div>

                    <div class="product-body">
                        <h3><?= e($item['item_name']) ?></h3>
                        <p><?= e($item['description']) ?></p>

                        <div class="product-price">
                            ₱<?= number_format($item['price'], 2) ?>
                        </div>

                        <div class="product-stock">
                            Stock: <?= e($item['stock']) ?><br>
                            Seller: <?= e($item['seller_name'] ?? 'Unknown') ?>
                        </div>

                        <?php if ($item['added_by'] == $userId): ?>
                            <div class="alert alert-warning">
                                This is your own item.
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">

                                <div class="form-group">
                                    <label>Quantity</label>
                                    <input type="number" name="quantity" min="1" max="<?= e($item['stock']) ?>" value="1" required>
                                </div>

                                <button type="submit" class="btn btn-primary btn-full">
                                    Add to Cart
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="text-center text-muted">No items found for "<?= e($search) ?>".</p>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>