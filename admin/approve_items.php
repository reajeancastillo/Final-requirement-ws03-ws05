<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Approve Items";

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
    } elseif ($action === 'approve') {
        $stmt = $pdo->prepare("
            UPDATE items 
            SET approval_status = 'approved'
            WHERE id = ?
            AND status = 'active'
        ");
        $stmt->execute([$itemId]);
        $success = "Item approved successfully.";
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare("
            UPDATE items 
            SET approval_status = 'rejected'
            WHERE id = ?
            AND status = 'active'
        ");
        $stmt->execute([$itemId]);
        $success = "Item rejected successfully.";
    } else {
        $error = "Invalid action.";
    }
}

$stmt = $pdo->prepare("
    SELECT i.*, u.fullname AS added_by_name, u.username AS added_by_username
    FROM items i
    LEFT JOIN users u ON i.added_by = u.id
    WHERE i.status = 'active'
    AND i.approval_status = 'pending'
    ORDER BY i.created_at DESC
");
$stmt->execute();
$items = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Approve Items</h2>
            <p>Approve or reject items submitted by regular users.</p>
        </div>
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
                    <th>Item</th>
                    <th>Description</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Submitted By</th>
                    <th>Image</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($items) > 0): ?>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($item['item_name']) ?></td>
                            <td><?= e($item['description']) ?></td>
                            <td>₱<?= number_format($item['price'], 2) ?></td>
                            <td><?= e($item['stock']) ?></td>
                            <td>
                                <?= e($item['added_by_name'] ?? 'Unknown') ?><br>
                                <span class="text-muted"><?= e($item['added_by_username'] ?? '') ?></span>
                            </td>
                            <td>
                                <?php if (!empty($item['image_path'])): ?>
                                    <img src="../<?= e($item['image_path']) ?>" alt="Item Image" style="width:70px;height:70px;object-fit:cover;border-radius:8px;">
                                <?php else: ?>
                                    <span class="text-muted">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <form method="POST" onsubmit="return confirm('Approve this item?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                    </form>

                                    <form method="POST" onsubmit="return confirm('Reject this item?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No pending items found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>