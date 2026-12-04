<?php // FILE: /views/home.php
// Home page: hero, featured categories, best sellers, new arrivals, newsletter.
// Variables from HomeController: $featured, $newArrivals, $bestSellers, $categories.
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="hero-eyebrow">Clean beauty, made to glow</p>
            <h1>Beauty that loves your skin back.</h1>
            <p class="hero-sub">Thoughtfully made makeup and skincare — cruelty-free, skin-first, and kind to your wallet. Free shipping on orders over <?php echo e(money(2000)); ?>.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?php echo e(url('shop')); ?>">Shop Bestsellers</a>
                <a class="btn btn-outline" href="<?php echo e(url('shop?sort=newest')); ?>">New Arrivals</a>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="hero-glow-circle"></div>
            <p class="hero-visual-text">GlowLab</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Shop by Category</h2>
            <a class="link-more" href="<?php echo e(url('shop')); ?>">View all →</a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="<?php echo e(url('shop?category=' . urlencode($category['slug']))); ?>">
                    <span class="category-card-initial"><?php echo e(mb_strtoupper(mb_substr($category['name'], 0, 1))); ?></span>
                    <span class="category-card-name"><?php echo e($category['name']); ?></span>
                    <span class="category-card-count"><?php echo e((int)$category['product_count']); ?> products</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Best Sellers</h2>
            <a class="link-more" href="<?php echo e(url('shop?sort=rating')); ?>">View all →</a>
        </div>
        <?php if (!empty($bestSellers)): ?>
            <div class="product-grid">
                <?php foreach ($bestSellers as $product): ?>
                    <?php require __DIR__ . '/partials/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-note">Our best sellers are on their way — please check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>New Arrivals</h2>
            <a class="link-more" href="<?php echo e(url('shop?sort=newest')); ?>">View all →</a>
        </div>
        <?php if (!empty($newArrivals)): ?>
            <div class="product-grid">
                <?php foreach ($newArrivals as $product): ?>
                    <?php require __DIR__ . '/partials/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-note">No new arrivals yet — please check back soon.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section newsletter-section">
    <div class="container newsletter-inner">
        <h2>Join the Glow List</h2>
        <p>Get 10% off your first order plus early access to new shades and members-only offers. No spam, ever.</p>
        <form method="post" action="<?php echo e(url('newsletter')); ?>" class="newsletter-form">
            <?php echo csrf_field(); ?>
            <label class="sr-only" for="newsletter-email">Email address</label>
            <input type="email" id="newsletter-email" name="email" placeholder="you@example.com" required maxlength="150">
            <button type="submit" class="btn btn-primary">Subscribe</button>
        </form>
        <p class="newsletter-note">Use code <strong>GLOW10</strong> for 10% off your first order.</p>
    </div>
</section>
