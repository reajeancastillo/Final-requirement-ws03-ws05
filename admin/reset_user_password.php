<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Reset User Password";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($userId <= 0) {
        $error = "Please select a regular user.";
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
            AND role = 'regular'
            AND status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = "Selected user was not found or is archived.";
        } else {
            $hashedPassword = hashPassword($newPassword);

            $update = $pdo->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
                AND role = 'regular'
            ");
            $update->execute([$hashedPassword, $userId]);

            $success = "User password reset successfully.";
        }
    }
}

$stmt = $pdo->prepare("
    SELECT id, fullname, username, email
    FROM users
    WHERE role = 'regular'
    AND status = 'active'
    ORDER BY fullname ASC
");
$stmt->execute();
$users = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Reset User Password</h2>
            <p>Select an active regular user and enter a new password.</p>
        </div>

        <a href="manage_users.php" class="btn btn-secondary">Back to Manage Users</a>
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
            <label>Select User</label>
            <select name="user_id" required>
                <option value="">-- Select Regular User --</option>

                <?php foreach ($users as $user): ?>
                    <option value="<?= e($user['id']) ?>">
                        <?= e($user['fullname']) ?>
                        (<?= e($user['username']) ?> - <?= e($user['email']) ?>)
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