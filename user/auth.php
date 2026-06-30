<?php
/**
 * user/auth.php
 * Main Access Controller.
 *
 * NOTE: The brief's bullet list re-uses the "Block Direct URL Browsing /
 * POST-only" line for every Part A file, but auth.php is always reached via
 * a GET redirect (header('Location: ...')) from index.php, login.php and
 * signup.php's confirm flow. Forcing POST-only here would break those
 * redirects, so this file does NOT apply that guard -- it is reached by
 * link/redirect by design. Everything else in the spec (session check,
 * cookie check, dead-token purge, forbidden fallback) is implemented below.
 */
session_start();
require_once __DIR__ . '/../db.php';

// ----- Purge Dead Tokens (housekeeping, runs on every visit) -----
$pdo->exec("DELETE FROM user_tokens WHERE expires_at < NOW()");

// ----- Check active sessions -----
if (isset($_SESSION['user']) && isset($_SESSION['user']['id'])) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user']['id']]);
    $user = $stmt->fetch();

    if ($user) {
        // Session is valid, refresh it and send them to the storefront
        $_SESSION['user'] = [
            'id'    => $user['user_id'],
            'name'  => $user['name'],
            'email' => $user['email'],
        ];
        header('Location: ../home.php');
        exit;
    }

    // Stale session pointing at a user that no longer exists
    unset($_SESSION['user']);
}

// ----- Check long-term cookies -----
if (isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];

    $stmt = $pdo->prepare(
        'SELECT ut.*, u.name, u.email FROM user_tokens ut
         JOIN users u ON u.user_id = ut.user_id
         WHERE ut.token = ?'
    );
    $stmt->execute([$token]);
    $tokenRow = $stmt->fetch();

    if ($tokenRow && strtotime($tokenRow['expires_at']) > time()) {
        // Valid, unexpired token -- log the user in automatically
        $_SESSION['user'] = [
            'id'    => $tokenRow['user_id'],
            'name'  => $tokenRow['name'],
            'email' => $tokenRow['email'],
        ];
        header('Location: ../home.php');
        exit;
    }

    // Token was invalid or expired -- clean it up
    if ($tokenRow) {
        $stmt = $pdo->prepare('DELETE FROM user_tokens WHERE token_id = ?');
        $stmt->execute([$tokenRow['token_id']]);
    }
    setcookie('remember_token', '', time() - 3600, '/');
}

// ----- Access Lockout Fallback -----
session_unset();
session_destroy();
setcookie('remember_token', '', time() - 3600, '/');

http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forbidden Access &mdash; ShopEase</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <h1 class="auth-logo">Forbidden Access</h1>
            <p>Your session has expired or you are not logged in.</p>
            <a class="btn-primary" href="../index.php" style="display:inline-block;text-align:center;text-decoration:none;">Back to Login</a>
        </div>
    </div>
</body>
</html>
