<?php // FILE: /index.php
// GlowLab front controller. All requests route through here via .htaccess.
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/bootstrap.php';

$route = trim($_GET['route'] ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function glowlab_controller(string $file): void
{
    // Controllers run in this function's scope, so import the shared
    // variables they rely on ($pdo, $route, $method) as globals.
    global $pdo, $route, $method;
    $path = __DIR__ . '/controllers/' . $file;
    if (!is_file($path)) {
        http_response_code(500);
        echo 'Controller missing: ' . htmlspecialchars($file, ENT_QUOTES, 'UTF-8');
        exit;
    }
    require $path;
}
function glowlab_404(): void
{
    http_response_code(404);
    $pageTitle = 'Page Not Found';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/views/pages/404.php';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// If the database is not reachable, send the visitor to the installer.
if ($pdo === null && $route !== 'install') {
    if (is_file(__DIR__ . '/install.php')) {
        redirect('install.php');
    }
    http_response_code(500);
    echo 'Database connection failed. Please run the installer (install.php).';
    exit;
}

switch ($route) {
    case '':
        glowlab_controller('HomeController.php');
        break;
    case 'shop':
        glowlab_controller('ShopController.php');
        break;
    case 'product':
        glowlab_controller('ProductController.php');
        break;
    case 'search':
        glowlab_controller('ShopController.php');
        break;
    case 'cart':
        glowlab_controller('CartController.php');
        break;
    case 'cart/add':
        glowlab_controller('CartController.php');
        break;
    case 'cart/update':
        glowlab_controller('CartController.php');
        break;
    case 'cart/remove':
        glowlab_controller('CartController.php');
        break;
    case 'checkout':
        glowlab_controller('CheckoutController.php');
        break;
    case 'checkout/place':
        glowlab_controller('CheckoutController.php');
        break;
    case 'order/success':
        glowlab_controller('CheckoutController.php');
        break;
    case 'invoice':
        glowlab_controller('CheckoutController.php');
        break;
    case 'wishlist':
        glowlab_controller('WishlistController.php');
        break;
    case 'wishlist/toggle':
        glowlab_controller('WishlistController.php');
        break;
    case 'login':
        glowlab_controller('AuthController.php');
        break;
    case 'register':
        glowlab_controller('AuthController.php');
        break;
    case 'logout':
        glowlab_controller('AuthController.php');
        break;
    case 'forgot':
        glowlab_controller('AuthController.php');
        break;
    case 'reset':
        glowlab_controller('AuthController.php');
        break;
    case 'account':
        require_login();
        glowlab_controller('AccountController.php');
        break;
    case 'account/profile':
        require_login();
        glowlab_controller('AccountController.php');
        break;
    case 'account/password':
        require_login();
        glowlab_controller('AccountController.php');
        break;
    case 'account/addresses':
        require_login();
        glowlab_controller('AccountController.php');
        break;
    case 'account/orders':
        require_login();
        glowlab_controller('AccountController.php');
        break;
    case 'account/order':
        require_login();
        glowlab_controller('AccountController.php');
        break;
    case 'api/search':
        glowlab_controller('ApiController.php');
        break;
    case 'api/cart/add':
        glowlab_controller('ApiController.php');
        break;
    case 'review/add':
        require_login();
        glowlab_controller('ReviewController.php');
        break;
    case 'about':
    case 'contact':
    case 'faq':
    case 'shipping':
        glowlab_controller('PageController.php');
        break;
    case 'newsletter':
        glowlab_controller('PageController.php');
        break;
    case 'admin':
        require_admin();
        glowlab_controller('AdminController.php');
        break;
    case 'admin/login':
        glowlab_controller('AdminController.php');
        break;
    case 'admin/logout':
        glowlab_controller('AdminController.php');
        break;
    case 'admin/products':
    case 'admin/product/new':
    case 'admin/product/edit':
    case 'admin/product/delete':
    case 'admin/categories':
    case 'admin/brands':
    case 'admin/codes':
    case 'admin/orders':
    case 'admin/order':
    case 'admin/customers':
    case 'admin/reviews':
    case 'admin/messages':
    case 'admin/subscribers':
    case 'admin/export/subscribers':
        require_admin();
        glowlab_controller('AdminController.php');
        break;
    default:
        glowlab_404();
        break;
}
