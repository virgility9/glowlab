<?php // FILE: /models/Product.php
// Product catalogue queries for GlowLab.
// All queries use prepared statements. Prices are DECIMAL(10,2) in the DB;
// the effective (sale) price is computed here, never trusted from the client.

function productEffectivePrice(array $product): float
{
    $sale = $product['sale_price'] ?? null;
    $price = (float)($product['price'] ?? 0);
    if ($sale !== null && $sale !== '' && (float)$sale > 0 && (float)$sale < $price) {
        return (float)$sale;
    }
    return $price;
}

function productIsOnSale(array $product): bool
{
    return productEffectivePrice($product) < (float)($product['price'] ?? 0);
}

function productRatingSql(): string
{
    return "LEFT JOIN (SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS review_count FROM reviews WHERE is_approved = 1 GROUP BY product_id) r ON r.product_id = p.id";
}

function productBaseSelect(): string
{
    return "SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name, "
        . "COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count "
        . "FROM products p "
        . "LEFT JOIN categories c ON c.id = p.category_id "
        . "LEFT JOIN brands b ON b.id = p.brand_id "
        . productRatingSql() . " ";
}

function getProductById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(productBaseSelect() . "WHERE p.id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function getProductBySlug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare(productBaseSelect() . "WHERE p.slug = :slug LIMIT 1");
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

// Filters: category (slug), brand (id), min, max, shade (variant name),
// search (q), sort, page, perPage.
// Returns ['items'=>[], 'total'=>int, 'pages'=>int, 'page'=>int, 'perPage'=>int].
function listProducts(PDO $pdo, array $filters = []): array
{
    $page = max(1, (int)($filters['page'] ?? 1));
    $perPage = (int)($filters['perPage'] ?? 12);
    if ($perPage < 1) {
        $perPage = 12;
    }
    if ($perPage > 48) {
        $perPage = 48;
    }

    $where = ["p.status = 'active'"];
    $params = [];

    if (!empty($filters['category'])) {
        $where[] = 'c.slug = :category';
        $params[':category'] = (string)$filters['category'];
    }
    if (!empty($filters['brand'])) {
        $where[] = 'p.brand_id = :brand';
        $params[':brand'] = (int)$filters['brand'];
    }
    if (isset($filters['min']) && $filters['min'] !== '' && is_numeric($filters['min'])) {
        $where[] = 'COALESCE(NULLIF(p.sale_price, 0), p.price) >= :min';
        $params[':min'] = (float)$filters['min'];
    }
    if (isset($filters['max']) && $filters['max'] !== '' && is_numeric($filters['max'])) {
        $where[] = 'COALESCE(NULLIF(p.sale_price, 0), p.price) <= :max';
        $params[':max'] = (float)$filters['max'];
    }
    if (!empty($filters['shade'])) {
        $where[] = "EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.name LIKE :shade)";
        $params[':shade'] = '%' . (string)$filters['shade'] . '%';
    }
    if (!empty($filters['search'])) {
        // NOTE: each LIKE uses its own placeholder — PDO with native prepares
        // does not allow the same named placeholder to be reused.
        $where[] = '(p.name LIKE :q1 OR p.description LIKE :q2 OR p.sku LIKE :q3 OR b.name LIKE :q4 OR c.name LIKE :q5)';
        $params[':q1'] = '%' . (string)$filters['search'] . '%';
        $params[':q2'] = '%' . (string)$filters['search'] . '%';
        $params[':q3'] = '%' . (string)$filters['search'] . '%';
        $params[':q4'] = '%' . (string)$filters['search'] . '%';
        $params[':q5'] = '%' . (string)$filters['search'] . '%';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $sort = (string)($filters['sort'] ?? 'featured');
    switch ($sort) {
        case 'price_asc':
            $orderBy = 'COALESCE(NULLIF(p.sale_price, 0), p.price) ASC, p.name ASC';
            break;
        case 'price_desc':
            $orderBy = 'COALESCE(NULLIF(p.sale_price, 0), p.price) DESC, p.name ASC';
            break;
        case 'name':
            $orderBy = 'p.name ASC';
            break;
        case 'newest':
            $orderBy = 'p.created_at DESC, p.id DESC';
            break;
        case 'rating':
            $orderBy = 'r.avg_rating DESC, r.review_count DESC, p.created_at DESC';
            break;
        case 'featured':
        default:
            $orderBy = 'p.is_featured DESC, p.created_at DESC, p.id DESC';
            break;
    }

    $countSql = "SELECT COUNT(*) FROM products p "
        . "LEFT JOIN categories c ON c.id = p.category_id "
        . "LEFT JOIN brands b ON b.id = p.brand_id "
        . $whereSql;
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $pages = $total > 0 ? (int)ceil($total / $perPage) : 1;
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $perPage;

    $sql = productBaseSelect() . $whereSql . " ORDER BY " . $orderBy . " LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return ['items' => $items, 'total' => $total, 'pages' => $pages, 'page' => $page, 'perPage' => $perPage];
}

function getRelated(PDO $pdo, array $product, int $limit = 4): array
{
    $stmt = $pdo->prepare(productBaseSelect()
        . "WHERE p.status = 'active' AND p.category_id = :cat AND p.id <> :id "
        . "ORDER BY p.is_featured DESC, p.created_at DESC LIMIT :limit");
    $stmt->bindValue(':cat', (int)$product['category_id'], PDO::PARAM_INT);
    $stmt->bindValue(':id', (int)$product['id'], PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFeatured(PDO $pdo, int $limit = 8): array
{
    $stmt = $pdo->prepare(productBaseSelect()
        . "WHERE p.status = 'active' AND p.is_featured = 1 "
        . "ORDER BY p.created_at DESC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getNewArrivals(PDO $pdo, int $limit = 8): array
{
    $stmt = $pdo->prepare(productBaseSelect()
        . "WHERE p.status = 'active' "
        . "ORDER BY p.is_new DESC, p.created_at DESC, p.id DESC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getBestSellers(PDO $pdo, int $limit = 8): array
{
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name, "
        . "COALESCE(r.avg_rating, 0) AS avg_rating, COALESCE(r.review_count, 0) AS review_count, "
        . "COALESCE(s.sold, 0) AS sold_count "
        . "FROM products p "
        . "LEFT JOIN categories c ON c.id = p.category_id "
        . "LEFT JOIN brands b ON b.id = p.brand_id "
        . productRatingSql() . " "
        . "LEFT JOIN (SELECT product_id, SUM(quantity) AS sold FROM order_items GROUP BY product_id) s ON s.product_id = p.id "
        . "WHERE p.status = 'active' "
        . "ORDER BY s.sold DESC, p.is_featured DESC, p.created_at DESC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoriesWithCounts(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT c.*, COUNT(p.id) AS product_count "
        . "FROM categories c "
        . "LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active' "
        . "GROUP BY c.id ORDER BY c.name ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getBrands(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT b.*, COUNT(p.id) AS product_count "
        . "FROM brands b "
        . "LEFT JOIN products p ON p.brand_id = b.id AND p.status = 'active' "
        . "GROUP BY b.id ORDER BY b.name ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getShades(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT DISTINCT name, hex_code FROM product_variants ORDER BY name ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVariants(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = :id ORDER BY id ASC");
    $stmt->execute([':id' => $productId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVariantById(PDO $pdo, int $variantId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $variantId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function getImages(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = :id ORDER BY sort_order ASC, id ASC");
    $stmt->execute([':id' => $productId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function averageRating(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS review_count "
        . "FROM reviews WHERE product_id = :id AND is_approved = 1");
    $stmt->execute([':id' => $productId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return [
        'avg' => (float)($row['avg_rating'] ?? 0),
        'count' => (int)($row['review_count'] ?? 0),
    ];
}

function searchSuggestions(PDO $pdo, string $q, int $limit = 8): array
{
    $q = trim($q);
    if ($q === '') {
        return [];
    }
    $stmt = $pdo->prepare("SELECT p.id, p.name, p.slug, p.price, p.sale_price, p.image, b.name AS brand_name "
        . "FROM products p LEFT JOIN brands b ON b.id = p.brand_id "
        . "WHERE p.status = 'active' AND (p.name LIKE :q1 OR b.name LIKE :q2 OR p.sku LIKE :q3) "
        . "ORDER BY p.is_featured DESC, p.name ASC LIMIT :limit");
    $stmt->bindValue(':q1', '%' . $q . '%');
    $stmt->bindValue(':q2', '%' . $q . '%');
    $stmt->bindValue(':q3', '%' . $q . '%');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        $row['effective_price'] = productEffectivePrice($row);
    }
    unset($row);
    return $rows;
}
