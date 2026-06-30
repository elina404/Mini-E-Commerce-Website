<?php
/**
 * includes/require_login.php
 * Include at the very top of every protected page (home.php, about.php,
 * cart.php, orders.php) AFTER session_start() to block unauthenticated
 * visitors and bounce them back to index.php.
 */
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header('Location: index.php');
    exit;
}
