<?php // FILE: /controllers/AccountController.php
// GlowLab customer account area — single controller, self-dispatching on the
// route. The front controller (index.php, Agent A) includes this file for
// the account, account/profile, account/password, account/addresses,
// account/orders and account/order routes. Every action in this file
// requires a logged-in customer (require_login() runs first).
// Every POST handler calls verify_csrf() before any other work, and all
// order/address lookups are owner-checked through models/User.php.

require_once __DIR__ . '/../models/User.php';

if (!function_exists('gl_account_render')) {
    // Prints header + account view + footer. Pass get_defined_vars() from
    // the call site as $vars: the controller runs inside
    // glowlab_controller()'s function scope, and a plain require inside
    // this helper would NOT see the controller's variables ($orders,
    // $pageTitle, $user, ...), so every account view rendered with its
    // `??` defaults instead — My Orders was always empty even though the
    // orders existed (2026-12-04). extract() hands them to the view.
    function gl_account_render($viewFile, array $vars = []) {
        extract($vars, EXTR_SKIP);
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../views/account/' . $viewFile;
        require __DIR__ . '/../includes/footer.php';
    }
}

if (!function_exists('gl_account_is_post')) {
    function gl_account_is_post() {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

// Every account page requires a logged-in customer.
require_login();
$user = current_user();
$userId = (int)$user['id'];

// Claim an order placed in this session before the customer was logged in:
// createOrder() stores the new order id in $_SESSION['last_order_id'].
// If that order still has no owner (user_id IS NULL), attach it to the
// account that is viewing My Orders — otherwise a successfully placed
// order never shows up in the order history (2026-12-04: order
// GL-20261204-BEC142 confirmed on screen, "no orders yet" in My Orders).
if (!empty($_SESSION['last_order_id'])) {
    $claimStmt = $pdo->prepare('UPDATE orders SET user_id = :uid WHERE id = :oid AND user_id IS NULL');
    $claimStmt->execute([':uid' => $userId, ':oid' => (int)$_SESSION['last_order_id']]);
    unset($_SESSION['last_order_id']);
}

// ---- Resolve the action ---------------------------------------------------
$route = trim($_GET['route'] ?? '', '/');
if (!isset($action) || $action === '') {
    $action = $route;
}
$action = trim((string)$action, '/');
$actionMap = [
    'account' => 'dashboard',
    'account/dashboard' => 'dashboard',
    'account/profile' => 'profile',
    'account/password' => 'password',
    'account/addresses' => 'addresses',
    'account/orders' => 'orders',
    'account/order' => 'order_detail',
];
if (isset($actionMap[$action])) {
    $action = $actionMap[$action];
}

// ---- Dashboard ------------------------------------------------------------
if ($action === 'dashboard') {
    $pageTitle = 'My Account';
    $stmt = $pdo->prepare('SELECT COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS total_spent FROM orders WHERE user_id = ?');
    $stmt->execute([$userId]);
    $orderStats = $stmt->fetch(PDO::FETCH_ASSOC);
    $orderCount = (int)($orderStats['order_count'] ?? 0);
    $totalSpent = (float)($orderStats['total_spent'] ?? 0);
    $recentOrders = getOrders($pdo, $userId, 5);
    $addressCount = count(getAddresses($pdo, $userId));
    $wishlistCount = 0;
    $wstmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
    $wstmt->execute([$userId]);
    $wishlistCount = (int)$wstmt->fetchColumn();
    $defaultAddress = null;
    foreach (getAddresses($pdo, $userId) as $addr) {
        if ((int)$addr['is_default'] === 1) {
            $defaultAddress = $addr;
            break;
        }
    }
    gl_account_render('dashboard.php', get_defined_vars());
    return;
}

// ---- Edit profile ---------------------------------------------------------
if ($action === 'profile') {
    $pageTitle = 'Edit Profile';
    $errors = [];
    $formName = (string)($user['name'] ?? '');
    $formEmail = (string)($user['email'] ?? '');
    $formPhone = (string)($user['phone'] ?? '');
    if (gl_account_is_post()) {
        verify_csrf();
        $formName = trim($_POST['name'] ?? '');
        $formEmail = strtolower(trim($_POST['email'] ?? ''));
        $formPhone = trim($_POST['phone'] ?? '');
        $result = updateProfile($pdo, $userId, [
            'name' => $formName,
            'email' => $formEmail,
            'phone' => $formPhone,
        ]);
        if ($result['ok']) {
            flash('success', 'Your profile has been updated.');
            redirect(url('account/profile'));
        } else {
            $errors = $result['errors'];
        }
    }
    gl_account_render('profile.php', get_defined_vars());
    return;
}

// ---- Change password ------------------------------------------------------
if ($action === 'password') {
    $pageTitle = 'Change Password';
    $errors = [];
    if (gl_account_is_post()) {
        verify_csrf();
        $result = changePassword(
            $pdo,
            $userId,
            (string)($_POST['current_password'] ?? ''),
            (string)($_POST['new_password'] ?? ''),
            (string)($_POST['password_confirm'] ?? '')
        );
        if ($result['ok']) {
            flash('success', 'Your password has been changed.');
            redirect(url('account/password'));
        } else {
            $errors = $result['errors'];
        }
    }
    gl_account_render('password.php', get_defined_vars());
    return;
}

// ---- Address book ---------------------------------------------------------
if ($action === 'addresses') {
    $pageTitle = 'My Addresses';
    $errors = [];
    $editAddress = null;
    $form = [
        'label' => '',
        'full_name' => (string)($user['name'] ?? ''),
        'phone' => (string)($user['phone'] ?? ''),
        'address_line' => '',
        'city' => '',
        'postal_code' => '',
        'is_default' => false,
    ];
    if (gl_account_is_post()) {
        verify_csrf();
        $addressAction = $_POST['address_action'] ?? 'add';
        $addressId = (int)($_POST['address_id'] ?? 0);
        if ($addressAction === 'delete') {
            if (deleteAddress($pdo, $userId, $addressId)) {
                flash('success', 'Address deleted.');
            } else {
                flash('error', 'Address not found.');
            }
            redirect(url('account/addresses'));
        }
        if ($addressAction === 'set_default') {
            if (setDefaultAddress($pdo, $userId, $addressId)) {
                flash('success', 'Default address updated.');
            } else {
                flash('error', 'Address not found.');
            }
            redirect(url('account/addresses'));
        }
        // Add or update: collect the form values first so they survive a
        // validation error and are shown again in the form.
        $form = [
            'label' => trim($_POST['label'] ?? ''),
            'full_name' => trim($_POST['full_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'address_line' => trim($_POST['address_line'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'postal_code' => trim($_POST['postal_code'] ?? ''),
            'is_default' => !empty($_POST['is_default']),
        ];
        if ($addressAction === 'update' && $addressId > 0) {
            $result = updateAddress($pdo, $userId, $addressId, $form);
            if ($result['ok']) {
                flash('success', 'Address updated.');
                redirect(url('account/addresses'));
            } else {
                $errors = $result['errors'];
                $editAddress = findAddress($pdo, $userId, $addressId);
            }
        } else {
            $result = addAddress($pdo, $userId, $form);
            if ($result['ok']) {
                flash('success', 'Address added.');
                redirect(url('account/addresses'));
            } else {
                $errors = $result['errors'];
            }
        }
    } elseif (isset($_GET['edit'])) {
        $editId = (int)$_GET['edit'];
        $editAddress = findAddress($pdo, $userId, $editId);
        if ($editAddress === null) {
            flash('error', 'Address not found.');
            redirect(url('account/addresses'));
        }
        $form = [
            'label' => (string)$editAddress['label'],
            'full_name' => (string)$editAddress['full_name'],
            'phone' => (string)$editAddress['phone'],
            'address_line' => (string)$editAddress['address_line'],
            'city' => (string)$editAddress['city'],
            'postal_code' => (string)$editAddress['postal_code'],
            'is_default' => (int)$editAddress['is_default'] === 1,
        ];
    }
    $addresses = getAddresses($pdo, $userId);
    gl_account_render('addresses.php', get_defined_vars());
    return;
}

// ---- Order history --------------------------------------------------------
if ($action === 'orders') {
    $pageTitle = 'My Orders';
    $orders = getOrders($pdo, $userId);
    gl_account_render('orders.php', get_defined_vars());
    return;
}

// ---- Order detail (owner only) --------------------------------------------
if ($action === 'order_detail') {
    $pageTitle = 'Order Details';
    $orderId = (int)($_GET['id'] ?? 0);
    $detail = getOrderDetail($pdo, $userId, $orderId);
    if ($detail === null) {
        flash('error', 'Order not found.');
        redirect(url('account/orders'));
    }
    $order = $detail['order'];
    $orderItems = $detail['items'];
    $pageTitle = 'Order ' . $order['order_number'];
    gl_account_render('order_detail.php', get_defined_vars());
    return;
}

// Unknown account route — hand back to the storefront 404.
http_response_code(404);
$pageTitle = 'Page Not Found';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/pages/404.php';
require __DIR__ . '/../includes/footer.php';
