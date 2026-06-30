<?php
/**
 * home.php
 * Storefront: product grid with category filter + price sort,
 * stock-aware "Add to Cart".
 */
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/require_login.php';

$baseUrl = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/';
$pageTitle = 'Home';

$flashSuccess = '';
$flashError   = '';

// ----- Handle Add to Cart -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity  = max(1, (int) ($_POST['quantity'] ?? 1));

    $stmt = $pdo->prepare('SELECT * FROM products WHERE product_id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        $flashError = 'Product not found.';
    } elseif ((int) $product['stock'] <= 0) {
        // ----- Out of Stock Rules Protection -----
        $flashError = $product['name'] . ' is Out of Stock.';
    } else {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product_id'] === $productId) {
                $item['quantity'] += $quantity;
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            $_SESSION['cart'][] = [
                'product_id' => $productId,
                'name'       => $product['name'],
                'price'      => $product['price'],
                'quantity'   => $quantity,
            ];
        }

        $flashSuccess = $product['name'] . ' added to your cart!';
    }
}

// ----- Drop-Down Filtering + Price Value Sorting -----
$category = trim((string) ($_GET['category'] ?? 'None'));
$sort     = trim((string) ($_GET['sort'] ?? ''));

$allowedCategories = ['Top', 'Bottom', 'Shoe', 'Accessories'];
$sql = 'SELECT * FROM products';
$params = [];

if (in_array($category, $allowedCategories, true)) {
    $sql .= ' WHERE category = ?';
    $params[] = $category;
}

if ($sort === 'price_asc') {
    $sql .= ' ORDER BY price ASC';
} elseif ($sort === 'price_desc') {
    $sql .= ' ORDER BY price DESC';
} else {
    $sql .= ' ORDER BY product_id ASC';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$imageFallbacks = [
    'Classic White Tee' => 'assets/images/top1.jpg',
    'Denim Jacket' => 'assets/images/top2.jpg',
    'Striped Long Sleeve' => 'assets/images/top3.jpg',
    'Hooded Sweatshirt' => 'assets/images/top4.jpg',
    'Slim Fit Jeans' => 'assets/images/bottom1.jpg',
    'Cargo Shorts' => 'assets/images/bottom2.jpg',
    'Chino Trousers' => 'assets/images/bottom3.jpg',
    'Jogger Sweatpants' => 'assets/images/bottom4.jpg',
    'Running Sneakers' => 'assets/images/shoe1.jpg',
    'Leather Boots' => 'assets/images/shoe2.jpg',
    'Canvas Slip-Ons' => 'assets/images/shoe3.jpg',
    'Sport Sandals' => 'assets/images/shoe4.jpg',
    'Leather Belt' => 'assets/images/acc1.jpg',
    'Knit Beanie' => 'assets/images/acc2.jpg',
    'Aviator Sunglasses' => 'assets/images/acc3.jpg',
    'Canvas Tote Bag' => 'assets/images/acc4.jpg',
];

$resolveProductImage = function ($imagePath, $fallbackPath) use ($baseUrl) {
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

require_once __DIR__ . '/includes/header.php';
?>

<section class="storefront">
    <div class="storefront-toolbar">
        <h1>Our Products</h1>

        <form method="GET" action="home.php" class="filter-form">
            <label for="category">Category</label>
            <select name="category" id="category" onchange="this.form.submit()">
                <option value="None" <?php echo $category === 'None' ? 'selected' : ''; ?>>None</option>
                <option value="Top" <?php echo $category === 'Top' ? 'selected' : ''; ?>>Top</option>
                <option value="Bottom" <?php echo $category === 'Bottom' ? 'selected' : ''; ?>>Bottom</option>
                <option value="Shoe" <?php echo $category === 'Shoe' ? 'selected' : ''; ?>>Shoe</option>
                <option value="Accessories" <?php echo $category === 'Accessories' ? 'selected' : ''; ?>>Accessories</option>
            </select>

            <label for="sort">Sort by Price</label>
            <select name="sort" id="sort" onchange="this.form.submit()">
                <option value="">Default</option>
                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
            </select>
        </form>
    </div>

    <?php if ($flashSuccess !== ''): ?>
        <div class="flash flash-success"><?php echo htmlspecialchars($flashSuccess); ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
        <div class="flash flash-error"><?php echo htmlspecialchars($flashError); ?></div>
    <?php endif; ?>

    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php
                $fallbackImage = $imageFallbacks[$product['name']] ?? 'assets/images/logo.png';
                $productImage = $resolveProductImage($product['image'] ?? '', $fallbackImage);
                $imageSrc = $productImage;
                if (preg_match('#^https?://#i', $productImage)) {
                    $imageSrc = $productImage;
                } elseif (file_exists(__DIR__ . '/' . ltrim($productImage, '/'))) {
                    $imageSrc = $productImage . '?v=' . filemtime(__DIR__ . '/' . ltrim($productImage, '/'));
                }
            ?>
            <div class="product-card">
                <img src="<?php echo htmlspecialchars($imageSrc); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img" onerror="this.onerror=null;this.src='assets/images/logo.png';">
                <h3 class="product-name"><?php echo htmlspecialchars($product['name']); ?></h3>
                <p class="product-price">$<?php echo number_format((float) $product['price'], 2); ?></p>
                <p class="product-stock">
                    <?php if ((int) $product['stock'] > 0): ?>
                        In stock: <?php echo (int) $product['stock']; ?>
                    <?php else: ?>
                        <span class="text-danger">Out of Stock</span>
                    <?php endif; ?>
                </p>

                <form method="POST" action="home.php" class="add-cart-form">
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['product_id']; ?>">
                    <input type="number" name="quantity" value="1" min="1" class="qty-input">
                    <button type="submit" class="btn-primary btn-sm" <?php echo (int) $product['stock'] <= 0 ? 'disabled' : ''; ?>>
                        <?php echo (int) $product['stock'] <= 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                    </button>
                </form>
            </div>
        <?php endforeach; ?>

        <?php if (empty($products)): ?>
            <p>No products found in this category.</p>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
