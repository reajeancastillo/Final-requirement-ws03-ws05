<?php
require_once "config.php";
require_once "functions.php";

if (isLoggedIn()) {
    redirectByRole($_SESSION['role']);
}

$error = "";
$success = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } else {
        $fullname = trim($_POST['fullname'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullname === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($username) < 4) {
            $error = "Username must be at least 4 characters.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";
        } elseif (usernameExists($pdo, $username)) {
            $error = "Username already exists.";
        } elseif (emailExists($pdo, $email)) {
            $error = "Email already exists.";
        } else {
            $hashedPassword = hashPassword($password);

            $stmt = $pdo->prepare("
                INSERT INTO users (fullname, username, email, password, role, status)
                VALUES (?, ?, ?, ?, 'regular', 'active')
            ");

            $stmt->execute([
                $fullname,
                $username,
                $email,
                $hashedPassword
            ]);

            $success = "Registration successful. You may now login.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Register | E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="shortcut icon" type="image/png" href="assets/img/icon.png">

</head>

<body>

    <div class="auth-container">
        <div class="auth-card">
            <h2>Register</h2>
            <p class="auth-subtitle">Create a regular user account</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success">
                    <?= e($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" required>
                </div>

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Register</button>
            </form>

            <p class="auth-link">
                Already have an account? <a href="login.php">Login here</a>
            </p>

            <p class="auth-link">
                <a href="index.php">Back to Home</a>
            </p>
        </div>
    </div>

</body>

</html>