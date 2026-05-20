<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Edit Item";

$error = "";
$success = "";
$csrf = generateCSRFToken();

$itemId = decodeId($_GET['id'] ?? '');

if ($itemId <= 0) {
    header("Location: manage_items.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? LIMIT 1");
$stmt->execute([$itemId]);
$item = $stmt->fetch();

if (!$item) {
    header("Location: manage_items.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } else {
        $itemName = trim($_POST['item_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $approvalStatus = $_POST['approval_status'] ?? 'approved';
        $imagePath = $item['image_path'];

        if ($itemName === '') {
            $error = "Item name is required.";
        } elseif ($price <= 0) {
            $error = "Price must be greater than zero.";
        } elseif ($stock < 0) {
            $error = "Stock cannot be negative.";
        } elseif (!in_array($approvalStatus, ['pending', 'approved', 'rejected'])) {
            $error = "Invalid approval status.";
        } else {
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = "../assets/uploads/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $fileType = mime_content_type($_FILES['image']['tmp_name']);

                if (!in_array($fileType, $allowedTypes)) {
                    $error = "Only JPG, PNG, GIF, and WEBP images are allowed.";
                } else {
                    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $fileName = "item_" . time() . "_" . rand(1000, 9999) . "." . strtolower($extension);
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                        $imagePath = "assets/uploads/" . $fileName;
                    } else {
                        $error = "Failed to upload image.";
                    }
                }
            }

            if ($error === '') {
                $stmt = $pdo->prepare("
                    UPDATE items
                    SET item_name = ?, description = ?, price = ?, stock = ?, image_path = ?, approval_status = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $itemName,
                    $description,
                    $price,
                    $stock,
                    $imagePath,
                    $approvalStatus,
                    $itemId
                ]);

                $success = "Item updated successfully.";

                $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? LIMIT 1");
                $stmt->execute([$itemId]);
                $item = $stmt->fetch();
            }
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Edit Item</h2>
            <p>Update item details.</p>
        </div>

        <a href="manage_items.php" class="btn btn-secondary">Back to Manage Items</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

        <div class="form-group">
            <label>Item Name</label>
            <input type="text" name="item_name" value="<?= e($item['item_name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?= e($item['description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Price</label>
                <input type="number" name="price" step="0.01" min="1" value="<?= e($item['price']) ?>" required>
            </div>

            <div class="form-group">
                <label>Stock</label>
                <input type="number" name="stock" min="0" value="<?= e($item['stock']) ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>Approval Status</label>
            <select name="approval_status" required>
                <option value="pending" <?= $item['approval_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="approved" <?= $item['approval_status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                <option value="rejected" <?= $item['approval_status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
        </div>

        <div class="form-group">
            <label>Current Image</label>
            <?php if (!empty($item['image_path'])): ?>
                <div style="max-width: 180px; margin-bottom: 10px;">
                    <img src="../<?= e($item['image_path']) ?>" alt="Item Image" style="border-radius: 10px;">
                </div>
            <?php else: ?>
                <p class="text-muted">No image uploaded.</p>
            <?php endif; ?>

            <input type="file" name="image" accept="image/*">
        </div>

        <button type="submit" class="btn btn-warning">Update Item</button>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>