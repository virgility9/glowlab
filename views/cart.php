<?php // FILE: /views/cart.php
// Shopping bag: line items, quantity update, remove, discount code, totals.
// Variables from CartController: $cartItems, $totals, $isEmpty.
?>
<div class="container page-head">
    <h1>Your Bag</h1>
    <p class="page-head-sub"><?php echo e($totals['item_count']); ?> item<?php echo $totals['item_count'] === 1 ? '' : 's'; ?></p>
</div>

<div class="container">
    <?php if ($isEmpty): ?>
        <div class="empty-state">
            <h2>Your bag is empty</h2>
            <p>Browse our best sellers and find your new favourite.</p>
            <a class="btn btn-primary" href="<?php echo e(url('shop')); ?>">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($cartItems as $item): ?>
                    <article class="cart-item" data-cart-key="<?php echo e($item['key']); ?>">
                        <a href="<?php echo e(url('product?id=' . $item['product_id'])); ?>" class="cart-item-image">
                            <img src="<?php echo e(product_image_url($item['image'])); ?>" alt="<?php echo e($item['name']); ?>" width="96" height="96" loading="lazy">
                        </a>
                        <div class="cart-item-details">
                            <h3><a href="<?php echo e(url('product?id=' . $item['product_id'])); ?>"><?php echo e($item['name']); ?></a></h3>
                            <p class="cart-item-brand"><?php echo e($item['brand_name']); ?></p>
                            <?php if (!empty($item['variant_name'])): ?>
                                <p class="cart-item-variant">
                                    Shade: <?php echo e($item['variant_name']); ?>
                                    <?php if (!empty($item['hex_code'])): ?>
                                        <span class="swatch-dot" style="background-color: <?php echo e($item['hex_code']); ?>;"></span>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                            <p class="cart-item-price"><?php echo e(money($item['price'])); ?> each</p>
                            <?php if ($item['stock'] <= 5 && $item['stock'] > 0): ?>
                                <p class="stock-badge low-stock">Only <?php echo e($item['stock']); ?> left</p>
                            <?php endif; ?>
                        </div>
                        <form method="post" action="<?php echo e(url('cart/update')); ?>" class="cart-item-qty js-cart-update-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo e($item['product_id']); ?>">
                            <input type="hidden" name="variant_id" value="<?php echo e($item['variant_id'] ?? 0); ?>">
                            <label class="qty-stepper">
                                <span class="sr-only">Quantity for <?php echo e($item['name']); ?></span>
                                <button type="button" class="qty-btn js-qty-minus" aria-label="Decrease quantity">−</button>
                                <input type="number" name="qty" value="<?php echo e($item['quantity']); ?>" min="1" max="<?php echo e(max(1, $item['stock'])); ?>" class="js-qty-input js-cart-qty">
                                <button type="button" class="qty-btn js-qty-plus" aria-label="Increase quantity">+</button>
                            </label>
                            <button type="submit" class="btn btn-outline btn-small">Update</button>
                        </form>
                        <p class="cart-item-total"><?php echo e(money($item['line_total'])); ?></p>
                        <form method="post" action="<?php echo e(url('cart/remove')); ?>" class="cart-item-remove js-cart-remove-form">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo e($item['product_id']); ?>">
                            <input type="hidden" name="variant_id" value="<?php echo e($item['variant_id'] ?? 0); ?>">
                            <input type="hidden" name="ajax" value="1">
                            <button type="submit" class="btn btn-link js-cart-remove" aria-label="Remove <?php echo e($item['name']); ?> from bag">Remove ✕</button>
                        </form>
                    </article>
                <?php endforeach; ?>
                <p><a href="<?php echo e(url('shop')); ?>">← Continue shopping</a></p>
            </div>

            <aside class="cart-summary">
                <h2>Order Summary</h2>
                <form method="post" action="<?php echo e(url('cart')); ?>" class="discount-form">
                    <?php echo csrf_field(); ?>
                    <?php if (!empty($totals['discount_code'])): ?>
                        <input type="hidden" name="action" value="remove_discount">
                        <p class="discount-applied">Code <strong><?php echo e($totals['discount_code']); ?></strong> applied — you save <?php echo e(money($totals['discount_amount'])); ?>.</p>
                        <button type="submit" class="btn btn-outline btn-small">Remove Code</button>
                    <?php else: ?>
                        <input type="hidden" name="action" value="apply_discount">
                        <label for="discount_code">Discount code</label>
                        <div class="discount-row">
                            <input type="text" id="discount_code" name="discount_code" placeholder="e.g. GLOW10" maxlength="30">
                            <button type="submit" class="btn btn-outline">Apply</button>
                        </div>
                        <p class="form-note">Try GLOW10 for 10% off, or WELCOME15 for 15% off orders over <?php echo e(money(500)); ?>.</p>
                    <?php endif; ?>
                </form>
                <dl class="totals-list">
                    <div><dt>Subtotal</dt><dd id="cart-subtotal"><?php echo e(money($totals['subtotal'])); ?></dd></div>
                    <?php if ($totals['discount_amount'] > 0): ?>
                        <div><dt>Discount (<?php echo e($totals['discount_code']); ?>)</dt><dd id="cart-discount">−<?php echo e(money($totals['discount_amount'])); ?></dd></div>
                    <?php endif; ?>
                    <div><dt>Shipping (Standard)</dt><dd id="cart-shipping"><?php echo $totals['shipping_fee'] == 0 ? 'FREE' : e(money($totals['shipping_fee'])); ?></dd></div>
                    <div><dt>Tax (12% VAT)</dt><dd id="cart-tax"><?php echo e(money($totals['tax_amount'])); ?></dd></div>
                    <div class="totals-grand"><dt>Total</dt><dd id="cart-total"><?php echo e(money($totals['total'])); ?></dd></div>
                </dl>
                <?php if (!$totals['qualifies_free_shipping'] && $totals['discounted_subtotal'] > 0): ?>
                    <p class="form-note">Add <?php echo e(money($totals['free_shipping_threshold'] - $totals['discounted_subtotal'])); ?> more for FREE shipping.</p>
                <?php endif; ?>
                <a class="btn btn-primary btn-block" href="<?php echo e(url('checkout')); ?>">Proceed to Checkout</a>
                <p class="form-note">Secure checkout · Cash on Delivery and card accepted</p>
            </aside>
        </div>
    <?php endif; ?>
</div>
