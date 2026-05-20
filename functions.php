<?php
/* functions.php */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- BASIC SECURITY ---------- */

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header("Location: {$path}");
    exit();
}

/* ---------- LOGIN / ROLE CHECK ---------- */

function isLoggedIn() {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function checkLogin() {
    if (!isLoggedIn()) {
        redirect("../login.php");
    }
}

function checkRole($allowedRoles = []) {
    if (!isLoggedIn()) {
        redirect("../login.php");
    }

    if (!in_array($_SESSION['role'], $allowedRoles)) {
        redirect("../index.php");
    }
}

function redirectByRole($role) {
    if ($role === "super_admin") {
        redirect("super_admin/dashboard.php");
    } elseif ($role === "admin") {
        redirect("admin/dashboard.php");
    } elseif ($role === "regular") {
        redirect("regular/dashboard.php");
    } else {
        redirect("login.php");
    }
}

/* ---------- CSRF TOKEN ---------- */

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/* ---------- HASHED ITEM ID ---------- */

function encodeId($id) {
    return rtrim(strtr(base64_encode((string)$id), '+/', '-_'), '=');
}

function decodeId($encoded) {
    $decoded = base64_decode(strtr($encoded, '-_', '+/'));

    if ($decoded === false || !ctype_digit($decoded)) {
        return 0;
    }

    return intval($decoded);
}

/* ---------- PASSWORD ---------- */

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hashedPassword) {
    return password_verify($password, $hashedPassword);
}

/* ---------- USER HELPERS ---------- */

function getCurrentUser($pdo) {
    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

function usernameExists($pdo, $username) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    return $stmt->fetch() ? true : false;
}

function emailExists($pdo, $email) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch() ? true : false;
}

/* ---------- ADMIN RESTRICTION ---------- */

function preventAdminBuying() {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        redirect("../admin/dashboard.php");
    }

    if (isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin') {
        redirect("../super_admin/dashboard.php");
    }
}
?>