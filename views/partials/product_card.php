<?php // FILE: /views/partials/product_card.php
// Expects $product: id, slug, name, brand_name, price, sale_price, image,
// avg_rating, review_count, is_new, stock. Used by home, shop, product
// (related), wishlist and search results.
$cardPrice = productEffectivePrice($product);
$cardOnSale = productIsOnSale($product);
$cardRating = (float)($product['avg_rating'] ?? 0);
$cardStars = (int)round($cardRating);
$cardStock = (int)($product['stock'] ?? 0);
?>
<article class="product-card">
    <a class="product-card-image" href="<?php echo e(url('product?id=' . (int)$product['id'])); ?>">
        <img src="<?php echo e(product_image_url($product['image'] ?? '')); ?>" alt="<?php echo e($product['name']); ?>" width="600" height="600" loading="lazy">
        <?php if ($cardOnSale): ?>
            <span class="badge badge-sale">Sale</span>
        <?php endif; ?>
        <?php if (!empty($product['is_new'])): ?>
            <span class="badge badge-new">New</span>
        <?php endif; ?>
        <?php if ($cardStock <= 0): ?>
            <span class="badge badge-out">Out of Stock</span>
        <?php endif; ?>
    </a>
    <div class="product-card-body">
        <p class="product-card-brand"><?php echo e($product['brand_name'] ?? ''); ?></p>
        <h3 class="product-card-name">
            <a href="<?php echo e(url('product?id=' . (int)$product['id'])); ?>"><?php echo e($product['name']); ?></a>
        </h3>
        <p class="product-card-rating" aria-label="Rated <?php echo e(number_format($cardRating, 1)); ?> out of 5">
            <?php for ($s = 1; $s <= 5; $s++): ?>
                <span class="star<?php echo $s <= $cardStars ? ' filled' : ''; ?>">★</span>
            <?php endfor; ?>
            <span class="rating-count">(<?php echo e((int)($product['review_count'] ?? 0)); ?>)</span>
        </p>
        <p class="product-card-price">
            <?php if ($cardOnSale): ?>
                <span class="price-sale"><?php echo e(money($cardPrice)); ?></span>
                <span class="price-original"><?php echo e(money((float)$product['price'])); ?></span>
            <?php else: ?>
                <span class="price-regular"><?php echo e(money($cardPrice)); ?></span>
            <?php endif; ?>
        </p>
        <div class="product-card-actions">
            <?php if ($cardStock > 0): ?>
                <form method="post" action="<?php echo e(url('cart/add')); ?>" class="js-add-to-cart-form">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo e((int)$product['id']); ?>">
                    <input type="hidden" name="qty" value="1">
                    <button type="submit" class="btn btn-primary btn-block js-add-to-cart" data-product-id="<?php echo e((int)$product['id']); ?>">Add to Bag</button>
                </form>
            <?php else: ?>
                <button type="button" class="btn btn-outline btn-block" disabled>Out of Stock</button>
            <?php endif; ?>
            <form method="post" action="<?php echo e(url('wishlist/toggle')); ?>" class="js-wishlist-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo e((int)$product['id']); ?>">
                <input type="hidden" name="ajax" value="1">
                <button type="submit" class="btn btn-icon js-wishlist-toggle" data-product-id="<?php echo e((int)$product['id']); ?>" aria-label="Toggle wishlist for <?php echo e($product['name']); ?>" title="Add to wishlist">♥</button>
            </form>
        </div>
    </div>
</article>
