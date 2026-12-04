<?php // FILE: /controllers/CartController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo and $route must be imported from the global scope.
global $pdo, $route;
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Cart.php';

$route = $route ?? ($_GET['route'] ?? 'cart');

function cartIsAjax(): bool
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

function cartJson(array $data): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

// Accept the CSRF token from the X-CSRF-Token header for AJAX posts.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['_csrf']) && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
    $_POST['_csrf'] = $_SERVER['HTTP_X_CSRF_TOKEN'];
}

function cartParseIds(): array
{
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $variantId = isset($_POST['variant_id']) && (int)$_POST['variant_id'] > 0 ? (int)$_POST['variant_id'] : null;
    return [$productId, $variantId];
}

if ($route === 'cart/add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$productId, $variantId] = cartParseIds();
    $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
    $result = addToCart($pdo, $productId, $variantId, $qty);
    $totals = getTotals($pdo);
    if (cartIsAjax()) {
        cartJson([
            'ok' => $result['ok'],
            'message' => $result['message'],
            'count' => $result['count'],
            'subtotal' => $totals['subtotal'],
            'total' => $totals['total'],
        ]);
    }
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect('cart');
}

if ($route === 'cart/update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$productId, $variantId] = cartParseIds();
    $qty = isset($_POST['qty']) ? (int)$_POST['qty'] : 1;
    $result = updateQty($pdo, $productId, $variantId, $qty);
    $totals = getTotals($pdo);
    if (cartIsAjax()) {
        cartJson([
            'ok' => $result['ok'],
            'message' => $result['message'],
            'count' => $result['count'],
            'subtotal' => $totals['subtotal'],
            'discount_amount' => $totals['discount_amount'],
            'shipping_fee' => $totals['shipping_fee'],
            'tax_amount' => $totals['tax_amount'],
            'total' => $totals['total'],
        ]);
    }
    flash($result['ok'] ? 'success' : 'error', $result['message']);
    redirect('cart');
}

if ($route === 'cart/remove' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    [$productId, $variantId] = cartParseIds();
    $result = removeItem($pdo, $productId, $variantId);
    $totals = getTotals($pdo);
    if (cartIsAjax()) {
        cartJson([
            'ok' => $result['ok'],
            'message' => $result['message'],
            'count' => $result['count'],
            'subtotal' => $totals['subtotal'],
            'discount_amount' => $totals['discount_amount'],
            'shipping_fee' => $totals['shipping_fee'],
            'tax_amount' => $totals['tax_amount'],
            'total' => $totals['total'],
        ]);
    }
    flash('success', $result['message']);
    redirect('cart');
}

// Cart view, including the discount-code form (POST to the cart route).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($route === 'cart')) {
    verify_csrf();
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    if ($action === 'apply_discount') {
        $result = applyDiscountCode($pdo, (string)($_POST['discount_code'] ?? ''));
        flash($result['ok'] ? 'success' : 'error', $result['message']);
    } elseif ($action === 'remove_discount') {
        removeDiscountCode();
        flash('success', 'Discount code removed.');
    }
    redirect('cart');
}

$pageTitle = 'Your Bag';
$cartItems = getCartItems($pdo);
$totals = getTotals($pdo);
$isEmpty = empty($cartItems);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/cart.php';
require __DIR__ . '/../includes/footer.php';
