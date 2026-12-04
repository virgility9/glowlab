<?php // FILE: /includes/footer.php
// Shared page footer: links, newsletter signup, scripts.
?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-col footer-brand">
      <p class="footer-logo"><img src="<?php echo e(asset('public/img/logo-mark.png')); ?>" alt="" width="52" height="37"><span>Glow<span>Lab</span></span></p>
      <p>Clean, skin-loving makeup and skincare, made for everyday glow.</p>
      <p class="footer-payment">Cash on Delivery &middot; Card (demo) &middot; Free shipping over <?php echo e(money(2000)); ?></p>
    </div>
    <div class="footer-col">
      <h3>Shop</h3>
      <ul>
        <li><a href="<?php echo e(url('shop')); ?>">All Products</a></li>
        <li><a href="<?php echo e(url('shop?category=face')); ?>">Face</a></li>
        <li><a href="<?php echo e(url('shop?category=eyes')); ?>">Eyes</a></li>
        <li><a href="<?php echo e(url('shop?category=lips')); ?>">Lips</a></li>
        <li><a href="<?php echo e(url('shop?category=cheeks')); ?>">Cheeks</a></li>
        <li><a href="<?php echo e(url('shop?category=skincare')); ?>">Skincare</a></li>
        <li><a href="<?php echo e(url('shop?category=tools')); ?>">Tools</a></li>
        <li><a href="<?php echo e(url('wishlist')); ?>">Wishlist</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h3>Help</h3>
      <ul>
        <li><a href="<?php echo e(url('about')); ?>">About Us</a></li>
        <li><a href="<?php echo e(url('contact')); ?>">Contact</a></li>
        <li><a href="<?php echo e(url('faq')); ?>">FAQ</a></li>
        <li><a href="<?php echo e(url('shipping')); ?>">Shipping &amp; Returns</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h3>Contact</h3>
      <ul>
        <li>Cebu City, Philippines</li>
        <li><a href="mailto:hello@glowlab.ph">hello@glowlab.ph</a></li>
        <li>Mon&ndash;Sat, 9am&ndash;6pm</li>
      </ul>
    </div>
    <div class="footer-col">
      <h3>Stay glowing</h3>
      <p>Get 10% off your first order when you join our newsletter.</p>
      <form action="<?php echo e(url('newsletter')); ?>" method="post" class="newsletter-form">
        <?php echo csrf_field(); ?>
        <label for="footer-newsletter-email" class="sr-only">Email address</label>
        <input type="email" id="footer-newsletter-email" name="email" placeholder="Your email address" required>
        <button type="submit" class="btn btn-primary">Subscribe</button>
      </form>
    </div>
  </div>
  <div class="footer-bottom">
    <p>&copy; 2026 <?php echo e(SITE_NAME); ?>. All rights reserved. &middot; <a href="<?php echo e(url('shipping')); ?>">Shipping &amp; Returns</a> &middot; <a href="<?php echo e(url('faq')); ?>">FAQ</a> &middot; Demo store &mdash; no real payments are processed.</p>
  </div>
</footer>
<script src="<?php echo e(asset('public/js/app.js')); ?>"></script>
</body>
</html>
