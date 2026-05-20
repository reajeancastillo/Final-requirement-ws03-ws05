<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['super_admin']);

$pageTitle = "Archived Admins";

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';
    $adminId = intval($_POST['admin_id'] ?? 0);

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } elseif ($adminId <= 0) {
        $error = "Invalid admin selected.";
    } else {
        if ($action === 'restore') {
            $stmt = $pdo->prepare("
                UPDATE users
                SET status = 'active'
                WHERE id = ?
                AND role = 'admin'
            ");
            $stmt->execute([$adminId]);

            $success = "Admin account restored successfully.";
        } else {
            $error = "Invalid action.";
        }
    }
}

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE role = 'admin'
        AND status = 'archived'
        AND (
            fullname LIKE ?
            OR username LIKE ?
            OR email LIKE ?
        )
        ORDER BY created_at DESC
    ");
    $keyword = "%{$search}%";
    $stmt->execute([$keyword, $keyword, $keyword]);
} else {
    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE role = 'admin'
        AND status = 'archived'
        ORDER BY created_at DESC
    ");
    $stmt->execute();
}

$admins = $stmt->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Archived Admins</h2>
            <p>View and restore archived admin accounts.</p>
        </div>

        <a href="manage_admins.php" class="btn btn-secondary">Back to Manage Admins</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="GET" class="search-box">
        <input type="text" name="search" placeholder="Search archived admin..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="archived_admins.php" class="btn btn-light">Clear</a>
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
                <?php if (count($admins) > 0): ?>
                    <?php foreach ($admins as $index => $admin): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= e($admin['fullname']) ?></td>
                            <td><?= e($admin['username']) ?></td>
                            <td><?= e($admin['email']) ?></td>
                            <td>
                                <span class="badge badge-danger">
                                    <?= e(ucfirst($admin['status'])) ?>
                                </span>
                            </td>
                            <td><?= e(date("M d, Y h:i A", strtotime($admin['created_at']))) ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Restore this admin account?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="admin_id" value="<?= e($admin['id']) ?>">
                                    <input type="hidden" name="action" value="restore">

                                    <button type="submit" class="btn btn-success btn-sm">
                                        Restore
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            No archived admins found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>