<?php // FILE: /includes/bootstrap.php
// Bootstrap: secure session, core includes, shared $pdo, cart count helper.
$cookieParams = [
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax',
];
session_set_cookie_params($cookieParams);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
try {
    $pdo = getPDO();
} catch (Throwable $e) {
    $pdo = null;
}
function cart_count(): int
{
    global $pdo;
    try {
        if (!empty($_SESSION['user_id'])) {
            if ($pdo === null) {
                return 0;
            }
            $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
            $stmt->execute([(int)$_SESSION['user_id']]);
            return (int)$stmt->fetchColumn();
        }
        // Guests keep their cart in $_SESSION['cart'] (see models/Cart.php),
        // keyed "productId:variantId" => quantity. Accept plain int values
        // as well as ['qty' => n] / ['quantity' => n] array entries.
        $count = 0;
        $sessionCart = $_SESSION['cart'] ?? [];
        if (is_array($sessionCart)) {
            foreach ($sessionCart as $entry) {
                if (is_array($entry)) {
                    $count += (int)($entry['qty'] ?? $entry['quantity'] ?? 0);
                } else {
                    $count += (int)$entry;
                }
            }
        }
        return $count;
    } catch (Throwable $e) {
        return 0;
    }
}
function wishlist_count(): int
{
    global $pdo;
    if ($pdo === null || empty($_SESSION['user_id'])) {
        return 0;
    }
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM wishlist WHERE user_id = ?');
        $stmt->execute([(int)$_SESSION['user_id']]);
        return (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}
