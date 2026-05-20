<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Manage Items";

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
    } elseif ($action === 'archive') {
        $stmt = $pdo->prepare("UPDATE items SET status = 'archived' WHERE id = ?");
        $stmt->execute([$itemId]);
        $success = "Item archived successfully.";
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
        WHERE i.status = 'active'
        AND (
            i.item_name LIKE ?
            OR i.description LIKE ?
            OR i.approval_status LIKE ?
            OR u.fullname LIKE ?
        )
        ORDER BY i.created_at DESC
    ");
    $keyword = "%{$search}%";
    $stmt->execute([$keyword, $keyword, $keyword, $keyword]);
} else {
    $stmt = $pdo->prepare("
        SELECT i.*, u.fullname AS added_by_name
        FROM items i
        LEFT JOIN users u ON i.added_by = u.id
        WHERE i.status = 'active'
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
            <h2>Manage Items</h2>
            <p>View, edit, and archive active items.</p>
        </div>

        <a href="add_item.php" class="btn btn-primary">Add Item</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search item..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="manage_items.php" class="btn btn-light">Clear</a>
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
                            <td>
                                <?php if ($item['approval_status'] === 'approved'): ?>
                                    <span class="badge badge-success">Approved</span>
                                <?php elseif ($item['approval_status'] === 'pending'): ?>
                                    <span class="badge badge-warning">Pending</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-success">Active</span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="edit_item.php?id=<?= e(encodeId($item['id'])) ?>" class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <form method="POST" onsubmit="return confirm('Archive this item?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
                                        <input type="hidden" name="action" value="archive">
                                        <button type="submit" class="btn btn-danger btn-sm">Archive</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No active items found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>