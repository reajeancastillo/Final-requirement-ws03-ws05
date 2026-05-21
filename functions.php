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

/* ---------- COOKIE SETTINGS ---------- */

function getCookieSecureFlag() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
}

function setSecureCookie($name, $value, $expires) {
    setcookie($name, $value, [
        'expires' => $expires,
        'path' => '/',
        'secure' => getCookieSecureFlag(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function deleteSecureCookie($name) {
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => getCookieSecureFlag(),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    unset($_COOKIE[$name]);
}

/* ---------- LOGIN / ROLE CHECK ---------- */

function isLoggedIn() {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function checkLogin() {
    global $pdo;

    if (!isLoggedIn() && isset($pdo)) {
        rememberMeAutoLogin($pdo);
    }

    if (!isLoggedIn()) {
        redirect("../login.php");
    }
}

function checkRole($allowedRoles = []) {
    global $pdo;

    if (!isLoggedIn() && isset($pdo)) {
        rememberMeAutoLogin($pdo);
    }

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

/* ---------- REMEMBER ME FUNCTION ---------- */

function createRememberMeToken($pdo, $userId) {
    /*
        For security:
        - Do not store user password in cookie.
        - Do not store plain token in database.
        - Cookie stores selector:token.
        - Database stores selector and hashed token only.
    */

    $selector = bin2hex(random_bytes(16));
    $token = bin2hex(random_bytes(32));
    $tokenHash = password_hash($token, PASSWORD_DEFAULT);

    $expires = time() + (86400 * 30); // 30 days
    $expiresAt = date('Y-m-d H:i:s', $expires);

    $stmt = $pdo->prepare("
        INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$userId, $selector, $tokenHash, $expiresAt]);

    $cookieValue = $selector . ':' . $token;

    setSecureCookie('remember_me', $cookieValue, $expires);
}

function rememberMeAutoLogin($pdo) {
    if (isLoggedIn()) {
        return true;
    }

    if (empty($_COOKIE['remember_me'])) {
        return false;
    }

    $cookie = $_COOKIE['remember_me'];

    if (strpos($cookie, ':') === false) {
        clearRememberMeCookie();
        return false;
    }

    [$selector, $token] = explode(':', $cookie, 2);

    if (empty($selector) || empty($token)) {
        clearRememberMeCookie();
        return false;
    }

    $stmt = $pdo->prepare("
        SELECT 
            rt.id AS token_id,
            rt.user_id,
            rt.token_hash,
            rt.expires_at,
            u.username,
            u.role,
            u.status
        FROM remember_tokens rt
        JOIN users u ON rt.user_id = u.id
        WHERE rt.selector = ?
        LIMIT 1
    ");
    $stmt->execute([$selector]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        clearRememberMeCookie();
        return false;
    }

    if (strtotime($record['expires_at']) < time()) {
        deleteRememberTokenById($pdo, $record['token_id']);
        clearRememberMeCookie();
        return false;
    }

    if ($record['status'] !== 'active') {
        deleteRememberTokenById($pdo, $record['token_id']);
        clearRememberMeCookie();
        return false;
    }

    if (!password_verify($token, $record['token_hash'])) {
        deleteRememberTokenById($pdo, $record['token_id']);
        clearRememberMeCookie();
        return false;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = $record['user_id'];
    $_SESSION['username'] = $record['username'];
    $_SESSION['role'] = $record['role'];

    /*
        Token rotation:
        Kapag nag-auto-login gamit ang remember me,
        buburahin ang old token at gagawa ng bagong token.
    */
    deleteRememberTokenById($pdo, $record['token_id']);
    createRememberMeToken($pdo, $record['user_id']);

    return true;
}

function deleteRememberTokenById($pdo, $tokenId) {
    $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?");
    $stmt->execute([$tokenId]);
}

function deleteRememberTokensByUserId($pdo, $userId) {
    $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
    $stmt->execute([$userId]);
}

function deleteExpiredRememberTokens($pdo) {
    $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE expires_at < NOW()");
    $stmt->execute();
}

function clearRememberMeCookie() {
    deleteSecureCookie('remember_me');
}

/* ---------- LOGOUT FUNCTION ---------- */

function logoutUser($pdo = null) {
    /*
        Logout flow:
        1. Delete remember token from database.
        2. Delete remember_me cookie.
        3. Clear session data.
        4. Delete PHP session cookie.
        5. Destroy PHP session.
    */

    if ($pdo && isset($_SESSION['user_id'])) {
        deleteRememberTokensByUserId($pdo, $_SESSION['user_id']);
    }

    clearRememberMeCookie();

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params["path"],
            'domain' => $params["domain"],
            'secure' => $params["secure"],
            'httponly' => $params["httponly"],
            'samesite' => 'Lax'
        ]);
    }

    session_destroy();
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
        rememberMeAutoLogin($pdo);
    }

    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'active'");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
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