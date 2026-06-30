<?php
/**
 * orders.php
 * Past order tracking: joins orders + order_items + products,
 * grouped by order, each with a live delivery countdown timer.
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/require_login.php';

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
$pageTitle = 'My Orders';

$resolveOrderImage = function ($imagePath, $fallbackPath = 'assets/images/logo.png') use ($baseUrl) {
    $fallbackPath = $fallbackPath ?? 'assets/images/logo.png';

    if (empty($imagePath)) {
        return $fallbackPath;
    }

    if (preg_match('#^https?://#i', $imagePath)) {
        return $imagePath;
    }

    $cleanPath = ltrim($imagePath, '/');
    $candidate = $baseUrl !== '' ? $baseUrl . '/' . $cleanPath : $cleanPath;

    if (file_exists(__DIR__ . '/' . $cleanPath)) {
        return $candidate;
    }

    return $fallbackPath;
};

// ----- Database Query Lookup -----
$stmt = $pdo->prepare(
    'SELECT o.order_id, o.order_date, o.shipped_date, o.estimated_delivery,
         o.shipping_method, o.shipping_address, o.tracking_number,
         p.name, p.price, p.image, oi.quantity
     FROM orders o
     JOIN order_items oi ON oi.order_id = o.order_id
     JOIN products p ON p.product_id = oi.product_id
     WHERE o.user_id = ?
     ORDER BY o.order_date DESC, o.order_id'
);
$stmt->execute([$_SESSION['user']['id']]);
$rows = $stmt->fetchAll();

// ----- Group Order Summaries by order_id / timestamp -----
$orders = [];
foreach ($rows as $row) {
    $orderId = $row['order_id'];
    if (!isset($orders[$orderId])) {
        $orders[$orderId] = [
            'order_id'          => $orderId,
            'order_date'        => $row['order_date'],
            'shipped_date'      => $row['shipped_date'] ?? null,
            'estimated_delivery'=> $row['estimated_delivery'] ?? null,
            'shipping_method'   => $row['shipping_method'] ?? 'Standard',
            'shipping_address'  => $row['shipping_address'] ?? '',
            'tracking_number'   => $row['tracking_number'] ?? 'Pending',
            'items'             => [],
            'total'             => 0,
        ];
    }
    $orders[$orderId]['items'][] = $row;
    $orders[$orderId]['total'] += $row['price'] * $row['quantity'];
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="orders-page">
    <h1>My Orders</h1>

    <?php if (empty($orders)): ?>
        <p>You haven&#x2019;t placed any orders yet. <a href="home.php">Start shopping</a>.</p>
    <?php else: ?>
        <?php foreach ($orders as $order): ?>
            <?php
                $placedTimestamp = !empty($order['order_date']) ? strtotime($order['order_date']) : time();
                $shippedTimestamp = !empty($order['shipped_date']) ? strtotime($order['shipped_date']) : $placedTimestamp;
                $deliveryTimestamp = !empty($order['estimated_delivery'])
                    ? strtotime($order['estimated_delivery'])
                    : $shippedTimestamp + (5 * 24 * 60 * 60);
                $shippedDate = date('M j, Y', $shippedTimestamp);
                $estimatedDelivery = date('M j, Y', $deliveryTimestamp);
                $now = time();
                if ($now >= $deliveryTimestamp) {
                    $orderStatus = 'Delivered';
                    $statusClass = 'status-delivered';
                } elseif ($now >= $shippedTimestamp) {
                    $orderStatus = 'Shipped';
                    $statusClass = 'status-shipped';
                } else {
                    $orderStatus = 'Preparing';
                    $statusClass = 'status-preparing';
                }
            ?>
            <div class="order-card">
                <div class="order-card-header">
                    <div>
                        <div class="order-status <?php echo $statusClass; ?>"><?php echo $orderStatus; ?></div>
                        <h2>Order #<?php echo htmlspecialchars(substr($order['order_id'], 0, 10)); ?></h2>
                        <p class="order-date">Placed on <?php echo date('M j, Y g:i A', $placedTimestamp); ?></p>
                        <div class="order-ship-meta">
                            <span>Method: <?php echo htmlspecialchars($order['shipping_method'] ?? 'Standard'); ?></span>
                            <span>Tracking: <?php echo htmlspecialchars($order['tracking_number'] ?? 'Pending'); ?></span>
                        </div>
                        <?php if (!empty($order['shipping_address'])): ?>
                            <p class="order-address"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <?php endif; ?>
                        <?php
                            $isDelivered = $now >= $deliveryTimestamp;
                            $isOutForDelivery = !$isDelivered && $now >= ($deliveryTimestamp - 24 * 60 * 60);
                            $isInTransit = !$isDelivered && !$isOutForDelivery && $now >= $shippedTimestamp;
                        ?>
                        <div class="order-timeline">
                            <div class="order-timeline-item <?php echo $isDelivered || $isInTransit || $isOutForDelivery ? 'step-complete' : 'step-active'; ?>">Order received</div>
                            <div class="order-timeline-item <?php echo $isInTransit || $isOutForDelivery || $isDelivered ? 'step-complete' : ''; ?><?php echo $isInTransit && !$isOutForDelivery ? ' step-active' : ''; ?>">In transit</div>
                            <div class="order-timeline-item <?php echo $isOutForDelivery || $isDelivered ? 'step-complete' : ''; ?><?php echo $isOutForDelivery && !$isDelivered ? ' step-active' : ''; ?>">Out for delivery</div>
                            <div class="order-timeline-item <?php echo $isDelivered ? 'step-complete step-active' : ''; ?>">Delivered</div>
                        </div>
                        <div class="order-fulfillment">
                            <span class="order-fulfillment-item">Shipped: <?php echo $shippedDate; ?></span>
                            <span class="order-fulfillment-item">Delivery: <?php echo $estimatedDelivery; ?></span>
                        </div>
                    </div>
                    <div class="countdown" data-delivery="<?php echo $deliveryTimestamp * 1000; ?>">
                        Calculating time remaining...
                    </div>
                </div>

                <div class="table-scroll">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order['items'] as $item): ?>
                                <?php
                                    $itemImage = $resolveOrderImage($item['image'] ?? '');
                                    $itemImageSrc = $itemImage;
                                    if (preg_match('#^https?://#i', $itemImage)) {
                                        $itemImageSrc = $itemImage;
                                    } elseif (file_exists(__DIR__ . '/' . ltrim($itemImage, '/'))) {
                                        $itemImageSrc = $itemImage . '?v=' . filemtime(__DIR__ . '/' . ltrim($itemImage, '/'));
                                    }
                                ?>
                                <tr>
                                    <td class="product-name-cell">
                                        <?php if (!empty($itemImageSrc)): ?>
                                            <img src="<?php echo htmlspecialchars($itemImageSrc); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="order-item-thumb">
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($item['name']); ?></span>
                                    </td>
                                    <td>$<?php echo number_format((float) $item['price'], 2); ?></td>
                                    <td><?php echo (int) $item['quantity']; ?></td>
                                    <td>$<?php echo number_format((float) $item['price'] * (int) $item['quantity'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="order-total">Order Total: $<?php echo number_format($order['total'], 2); ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<script src="script.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
