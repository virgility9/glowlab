<?php // FILE: /views/wishlist.php
// Wishlist page: saved products with quick add-to-bag and remove.
// Variables from WishlistController: $wishlistProducts, $user.
?>
<div class="container page-head">
    <h1>My Wishlist</h1>
    <p class="page-head-sub"><?php echo e(count($wishlistProducts)); ?> saved item<?php echo count($wishlistProducts) === 1 ? '' : 's'; ?></p>
</div>

<div class="container">
    <?php if (empty($wishlistProducts)): ?>
        <div class="empty-state">
            <h2>Nothing saved yet</h2>
            <p>Tap the heart on any product to keep it here for later.</p>
            <a class="btn btn-primary" href="<?php echo e(url('shop')); ?>">Discover Products</a>
        </div>
    <?php else: ?>
        <?php if ($user === null): ?>
            <p class="form-note"><a href="<?php echo e(url('login')); ?>">Log in</a> to keep your wishlist saved to your account — right now it lives only in this browser.</p>
        <?php endif; ?>
        <div class="product-grid">
            <?php foreach ($wishlistProducts as $product): ?>
                <?php require __DIR__ . '/partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
