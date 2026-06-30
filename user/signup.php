<?php
/**
 * user/signup.php
 * Processes new account registration.
 */
session_start();
require_once __DIR__ . '/../db.php';

// Block Direct Link Access - only accept POST submissions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

function failSignup(string $message, array $old): void
{
    $_SESSION['signup_error'] = $message;
    $_SESSION['old_name']     = $old['name'];
    $_SESSION['old_email']    = $old['email'];
    $_SESSION['old_gender']   = $old['gender'];
    header('Location: ../index.php');
    exit;
}

$name            = trim($_POST['name'] ?? '');
$email           = trim($_POST['email'] ?? '');
$gender          = trim($_POST['gender'] ?? '');
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$terms           = $_POST['terms'] ?? '';

$old = ['name' => $name, 'email' => $email, 'gender' => $gender];

// ----- Input Field Checks -----
if ($name === '' || $email === '' || $gender === '' || $password === '' || $confirmPassword === '') {
    failSignup('Please fill in all fields.', $old);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    failSignup('Please enter a valid email address.', $old);
}

if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
    failSignup('Please select a valid gender.', $old);
}

if ($password !== $confirmPassword) {
    failSignup('Password and confirmation do not match.', $old);
}

if ($terms !== '1') {
    failSignup('You must agree to the Terms & Conditions.', $old);
}

// ----- Check for Duplicate Emails -----
$stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    failSignup('An account with that email already exists.', $old);
}

// ----- Secure Passwords -----
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// ----- Add Unverified Account -----
$userId = bin2hex(random_bytes(16));

$stmt = $pdo->prepare(
    'INSERT INTO users (user_id, name, email, password_hash, gender, confirm_status)
     VALUES (?, ?, ?, ?, ?, 0)'
);
$stmt->execute([$userId, $name, $email, $passwordHash, $gender]);

// ----- Generate and Store Code -----
$confirmationCode = (string) random_int(100000, 999999);

$stmt = $pdo->prepare(
    'INSERT INTO confirm_codes (user_id, confirmation_code) VALUES (?, ?)'
);
$stmt->execute([$userId, $confirmationCode]);

// ----- Redirect to Verify -----
// Erase temporary form memories
unset($_SESSION['old_name'], $_SESSION['old_email'], $_SESSION['old_gender'], $_SESSION['signup_error']);

// Security routing flag + the pending user id + the code to "simulate" the email on screen
$_SESSION['allow_confirm']  = true;
$_SESSION['pending_user_id'] = $userId;
$_SESSION['demo_code']      = $confirmationCode; // shown on confirm.php to simulate an email

header('Location: confirm.php');
exit;
