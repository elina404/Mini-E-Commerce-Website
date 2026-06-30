<?php
/**
 * cart.php
 * Session-based shopping cart + transactional checkout engine.
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/require_login.php';

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
$pageTitle = 'Your Cart';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$flashSuccess = '';
$flashError   = '';

$shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));
$shippingCity = trim((string) ($_POST['shipping_city'] ?? ''));
$shippingPostal = trim((string) ($_POST['shipping_postal'] ?? ''));
$shippingCountry = trim((string) ($_POST['shipping_country'] ?? ''));
$shippingMethod = trim((string) ($_POST['shipping_method'] ?? 'Standard'));

// ----- Remove item from cart -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'remove_item') {
    $index = (int) ($_POST['index'] ?? -1);

    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        // ----- Rebuild Broken Array Indexes -----
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        $flashSuccess = 'Item removed from cart.';
    }
}

// ----- Checkout -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'checkout') {
    if (empty($_SESSION['cart'])) {
        $flashError = 'Your cart is empty.';
    } elseif (trim($shippingAddress) === '' || trim($shippingCity) === '' || trim($shippingPostal) === '' || trim($shippingCountry) === '') {
        $flashError = 'Please enter your full shipping address before checkout.';
    } else {
        try {
            // ----- Safe Checkout Transaction Operations -----
            $pdo->beginTransaction();

            // 1. Re-check current stock levels for each cart item
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $pdo->prepare('SELECT stock, name FROM products WHERE product_id = ? FOR UPDATE');
                $stmt->execute([$item['product_id']]);
                $row = $stmt->fetch();

                if (!$row || (int) $row['stock'] < (int) $item['quantity']) {
                    throw new RuntimeException(
                        'Not enough stock for ' . ($row['name'] ?? $item['name']) . '. Checkout cancelled.'
                    );
                }
            }

            // 2. Write a single new record into the orders table
            $orderId = bin2hex(random_bytes(16));
            $addressLine = trim($shippingAddress) . ', ' . trim($shippingCity) . ', ' . trim($shippingPostal) . ', ' . trim($shippingCountry);
            $trackingNumber = 'TRK' . strtoupper(bin2hex(random_bytes(4)));
            $shippedDate = date('Y-m-d H:i:s');
            $deliveryDays = $shippingMethod === 'Express' ? 2 : 5;
            $estimatedDelivery = date('Y-m-d H:i:s', strtotime('+' . $deliveryDays . ' days'));

            $stmt = $pdo->prepare(
                'INSERT INTO orders (order_id, user_id, shipped_date, estimated_delivery, shipping_method, shipping_address, tracking_number) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $orderId,
                $_SESSION['user']['id'],
                $shippedDate,
                $estimatedDelivery,
                $shippingMethod,
                $addressLine,
                $trackingNumber,
            ]);

            // 3. Loop through cart items and record each one in order_items
            $stmtItems = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity) VALUES (?, ?, ?)'
            );
            // 4. Decrement inventory for each item bought
            $stmtStock = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE product_id = ?'
            );

            foreach ($_SESSION['cart'] as $item) {
                $stmtItems->execute([$orderId, $item['product_id'], $item['quantity']]);
                $stmtStock->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->commit();

            $_SESSION['cart'] = [];
            $flashSuccess = 'Order placed successfully! Order #' . $orderId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $flashError = $e->getMessage();
        }
    }
}

$cartTotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $cartTotal += $item['price'] * $item['quantity'];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="cart-page">
    <h1>Your Cart</h1>

    <?php if ($flashSuccess !== ''): ?>
        <div class="flash flash-success"><?php echo htmlspecialchars($flashSuccess); ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
        <div class="flash flash-error"><?php echo htmlspecialchars($flashError); ?></div>
    <?php endif; ?>

    <?php if (empty($_SESSION['cart'])): ?>
        <p>Your cart is empty. <a href="home.php">Continue shopping</a>.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>$<?php echo number_format((float) $item['price'], 2); ?></td>
                            <td><?php echo (int) $item['quantity']; ?></td>
                            <td>$<?php echo number_format((float) $item['price'] * (int) $item['quantity'], 2); ?></td>
                            <td>
                                <form method="POST" action="cart.php">
                                    <input type="hidden" name="action" value="remove_item">
                                    <input type="hidden" name="index" value="<?php echo (int) $index; ?>">
                                    <button type="submit" class="btn-secondary btn-sm">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="POST" action="cart.php" class="cart-checkout-form">
            <h2>Shipping Information</h2>
            <div class="shipping-fields">
                <label for="shipping_address">Address</label>
                <input type="text" id="shipping_address" name="shipping_address" value="<?php echo htmlspecialchars($shippingAddress); ?>" required>

                <label for="shipping_city">City</label>
                <input type="text" id="shipping_city" name="shipping_city" value="<?php echo htmlspecialchars($shippingCity); ?>" required>

                <label for="shipping_postal">Postal Code</label>
                <input type="text" id="shipping_postal" name="shipping_postal" value="<?php echo htmlspecialchars($shippingPostal); ?>" required>

                <label for="shipping_country">Country</label>
                <input type="text" id="shipping_country" name="shipping_country" value="<?php echo htmlspecialchars($shippingCountry); ?>" required>

                <label for="shipping_method">Shipping Method</label>
                <select id="shipping_method" name="shipping_method">
                    <option value="Standard"<?php echo $shippingMethod === 'Standard' ? ' selected' : ''; ?>>Standard (5 days)</option>
                    <option value="Express"<?php echo $shippingMethod === 'Express' ? ' selected' : ''; ?>>Express (2 days)</option>
                </select>
            </div>

            <div class="cart-summary">
                <p class="cart-total">Total: $<?php echo number_format($cartTotal, 2); ?></p>
                <input type="hidden" name="action" value="checkout">
                <button type="submit" class="btn-primary">Checkout</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
