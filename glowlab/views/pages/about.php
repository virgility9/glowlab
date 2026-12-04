<?php // FILE: /views/pages/about.php
// About GlowLab — static page rendered by PageController.
?>
<div class="container page-head">
    <h1>About <?php echo e(SITE_NAME); ?></h1>
    <p class="page-head-sub">Clean beauty, made to glow — from Cebu, with care.</p>
</div>

<div class="container static-page">
    <section class="section">
        <h2>Our Story</h2>
        <p><?php echo e(SITE_NAME); ?> began with a simple frustration: beautiful makeup that irritated skin, and gentle skincare that never quite delivered on colour. We set out to make products that do both — rich, wearable shades in formulas that respect your skin barrier.</p>
        <p>Every product we carry is cruelty-free, and every formula is tested on real people with real skin — oily, dry, sensitive, and everything in between — before it ever reaches our shelves.</p>
    </section>

    <section class="section">
        <h2>What We Stand For</h2>
        <ul class="values-list">
            <li><strong>Skin first.</strong> Makeup should never come at the cost of your skin. We favour breathable, non-comedogenic formulas.</li>
            <li><strong>Honest ingredients.</strong> Full ingredient lists on every product page — no hiding behind "fragrance".</li>
            <li><strong>Shades for everyone.</strong> Our shade ranges are built for Filipino skin tones first, not as an afterthought.</li>
            <li><strong>Fair prices.</strong> Great beauty should not need a luxury budget. Free shipping on orders over <?php echo e(money(2000)); ?>.</li>
        </ul>
    </section>

    <section class="section">
        <h2>Visit Us</h2>
        <p>We are an online-first shop based in Cebu City, Philippines, shipping nationwide. Questions about a shade or a formula? Our team answers every message personally.</p>
        <p>
            <a class="btn btn-primary" href="<?php echo e(url('contact')); ?>">Contact Us</a>
            <a class="btn btn-outline" href="<?php echo e(url('shop')); ?>">Shop the Collection</a>
        </p>
    </section>
</div>
