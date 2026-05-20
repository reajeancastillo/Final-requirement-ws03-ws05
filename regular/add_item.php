<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['regular']);

$pageTitle = "Add Item";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } else {
        $itemName = trim($_POST['item_name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $imagePath = null;

        if ($itemName === '') {
            $error = "Item name is required.";
        } elseif ($price <= 0) {
            $error = "Price must be greater than zero.";
        } elseif ($stock < 0) {
            $error = "Stock cannot be negative.";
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
                    INSERT INTO items 
                    (item_name, description, price, stock, image_path, added_by, approval_status, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'pending', 'active')
                ");

                $stmt->execute([
                    $itemName,
                    $description,
                    $price,
                    $stock,
                    $imagePath,
                    $_SESSION['user_id']
                ]);

                $success = "Item submitted successfully. Please wait for admin approval.";

                $itemName = "";
                $description = "";
                $price = "";
                $stock = "";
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
            <h2>Add Item</h2>
            <p>Your submitted item will be pending until approved by admin.</p>
        </div>

        <a href="my_items.php" class="btn btn-secondary">View My Items</a>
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
            <input type="text" name="item_name" value="<?= e($itemName ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?= e($description ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Price</label>
                <input type="number" name="price" step="0.01" min="1" value="<?= e($price ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>Stock</label>
                <input type="number" name="stock" min="0" value="<?= e($stock ?? '') ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label>Item Image</label>
            <input type="file" name="image" accept="image/*">
        </div>

        <button type="submit" class="btn btn-primary">Submit Item</button>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>