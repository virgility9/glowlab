<?php // FILE: /controllers/ReviewController.php
// GlowLab review submission — POST only, route `review/add`.
// Only logged-in verified buyers may review a product, and only once per
// product. New reviews are saved as pending approval (is_approved = 0) and
// the customer is told they are awaiting admin approval. The product page
// (Agent B) shows the review form and the approved reviews.
// verify_csrf() runs before any validation or database write.

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Review.php';

if (!function_exists('gl_review_is_post')) {
    function gl_review_is_post() {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

// Reviews are submitted from a product page; anything else goes to the shop.
$route = trim($_GET['route'] ?? '', '/');
if (!isset($action) || $action === '') {
    $action = $route;
}
$action = trim((string)$action, '/');

if ($action !== 'review/add') {
    redirect(url('shop'));
}

if (!gl_review_is_post()) {
    redirect(url('shop'));
}

require_login();
$user = current_user();
$userId = (int)$user['id'];

verify_csrf();

$productId = (int)($_POST['product_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$title = trim((string)($_POST['title'] ?? ''));
$comment = trim((string)($_POST['comment'] ?? ''));

if ($productId <= 0) {
    flash('error', 'Product not found.');
    redirect(url('shop'));
}

$result = addReview($pdo, $userId, $productId, $rating, $title, $comment);
if ($result['ok']) {
    flash('success', 'Thank you! Your review has been submitted and is awaiting admin approval.');
} else {
    $firstError = '';
    foreach ($result['errors'] as $message) {
        $firstError = (string)$message;
        break;
    }
    flash('error', $firstError !== '' ? $firstError : 'Could not save your review. Please try again.');
}
redirect(url('product?id=' . $productId));
