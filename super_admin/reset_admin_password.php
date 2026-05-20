<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['super_admin']);

$pageTitle = "Reset Admin Password";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $adminId = intval($_POST['admin_id'] ?? 0);
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($adminId <= 0) {
        $error = "Please select an admin account.";
    } elseif ($newPassword === '' || $confirmPassword === '') {
        $error = "Please enter and confirm the new password.";
    } elseif (strlen($newPassword) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE id = ?
            AND role = 'admin'
            AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();

        if (!$admin) {
            $error = "Selected admin account was not found or is archived.";
        } else {
            $hashedPassword = hashPassword($newPassword);

            $update = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
                AND role = 'admin'
            ");
            $update->execute([$hashedPassword, $adminId]);

            $success = "Admin password reset successfully.";
        }
    }
}

$stmt = $pdo->prepare("
    SELECT id, fullname, username, email
    FROM users
    WHERE role = 'admin'
    AND status = 'active'
    ORDER BY fullname ASC
");
$stmt->execute();
$admins = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Reset Admin Password</h2>
            <p>Select an active admin and enter a new password.</p>
        </div>

        <a href="manage_admins.php" class="btn btn-secondary">Back to Manage Admins</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

        <div class="form-group">
            <label>Select Admin</label>
            <select name="admin_id" required>
                <option value="">-- Select Admin --</option>

                <?php foreach ($admins as $admin): ?>
                    <option value="<?= e($admin['id']) ?>">
                        <?= e($admin['fullname']) ?> 
                        (<?= e($admin['username']) ?> - <?= e($admin['email']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required>
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-warning">
            Reset Password
        </button>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>