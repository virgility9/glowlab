<?php // FILE: /controllers/CheckoutController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo and $route must be imported from the global scope.
global $pdo, $route;
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Order.php';

$route = $route ?? ($_GET['route'] ?? 'checkout');

// ---- Printable invoice (standalone layout, no site chrome) ----
if ($route === 'invoice') {
    $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $order = $orderId > 0 ? getOrderById($pdo, $orderId) : null;
    if ($order === null || !orderVisibleToCurrentUser($order)) {
        http_response_code(404);
        $pageTitle = 'Invoice Not Found';
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../views/pages/404.php';
        require __DIR__ . '/../includes/footer.php';
        exit;
    }
    $orderItems = getOrderItems($pdo, $orderId);
    $pageTitle = 'Invoice ' . $order['order_number'];
    require __DIR__ . '/../views/invoice.php';
    exit;
}

// ---- Order confirmation page ----
if ($route === 'order/success') {
    $orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $order = $orderId > 0 ? getOrderById($pdo, $orderId) : null;
    if ($order === null || !orderVisibleToCurrentUser($order)) {
        http_response_code(404);
        $pageTitle = 'Order Not Found';
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../views/pages/404.php';
        require __DIR__ . '/../includes/footer.php';
        exit;
    }
    $orderItems = getOrderItems($pdo, $orderId);
    $pageTitle = 'Order Confirmed';
    require __DIR__ . '/../includes/header.php';
    require __DIR__ . '/../views/checkout_success.php';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// ---- Checkout form + place order ----
$user = current_user();
$addresses = [];
if ($user !== null) {
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :uid ORDER BY is_default DESC, id DESC");
    $stmt->execute([':uid' => (int)$user['id']]);
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$errors = [];
$form = [
    'name' => $user['name'] ?? '',
    'address' => '',
    'city' => '',
    'postal' => '',
    'phone' => '',
    'notes' => '',
    'shipping_method' => 'standard',
    'payment_method' => 'cod',
    'card_name' => '',
    'card_number' => '',
    'card_expiry' => '',
    'card_cvc' => '',
    'save_address' => false,
];

// Prefill from a saved address (?address_id=).
$selectedAddressId = isset($_GET['address_id']) ? (int)$_GET['address_id'] : 0;
if ($selectedAddressId > 0) {
    foreach ($addresses as $addr) {
        if ((int)$addr['id'] === $selectedAddressId) {
            $form['name'] = $addr['full_name'] ?? $form['name'];
            $form['address'] = $addr['address_line'] ?? '';
            $form['city'] = $addr['city'] ?? '';
            $form['postal'] = $addr['postal_code'] ?? '';
            $form['phone'] = $addr['phone'] ?? '';
            break;
        }
    }
}

if ($route === 'checkout/place' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['address'] = trim((string)($_POST['address'] ?? ''));
    $form['city'] = trim((string)($_POST['city'] ?? ''));
    $form['postal'] = trim((string)($_POST['postal'] ?? ''));
    $form['phone'] = trim((string)($_POST['phone'] ?? ''));
    $form['notes'] = trim((string)($_POST['notes'] ?? ''));
    $form['shipping_method'] = in_array($_POST['shipping_method'] ?? '', ['standard', 'express'], true) ? (string)$_POST['shipping_method'] : 'standard';
    $form['payment_method'] = in_array($_POST['payment_method'] ?? '', ['cod', 'card'], true) ? (string)$_POST['payment_method'] : 'cod';
    $form['card_name'] = trim((string)($_POST['card_name'] ?? ''));
    $form['card_number'] = preg_replace('/[\s\-]/', '', (string)($_POST['card_number'] ?? ''));
    $form['card_expiry'] = trim((string)($_POST['card_expiry'] ?? ''));
    $form['card_cvc'] = trim((string)($_POST['card_cvc'] ?? ''));
    $form['save_address'] = isset($_POST['save_address']);

    if ($form['name'] === '') {
        $errors['name'] = 'Please enter the recipient name.';
    } elseif (mb_strlen($form['name']) > 100) {
        $errors['name'] = 'Name is too long (max 100 characters).';
    }
    if ($form['address'] === '') {
        $errors['address'] = 'Please enter your delivery address.';
    } elseif (mb_strlen($form['address']) > 255) {
        $errors['address'] = 'Address is too long (max 255 characters).';
    }
    if ($form['city'] === '') {
        $errors['city'] = 'Please enter your city.';
    }
    if ($form['postal'] === '') {
        $errors['postal'] = 'Please enter your postal code.';
    } elseif (!preg_match('/^[0-9]{4}$/', $form['postal'])) {
        $errors['postal'] = 'Postal code must be 4 digits.';
    }
    if ($form['phone'] === '') {
        $errors['phone'] = 'Please enter a contact number.';
    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $form['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }

    if ($form['payment_method'] === 'card') {
        // Mock card flow: format-only validation. Card numbers are NEVER
        // stored, logged, or sent anywhere — this is a demo checkout.
        if ($form['card_name'] === '') {
            $errors['card_name'] = 'Please enter the name on the card.';
        }
        if ($form['card_number'] === '' || !ctype_digit($form['card_number']) || strlen($form['card_number']) < 13 || strlen($form['card_number']) > 19) {
            $errors['card_number'] = 'Please enter a valid card number (13–19 digits).';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $form['card_expiry'], $m)) {
            $errors['card_expiry'] = 'Expiry must be in MM/YY format.';
        } else {
            $expMonth = (int)$m[1];
            $expYear = 2000 + (int)$m[2];
            $expEnd = mktime(23, 59, 59, $expMonth + 1, 0, $expYear);
            if ($expEnd < time()) {
                $errors['card_expiry'] = 'That card has expired.';
            }
        }
        if (!preg_match('/^\d{3,4}$/', $form['card_cvc'])) {
            $errors['card_cvc'] = 'CVC must be 3 or 4 digits.';
        }
    }

    $totals = getTotals($pdo, $form['shipping_method']);
    if (empty($totals['items'])) {
        $errors['cart'] = 'Your bag is empty. Add something before checking out.';
    }

    if (empty($errors)) {
        $_SESSION['shipping_method'] = $form['shipping_method'];
        $result = createOrder($pdo, [
            // Read the owner from the session at order time, not only from
            // the $user captured at the top of this file — the session is
            // the source of truth for who is checking out.
            'user_id' => cartCurrentUserId() ?? ($user !== null ? (int)$user['id'] : null),
            'name' => $form['name'],
            'address' => $form['address'],
            'city' => $form['city'],
            'postal' => $form['postal'],
            'phone' => $form['phone'],
            'shipping_method' => $form['shipping_method'],
            'payment_method' => $form['payment_method'],
            'notes' => $form['notes'],
        ]);
        if ($result['ok']) {
            if ($user !== null && $form['save_address']) {
                // Saving the address is a nice-to-have: it must never kill
                // an order that already succeeded.
                try {
                    $stmt = $pdo->prepare("INSERT INTO addresses (user_id, label, full_name, phone, address_line, city, postal_code, is_default, created_at) "
                        . "VALUES (:uid, 'Home', :name, :phone, :address, :city, :postal, 0, NOW())");
                    $stmt->execute([
                        ':uid' => (int)$user['id'],
                        ':name' => $form['name'],
                        ':phone' => $form['phone'],
                        ':address' => $form['address'],
                        ':city' => $form['city'],
                        ':postal' => $form['postal'],
                    ]);
                } catch (Exception $e) {
                    error_log('[GlowLab save-address failed] ' . $e->getMessage());
                }
            }
            clear_old();
            flash('success', 'Thank you! Your order ' . $result['order_number'] . ' has been placed.');
            redirect('order/success?id=' . $result['order_id']);
        }
        $errors['order'] = $result['message'];
    } else {
        set_old($_POST);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $totals = getTotals($pdo, $form['shipping_method']);
    if (empty($totals['items'])) {
        flash('error', 'Your bag is empty. Add something before checking out.');
        redirect('cart');
    }
} else {
    $totals = getTotals($pdo, $form['shipping_method']);
}

$pageTitle = 'Checkout';
$cartItems = $totals['items'];

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/checkout.php';
require __DIR__ . '/../includes/footer.php';
