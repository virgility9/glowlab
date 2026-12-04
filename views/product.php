<?php // FILE: /views/product.php
// Product detail page: gallery, description, ingredients, shade swatches,
// stock status, quantity stepper, reviews, related products.
// Variables from ProductController: $product, $variants, $galleryImages,
// $rating, $related, $effectivePrice, $isOnSale, $stock, $stockLabel,
// $stockClass, $reviews, $user, $canReview, $hasReviewed, $inWishlist.
$firstImage = $galleryImages[0] ?? '';
$hasVariants = !empty($variants);
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="<?php echo e(url('')); ?>">Home</a> /
        <a href="<?php echo e(url('shop')); ?>">Shop</a> /
        <?php if (!empty($product['category_slug'])): ?>
            <a href="<?php echo e(url('shop?category=' . urlencode($product['category_slug']))); ?>"><?php echo e($product['category_name']); ?></a> /
        <?php endif; ?>
        <span><?php echo e($product['name']); ?></span>
    </nav>

    <div class="product-detail">
        <div class="product-gallery">
            <div class="gallery-main">
                <img id="main-product-image" src="<?php echo e(product_image_url($firstImage)); ?>" alt="<?php echo e($product['name']); ?>" width="600" height="600">
                <?php if ($isOnSale): ?>
                    <span class="badge badge-sale">Sale</span>
                <?php endif; ?>
                <?php if (!empty($product['is_new'])): ?>
                    <span class="badge badge-new">New</span>
                <?php endif; ?>
            </div>
            <?php if (count($galleryImages) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($galleryImages as $index => $gImage): ?>
                        <button type="button" class="gallery-thumb<?php echo $index === 0 ? ' active' : ''; ?>" data-image="<?php echo e(product_image_url($gImage)); ?>" aria-label="View image <?php echo e($index + 1); ?>">
                            <img src="<?php echo e(product_image_url($gImage)); ?>" alt="Thumbnail <?php echo e($index + 1); ?> of <?php echo e($product['name']); ?>" width="72" height="72" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="product-info">
            <p class="product-brand"><?php echo e($product['brand_name'] ?? ''); ?></p>
            <h1><?php echo e($product['name']); ?></h1>
            <p class="product-rating">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                    <span class="star<?php echo $s <= (int)round($rating['avg']) ? ' filled' : ''; ?>">★</span>
                <?php endfor; ?>
                <span><?php echo e(number_format($rating['avg'], 1)); ?> (<?php echo e($rating['count']); ?> review<?php echo $rating['count'] === 1 ? '' : 's'; ?>)</span>
            </p>
            <p class="product-price">
                <?php if ($isOnSale): ?>
                    <span class="price-sale"><?php echo e(money($effectivePrice)); ?></span>
                    <span class="price-original"><?php echo e(money((float)$product['price'])); ?></span>
                    <span class="badge badge-sale">Save <?php echo e(money((float)$product['price'] - $effectivePrice)); ?></span>
                <?php else: ?>
                    <span class="price-regular"><?php echo e(money($effectivePrice)); ?></span>
                <?php endif; ?>
            </p>
            <p class="stock-badge <?php echo e($stockClass); ?>"><?php echo e($stockLabel); ?></p>
            <p class="product-sku">SKU: <?php echo e($product['sku']); ?></p>
            <p class="product-description"><?php echo nl2br(e($product['description'])); ?></p>

            <form method="post" action="<?php echo e(url('cart/add')); ?>" class="add-to-cart-form js-add-to-cart-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo e((int)$product['id']); ?>">

                <?php if ($hasVariants): ?>
                    <fieldset class="shade-picker">
                        <legend>Choose a shade</legend>
                        <div class="shade-swatches">
                            <?php foreach ($variants as $index => $variant): ?>
                                <label class="shade-swatch<?php echo (int)$variant['stock'] <= 0 ? ' shade-out' : ''; ?>" title="<?php echo e($variant['name']); ?><?php echo (int)$variant['stock'] <= 0 ? ' (out of stock)' : ''; ?>">
                                    <input type="radio" name="variant_id" value="<?php echo e((int)$variant['id']); ?>" <?php echo $index === 0 ? 'checked' : ''; ?> <?php echo (int)$variant['stock'] <= 0 ? 'disabled' : ''; ?>>
                                    <span class="swatch-color" style="background-color: <?php echo e($variant['hex_code']); ?>;"></span>
                                    <span class="swatch-name"><?php echo e($variant['name']); ?></span>
                                    <?php if ((float)($variant['price_adjust'] ?? 0) !== 0.0): ?>
                                        <span class="swatch-adjust"><?php echo (float)$variant['price_adjust'] > 0 ? '+' : ''; ?><?php echo e(money((float)$variant['price_adjust'])); ?></span>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endif; ?>

                <div class="buy-row">
                    <label class="qty-stepper">
                        <span class="sr-only">Quantity</span>
                        <button type="button" class="qty-btn js-qty-minus" aria-label="Decrease quantity">−</button>
                        <input type="number" name="qty" value="1" min="1" max="<?php echo e(max(1, $stock)); ?>" class="js-qty-input">
                        <button type="button" class="qty-btn js-qty-plus" aria-label="Increase quantity">+</button>
                    </label>
                    <?php if ($stock > 0): ?>
                        <button type="submit" class="btn btn-primary js-add-to-cart" data-product-id="<?php echo e((int)$product['id']); ?>">Add to Bag — <?php echo e(money($effectivePrice)); ?></button>
                    <?php else: ?>
                        <button type="button" class="btn btn-outline" disabled>Out of Stock</button>
                    <?php endif; ?>
                </div>
            </form>

            <form method="post" action="<?php echo e(url('wishlist/toggle')); ?>" class="wishlist-form js-wishlist-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo e((int)$product['id']); ?>">
                <input type="hidden" name="redirect" value="product">
                <input type="hidden" name="ajax" value="1">
                <button type="submit" class="btn btn-outline js-wishlist-toggle" data-product-id="<?php echo e((int)$product['id']); ?>">
                    <?php echo $inWishlist ? '♥ In Your Wishlist' : '♡ Add to Wishlist'; ?>
                </button>
            </form>

            <div class="product-meta">
                <p><strong>Category:</strong> <?php echo e($product['category_name'] ?? ''); ?></p>
                <p><strong>Brand:</strong> <?php echo e($product['brand_name'] ?? ''); ?></p>
                <p><strong>Shipping:</strong> Standard delivery in 2–4 business days. Free shipping on orders over <?php echo e(money(2000)); ?>.</p>
            </div>
        </div>
    </div>

    <section class="product-tabs section">
        <h2>Ingredients</h2>
        <p><?php echo nl2br(e($product['ingredients'] ?? 'No ingredient list provided.')); ?></p>
    </section>

    <section class="reviews-section section">
        <h2>Reviews (<?php echo e($rating['count']); ?>)</h2>
        <?php if (!empty($reviews)): ?>
            <ul class="review-list">
                <?php foreach ($reviews as $review): ?>
                    <li class="review-item">
                        <p class="review-stars">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <span class="star<?php echo $s <= (int)$review['rating'] ? ' filled' : ''; ?>">★</span>
                            <?php endfor; ?>
                            <span class="review-author"><?php echo e($review['user_name'] ?? 'GlowLab customer'); ?></span>
                        </p>
                        <?php if (!empty($review['title'])): ?>
                            <p class="review-title"><strong><?php echo e($review['title']); ?></strong></p>
                        <?php endif; ?>
                        <p class="review-comment"><?php echo nl2br(e($review['comment'])); ?></p>
                        <p class="review-date"><?php echo e(date('M j, Y', strtotime($review['created_at']))); ?> · Verified buyer</p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="empty-note">No reviews yet — be the first to share your glow.</p>
        <?php endif; ?>

        <?php if ($canReview): ?>
            <form method="post" action="<?php echo e(url('review/add')); ?>" class="review-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo e((int)$product['id']); ?>">
                <h3>Write a review</h3>
                <div class="form-group">
                    <label for="review-rating">Your rating</label>
                    <select id="review-rating" name="rating" required>
                        <option value="5">5 — Love it</option>
                        <option value="4">4 — Really good</option>
                        <option value="3">3 — Good</option>
                        <option value="2">2 — Not great</option>
                        <option value="1">1 — Disappointed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="review-title">Title (optional)</label>
                    <input type="text" id="review-title" name="title" maxlength="120" placeholder="Sum it up in a few words">
                </div>
                <div class="form-group">
                    <label for="review-comment">Your review</label>
                    <textarea id="review-comment" name="comment" rows="4" required maxlength="2000" placeholder="How did it wear, feel, and look on you?"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Submit Review</button>
                <p class="form-note">Reviews from verified buyers are published after a quick admin check.</p>
            </form>
        <?php elseif ($user !== null && $hasReviewed): ?>
            <p class="form-note">You have already reviewed this product. Thank you!</p>
        <?php elseif ($user !== null): ?>
            <p class="form-note">Only verified buyers can review a product. Buy it first, then tell us what you think.</p>
        <?php else: ?>
            <p class="form-note"><a href="<?php echo e(url('login')); ?>">Log in</a> to write a review. Only verified buyers can review a product.</p>
        <?php endif; ?>
    </section>

    <?php if (!empty($related)): ?>
        <section class="section">
            <div class="section-head">
                <h2>You May Also Like</h2>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $product): ?>
                    <?php require __DIR__ . '/partials/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
(function () {
    var thumbs = document.querySelectorAll('.gallery-thumb');
    var main = document.getElementById('main-product-image');
    thumbs.forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            if (main) { main.src = thumb.getAttribute('data-image'); }
            thumbs.forEach(function (t) { t.classList.remove('active'); });
            thumb.classList.add('active');
        });
    });
})();
</script>
