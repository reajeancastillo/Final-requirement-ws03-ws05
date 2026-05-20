<?php
require_once "config.php";
require_once "functions.php";

if (isLoggedIn()) {
    redirectByRole($_SESSION['role']);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>E-Commerce System</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/icon.png">

</head>

<body>

    <div class="landing-container">
        <div class="landing-card">
            <h1>E-Commerce Web System</h1>
            <p>Inventory and product ordering system.</p>

            <div class="landing-actions">
                <a href="login.php" class="btn btn-primary">Login</a>
                <a href="register.php" class="btn btn-secondary">Register</a>
            </div>
        </div>
    </div>

</body>

</html>