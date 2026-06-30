<?php
/**
 * user/login.php
 * Validates credentials, enforces email verification, and optionally
 * issues a persistent "Remember Me" cookie token.
 */
session_start();
require_once __DIR__ . '/../db.php';

// Block Direct URL Browsing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

function failLogin(string $message): void
{
    $_SESSION['login_error'] = $message;
    header('Location: ../index.php');
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$remember = $_POST['remember_me'] ?? '';

if ($email === '' || $password === '') {
    failLogin('Please enter both email and password.');
}

// ----- Look Up User Account -----
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

// ----- Verify Hashed Passwords -----
if (!$user || !password_verify($password, $user['password_hash'])) {
    failLogin('Invalid credentials.');
}

// ----- Enforce Verification Lock -----
if ((int) $user['confirm_status'] === 0) {
    $_SESSION['allow_confirm']   = true;
    $_SESSION['pending_user_id'] = $user['user_id'];
    header('Location: confirm.php');
    exit;
}

// ----- Save User Session -----
$_SESSION['user'] = [
    'id'    => $user['user_id'],
    'name'  => $user['name'],
    'email' => $user['email'],
];

// ----- "Remember Me" Cookie Implementation -----
if ($remember === '1') {
    $token     = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60)); // 30 days

    $stmt = $pdo->prepare(
        'INSERT INTO user_tokens (user_id, token, expires_at) VALUES (?, ?, ?)'
    );
    $stmt->execute([$user['user_id'], $token, $expiresAt]);

    setcookie('remember_token', $token, [
        'expires'  => time() + (30 * 24 * 60 * 60),
        'path'     => '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

// ----- Redirect User -----
header('Location: auth.php');
exit;
