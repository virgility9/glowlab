<?php // FILE: /controllers/ProductController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo must be imported from the global scope.
global $pdo;
require_once __DIR__ . '/../models/Product.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$productSlug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';

if ($productId > 0) {
    $product = getProductById($pdo, $productId);
} elseif ($productSlug !== '') {
    $product = getProductBySlug($pdo, $productSlug);
} else {
    $product = null;
}

if ($product === null || ($product['status'] ?? 'active') !== 'active') {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require __DIR__ . '/../includes/header.php';
    require __DIR__ . '/../views/pages/404.php';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = $product['name'];
$productId = (int)$product['id'];
$variants = getVariants($pdo, $productId);
$images = getImages($pdo, $productId);
$galleryImages = [];
foreach ($images as $img) {
    $galleryImages[] = $img['image'];
}
if (empty($galleryImages)) {
    $galleryImages[] = $product['image'] ?? '';
}
$rating = averageRating($pdo, $productId);
$related = getRelated($pdo, $product, 4);
$effectivePrice = productEffectivePrice($product);
$isOnSale = productIsOnSale($product);
$stock = (int)$product['stock'];
$stockLabel = 'In Stock';
$stockClass = 'in-stock';
if ($stock <= 0) {
    $stockLabel = 'Out of Stock';
    $stockClass = 'out-of-stock';
} elseif ($stock <= 5) {
    $stockLabel = 'Low Stock — Only ' . $stock . ' left';
    $stockClass = 'low-stock';
}

// Approved reviews. Prefer Agent C's Review model when it exists.
// (isVerifiedBuyer() used by canReview() lives in models/User.php.)
$reviews = [];
if (file_exists(__DIR__ . '/../models/Review.php')) {
    require_once __DIR__ . '/../models/Review.php';
}
if (file_exists(__DIR__ . '/../models/User.php')) {
    require_once __DIR__ . '/../models/User.php';
}
if (function_exists('getApprovedByProduct')) {
    $reviews = getApprovedByProduct($pdo, $productId, 10, 0);
} else {
    $stmt = $pdo->prepare("SELECT r.*, u.name AS user_name FROM reviews r "
        . "LEFT JOIN users u ON u.id = r.user_id "
        . "WHERE r.product_id = :pid AND r.is_approved = 1 ORDER BY r.created_at DESC");
    $stmt->execute([':pid' => $productId]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Verified-buyer + one-review-per-product rules for the review form.
// canReview(): verified buyer = delivered order containing the product.
$user = current_user();
$canReview = false;
$hasReviewed = false;
if ($user !== null) {
    if (function_exists('canReview')) {
        $check = canReview($pdo, (int)$user['id'], $productId);
        $canReview = (bool)($check['ok'] ?? false);
    }
    if (function_exists('hasReview')) {
        $hasReviewed = hasReview($pdo, (int)$user['id'], $productId);
    }
}

// Is this product already in the current visitor's wishlist?
$inWishlist = false;
if ($user !== null) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :uid AND product_id = :pid");
    $stmt->execute([':uid' => (int)$user['id'], ':pid' => $productId]);
    $inWishlist = (int)$stmt->fetchColumn() > 0;
} else {
    $sessionWishlist = $_SESSION['wishlist'] ?? [];
    $inWishlist = is_array($sessionWishlist) && in_array($productId, $sessionWishlist, true);
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/product.php';
require __DIR__ . '/../includes/footer.php';
