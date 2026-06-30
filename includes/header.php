<?php
/**
 * includes/header.php
 * Reusable site header: logo + nav bar.
 * Include from page root with: require_once __DIR__ . '/includes/header.php';
 * Pages should start session and load $_SESSION['user'] BEFORE including this.
 */
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ShopEase' : 'ShopEase'; ?></title>
    <link rel="stylesheet" href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>style.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <a href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>home.php" class="logo" aria-label="ShopEase Home">
            <img src="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>assets/images/logo-mark.svg" alt="ShopEase logo" class="logo-mark">
            <span class="logo-text">Shop<span>Ease</span></span>
        </a>

        <nav class="main-nav">
            <ul>
                <li><a href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>home.php" class="<?php echo $currentPage === 'home.php' ? 'active' : ''; ?>">Home</a></li>
                <li><a href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>cart.php" class="<?php echo $currentPage === 'cart.php' ? 'active' : ''; ?>">Cart
                    <?php if (!empty($_SESSION['cart'])): ?>
                        <span class="cart-badge"><?php echo count($_SESSION['cart']); ?></span>
                    <?php endif; ?>
                </a></li>
                <li><a href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>about.php" class="<?php echo $currentPage === 'about.php' ? 'active' : ''; ?>">About Us</a></li>
                <li><a href="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>orders.php" class="<?php echo $currentPage === 'orders.php' ? 'active' : ''; ?>">Orders</a></li>
                <li>
                    <form action="<?php echo isset($baseUrl) ? $baseUrl : ''; ?>user/logout.php" method="POST" class="logout-form">
                        <button type="submit" class="logout-btn">Logout</button>
                    </form>
                </li>
            </ul>
        </nav>
    </div>
</header>

<main class="site-main">
