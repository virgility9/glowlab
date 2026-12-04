<?php // FILE: /models/Order.php
// Order creation and lookup for GlowLab.
require_once __DIR__ . '/Cart.php';
// createOrder() runs inside a DB transaction: it re-checks live stock with
// row locks, deducts stock, inserts the order + items, bumps the discount
// code usage, and clears the cart. Any failure rolls everything back.

function generateOrderNumber(): string
{
    return 'GL-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

// $data keys: user_id (int|null), name, address, city, postal, phone,
// shipping_method ('standard'|'express'), payment_method ('cod'|'card'),
// discount_code (string|null), notes (string).
// Returns ['ok'=>bool, 'message'=>string, 'order_id'=>int|null,
// 'order_number'=>string|null, 'total'=>float].
function createOrder(PDO $pdo, array $data): array
{
    $items = getCartItems($pdo);
    if (empty($items)) {
        return ['ok' => false, 'message' => 'Your bag is empty.', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
    }

    $shippingMethod = in_array($data['shipping_method'] ?? '', ['standard', 'express'], true)
        ? $data['shipping_method'] : 'standard';
    $paymentMethod = in_array($data['payment_method'] ?? '', ['cod', 'card'], true)
        ? $data['payment_method'] : 'cod';

    $totals = getTotals($pdo, $shippingMethod);
    if ($totals['item_count'] === 0) {
        return ['ok' => false, 'message' => 'Your bag is empty.', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
    }

    try {
        $pdo->beginTransaction();

        // Lock and re-check every line against live stock, then deduct.
        foreach ($items as $item) {
            $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $item['product_id']]);
            $productRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($productRow === false || (int)$productRow['stock'] < (int)$item['quantity']) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Sorry, ' . $item['name'] . ' no longer has enough stock.', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
            }
            if ($item['variant_id'] !== null) {
                $stmt = $pdo->prepare("SELECT stock FROM product_variants WHERE id = :id FOR UPDATE");
                $stmt->execute([':id' => $item['variant_id']]);
                $variantRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($variantRow === false || (int)$variantRow['stock'] < (int)$item['quantity']) {
                    $pdo->rollBack();
                    return ['ok' => false, 'message' => 'Sorry, the shade ' . $item['variant_name'] . ' of ' . $item['name'] . ' no longer has enough stock.', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
                }
                // NOTE: a named placeholder may only appear ONCE per statement
                // with native prepares (ATTR_EMULATE_PREPARES is off) — using
                // :qty twice throws SQLSTATE[HY093]. Hence :qty / :qty2.
                $stmt = $pdo->prepare("UPDATE product_variants SET stock = stock - :qty WHERE id = :id AND stock >= :qty2");
                $stmt->execute([':qty' => $item['quantity'], ':qty2' => $item['quantity'], ':id' => $item['variant_id']]);
                if ($stmt->rowCount() !== 1) {
                    $pdo->rollBack();
                    return ['ok' => false, 'message' => 'Sorry, the shade ' . $item['variant_name'] . ' of ' . $item['name'] . ' just sold out.', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
                }
            }
            $stmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty2");
            $stmt->execute([':qty' => $item['quantity'], ':qty2' => $item['quantity'], ':id' => $item['product_id']]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                return ['ok' => false, 'message' => 'Sorry, ' . $item['name'] . ' just sold out.', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
            }
        }

        $orderNumber = generateOrderNumber();
        // Bind nullable values explicitly (PARAM_NULL) so strict MySQL never
        // sees an empty string for an INT column such as variant_id.
        // NOTE (2026-12-04, the real checkout bug): the stock-deduction
        // UPDATEs below used :qty twice in one statement. With native
        // prepares (ATTR_EMULATE_PREPARES is off in db.php) MySQL rejects a
        // reused named placeholder with SQLSTATE[HY093] — that was the
        // hidden cause of every failed checkout, masked by the old generic
        // error message. They now use :qty / :qty2.
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, order_number, status, payment_method, payment_status, discount_code, "
            . "subtotal, discount_amount, shipping_fee, tax_amount, total, "
            . "shipping_name, shipping_address, shipping_city, shipping_postal, shipping_phone, notes, created_at) "
            . "VALUES (:user_id, :order_number, 'pending', :payment_method, :payment_status, :discount_code, "
            . ":subtotal, :discount_amount, :shipping_fee, :tax_amount, :total, "
            . ":shipping_name, :shipping_address, :shipping_city, :shipping_postal, :shipping_phone, :notes, NOW())");
        $stmt->bindValue(':user_id', $data['user_id'] ?? null, ($data['user_id'] ?? null) === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':order_number', $orderNumber, PDO::PARAM_STR);
        $stmt->bindValue(':payment_method', $paymentMethod, PDO::PARAM_STR);
        $stmt->bindValue(':payment_status', $paymentMethod === 'card' ? 'paid' : 'unpaid', PDO::PARAM_STR);
        $stmt->bindValue(':discount_code', $totals['discount_code'] ?? null, ($totals['discount_code'] ?? null) === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':subtotal', $totals['subtotal'], PDO::PARAM_STR);
        $stmt->bindValue(':discount_amount', $totals['discount_amount'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping_fee', $totals['shipping_fee'], PDO::PARAM_STR);
        $stmt->bindValue(':tax_amount', $totals['tax_amount'], PDO::PARAM_STR);
        $stmt->bindValue(':total', $totals['total'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping_name', $data['name'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping_address', $data['address'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping_city', $data['city'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping_postal', $data['postal'], PDO::PARAM_STR);
        $stmt->bindValue(':shipping_phone', $data['phone'], PDO::PARAM_STR);
        $stmt->bindValue(':notes', $data['notes'] ?? '', PDO::PARAM_STR);
        $stmt->execute();
        $orderId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variant_id, product_name, variant_name, price, quantity) "
            . "VALUES (:order_id, :product_id, :variant_id, :product_name, :variant_name, :price, :quantity)");
        foreach ($items as $item) {
            $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindValue(':product_id', $item['product_id'], PDO::PARAM_INT);
            $stmt->bindValue(':variant_id', $item['variant_id'], $item['variant_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(':product_name', $item['name'], PDO::PARAM_STR);
            $stmt->bindValue(':variant_name', $item['variant_name'], $item['variant_name'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(':price', $item['price'], PDO::PARAM_STR);
            $stmt->bindValue(':quantity', $item['quantity'], PDO::PARAM_INT);
            $stmt->execute();
        }

        if (!empty($totals['discount_code'])) {
            $stmt = $pdo->prepare("UPDATE discount_codes SET used_count = used_count + 1 WHERE code = :code");
            $stmt->execute([':code' => $totals['discount_code']]);
        }

        clearCart($pdo);
        removeDiscountCode();
        unset($_SESSION['shipping_method']);
        $_SESSION['last_order_id'] = $orderId;

        $pdo->commit();
        return ['ok' => true, 'message' => 'Order placed.', 'order_id' => $orderId, 'order_number' => $orderNumber, 'total' => $totals['total']];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Never swallow the real error again: log it for the server log AND
        // show it on the checkout page. This is a local demo store, so the
        // exact database error is what the owner needs to see to fix it —
        // the old generic message hid the cause completely.
        error_log('[GlowLab order failed] ' . $e->getMessage());
        return ['ok' => false, 'message' => 'We could not place your order. Please try again. (Reason: ' . $e->getMessage() . ')', 'order_id' => null, 'order_number' => null, 'total' => 0.0];
    }
}

function getOrderById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function getOrderByNumber(PDO $pdo, string $number): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = :num LIMIT 1");
    $stmt->execute([':num' => $number]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function getOrderItems(PDO $pdo, int $orderId): array
{
    $stmt = $pdo->prepare("SELECT oi.*, p.image AS product_image, p.slug AS product_slug "
        . "FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id "
        . "WHERE oi.order_id = :id ORDER BY oi.id ASC");
    $stmt->execute([':id' => $orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Access rule shared by the success page and the printable invoice:
// the order owner, an admin, or the guest who just placed it (session).
function orderVisibleToCurrentUser(array $order): bool
{
    $user = current_user();
    if ($user !== null && (int)$order['user_id'] === (int)$user['id']) {
        return true;
    }
    if (function_exists('current_admin') && current_admin() !== null) {
        return true;
    }
    if ($order['user_id'] === null && isset($_SESSION['last_order_id']) && (int)$_SESSION['last_order_id'] === (int)$order['id']) {
        return true;
    }
    return false;
}
