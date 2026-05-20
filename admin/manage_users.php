<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['admin']);

$pageTitle = "Manage Users";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $userId = intval($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($userId <= 0) {
        $error = "Invalid user selected.";
    } elseif ($action === 'archive') {
        $stmt = $pdo->prepare("
            UPDATE users
            SET status = 'archived'
            WHERE id = ?
            AND role = 'regular'
        ");
        $stmt->execute([$userId]);

        $success = "Regular user archived successfully.";
    } elseif ($action === 'restore') {
        $stmt = $pdo->prepare("
            UPDATE users
            SET status = 'active'
            WHERE id = ?
            AND role = 'regular'
        ");
        $stmt->execute([$userId]);

        $success = "Regular user restored successfully.";
    } else {
        $error = "Invalid action.";
    }
}

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? 'active';

if (!in_array($status, ['active', 'archived'])) {
    $status = 'active';
}

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE role = 'regular'
        AND status = ?
        AND (
            fullname LIKE ?
            OR username LIKE ?
            OR email LIKE ?
        )
        ORDER BY created_at DESC
    ");
    $keyword = "%{$search}%";
    $stmt->execute([$status, $keyword, $keyword, $keyword]);
} else {
    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE role = 'regular'
        AND status = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$status]);
}

$users = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Manage Users</h2>
            <p>View, archive, and restore regular users.</p>
        </div>

        <a href="add_user.php" class="btn btn-primary">Add User</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search user..." value="<?= e($search) ?>">

        <select name="status" style="max-width: 180px;">
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
        </select>

        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="manage_users.php" class="btn btn-light">Clear</a>
    </form>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $index => $user): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($user['fullname']) ?></td>
                            <td><?= e($user['username']) ?></td>
                            <td><?= e($user['email']) ?></td>
                            <td>
                                <?php if ($user['status'] === 'active'): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Archived</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(date("M d, Y h:i A", strtotime($user['created_at']))) ?></td>
                            <td>
                                <?php if ($user['status'] === 'active'): ?>
                                    <form method="POST" onsubmit="return confirm('Archive this user?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                        <input type="hidden" name="action" value="archive">
                                        <button type="submit" class="btn btn-danger btn-sm">Archive</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" onsubmit="return confirm('Restore this user?');">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                                        <input type="hidden" name="action" value="restore">
                                        <button type="submit" class="btn btn-success btn-sm">Restore</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No users found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>