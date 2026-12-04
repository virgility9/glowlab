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
        <div class="hero-visual">
            <img src="<?php echo e(asset('public/img/hero.jpg')); ?>" alt="Woman with glowing makeup beside GlowLab cosmetics" width="640" height="420" loading="eager">
        </div>
    </div>
</section>

<section class="trust-strip">
    <div class="container trust-strip-inner">
        <div class="trust-item">Cruelty-free, always</div>
        <div class="trust-item">Skin-first formulas</div>
        <div class="trust-item">Free shipping over <?php echo e(money(2000)); ?></div>
        <div class="trust-item">Cash on Delivery available</div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Shop by Category</h2>
            <a class="link-more" href="<?php echo e(url('shop')); ?>">View all →</a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $category):
                $catSlug = (string)($category['slug'] ?? '');
                $catPhoto = 'public/img/categories/' . $catSlug . '.jpg';
                $catPhotoPath = __DIR__ . '/../' . $catPhoto;
                if (!is_file($catPhotoPath)) {
                    $catPhoto = 'public/img/placeholder.svg';
                }
            ?>
                <a class="category-card cat-<?php echo e($catSlug); ?>" href="<?php echo e(url('shop?category=' . urlencode($catSlug))); ?>">
                    <span class="category-card-photo"><img src="<?php echo e(asset($catPhoto)); ?>" alt="<?php echo e($category['name']); ?> products" loading="lazy"></span>
                    <span class="category-card-name"><?php echo e($category['name']); ?></span>
                    <span class="category-card-count"><?php echo e((int)$category['product_count']); ?> products</span>
                    <span class="category-card-cta">Shop now →</span>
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

<section class="section love-section">
    <div class="container">
        <div class="section-head">
            <h2>Why Women Love GlowLab</h2>
        </div>
        <div class="testimonial-grid">
            <blockquote class="testimonial-card">
                <p class="testimonial-stars" aria-label="5 out of 5 stars">★★★★★</p>
                <p class="testimonial-quote">&ldquo;My skin finally loves my makeup. The lipstick stays put all day and never feels dry.&rdquo;</p>
                <p class="testimonial-name">Maria <span class="testimonial-verified">&middot; Verified buyer</span></p>
            </blockquote>
            <blockquote class="testimonial-card">
                <p class="testimonial-stars" aria-label="5 out of 5 stars">★★★★★</p>
                <p class="testimonial-quote">&ldquo;The shades are made for real Filipina skin tones. I found my everyday glow in one order.&rdquo;</p>
                <p class="testimonial-name">Angel <span class="testimonial-verified">&middot; Verified buyer</span></p>
            </blockquote>
            <blockquote class="testimonial-card">
                <p class="testimonial-stars" aria-label="5 out of 5 stars">★★★★★</p>
                <p class="testimonial-quote">&ldquo;Gentle on my sensitive skin, pretty on my shelf, and the delivery was so fast.&rdquo;</p>
                <p class="testimonial-name">Bea <span class="testimonial-verified">&middot; Verified buyer</span></p>
            </blockquote>
        </div>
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
