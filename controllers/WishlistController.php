<?php // FILE: /controllers/WishlistController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo and $route must be imported from the global scope.
global $pdo, $route;
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Cart.php'; // mergeSessionWishlist()

$route = $route ?? ($_GET['route'] ?? 'wishlist');
$user = current_user();

// Accept the CSRF token from the X-CSRF-Token header for AJAX posts.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['_csrf']) && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
    $_POST['_csrf'] = $_SERVER['HTTP_X_CSRF_TOKEN'];
}

function wishlistIsAjax(): bool
{
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string)$_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        return true;
    }
    if (isset($_POST['ajax']) && $_POST['ajax'] === '1') {
        return true;
    }
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos((string)$_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        return true;
    }
    return false;
}

function wishlistJson(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

if ($route === 'wishlist/toggle' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $product = $productId > 0 ? getProductById($pdo, $productId) : null;
    if ($product === null || ($product['status'] ?? 'active') !== 'active') {
        if (wishlistIsAjax()) {
            wishlistJson(['ok' => false, 'message' => 'Product not found.']);
        }
        flash('error', 'Product not found.');
        redirect('wishlist');
    }

    $added = false;
    if ($user !== null) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :uid AND product_id = :pid");
        $stmt->execute([':uid' => (int)$user['id'], ':pid' => $productId]);
        $exists = (int)$stmt->fetchColumn() > 0;
        if ($exists) {
            $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = :uid AND product_id = :pid");
            $stmt->execute([':uid' => (int)$user['id'], ':pid' => $productId]);
            $added = false;
        } else {
            $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id, created_at) VALUES (:uid, :pid, NOW())");
            $stmt->execute([':uid' => (int)$user['id'], ':pid' => $productId]);
            $added = true;
        }
    } else {
        if (!isset($_SESSION['wishlist']) || !is_array($_SESSION['wishlist'])) {
            $_SESSION['wishlist'] = [];
        }
        if (in_array($productId, $_SESSION['wishlist'], true)) {
            $_SESSION['wishlist'] = array_values(array_diff($_SESSION['wishlist'], [$productId]));
            $added = false;
        } else {
            $_SESSION['wishlist'][] = $productId;
            $added = true;
        }
    }

    $message = $added ? $product['name'] . ' added to your wishlist.' : $product['name'] . ' removed from your wishlist.';
    if (wishlistIsAjax()) {
        wishlistJson(['ok' => true, 'added' => $added, 'message' => $message]);
    }
    flash('success', $message);
    $back = isset($_POST['redirect']) ? (string)$_POST['redirect'] : '';
    if ($back === 'product') {
        redirect('product?id=' . $productId);
    }
    redirect('wishlist');
}

$pageTitle = 'My Wishlist';
// A guest wishlist lives in the session; once logged in it is merged into
// the DB wishlist here so nothing saved before login is lost.
if ($user !== null && !empty($_SESSION['wishlist'])) {
    mergeSessionWishlist($pdo);
}
$wishlistProducts = [];
if ($user !== null) {
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name, "
        . "COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count "
        . "FROM wishlist w JOIN products p ON p.id = w.product_id "
        . "LEFT JOIN categories c ON c.id = p.category_id "
        . "LEFT JOIN brands b ON b.id = p.brand_id "
        . "LEFT JOIN (SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM reviews WHERE is_approved = 1 GROUP BY product_id) r ON r.product_id = p.id "
        . "WHERE w.user_id = :uid AND p.status = 'active' ORDER BY w.created_at DESC");
    $stmt->execute([':uid' => (int)$user['id']]);
    $wishlistProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $sessionWishlist = $_SESSION['wishlist'] ?? [];
    if (is_array($sessionWishlist) && !empty($sessionWishlist)) {
        $ids = array_map('intval', $sessionWishlist);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name, "
            . "COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count "
            . "FROM products p "
            . "LEFT JOIN categories c ON c.id = p.category_id "
            . "LEFT JOIN brands b ON b.id = p.brand_id "
            . "LEFT JOIN (SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM reviews WHERE is_approved = 1 GROUP BY product_id) r ON r.product_id = p.id "
            . "WHERE p.id IN ($placeholders) AND p.status = 'active'");
        $stmt->execute($ids);
        $wishlistProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/wishlist.php';
require __DIR__ . '/../includes/footer.php';
