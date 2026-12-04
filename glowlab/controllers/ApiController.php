<?php // FILE: /controllers/ApiController.php
// JSON API endpoints for the storefront. No header/footer is printed here.
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo and $route must be imported from the global scope.
global $pdo, $route;
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Cart.php';

$route = $route ?? ($_GET['route'] ?? '');

function apiJson(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// Accept the CSRF token from the X-CSRF-Token header for AJAX posts.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['_csrf']) && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
    $_POST['_csrf'] = $_SERVER['HTTP_X_CSRF_TOKEN'];
}

if ($route === 'api/search') {
    $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $suggestions = searchSuggestions($pdo, $q, 8);
    $out = [];
    foreach ($suggestions as $s) {
        $out[] = [
            'id' => (int)$s['id'],
            'name' => $s['name'],
            'slug' => $s['slug'],
            'brand' => $s['brand_name'] ?? '',
            'price' => money((float)$s['effective_price']),
            'price_raw' => (float)$s['effective_price'],
            'image' => product_image_url($s['image'] ?? ''),
            'url' => url('product?id=' . (int)$s['id']),
        ];
    }
    apiJson(['ok' => true, 'query' => $q, 'suggestions' => $out]);
}

if ($route === 'api/cart/add') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        apiJson(['ok' => false, 'message' => 'Method not allowed.'], 405);
    }
    verify_csrf();
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $variantId = isset($_POST['variant_id']) && (int)$_POST['variant_id'] > 0 ? (int)$_POST['variant_id'] : null;
    $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
    $result = addToCart($pdo, $productId, $variantId, $qty);
    $totals = getTotals($pdo);
    apiJson([
        'ok' => $result['ok'],
        'message' => $result['message'],
        'count' => $result['count'],
        'subtotal' => $totals['subtotal'],
        'total' => $totals['total'],
    ]);
}

apiJson(['ok' => false, 'message' => 'Unknown API endpoint.'], 404);
