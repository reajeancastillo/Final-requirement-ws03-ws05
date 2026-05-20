<?php
/* includes/header.php */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../config.php";
require_once __DIR__ . "/../functions.php";

if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

$pageTitle = $pageTitle ?? "Simple E-Commerce System";

$currentUser = getCurrentUser($pdo);

if (!$currentUser) {
    header("Location: ../logout.php");
    exit();
}

$fullname = $currentUser['fullname'] ?? "User";
$username = $currentUser['username'] ?? "";
$role = $currentUser['role'] ?? "";

$roleLabel = "Regular User";

if ($role === "super_admin") {
    $roleLabel = "Super Admin";
} elseif ($role === "admin") {
    $roleLabel = "Admin";
} elseif ($role === "regular") {
    $roleLabel = "Regular User";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <!-- Favicon / Browser Tab Icon -->
    <link rel="icon" type="image/png" href="../assets/img/icon.png">
    <link rel="shortcut icon" type="image/png" href="../assets/img/icon.png">

    <!-- Main CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>

<div class="app-layout">

    <header class="top-navbar">
        <div class="top-navbar-inner">
            <div class="brand-block">
                <button type="button" class="btn btn-light btn-sm menu-toggle" onclick="toggleSidebar()">
                    <i class="bi bi-list"></i>
                </button>

                <div class="brand-icon">
                    <img src="../assets/img/icon.png" alt="System Icon">
                </div>

                <div class="brand-text">
                    <h2>Campus Marketplace</h2>
                    <p><?= e($pageTitle) ?></p>
                </div>
            </div>

            <div class="navbar-right">
                <div class="user-pill">
                    Welcome, <strong><?= e($fullname) ?></strong>
                </div>

                <?php if ($role === 'regular'): ?>
                    <a href="../regular/cart.php" class="btn btn-light btn-sm" title="My Cart">
                        <i class="bi bi-cart3"></i>
                    </a>
                <?php endif; ?>

                <a href="../logout.php" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </a>
            </div>
        </div>
    </header>