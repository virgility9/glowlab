<?php // FILE: /controllers/AdminController.php
// GlowLab admin panel — single controller, self-dispatching on the route.
// The front controller (index.php, Agent A) includes this file for every
// admin/* route. It may optionally set $action before including; otherwise
// the route string in $_GET['route'] decides the action. Every admin page
// except admin/login calls require_admin() first (see CONTRACT.md).

if (!function_exists('gl_admin_slug')) {
    function gl_admin_slug($text) {
        $text = strtolower(trim((string)$text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim($text, '-') === '' ? 'item' : trim($text, '-');
    }
}

if (!function_exists('gl_admin_render')) {
    // Prints header + admin view + footer. Pass get_defined_vars() from
    // the call site as $vars: the controller runs inside
    // glowlab_controller()'s function scope, and a plain require inside
    // this helper would NOT see the controller's variables, so every admin
    // view rendered with its `??` defaults instead (same scope bug that
    // left My Orders empty on the customer side, 2026-12-04).
    // extract() hands the caller's variables to the view.
    function gl_admin_render($viewFile, array $vars = []) {
        extract($vars, EXTR_SKIP);
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../views/admin/' . $viewFile;
        require __DIR__ . '/../includes/footer.php';
    }
}

if (!function_exists('gl_admin_upload')) {
    // Validates an uploaded image and moves it to public/uploads/.
    // Returns [filename|null, error|null]. Only jpg/jpeg/png/webp/gif, 2 MB max.
    function gl_admin_upload($file) {
        if (!isset($file) || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return [null, 'Image upload failed. Please try again.'];
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            return [null, 'Image must be 2 MB or smaller.'];
        }
        $allowedExt = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if (!isset($allowedExt[$ext])) {
            return [null, 'Image must be a JPG, PNG, WebP or GIF file.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if ($mime !== $allowedExt[$ext]) {
            return [null, 'Uploaded file is not a valid ' . strtoupper($ext) . ' image.'];
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destDir = __DIR__ . '/../public/uploads/';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $destDir . $filename)) {
            return [null, 'Could not save the uploaded image. Check the uploads folder permissions.'];
        }
        return [$filename, null];
    }
}

if (!function_exists('gl_admin_is_post')) {
    function gl_admin_is_post() {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

// ---- Resolve the action -------------------------------------------------
$route = trim($_GET['route'] ?? '', '/');
if (!isset($action) || $action === '') {
    $action = $route;
}
$action = trim((string)$action, '/');
$actionMap = [
    'admin' => 'dashboard', 'admin/dashboard' => 'dashboard',
    'admin/login' => 'login', 'admin/logout' => 'logout',
    'admin/products' => 'products',
    'admin/product/new' => 'product_new', 'admin/product/edit' => 'product_edit',
    'admin/product/delete' => 'product_delete',
    'admin/categories' => 'categories', 'admin/brands' => 'brands',
    'admin/codes' => 'codes', 'admin/orders' => 'orders',
    'admin/order' => 'order_detail', 'admin/customers' => 'customers',
    'admin/reviews' => 'reviews', 'admin/messages' => 'messages',
    'admin/subscribers' => 'subscribers',
    'admin/export/subscribers' => 'export_subscribers',
];
if (isset($actionMap[$action])) {
    $action = $actionMap[$action];
}

// ---- Login ---------------------------------------------------------------
if ($action === 'login') {
    $pageTitle = 'Admin Login';
    $loginError = '';
    $lockUntil = (int)($_SESSION['admin_login_lock_until'] ?? 0);
    if (current_admin()) {
        redirect(url('admin'));
    }
    if (gl_admin_is_post()) {
        verify_csrf();
        if ($lockUntil > time()) {
            $loginError = 'Too many failed attempts. Please wait ' . ceil(($lockUntil - time()) / 60) . ' minute(s) and try again.';
        } else {
            $email = trim($_POST['email'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            if ($email === '' || $password === '') {
                $loginError = 'Please enter your email and password.';
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' LIMIT 1");
                $stmt->execute([$email]);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($admin && password_verify($password, $admin['password'])) {
                    $_SESSION['admin_login_attempts'] = 0;
                    unset($_SESSION['admin_login_lock_until']);
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$admin['id'];
                    flash('success', 'Welcome back, ' . $admin['name'] . '.');
                    redirect(url('admin'));
                }
                $_SESSION['admin_login_attempts'] = (int)($_SESSION['admin_login_attempts'] ?? 0) + 1;
                if ($_SESSION['admin_login_attempts'] >= 5) {
                    $_SESSION['admin_login_lock_until'] = time() + 15 * 60;
                    $_SESSION['admin_login_attempts'] = 0;
                    $loginError = 'Too many failed attempts. Admin login is locked for 15 minutes.';
                } else {
                    $loginError = 'Invalid email or password.';
                }
            }
        }
    }
    gl_admin_render('login.php', get_defined_vars());
    return;
}

// ---- Logout --------------------------------------------------------------
if ($action === 'logout') {
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
    flash('success', 'You have been logged out of the admin panel.');
    redirect(url('admin/login'));
}

// Every remaining admin action requires an admin session.
require_admin();

// ---- CSV export (no HTML wrapper) ----------------------------------------
if ($action === 'export_subscribers') {
    $stmt = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC");
    $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="glowlab-subscribers-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Email', 'Subscribed At']);
    foreach ($subscribers as $s) {
        fputcsv($out, [
            $s['id'] ?? '',
            $s['email'] ?? '',
            $s['created_at'] ?? '',
        ]);
    }
    fclose($out);
    exit;
}

// ---- Dashboard -----------------------------------------------------------
if ($action === 'dashboard') {
    $pageTitle = 'Admin Dashboard';
    $totalSales = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled'")->fetchColumn();
    $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $ordersToday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $salesToday = (float)$pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE DATE(created_at) = CURDATE() AND status <> 'cancelled'")->fetchColumn();
    $totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
    $totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $pendingReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
    $unreadMessages = 0;
    try {
        $unreadMessages = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
    } catch (PDOException $e) {
        $unreadMessages = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    }
    $lowStock = $pdo->query("SELECT * FROM products WHERE stock < 5 AND status = 'active' ORDER BY stock ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
    $topProducts = $pdo->query("SELECT product_name, SUM(quantity) AS total_qty, SUM(price * quantity) AS total_revenue FROM order_items GROUP BY product_name ORDER BY total_qty DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    $recentOrders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
    // Last 7 days of sales (oldest first) for the pure-CSS bar chart.
    $chartRows = $pdo->query("SELECT DATE(created_at) AS day, COALESCE(SUM(total), 0) AS sales, COUNT(*) AS orders FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status <> 'cancelled' GROUP BY DATE(created_at) ORDER BY day ASC")->fetchAll(PDO::FETCH_ASSOC);
    $chartData = [];
    $chartMax = 1.0;
    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $chartData[$day] = ['day' => $day, 'label' => date('D d M', strtotime($day)), 'sales' => 0.0, 'orders' => 0];
    }
    foreach ($chartRows as $row) {
        if (isset($chartData[$row['day']])) {
            $chartData[$row['day']]['sales'] = (float)$row['sales'];
            $chartData[$row['day']]['orders'] = (int)$row['orders'];
        }
    }
    $chartData = array_values($chartData);
    foreach ($chartData as $c) {
        if ($c['sales'] > $chartMax) {
            $chartMax = (float)$c['sales'];
        }
    }
    gl_admin_render('dashboard.php', get_defined_vars());
    return;
}

// ---- Products list -------------------------------------------------------
if ($action === 'products') {
    $pageTitle = 'Products';
    $search = trim($_GET['q'] ?? '');
    $filterCategory = (int)($_GET['category'] ?? 0);
    $filterStatus = $_GET['status'] ?? '';
    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = "(p.name LIKE ? OR p.sku LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    if ($filterCategory > 0) {
        $where[] = "p.category_id = ?";
        $params[] = $filterCategory;
    }
    if ($filterStatus === 'active' || $filterStatus === 'inactive') {
        $where[] = "p.status = ?";
        $params[] = $filterStatus;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name, b.name AS brand_name FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN brands b ON b.id = p.brand_id $whereSql ORDER BY p.created_at DESC");
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('products.php', get_defined_vars());
    return;
}

// ---- Product new / edit --------------------------------------------------
if ($action === 'product_new' || $action === 'product_edit') {
    $isEdit = ($action === 'product_edit');
    $productId = (int)($_GET['id'] ?? 0);
    $product = null;
    $variants = [];
    if ($isEdit) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            flash('error', 'Product not found.');
            redirect(url('admin/products'));
        }
        $vstmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
        $vstmt->execute([$productId]);
        $variants = $vstmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $pageTitle = $isEdit ? 'Edit Product' : 'Add Product';
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $brands = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $formErrors = [];
    $form = [
        'name' => $product['name'] ?? '', 'slug' => $product['slug'] ?? '',
        'category_id' => $product['category_id'] ?? '', 'brand_id' => $product['brand_id'] ?? '',
        'description' => $product['description'] ?? '', 'ingredients' => $product['ingredients'] ?? '',
        'price' => $product['price'] ?? '', 'sale_price' => $product['sale_price'] ?? '',
        'sku' => $product['sku'] ?? '', 'stock' => $product['stock'] ?? 0,
        'image' => $product['image'] ?? '', 'is_featured' => (int)($product['is_featured'] ?? 0),
        'is_new' => (int)($product['is_new'] ?? 0), 'status' => $product['status'] ?? 'active',
    ];
    if (gl_admin_is_post()) {
        verify_csrf();
        $form['name'] = trim($_POST['name'] ?? '');
        $form['slug'] = gl_admin_slug($_POST['slug'] ?? '') !== 'item' ? gl_admin_slug($_POST['slug'] ?? '') : gl_admin_slug($form['name']);
        $form['category_id'] = (int)($_POST['category_id'] ?? 0);
        $form['brand_id'] = (int)($_POST['brand_id'] ?? 0);
        $form['description'] = trim($_POST['description'] ?? '');
        $form['ingredients'] = trim($_POST['ingredients'] ?? '');
        $form['price'] = trim($_POST['price'] ?? '');
        $form['sale_price'] = trim($_POST['sale_price'] ?? '');
        $form['sku'] = trim($_POST['sku'] ?? '');
        $form['stock'] = (int)($_POST['stock'] ?? 0);
        $form['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
        $form['is_new'] = isset($_POST['is_new']) ? 1 : 0;
        $form['status'] = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        if ($form['name'] === '') {
            $formErrors['name'] = 'Product name is required.';
        }
        if ($form['category_id'] <= 0) {
            $formErrors['category_id'] = 'Please choose a category.';
        }
        if ($form['brand_id'] <= 0) {
            $formErrors['brand_id'] = 'Please choose a brand.';
        }
        if ($form['price'] === '' || !is_numeric($form['price']) || (float)$form['price'] < 0) {
            $formErrors['price'] = 'Please enter a valid price of 0 or more.';
        }
        $salePrice = null;
        if ($form['sale_price'] !== '') {
            if (!is_numeric($form['sale_price']) || (float)$form['sale_price'] < 0) {
                $formErrors['sale_price'] = 'Sale price must be 0 or more.';
            } elseif ((float)$form['sale_price'] >= (float)$form['price']) {
                $formErrors['sale_price'] = 'Sale price must be lower than the regular price.';
            } else {
                $salePrice = (float)$form['sale_price'];
            }
        }
        if ($form['sku'] === '') {
            $formErrors['sku'] = 'SKU is required.';
        }
        if ($form['stock'] < 0) {
            $formErrors['stock'] = 'Stock cannot be negative.';
        }
        // SKU and slug must be unique (excluding this product when editing).
        if ($form['sku'] !== '') {
            $chk = $pdo->prepare($isEdit ? "SELECT COUNT(*) FROM products WHERE sku = ? AND id <> ?" : "SELECT COUNT(*) FROM products WHERE sku = ?");
            $isEdit ? $chk->execute([$form['sku'], $productId]) : $chk->execute([$form['sku']]);
            if ((int)$chk->fetchColumn() > 0) {
                $formErrors['sku'] = 'This SKU is already used by another product.';
            }
        }
        if ($form['slug'] !== '') {
            $chk = $pdo->prepare($isEdit ? "SELECT COUNT(*) FROM products WHERE slug = ? AND id <> ?" : "SELECT COUNT(*) FROM products WHERE slug = ?");
            $isEdit ? $chk->execute([$form['slug'], $productId]) : $chk->execute([$form['slug']]);
            if ((int)$chk->fetchColumn() > 0) {
                $formErrors['slug'] = 'This slug is already used by another product.';
            }
        }
        // Image upload (optional on edit, keeps the old image when none given).
        $newImage = $form['image'];
        $uploadError = null;
        if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$uploaded, $uploadError] = gl_admin_upload($_FILES['image']);
            if ($uploadError) {
                $formErrors['image'] = $uploadError;
            } elseif ($uploaded) {
                $newImage = $uploaded;
            }
        }
        if (empty($formErrors)) {
            if ($isEdit) {
                $stmt = $pdo->prepare("UPDATE products SET category_id = ?, brand_id = ?, name = ?, slug = ?, description = ?, ingredients = ?, price = ?, sale_price = ?, sku = ?, stock = ?, image = ?, is_featured = ?, is_new = ?, status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$form['category_id'], $form['brand_id'], $form['name'], $form['slug'], $form['description'], $form['ingredients'], (float)$form['price'], $salePrice, $form['sku'], $form['stock'], $newImage, $form['is_featured'], $form['is_new'], $form['status'], $productId]);
                $savedId = $productId;
                flash('success', 'Product updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO products (category_id, brand_id, name, slug, description, ingredients, price, sale_price, sku, stock, image, is_featured, is_new, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$form['category_id'], $form['brand_id'], $form['name'], $form['slug'], $form['description'], $form['ingredients'], (float)$form['price'], $salePrice, $form['sku'], $form['stock'], $newImage, $form['is_featured'], $form['is_new'], $form['status']]);
                $savedId = (int)$pdo->lastInsertId();
                flash('success', 'Product added.');
            }
            // Variants: update existing, delete checked, add new rows.
            $deleteVariants = array_map('intval', $_POST['delete_variant'] ?? []);
            foreach ($deleteVariants as $vid) {
                if ($vid > 0) {
                    $del = $pdo->prepare("DELETE FROM product_variants WHERE id = ? AND product_id = ?");
                    $del->execute([$vid, $savedId]);
                }
            }
            $vIds = $_POST['variant_id'] ?? [];
            $vNames = $_POST['variant_name'] ?? [];
            $vHex = $_POST['variant_hex'] ?? [];
            $vStock = $_POST['variant_stock'] ?? [];
            $vAdjust = $_POST['variant_price_adjust'] ?? [];
            foreach ($vIds as $idx => $vid) {
                $vid = (int)$vid;
                if ($vid <= 0 || in_array($vid, $deleteVariants, true)) {
                    continue;
                }
                $vName = trim($vNames[$idx] ?? '');
                if ($vName === '') {
                    continue;
                }
                $hex = trim($vHex[$idx] ?? '#e8a2a8');
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
                    $hex = '#e8a2a8';
                }
                $upd = $pdo->prepare("UPDATE product_variants SET name = ?, hex_code = ?, stock = ?, price_adjust = ? WHERE id = ? AND product_id = ?");
                $upd->execute([$vName, $hex, max(0, (int)($vStock[$idx] ?? 0)), (float)($vAdjust[$idx] ?? 0), $vid, $savedId]);
            }
            $newNames = $_POST['new_variant_name'] ?? [];
            $newHex = $_POST['new_variant_hex'] ?? [];
            $newStock = $_POST['new_variant_stock'] ?? [];
            $newAdjust = $_POST['new_variant_price_adjust'] ?? [];
            foreach ($newNames as $idx => $vName) {
                $vName = trim($vName);
                if ($vName === '') {
                    continue;
                }
                $hex = trim($newHex[$idx] ?? '#e8a2a8');
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
                    $hex = '#e8a2a8';
                }
                $ins = $pdo->prepare("INSERT INTO product_variants (product_id, name, hex_code, stock, price_adjust) VALUES (?, ?, ?, ?, ?)");
                $ins->execute([$savedId, $vName, $hex, max(0, (int)($newStock[$idx] ?? 0)), (float)($newAdjust[$idx] ?? 0)]);
            }
            redirect(url('admin/products'));
        }
    }
    $form['image'] = $newImage ?? $form['image'];
    gl_admin_render('product_form.php', get_defined_vars());
    return;
}

// ---- Product delete ------------------------------------------------------
if ($action === 'product_delete') {
    if (!gl_admin_is_post()) {
        redirect(url('admin/products'));
    }
    verify_csrf();
    $productId = (int)($_POST['id'] ?? 0);
    if ($productId > 0) {
        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?");
            $del->execute([$productId]);
            $del = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
            $del->execute([$productId]);
            $del = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $del->execute([$productId]);
            $pdo->commit();
            flash('success', 'Product deleted.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            flash('error', 'Could not delete the product. It may be referenced by an existing order.');
        }
    }
    redirect(url('admin/products'));
}

// ---- Categories CRUD -----------------------------------------------------
if ($action === 'categories') {
    $pageTitle = 'Categories';
    $editCategory = null;
    $catErrors = [];
    if (gl_admin_is_post()) {
        verify_csrf();
        $catAction = $_POST['cat_action'] ?? 'add';
        $catId = (int)($_POST['id'] ?? 0);
        if ($catAction === 'delete') {
            $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $count->execute([$catId]);
            if ((int)$count->fetchColumn() > 0) {
                flash('error', 'Cannot delete a category that still has products. Move the products first.');
            } else {
                $del = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $del->execute([$catId]);
                flash('success', 'Category deleted.');
            }
            redirect(url('admin/categories'));
        }
        $catName = trim($_POST['name'] ?? '');
        $catSlug = gl_admin_slug($_POST['slug'] ?? '') !== 'item' ? gl_admin_slug($_POST['slug'] ?? '') : gl_admin_slug($catName);
        $catDesc = trim($_POST['description'] ?? '');
        if ($catName === '') {
            $catErrors['name'] = 'Category name is required.';
        }
        if (empty($catErrors)) {
            $chk = $pdo->prepare($catAction === 'edit' ? "SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?" : "SELECT COUNT(*) FROM categories WHERE slug = ?");
            $catAction === 'edit' ? $chk->execute([$catSlug, $catId]) : $chk->execute([$catSlug]);
            if ((int)$chk->fetchColumn() > 0) {
                $catErrors['slug'] = 'This slug is already used by another category.';
            }
        }
        if (empty($catErrors)) {
            if ($catAction === 'edit' && $catId > 0) {
                $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?");
                $stmt->execute([$catName, $catSlug, $catDesc, $catId]);
                flash('success', 'Category updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
                $stmt->execute([$catName, $catSlug, $catDesc]);
                flash('success', 'Category added.');
            }
            redirect(url('admin/categories'));
        }
        $editCategory = ['id' => $catId, 'name' => $catName, 'slug' => $catSlug, 'description' => $catDesc];
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_GET['edit']]);
        $editCategory = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    $categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.name ASC")->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('categories.php', get_defined_vars());
    return;
}

// ---- Brands CRUD ---------------------------------------------------------
if ($action === 'brands') {
    $pageTitle = 'Brands';
    $editBrand = null;
    $brandErrors = [];
    if (gl_admin_is_post()) {
        verify_csrf();
        $brandAction = $_POST['brand_action'] ?? 'add';
        $brandId = (int)($_POST['id'] ?? 0);
        if ($brandAction === 'delete') {
            $count = $pdo->prepare("SELECT COUNT(*) FROM products WHERE brand_id = ?");
            $count->execute([$brandId]);
            if ((int)$count->fetchColumn() > 0) {
                flash('error', 'Cannot delete a brand that still has products. Move the products first.');
            } else {
                $del = $pdo->prepare("DELETE FROM brands WHERE id = ?");
                $del->execute([$brandId]);
                flash('success', 'Brand deleted.');
            }
            redirect(url('admin/brands'));
        }
        $brandName = trim($_POST['name'] ?? '');
        $brandSlug = gl_admin_slug($_POST['slug'] ?? '') !== 'item' ? gl_admin_slug($_POST['slug'] ?? '') : gl_admin_slug($brandName);
        $brandDesc = trim($_POST['description'] ?? '');
        if ($brandName === '') {
            $brandErrors['name'] = 'Brand name is required.';
        }
        if (empty($brandErrors)) {
            $chk = $pdo->prepare($brandAction === 'edit' ? "SELECT COUNT(*) FROM brands WHERE slug = ? AND id <> ?" : "SELECT COUNT(*) FROM brands WHERE slug = ?");
            $brandAction === 'edit' ? $chk->execute([$brandSlug, $brandId]) : $chk->execute([$brandSlug]);
            if ((int)$chk->fetchColumn() > 0) {
                $brandErrors['slug'] = 'This slug is already used by another brand.';
            }
        }
        if (empty($brandErrors)) {
            if ($brandAction === 'edit' && $brandId > 0) {
                $stmt = $pdo->prepare("UPDATE brands SET name = ?, slug = ?, description = ? WHERE id = ?");
                $stmt->execute([$brandName, $brandSlug, $brandDesc, $brandId]);
                flash('success', 'Brand updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO brands (name, slug, description) VALUES (?, ?, ?)");
                $stmt->execute([$brandName, $brandSlug, $brandDesc]);
                flash('success', 'Brand added.');
            }
            redirect(url('admin/brands'));
        }
        $editBrand = ['id' => $brandId, 'name' => $brandName, 'slug' => $brandSlug, 'description' => $brandDesc];
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM brands WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_GET['edit']]);
        $editBrand = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    $brands = $pdo->query("SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id) AS product_count FROM brands b ORDER BY b.name ASC")->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('brands.php', get_defined_vars());
    return;
}

// ---- Discount codes CRUD -------------------------------------------------
if ($action === 'codes') {
    $pageTitle = 'Discount Codes';
    $editCode = null;
    $codeErrors = [];
    if (gl_admin_is_post()) {
        verify_csrf();
        $codeAction = $_POST['code_action'] ?? 'add';
        $codeId = (int)($_POST['id'] ?? 0);
        if ($codeAction === 'delete') {
            $del = $pdo->prepare("DELETE FROM discount_codes WHERE id = ?");
            $del->execute([$codeId]);
            flash('success', 'Discount code deleted.');
            redirect(url('admin/codes'));
        }
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $code = preg_replace('/[^A-Z0-9]/', '', $code);
        $type = ($_POST['type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $value = trim($_POST['value'] ?? '');
        $minOrder = trim($_POST['min_order'] ?? '0');
        $usageLimit = trim($_POST['usage_limit'] ?? '');
        $expiresAt = trim($_POST['expires_at'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        if ($code === '') {
            $codeErrors['code'] = 'Code is required (letters and numbers only).';
        }
        if ($value === '' || !is_numeric($value) || (float)$value <= 0) {
            $codeErrors['value'] = 'Value must be a number greater than 0.';
        } elseif ($type === 'percent' && (float)$value > 100) {
            $codeErrors['value'] = 'A percent discount cannot be more than 100.';
        }
        if (!is_numeric($minOrder) || (float)$minOrder < 0) {
            $codeErrors['min_order'] = 'Minimum order must be 0 or more.';
        }
        $usageLimitVal = null;
        if ($usageLimit !== '') {
            if (!ctype_digit($usageLimit) || (int)$usageLimit <= 0) {
                $codeErrors['usage_limit'] = 'Usage limit must be a positive whole number, or blank for unlimited.';
            } else {
                $usageLimitVal = (int)$usageLimit;
            }
        }
        $expiresVal = null;
        if ($expiresAt !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $expiresAt);
            if (!$d || $d->format('Y-m-d') !== $expiresAt) {
                $codeErrors['expires_at'] = 'Expiry date must be in YYYY-MM-DD format.';
            } else {
                $expiresVal = $expiresAt;
            }
        }
        if (empty($codeErrors)) {
            $chk = $pdo->prepare($codeAction === 'edit' ? "SELECT COUNT(*) FROM discount_codes WHERE code = ? AND id <> ?" : "SELECT COUNT(*) FROM discount_codes WHERE code = ?");
            $codeAction === 'edit' ? $chk->execute([$code, $codeId]) : $chk->execute([$code]);
            if ((int)$chk->fetchColumn() > 0) {
                $codeErrors['code'] = 'This code already exists.';
            }
        }
        if (empty($codeErrors)) {
            if ($codeAction === 'edit' && $codeId > 0) {
                $stmt = $pdo->prepare("UPDATE discount_codes SET code = ?, type = ?, value = ?, min_order = ?, usage_limit = ?, expires_at = ?, is_active = ? WHERE id = ?");
                $stmt->execute([$code, $type, (float)$value, (float)$minOrder, $usageLimitVal, $expiresVal, $isActive, $codeId]);
                flash('success', 'Discount code updated.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO discount_codes (code, type, value, min_order, usage_limit, used_count, expires_at, is_active) VALUES (?, ?, ?, ?, ?, 0, ?, ?)");
                $stmt->execute([$code, $type, (float)$value, (float)$minOrder, $usageLimitVal, $expiresVal, $isActive]);
                flash('success', 'Discount code added.');
            }
            redirect(url('admin/codes'));
        }
        $editCode = ['id' => $codeId, 'code' => $code, 'type' => $type, 'value' => $value, 'min_order' => $minOrder, 'usage_limit' => $usageLimit, 'expires_at' => $expiresAt, 'is_active' => $isActive, 'used_count' => 0];
    } elseif (isset($_GET['edit'])) {
        $stmt = $pdo->prepare("SELECT * FROM discount_codes WHERE id = ? LIMIT 1");
        $stmt->execute([(int)$_GET['edit']]);
        $editCode = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    $codes = $pdo->query("SELECT * FROM discount_codes ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('codes.php', get_defined_vars());
    return;
}

// ---- Orders list ---------------------------------------------------------
if ($action === 'orders') {
    $pageTitle = 'Orders';
    $filterStatus = $_GET['status'] ?? '';
    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $search = trim($_GET['q'] ?? '');
    $where = [];
    $params = [];
    if (in_array($filterStatus, $allowedStatuses, true)) {
        $where[] = "o.status = ?";
        $params[] = $filterStatus;
    }
    if ($search !== '') {
        $where[] = "(o.order_number LIKE ? OR o.shipping_name LIKE ? OR o.shipping_phone LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt = $pdo->prepare("SELECT o.*, u.email AS customer_email FROM orders o LEFT JOIN users u ON u.id = o.user_id $whereSql ORDER BY o.created_at DESC");
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $statusCounts = [];
    foreach ($pdo->query("SELECT status, COUNT(*) AS c FROM orders GROUP BY status")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $statusCounts[$row['status']] = (int)$row['c'];
    }
    gl_admin_render('orders.php', get_defined_vars());
    return;
}

// ---- Order detail + status update ----------------------------------------
if ($action === 'order_detail') {
    $orderId = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT o.*, u.email AS customer_email, u.name AS customer_name FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ? LIMIT 1");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        flash('error', 'Order not found.');
        redirect(url('admin/orders'));
    }
    $pageTitle = 'Order ' . $order['order_number'];
    $statusError = '';
    if (gl_admin_is_post()) {
        verify_csrf();
        $newStatus = $_POST['status'] ?? '';
        $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
        if (!in_array($newStatus, $allowedStatuses, true)) {
            $statusError = 'Please choose a valid status.';
        } elseif ($newStatus === $order['status']) {
            $statusError = 'Order is already ' . $order['status'] . '.';
        } else {
            $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            $pdo->beginTransaction();
            try {
                if ($newStatus === 'cancelled' && $order['status'] !== 'cancelled') {
                    // Restock every item (product and variant stock).
                    foreach ($orderItems as $item) {
                        $restock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                        $restock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                        if (!empty($item['variant_id'])) {
                            $restockV = $pdo->prepare("UPDATE product_variants SET stock = stock + ? WHERE id = ?");
                            $restockV->execute([(int)$item['quantity'], (int)$item['variant_id']]);
                        }
                    }
                } elseif ($order['status'] === 'cancelled' && $newStatus !== 'cancelled') {
                    // Re-activate: deduct stock again, refusing if any item is short.
                    foreach ($orderItems as $item) {
                        $check = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
                        $check->execute([(int)$item['product_id']]);
                        $stock = (int)$check->fetchColumn();
                        if ($stock < (int)$item['quantity']) {
                            throw new Exception('Not enough stock for "' . $item['product_name'] . '" to re-activate this order.');
                        }
                    }
                    foreach ($orderItems as $item) {
                        $deduct = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                        $deduct->execute([(int)$item['quantity'], (int)$item['product_id']]);
                        if (!empty($item['variant_id'])) {
                            $deductV = $pdo->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?");
                            $deductV->execute([(int)$item['quantity'], (int)$item['variant_id'], (int)$item['quantity']]);
                        }
                    }
                }
                $upd = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $upd->execute([$newStatus, $orderId]);
                $pdo->commit();
                $order['status'] = $newStatus;
                flash('success', 'Order status updated to ' . $newStatus . ($newStatus === 'cancelled' ? ' and items were restocked.' : '.'));
                redirect(url('admin/order?id=' . $orderId));
            } catch (Exception $e) {
                $pdo->rollBack();
                $statusError = $e->getMessage();
            }
        }
    }
    $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
    $itemsStmt->execute([$orderId]);
    $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('order_detail.php', get_defined_vars());
    return;
}

// ---- Customers -----------------------------------------------------------
if ($action === 'customers') {
    $pageTitle = 'Customers';
    $search = trim($_GET['q'] ?? '');
    if ($search !== '') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'customer' AND (name LIKE ? OR email LIKE ?) ORDER BY created_at DESC");
        $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
        $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $customers = $pdo->query("SELECT * FROM users WHERE role = 'customer' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    // Order count + total spent per customer.
    $stats = [];
    foreach ($pdo->query("SELECT user_id, COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS total_spent FROM orders WHERE user_id IS NOT NULL GROUP BY user_id")->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $stats[(int)$row['user_id']] = $row;
    }
    gl_admin_render('customers.php', get_defined_vars());
    return;
}

// ---- Reviews moderation --------------------------------------------------
if ($action === 'reviews') {
    $pageTitle = 'Review Moderation';
    if (gl_admin_is_post()) {
        verify_csrf();
        $reviewId = (int)($_POST['id'] ?? 0);
        $reviewAction = $_POST['review_action'] ?? '';
        if ($reviewId > 0 && $reviewAction === 'approve') {
            $stmt = $pdo->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?");
            $stmt->execute([$reviewId]);
            flash('success', 'Review approved and now visible on the storefront.');
        } elseif ($reviewId > 0 && $reviewAction === 'reject') {
            // The reviews table has no rejected state (is_approved is 0/1
            // only), so rejecting removes the review row.
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$reviewId]);
            flash('success', 'Review rejected and removed.');
        } elseif ($reviewId > 0 && $reviewAction === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->execute([$reviewId]);
            flash('success', 'Review deleted.');
        }
        redirect(url('admin/reviews'));
    }
    $filterStatus = $_GET['status'] ?? '';
    $allowed = ['pending', 'approved'];
    // The reviews table stores approval as is_approved (0 = pending,
    // 1 = approved); there is no status column and no rejected state.
    if ($filterStatus === 'pending') {
        $stmt = $pdo->prepare("SELECT r.*, p.name AS product_name, u.name AS user_name, u.email AS user_email FROM reviews r LEFT JOIN products p ON p.id = r.product_id LEFT JOIN users u ON u.id = r.user_id WHERE r.is_approved = 0 ORDER BY r.created_at DESC");
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($filterStatus === 'approved') {
        $stmt = $pdo->prepare("SELECT r.*, p.name AS product_name, u.name AS user_name, u.email AS user_email FROM reviews r LEFT JOIN products p ON p.id = r.product_id LEFT JOIN users u ON u.id = r.user_id WHERE r.is_approved = 1 ORDER BY r.created_at DESC");
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $filterStatus = '';
        $reviews = $pdo->query("SELECT r.*, p.name AS product_name, u.name AS user_name, u.email AS user_email FROM reviews r LEFT JOIN products p ON p.id = r.product_id LEFT JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
    gl_admin_render('reviews.php', get_defined_vars());
    return;
}

// ---- Contact messages ----------------------------------------------------
if ($action === 'messages') {
    $pageTitle = 'Contact Messages';
    if (gl_admin_is_post()) {
        verify_csrf();
        $messageId = (int)($_POST['id'] ?? 0);
        $msgAction = $_POST['message_action'] ?? '';
        if ($messageId > 0 && $msgAction === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->execute([$messageId]);
            flash('success', 'Message deleted.');
        } elseif ($messageId > 0 && $msgAction === 'read') {
            try {
                $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
                $stmt->execute([$messageId]);
                flash('success', 'Message marked as read.');
            } catch (PDOException $e) {
                flash('error', 'Could not mark the message as read.');
            }
        }
        redirect(url('admin/messages'));
    }
    $messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('messages.php', get_defined_vars());
    return;
}

// ---- Newsletter subscribers ----------------------------------------------
if ($action === 'subscribers') {
    $pageTitle = 'Newsletter Subscribers';
    if (gl_admin_is_post()) {
        verify_csrf();
        $subId = (int)($_POST['id'] ?? 0);
        if ($subId > 0 && ($_POST['subscriber_action'] ?? '') === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
            $stmt->execute([$subId]);
            flash('success', 'Subscriber removed.');
        }
        redirect(url('admin/subscribers'));
    }
    $subscribers = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    gl_admin_render('subscribers.php', get_defined_vars());
    return;
}

// Unknown admin route — hand back to the storefront 404.
http_response_code(404);
$pageTitle = 'Page Not Found';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/pages/404.php';
require __DIR__ . '/../includes/footer.php';
