<?php
/**
 * about.php
 * Company profile / "About Us" page.
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/require_login.php';

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
$pageTitle = 'About Us';
require_once __DIR__ . '/includes/header.php';
?>

<section class="about-page">
    <article class="about-hero">
        <img src="assets/images/logo-mark.svg" alt="ShopEase logo" class="about-logo">
        <h1>About ShopEase</h1>
        <p>
            ShopEase was founded with one simple goal: make everyday fashion shopping fast,
            affordable, and stress-free. We curate a tightly edited catalog of tops, bottoms,
            shoes, and accessories so you can find exactly what you need without endless scrolling.
        </p>
    </article>

    <article class="about-section">
        <section class="about-mission">
            <h2>Our Mission</h2>
            <p>
                We believe great style shouldn&#x2019;t come with a complicated checkout. From browsing
                the catalog to tracking your order, every part of ShopEase is built to be quick,
                transparent, and reliable &mdash; backed by secure accounts and real-time inventory.
            </p>
        </section>

        <section class="about-team">
            <h2>Meet the Team</h2>
            <img src="<?php echo htmlspecialchars($baseUrl); ?>assets/images/team-photo.svg?v=2" alt="The ShopEase team" class="about-team-photo">
            <p>
                Our small team of designers, developers, and customer-support specialists works
                together to keep the shelves stocked, the site running smoothly, and every order
                supported with care around the clock.
            </p>
        </section>

        <section class="about-values">
            <h2>What We Stand For</h2>
            <ul class="about-values-list">
                <li>Secure, privacy-respecting accounts</li>
                <li>Honest, real-time stock information</li>
                <li>Fast, dependable order fulfillment</li>
                <li>Friendly support, whenever you need it</li>
            </ul>
        </section>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
