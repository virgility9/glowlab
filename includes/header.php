<?php // FILE: /includes/header.php
// Shared page header: HTML head, navigation, live search, flash alerts.
// Expects $pageTitle (optional) and $pdo (optional, for category dropdown).
$pageTitle = $pageTitle ?? SITE_NAME;
$flashes = get_flash();
$navCategories = [];
if (isset($pdo) && $pdo !== null) {
    try {
        $navCategories = $pdo->query("SELECT name, slug FROM categories ORDER BY name ASC")->fetchAll();
    } catch (Throwable $e) {
        $navCategories = [];
    }
}
$user = function_exists('current_user') ? current_user() : null;
$admin = function_exists('current_admin') ? current_admin() : null;
$cartCount = function_exists('cart_count') ? cart_count() : 0;
$wishCount = function_exists('wishlist_count') ? wishlist_count() : 0;
$searchQuery = $_GET['q'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($pageTitle); ?> | <?php echo e(SITE_NAME); ?></title>
<meta name="description" content="<?php echo e(SITE_NAME); ?> — clean, skin-loving makeup and skincare, delivered across the Philippines.">
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<meta name="base-url" content="<?php echo e(BASE_URL); ?>">
<link rel="stylesheet" href="<?php echo e(asset('public/css/style.css')); ?>">
<link rel="icon" type="image/png" href="<?php echo e(asset('public/img/logo-mark.png')); ?>">
</head>
<body>
<div class="announcement-bar">Free shipping over <?php echo e(money(2000)); ?> &middot; Use GLOW10 for 10% off your first order</div>
<header class="site-header">
  <div class="header-inner">
    <a class="logo" href="<?php echo e(url('')); ?>"><img class="logo-mark" src="<?php echo e(asset('public/img/logo-mark.png')); ?>" alt="" width="48" height="34">Glow<span>Lab</span></a>
    <button class="hamburger nav-toggle" id="nav-toggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="main-nav">&#9776;</button>
    <nav class="main-nav" id="main-nav" aria-label="Main navigation">
      <a href="<?php echo e(url('')); ?>">Home</a>
      <div class="nav-dropdown">
        <a href="<?php echo e(url('shop')); ?>">Shop</a>
        <div class="dropdown-menu">
          <a href="<?php echo e(url('shop')); ?>">All Products</a>
          <?php foreach ($navCategories as $cat): ?>
          <a href="<?php echo e(url('shop?category=' . $cat['slug'])); ?>"><?php echo e($cat['name']); ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <a href="<?php echo e(url('about')); ?>">About</a>
      <a href="<?php echo e(url('contact')); ?>">Contact</a>
      <a href="<?php echo e(url('faq')); ?>">FAQ</a>
    </nav>
    <div class="header-search">
      <form action="<?php echo e(url('search')); ?>" method="get" role="search" autocomplete="off">
        <input type="search" name="q" id="live-search" placeholder="Search products..." value="<?php echo e($searchQuery); ?>" aria-label="Search products">
        <button type="submit" aria-label="Search"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="16.5" y1="16.5" x2="21" y2="21"/></svg></button>
      </form>
      <div id="search-suggestions" class="search-suggestions" hidden></div>
    </div>
    <div class="header-actions">
      <a href="<?php echo e(url('wishlist')); ?>" class="header-link" title="Wishlist">Wishlist<?php if ($wishCount > 0): ?> <span class="badge"><?php echo e($wishCount); ?></span><?php endif; ?></a>
      <a href="<?php echo e(url('cart')); ?>" class="header-link" title="Cart">Cart <span class="badge" id="cart-count"><?php echo e($cartCount); ?></span></a>
      <?php if ($user): ?>
      <a href="<?php echo e(url('account')); ?>" class="header-link">Hi, <?php echo e(explode(' ', $user['name'])[0]); ?></a>
      <a href="<?php echo e(url('logout')); ?>" class="header-link">Logout</a>
      <?php else: ?>
      <a href="<?php echo e(url('login')); ?>" class="header-link">Login</a>
      <a href="<?php echo e(url('register')); ?>" class="header-link">Register</a>
      <?php endif; ?>
      <?php if ($admin): ?>
      <a href="<?php echo e(url('admin')); ?>" class="header-link">Admin</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="container">
<?php foreach ($flashes as $flash): ?>
  <div class="alert alert-<?php echo e($flash['type'] === 'error' ? 'error' : 'success'); ?>" role="alert"><?php echo e($flash['message']); ?></div>
<?php endforeach; ?>
