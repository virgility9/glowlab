<?php // FILE: /controllers/HomeController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo must be imported from the global scope.
global $pdo;
require_once __DIR__ . '/../models/Product.php';

$pageTitle = 'Home';
$featured = getFeatured($pdo, 8);
$newArrivals = getNewArrivals($pdo, 8);
$bestSellers = getBestSellers($pdo, 8);
$categories = getCategoriesWithCounts($pdo);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/home.php';
require __DIR__ . '/../includes/footer.php';
