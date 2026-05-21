<?php
require_once "config.php";
require_once "functions.php";

/*
|--------------------------------------------------------------------------
| Auto-login using remember me cookie
|--------------------------------------------------------------------------
*/
if (!isLoggedIn()) {
    rememberMeAutoLogin($pdo);
}


if (isLoggedIn()) {
    redirectByRole($_SESSION['role']);
}

$error = "";
$csrf = generateCSRFToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!verifyCSRFToken($token)) {
        $error = "Invalid security token. Please try again.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = "Please enter username and password.";
        } else {
            $stmt = $pdo->prepare("
                SELECT * FROM users
                WHERE username = ?
                AND status = 'active'
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && verifyPassword($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                if (isset($_POST['remember_me']) && $_POST['remember_me'] === '1') {
                    createRememberMeToken($pdo, $user['id']);
                }

                redirectByRole($user['role']);
            } else {
                $error = "Invalid username or password.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Login | Simple E-Commerce</title>
    <link rel="stylesheet" href="assets/css/style.css?v=3">
    <link rel="shortcut icon" type="image/png" href="assets/img/icon.png">
</head>

<body>

    <div class="auth-container">
        <div class="auth-card">
            <h2>Login</h2>
            <p class="auth-subtitle">Access your account</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>

                <div class="remember-row">
                    <label class="remember-me">
                        <input type="checkbox" name="remember_me" value="1">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-full">Login</button>
            </form>

            <p class="auth-link">
                No account yet? <a href="register.php">Register here</a>
            </p>

            <p class="auth-link">
                <a href="index.php">Back to Home</a>
            </p>
        </div>
    </div>

</body>

</html>