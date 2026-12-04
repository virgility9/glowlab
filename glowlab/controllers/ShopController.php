<?php // FILE: /controllers/ShopController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo and $route must be imported from the global scope.
global $pdo, $route;
require_once __DIR__ . '/../models/Product.php';

$route = $route ?? ($_GET['route'] ?? 'shop');

$categorySlug = isset($_GET['category']) ? trim((string)$_GET['category']) : '';
$brandId = isset($_GET['brand']) && $_GET['brand'] !== '' ? (int)$_GET['brand'] : 0;
$minPrice = isset($_GET['min_price']) ? trim((string)$_GET['min_price']) : '';
$maxPrice = isset($_GET['max_price']) ? trim((string)$_GET['max_price']) : '';
$shade = isset($_GET['shade']) ? trim((string)$_GET['shade']) : '';
$searchQuery = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$sort = isset($_GET['sort']) ? trim((string)$_GET['sort']) : 'featured';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

$allowedSorts = ['featured', 'newest', 'price_asc', 'price_desc', 'name', 'rating'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'featured';
}

$filters = [
    'category' => $categorySlug,
    'brand' => $brandId > 0 ? $brandId : '',
    'min' => $minPrice,
    'max' => $maxPrice,
    'shade' => $shade,
    'search' => $searchQuery,
    'sort' => $sort,
    'page' => $page,
    'perPage' => 12,
];
$result = listProducts($pdo, $filters);
$products = $result['items'];
$totalProducts = $result['total'];
$totalPages = $result['pages'];
$currentPage = $result['page'];

$categories = getCategoriesWithCounts($pdo);
$brands = getBrands($pdo);
$shades = getShades($pdo);

$activeCategoryName = '';
if ($categorySlug !== '') {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $categorySlug) {
            $activeCategoryName = $cat['name'];
            break;
        }
    }
}

if ($route === 'search' && $searchQuery !== '') {
    $pageTitle = 'Search results for "' . $searchQuery . '"';
} elseif ($activeCategoryName !== '') {
    $pageTitle = $activeCategoryName;
} else {
    $pageTitle = 'Shop All Makeup';
}

// Query string (without page) reused by pagination links.
$queryParams = $_GET;
unset($queryParams['page'], $queryParams['route']);
$baseQuery = http_build_query($queryParams);
$paginationBase = $baseQuery !== '' ? 'shop?' . $baseQuery . '&page=' : 'shop?page=';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/shop.php';
require __DIR__ . '/../includes/footer.php';
