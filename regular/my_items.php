<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "My Items";

$userId = $_SESSION['user_id'];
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
        $stmt = $pdo->prepare("
            UPDATE items
            SET status = 'archived'
            WHERE id = ?
            AND added_by = ?
        ");
        $stmt->execute([$itemId, $userId]);

        $success = "Item archived successfully.";
    } else {
        $error = "Invalid action.";
    }
}

$stmt = $pdo->prepare("
    SELECT *
    FROM items
    WHERE added_by = ?
    ORDER BY created_at DESC
");
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>My Items</h2>
            <p>View your submitted items and approval status.</p>
        </div>

        <a href="add_item.php" class="btn btn-primary">Add Item</a>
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
                    <th>Approval</th>
                    <th>Status</th>
                    <th>Date Added</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($items) > 0): ?>
                    <?php foreach ($items as $index => $item): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <?php if (!empty($item['image_path'])): ?>
                                    <img src="../<?= e($item['image_path']) ?>" alt="Item Image" style="width:70px;height:70px;object-fit:cover;border-radius:8px;">
                                <?php else: ?>
                                    <span class="text-muted">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($item['item_name']) ?></strong><br>
                                <span class="text-muted"><?= e($item['description']) ?></span>
                            </td>
                            <td>₱<?= number_format($item['price'], 2) ?></td>
                            <td><?= e($item['stock']) ?></td>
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
                                <?php if ($item['status'] === 'active'): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Archived</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date("M d, Y h:i A", strtotime($item['created_at']))) ?></td>
                            <td>
                                <?php if ($item['status'] === 'active'): ?>
                                    <form method="POST" onsubmit="return confirm('Archive this item?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="item_id" value="<?= e($item['id']) ?>">
                                        <input type="hidden" name="action" value="archive">

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Archive
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">No action</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted">
                            You have not submitted any items yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>