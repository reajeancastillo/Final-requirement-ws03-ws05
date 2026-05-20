<?php
require_once "../config.php";
require_once "../functions.php";

checkRole(['super_admin']);

$pageTitle = "Super Admin Dashboard";

$totalAdmins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
$totalArchivedAdmins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'archived'")->fetchColumn();
$totalRegularUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'regular' AND status = 'active'")->fetchColumn();
$totalItems = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'active'")->fetchColumn();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<!-- <div class="card">
    <div class="card-header">
        <div>
            <h2>Welcome, Super Admin</h2>
            <p>You can manage admin accounts, reset admin passwords, and view archived admins.</p>
        </div>
    </div>

    <p class="text-muted">
        Super Admin has the highest access level in the system. Use this account to manage admin users only.
    </p>
</div> -->

<div class="dashboard-grid">
    <div class="stat-card">
        <h3>Active Admins</h3>
        <p><?= e($totalAdmins) ?></p>
    </div>

    <div class="stat-card">
        <h3>Archived Admins</h3>
        <p><?= e($totalArchivedAdmins) ?></p>
    </div>

    <div class="stat-card">
        <h3>Regular Users</h3>
        <p><?= e($totalRegularUsers) ?></p>
    </div>

    <div class="stat-card">
        <h3>Total Items</h3>
        <p><?= e($totalItems) ?></p>
    </div>
</div>



<div class="card">
    <div class="card-header">
        <div>
            <h3>Quick Actions</h3>
            <p>Choose an action below.</p>
        </div>
    </div>

    <div class="table-actions">
        <a href="add_admin.php" class="btn btn-primary">Add Admin</a>
        <a href="manage_admins.php" class="btn btn-secondary">Manage Admins</a>
        <a href="reset_admin_password.php" class="btn btn-warning">Reset Admin Password</a>
        <a href="archived_admins.php" class="btn btn-light">Archived Admins</a>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>