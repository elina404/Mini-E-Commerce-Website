<?php
/**
 * user/logout.php
 * Ends the user's session and removes any persistent login cookie.
 */
session_start();

// Block Direct URL Browsing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// ----- Clear Session Memory -----
session_unset();
session_destroy();

// ----- Remove Login Cookie -----
setcookie('remember_token', '', time() - 3600, '/');

// ----- Return to Entry Portal -----
session_start();
$_SESSION['logout_message'] = 'You have been logged out safely.';
header('Location: ../index.php');
exit;
