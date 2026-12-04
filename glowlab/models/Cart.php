<?php // FILE: /models/Cart.php
// Shopping cart for GlowLab.
require_once __DIR__ . '/Product.php';
// Guests keep their cart in the session; logged-in users keep it in the
// `cart_items` table. On login the session cart is merged into the DB cart.
// Every price is re-read from the DB here — the client never sets a price.
// Assumed tables: cart_items(id, user_id, session_id, product_id,
// variant_id, quantity, created_at), wishlist(id, user_id, product_id,
// created_at), discount_codes(code, type, value, min_order, usage_limit,
// used_count, expires_at, is_active). Logged-in carts live in cart_items
// (user_id); guest carts live in $_SESSION['cart'] — session data survives
// the session_regenerate_id() at login, so the guest cart can be merged
// into the DB cart (see mergeGuestCart()).

define('GLOWLAB_FREE_SHIPPING_THRESHOLD', 2000.00);
define('GLOWLAB_SHIPPING_STANDARD', 150.00);
define('GLOWLAB_SHIPPING_EXPRESS', 299.00);
define('GLOWLAB_TAX_RATE', 0.12);

function cartSessionKey(int $productId, ?int $variantId): string
{
    return $productId . ':' . ($variantId ? (int)$variantId : 0);
}

function cartCurrentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function cartBuildItem(array $row, int $quantity): array
{
    $unit = productEffectivePrice($row);
    $variantName = $row['variant_name'] ?? null;
    $variantHex = $row['hex_code'] ?? null;
    $variantAdjust = (float)($row['price_adjust'] ?? 0);
    $unit += $variantAdjust;
    $stock = $variantName !== null ? (int)($row['variant_stock'] ?? 0) : (int)($row['stock'] ?? 0);
    return [
        'key' => cartSessionKey((int)$row['id'], isset($row['variant_id']) && $row['variant_id'] ? (int)$row['variant_id'] : null),
        'product_id' => (int)$row['id'],
        'variant_id' => isset($row['variant_id']) && $row['variant_id'] ? (int)$row['variant_id'] : null,
        'quantity' => $quantity,
        'name' => $row['name'],
        'slug' => $row['slug'],
        'sku' => $row['sku'],
        'image' => $row['image'] ?? '',
        'brand_name' => $row['brand_name'] ?? '',
        'category_name' => $row['category_name'] ?? '',
        'price' => round($unit, 2),
        'variant_name' => $variantName,
        'hex_code' => $variantHex,
        'stock' => $stock,
        'status' => $row['status'] ?? 'active',
        'line_total' => round($unit * $quantity, 2),
    ];
}

function getCartItems(PDO $pdo): array
{
    $items = [];
    $userId = cartCurrentUserId();
    if ($userId !== null) {
        $stmt = $pdo->prepare("SELECT p.*, ci.product_id AS cart_product_id, ci.variant_id, ci.quantity, "
            . "v.name AS variant_name, v.hex_code, v.price_adjust, v.stock AS variant_stock, "
            . "b.name AS brand_name, c.name AS category_name "
            . "FROM cart_items ci "
            . "JOIN products p ON p.id = ci.product_id "
            . "LEFT JOIN product_variants v ON v.id = ci.variant_id "
            . "LEFT JOIN brands b ON b.id = p.brand_id "
            . "LEFT JOIN categories c ON c.id = p.category_id "
            . "WHERE ci.user_id = :uid ORDER BY ci.id DESC");
        $stmt->execute([':uid' => $userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['id'] = $row['cart_product_id'];
            $items[] = cartBuildItem($row, (int)$row['quantity']);
        }
    } else {
        $sessionCart = $_SESSION['cart'] ?? [];
        if (!is_array($sessionCart) || empty($sessionCart)) {
            return [];
        }
        foreach ($sessionCart as $key => $qty) {
            $parts = explode(':', (string)$key);
            $productId = (int)($parts[0] ?? 0);
            $variantId = isset($parts[1]) && (int)$parts[1] > 0 ? (int)$parts[1] : null;
            if ($productId <= 0) {
                continue;
            }
            $product = getProductById($pdo, $productId);
            if ($product === null) {
                continue;
            }
            $row = $product;
            $row['variant_id'] = $variantId;
            if ($variantId !== null) {
                $variant = getVariantById($pdo, $variantId);
                if ($variant === null || (int)$variant['product_id'] !== $productId) {
                    continue;
                }
                $row['variant_name'] = $variant['name'];
                $row['hex_code'] = $variant['hex_code'];
                $row['price_adjust'] = $variant['price_adjust'];
                $row['variant_stock'] = $variant['stock'];
            }
            $items[] = cartBuildItem($row, max(1, (int)$qty));
        }
    }
    return $items;
}

function cartCount(PDO $pdo): int
{
    $count = 0;
    foreach (getCartItems($pdo) as $item) {
        $count += (int)$item['quantity'];
    }
    return $count;
}

function cartAvailableStock(PDO $pdo, array $product, ?array $variant): int
{
    if ($variant !== null) {
        return (int)$variant['stock'];
    }
    return (int)$product['stock'];
}

function addToCart(PDO $pdo, int $productId, ?int $variantId, int $qty): array
{
    if ($qty < 1) {
        $qty = 1;
    }
    if ($qty > 99) {
        $qty = 99;
    }
    $product = getProductById($pdo, $productId);
    if ($product === null || ($product['status'] ?? 'active') !== 'active') {
        return ['ok' => false, 'message' => 'That product is no longer available.', 'count' => cartCount($pdo)];
    }
    $variant = null;
    if ($variantId !== null && $variantId > 0) {
        $variant = getVariantById($pdo, $variantId);
        if ($variant === null || (int)$variant['product_id'] !== $productId) {
            return ['ok' => false, 'message' => 'Please choose a valid shade.', 'count' => cartCount($pdo)];
        }
    } else {
        $variantId = null;
    }
    $stock = cartAvailableStock($pdo, $product, $variant);
    if ($stock <= 0) {
        return ['ok' => false, 'message' => 'Sorry, ' . $product['name'] . ' is out of stock.', 'count' => cartCount($pdo)];
    }

    $userId = cartCurrentUserId();
    if ($userId !== null) {
        $stmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE user_id = :uid AND product_id = :pid AND "
            . ($variantId === null ? "variant_id IS NULL" : "variant_id = :vid") . " LIMIT 1");
        $params = [':uid' => $userId, ':pid' => $productId];
        if ($variantId !== null) {
            $params[':vid'] = $variantId;
        }
        $stmt->execute($params);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        $newQty = ($existing ? (int)$existing['quantity'] : 0) + $qty;
        if ($newQty > $stock) {
            return ['ok' => false, 'message' => 'Only ' . $stock . ' left in stock for ' . $product['name'] . '.', 'count' => cartCount($pdo)];
        }
        if ($existing) {
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE user_id = :uid AND product_id = :pid AND "
                . ($variantId === null ? "variant_id IS NULL" : "variant_id = :vid"));
            $params[':qty'] = $newQty;
            $stmt->execute($params);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, variant_id, quantity, created_at) VALUES (:uid, :pid, :vid, :qty, NOW())");
            $stmt->execute([':uid' => $userId, ':pid' => $productId, ':vid' => $variantId, ':qty' => $newQty]);
        }
    } else {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $key = cartSessionKey($productId, $variantId);
        $newQty = (int)($_SESSION['cart'][$key] ?? 0) + $qty;
        if ($newQty > $stock) {
            return ['ok' => false, 'message' => 'Only ' . $stock . ' left in stock for ' . $product['name'] . '.', 'count' => cartCount($pdo)];
        }
        $_SESSION['cart'][$key] = $newQty;
    }
    return ['ok' => true, 'message' => $product['name'] . ' added to your bag.', 'count' => cartCount($pdo)];
}

function updateQty(PDO $pdo, int $productId, ?int $variantId, int $qty): array
{
    $product = getProductById($pdo, $productId);
    if ($product === null) {
        return ['ok' => false, 'message' => 'Product not found.', 'count' => cartCount($pdo)];
    }
    if ($qty <= 0) {
        return removeItem($pdo, $productId, $variantId);
    }
    if ($qty > 99) {
        $qty = 99;
    }
    $variant = null;
    if ($variantId !== null && $variantId > 0) {
        $variant = getVariantById($pdo, $variantId);
        if ($variant === null || (int)$variant['product_id'] !== $productId) {
            return ['ok' => false, 'message' => 'Please choose a valid shade.', 'count' => cartCount($pdo)];
        }
    } else {
        $variantId = null;
    }
    $stock = cartAvailableStock($pdo, $product, $variant);
    if ($qty > $stock) {
        $qty = max(0, $stock);
        if ($qty === 0) {
            removeItem($pdo, $productId, $variantId);
            return ['ok' => false, 'message' => 'Sorry, that item is now out of stock and was removed.', 'count' => cartCount($pdo)];
        }
    }
    $userId = cartCurrentUserId();
    if ($userId !== null) {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE user_id = :uid AND product_id = :pid AND "
            . ($variantId === null ? "variant_id IS NULL" : "variant_id = :vid"));
        $params = [':qty' => $qty, ':uid' => $userId, ':pid' => $productId];
        if ($variantId !== null) {
            $params[':vid'] = $variantId;
        }
        $stmt->execute($params);
    } else {
        $_SESSION['cart'][cartSessionKey($productId, $variantId)] = $qty;
    }
    return ['ok' => true, 'message' => 'Quantity updated.', 'count' => cartCount($pdo)];
}

function removeItem(PDO $pdo, int $productId, ?int $variantId): array
{
    $userId = cartCurrentUserId();
    if ($userId !== null) {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid AND product_id = :pid AND "
            . ($variantId === null ? "variant_id IS NULL" : "variant_id = :vid"));
        $params = [':uid' => $userId, ':pid' => $productId];
        if ($variantId !== null) {
            $params[':vid'] = $variantId;
        }
        $stmt->execute($params);
    } else {
        unset($_SESSION['cart'][cartSessionKey($productId, $variantId)]);
    }
    return ['ok' => true, 'message' => 'Item removed from your bag.', 'count' => cartCount($pdo)];
}

function clearCart(PDO $pdo): void
{
    $userId = cartCurrentUserId();
    if ($userId !== null) {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid");
        $stmt->execute([':uid' => $userId]);
    }
    unset($_SESSION['cart']);
}

function getDiscountRow(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM discount_codes WHERE code = :code LIMIT 1");
    $stmt->execute([':code' => strtoupper(trim($code))]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function validateDiscountCode(PDO $pdo, string $code, float $subtotal): array
{
    $row = getDiscountRow($pdo, $code);
    if ($row === null) {
        return ['ok' => false, 'message' => 'That discount code does not exist.'];
    }
    if ((int)($row['is_active'] ?? 0) !== 1) {
        return ['ok' => false, 'message' => 'That discount code is no longer active.'];
    }
    if (!empty($row['expires_at']) && strtotime($row['expires_at']) < strtotime(date('Y-m-d'))) {
        return ['ok' => false, 'message' => 'That discount code has expired.'];
    }
    if ((int)($row['usage_limit'] ?? 0) > 0 && (int)($row['used_count'] ?? 0) >= (int)$row['usage_limit']) {
        return ['ok' => false, 'message' => 'That discount code has reached its usage limit.'];
    }
    if ((float)($row['min_order'] ?? 0) > 0 && $subtotal < (float)$row['min_order']) {
        return ['ok' => false, 'message' => 'That code needs a minimum order of ' . money((float)$row['min_order']) . '.'];
    }
    return ['ok' => true, 'message' => 'Discount applied.', 'code' => $row];
}

function applyDiscountCode(PDO $pdo, string $code): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['ok' => false, 'message' => 'Please enter a discount code.'];
    }
    $subtotal = 0.0;
    foreach (getCartItems($pdo) as $item) {
        $subtotal += (float)$item['line_total'];
    }
    $check = validateDiscountCode($pdo, $code, $subtotal);
    if (!$check['ok']) {
        return $check;
    }
    $_SESSION['discount_code'] = $code;
    return ['ok' => true, 'message' => 'Discount code ' . $code . ' applied.'];
}

function removeDiscountCode(): void
{
    unset($_SESSION['discount_code']);
}

function getActiveDiscount(PDO $pdo, float $subtotal): ?array
{
    $code = $_SESSION['discount_code'] ?? '';
    if (!is_string($code) || trim($code) === '') {
        return null;
    }
    $check = validateDiscountCode($pdo, $code, $subtotal);
    if (!$check['ok']) {
        unset($_SESSION['discount_code']);
        return null;
    }
    return $check['code'];
}

function discountAmountFor(?array $discountRow, float $subtotal): float
{
    if ($discountRow === null) {
        return 0.0;
    }
    if (($discountRow['type'] ?? '') === 'percent') {
        return round($subtotal * ((float)$discountRow['value'] / 100), 2);
    }
    return round(min((float)$discountRow['value'], $subtotal), 2);
}

// Server-side totals: subtotal, discount, shipping, 12% tax, grand total.
// $shippingMethod: 'standard' (150), 'express' (299), or free when the
// discounted subtotal reaches the threshold. Never trusts client totals.
function getTotals(PDO $pdo, ?string $shippingMethod = null): array
{
    $items = getCartItems($pdo);
    $subtotal = 0.0;
    $itemCount = 0;
    foreach ($items as $item) {
        $subtotal += (float)$item['line_total'];
        $itemCount += (int)$item['quantity'];
    }
    $subtotal = round($subtotal, 2);

    $discountRow = getActiveDiscount($pdo, $subtotal);
    $discountAmount = discountAmountFor($discountRow, $subtotal);
    $discountedSubtotal = round($subtotal - $discountAmount, 2);

    if ($shippingMethod === null) {
        $shippingMethod = $_SESSION['shipping_method'] ?? 'standard';
    }
    if (!in_array($shippingMethod, ['standard', 'express'], true)) {
        $shippingMethod = 'standard';
    }
    if (empty($items)) {
        $shippingFee = 0.0;
    } elseif ($discountedSubtotal >= GLOWLAB_FREE_SHIPPING_THRESHOLD) {
        $shippingFee = 0.0;
    } elseif ($shippingMethod === 'express') {
        $shippingFee = GLOWLAB_SHIPPING_EXPRESS;
    } else {
        $shippingFee = GLOWLAB_SHIPPING_STANDARD;
    }

    $taxAmount = round($discountedSubtotal * GLOWLAB_TAX_RATE, 2);
    $total = round($discountedSubtotal + $shippingFee + $taxAmount, 2);

    return [
        'items' => $items,
        'item_count' => $itemCount,
        'subtotal' => $subtotal,
        'discount_code' => $discountRow['code'] ?? null,
        'discount_row' => $discountRow,
        'discount_amount' => $discountAmount,
        'discounted_subtotal' => $discountedSubtotal,
        'shipping_method' => $shippingMethod,
        'shipping_fee' => $shippingFee,
        'free_shipping_threshold' => GLOWLAB_FREE_SHIPPING_THRESHOLD,
        'qualifies_free_shipping' => $discountedSubtotal >= GLOWLAB_FREE_SHIPPING_THRESHOLD,
        'tax_amount' => $taxAmount,
        'tax_rate' => GLOWLAB_TAX_RATE,
        'total' => $total,
    ];
}

// Guest-cart merge, called right after login.
// The guest cart lives in $_SESSION['cart']: session data survives the
// session_regenerate_id() that login performs, while a DB row keyed by the
// old session id would be orphaned by it. AuthController probes for these
// names in order — all of them are provided so the merge always fires:
// mergeGuestCart(), merge_guest_cart(), mergeCartOnLogin(),
// Cart::mergeGuestCart(), Cart::mergeGuestCartOnLogin(). auth.php's
// login_user() calls Cart::mergeSessionCart(int $userId); that alias is
// provided too.
function mergeGuestCart(PDO $pdo, int $userId): void
{
    $sessionCart = $_SESSION['cart'] ?? [];
    if (!is_array($sessionCart) || empty($sessionCart)) {
        return;
    }
    $_SESSION['user_id'] = $userId;
    foreach ($sessionCart as $key => $qty) {
        $parts = explode(':', (string)$key);
        $productId = (int)($parts[0] ?? 0);
        $variantId = isset($parts[1]) && (int)$parts[1] > 0 ? (int)$parts[1] : null;
        if ($productId <= 0) {
            continue;
        }
        $product = getProductById($pdo, $productId);
        if ($product === null || ($product['status'] ?? 'active') !== 'active') {
            continue;
        }
        $variant = null;
        if ($variantId !== null) {
            $variant = getVariantById($pdo, $variantId);
            if ($variant === null || (int)$variant['product_id'] !== $productId) {
                continue;
            }
        }
        $stock = cartAvailableStock($pdo, $product, $variant);
        if ($stock <= 0) {
            continue;
        }
        $stmt = $pdo->prepare("SELECT quantity FROM cart_items WHERE user_id = :uid AND product_id = :pid AND "
            . ($variantId === null ? "variant_id IS NULL" : "variant_id = :vid") . " LIMIT 1");
        $params = [':uid' => $userId, ':pid' => $productId];
        if ($variantId !== null) {
            $params[':vid'] = $variantId;
        }
        $stmt->execute($params);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        $alreadyInDb = $existing ? (int)$existing['quantity'] : 0;
        $room = $stock - $alreadyInDb;
        if ($room <= 0) {
            continue;
        }
        addToCart($pdo, $productId, $variantId, min(max(1, (int)$qty), $room));
    }
    unset($_SESSION['cart']);
}

function merge_guest_cart(PDO $pdo, int $userId): void
{
    mergeGuestCart($pdo, $userId);
}

function mergeCartOnLogin(PDO $pdo, int $userId): void
{
    mergeGuestCart($pdo, $userId);
}

// Backwards-compatible alias: merges the current user's session cart.
function mergeSessionCart(PDO $pdo): void
{
    $userId = cartCurrentUserId();
    if ($userId !== null) {
        mergeGuestCart($pdo, $userId);
    }
}

final class Cart
{
    // Called by auth.php login_user() after session_regenerate_id().
    public static function mergeSessionCart(int $userId): void
    {
        mergeGuestCart(getPDO(), $userId);
    }

    // Called by AuthController's gl_auth_merge_guest_cart() probe.
    public static function mergeGuestCart(PDO $pdo, int $userId): void
    {
        mergeGuestCart($pdo, $userId);
    }

    public static function mergeGuestCartOnLogin(PDO $pdo, int $userId): void
    {
        mergeGuestCart($pdo, $userId);
    }
}

// Called by AuthController right after a successful login: moves the guest
// session wishlist (product ids) into the DB wishlist table.
function mergeSessionWishlist(PDO $pdo): void
{
    $userId = cartCurrentUserId();
    if ($userId === null) {
        return;
    }
    $sessionWishlist = $_SESSION['wishlist'] ?? [];
    if (!is_array($sessionWishlist) || empty($sessionWishlist)) {
        return;
    }
    $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id, created_at) VALUES (:uid, :pid, NOW())");
    foreach ($sessionWishlist as $productId) {
        $stmt->execute([':uid' => $userId, ':pid' => (int)$productId]);
    }
    unset($_SESSION['wishlist']);
}
