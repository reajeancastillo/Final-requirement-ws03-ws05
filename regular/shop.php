<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "Shop";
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
} else {
    $stmt = $pdo->prepare("
        SELECT i.*, u.fullname AS seller_name
        FROM items i
        LEFT JOIN users u ON i.added_by = u.id
        WHERE i.status = 'active'
        AND i.approval_status = 'approved'
        AND i.stock > 0
        ORDER BY i.created_at DESC
    ");
    $stmt->execute();
}

$items = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="shop-hero">
    <h2><i class="bi bi-bag-heart-fill"></i> Marketplace Feed</h2>
    <p>Browse approved products, add items to your cart, and checkout when ready.</p>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Shop</h2>
            <p>Approved and available products are shown below.</p>
        </div>

        <a href="cart.php" class="btn btn-warning">
            <i class="bi bi-cart3"></i>
            View Cart
        </a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input 
            type="text" 
            name="search" 
            placeholder="Search for products, electronics, books..." 
            value="<?= e($search) ?>"
        >
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search"></i>
            Search
        </button>

        <?php if ($search !== ''): ?>
            <a href="shop.php" class="btn btn-light">
                Clear
            </a>
        <?php endif; ?>
    </form>

    <?php if (count($items) > 0): ?>
        <div class="product-grid">
            <?php foreach ($items as $item): ?>
                <div class="product-card">

                    <div class="product-image">
                        <?php if (!empty($item['image_path'])): ?>
                            <img src="../<?= e($item['image_path']) ?>" alt="<?= e($item['item_name']) ?>">
                        <?php else: ?>
                            <div>
                                <i class="bi bi-image" style="font-size: 42px;"></i>
                                <br>
                                No Image
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="product-body">
                        <div class="product-top">
                            <h3><?= e($item['item_name']) ?></h3>
                            <span class="stock-pill">
                                Stock: <?= e($item['stock']) ?>
                            </span>
                        </div>

                        <p class="product-description">
                            <?= e($item['description']) ?>
                        </p>

                        <div class="product-price">
                            ₱<?= number_format($item['price'], 2) ?>
                        </div>

                        <div class="seller-line mb-2">
                            <i class="bi bi-person-circle"></i>
                            Seller: <?= e($item['seller_name'] ?? 'Unknown') ?>
                        </div>

                        <?php if ($item['added_by'] == $userId): ?>
                            <div class="own-item-box">
                                <i class="bi bi-info-circle-fill"></i>
                                This is your own item.
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">

                                <div class="form-group">
                                    <label>Quantity</label>
                                    <input 
                                        type="number" 
                                        name="quantity" 
                                        min="1" 
                                        max="<?= e($item['stock']) ?>" 
                                        value="1" 
                                        required
                                    >
                                </div>

                                <button type="submit" class="btn btn-primary btn-full">
                                    <i class="bi bi-cart-plus-fill"></i>
                                    Add to Cart
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center text-muted" style="padding: 50px 10px;">
            <i class="bi bi-search" style="font-size: 48px; color: #43a047;"></i>
            <h3 style="margin-top: 12px; color: #1b5e20;">No products found</h3>
            <p>No approved products are available right now.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>