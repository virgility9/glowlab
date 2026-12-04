<?php // FILE: /views/pages/404.php
// Friendly 404 page. Controllers set $pageTitle before including this view.
?>
<div class="container">
    <div class="empty-state not-found">
        <p class="not-found-code">404</p>
        <h1>That shade is not in our collection.</h1>
        <p>The page you are looking for does not exist or has moved. Try one of these instead:</p>
        <div class="order-success-actions">
            <a class="btn btn-primary" href="<?php echo e(url('')); ?>">Back to Home</a>
            <a class="btn btn-outline" href="<?php echo e(url('shop')); ?>">Shop All Makeup</a>
            <a class="btn btn-outline" href="<?php echo e(url('contact')); ?>">Contact Us</a>
        </div>
    </div>
</div>
