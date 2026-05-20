<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Archived Items";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $itemId = intval($_POST['item_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($itemId <= 0) {
        $error = "Invalid item selected.";
    } elseif ($action === 'restore') {
        $stmt = $pdo->prepare("UPDATE items SET status = 'active' WHERE id = ?");
        $stmt->execute([$itemId]);
        $success = "Item restored successfully.";
    } else {
        $error = "Invalid action.";
    }
}

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT i.*, u.fullname AS added_by_name
        FROM items i
        LEFT JOIN users u ON i.added_by = u.id
        WHERE i.status = 'archived'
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
        SELECT i.*, u.fullname AS added_by_name
        FROM items i
        LEFT JOIN users u ON i.added_by = u.id
        WHERE i.status = 'archived'
        ORDER BY i.created_at DESC
    ");
    $stmt->execute();
}

$items = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Archived Items</h2>
            <p>Restore archived items here.</p>
        </div>

        <a href="manage_items.php" class="btn btn-secondary">Back to Manage Items</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search archived item..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="archived_items.php" class="btn btn-light">Clear</a>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Added By</th>
                    <th>Approval</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($items) > 0): ?>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($item['item_name']) ?></td>
                            <td>₱<?= number_format($item['price'], 2) ?></td>
                            <td><?= e($item['stock']) ?></td>
                            <td><?= e($item['added_by_name'] ?? 'Unknown') ?></td>
                            <td><?= e(ucfirst($item['approval_status'])) ?></td>
                            <td>
                                <span class="badge badge-danger">Archived</span>
                            </td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Restore this item?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
                                    <input type="hidden" name="action" value="restore">
                                    <button type="submit" class="btn btn-success btn-sm">Restore</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No archived items found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>