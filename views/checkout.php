<?php // FILE: /views/checkout.php
// Checkout: delivery address, shipping method, payment (COD / mock card),
// order summary. Card fields are format-validated only — card numbers are
// NEVER stored. Variables from CheckoutController: $form, $errors,
// $addresses, $totals, $cartItems, $user, $selectedAddressId.
$discountedSubtotal = $totals['discounted_subtotal'];
$taxAmount = $totals['tax_amount'];
?>
<div class="container page-head">
    <h1>Checkout</h1>
    <p class="page-head-sub">Almost there — review your order and choose how to pay.</p>
</div>

<div class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                <?php foreach ($errors as $field => $message): ?>
                    <li><?php echo e($message); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo e(url('checkout/place')); ?>" class="checkout-layout" id="checkout-form">
        <?php echo csrf_field(); ?>
        <div class="checkout-main">
            <?php if (!empty($addresses)): ?>
                <section class="checkout-section">
                    <h2>Saved Addresses</h2>
                    <div class="saved-addresses">
                        <?php foreach ($addresses as $addr): ?>
                            <a class="saved-address<?php echo (int)$addr['id'] === $selectedAddressId ? ' selected' : ''; ?>" href="<?php echo e(url('checkout?address_id=' . (int)$addr['id'])); ?>">
                                <strong><?php echo e($addr['full_name'] ?? $addr['name'] ?? ''); ?></strong><br>
                                <?php echo e($addr['address_line']); ?>, <?php echo e($addr['city'] ?? ''); ?> <?php echo e($addr['postal_code'] ?? ''); ?><br>
                                <?php echo e($addr['phone'] ?? ''); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="checkout-section">
                <h2>Delivery Address</h2>
                <div class="form-group">
                    <label for="co-name">Full name *</label>
                    <input type="text" id="co-name" name="name" value="<?php echo e($form['name']); ?>" required maxlength="100" autocomplete="name">
                    <?php if (!empty($errors['name'])): ?><p class="field-error"><?php echo e($errors['name']); ?></p><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="co-address">Street address *</label>
                    <input type="text" id="co-address" name="address" value="<?php echo e($form['address']); ?>" required maxlength="255" autocomplete="street-address" placeholder="House no., street, barangay">
                    <?php if (!empty($errors['address'])): ?><p class="field-error"><?php echo e($errors['address']); ?></p><?php endif; ?>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="co-city">City *</label>
                        <input type="text" id="co-city" name="city" value="<?php echo e($form['city']); ?>" required maxlength="100" autocomplete="address-level2">
                        <?php if (!empty($errors['city'])): ?><p class="field-error"><?php echo e($errors['city']); ?></p><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="co-postal">Postal code *</label>
                        <input type="text" id="co-postal" name="postal" value="<?php echo e($form['postal']); ?>" required maxlength="4" inputmode="numeric" autocomplete="postal-code" placeholder="6000">
                        <?php if (!empty($errors['postal'])): ?><p class="field-error"><?php echo e($errors['postal']); ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="co-phone">Phone *</label>
                    <input type="tel" id="co-phone" name="phone" value="<?php echo e($form['phone']); ?>" required maxlength="20" autocomplete="tel" placeholder="09xx xxx xxxx">
                    <?php if (!empty($errors['phone'])): ?><p class="field-error"><?php echo e($errors['phone']); ?></p><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="co-notes">Order notes (optional)</label>
                    <textarea id="co-notes" name="notes" rows="2" maxlength="500" placeholder="Delivery instructions, gift message…"><?php echo e($form['notes']); ?></textarea>
                </div>
                <?php if ($user !== null): ?>
                    <div class="form-group form-check">
                        <label><input type="checkbox" name="save_address" value="1" <?php echo !empty($form['save_address']) ? 'checked' : ''; ?>> Save this address to my address book</label>
                    </div>
                <?php endif; ?>
            </section>

            <section class="checkout-section">
                <h2>Shipping Method</h2>
                <label class="radio-card">
                    <input type="radio" name="shipping_method" value="standard" <?php echo $form['shipping_method'] === 'standard' ? 'checked' : ''; ?> data-shipping-fee="<?php echo e(GLOWLAB_SHIPPING_STANDARD); ?>">
                    <span><strong>Standard Delivery</strong> — <?php echo e(money(GLOWLAB_SHIPPING_STANDARD)); ?> · 2–4 business days</span>
                </label>
                <label class="radio-card">
                    <input type="radio" name="shipping_method" value="express" <?php echo $form['shipping_method'] === 'express' ? 'checked' : ''; ?> data-shipping-fee="<?php echo e(GLOWLAB_SHIPPING_EXPRESS); ?>">
                    <span><strong>Express Delivery</strong> — <?php echo e(money(GLOWLAB_SHIPPING_EXPRESS)); ?> · Next business day (Metro Cebu)</span>
                </label>
                <p class="form-note">Shipping is FREE on orders over <?php echo e(money($totals['free_shipping_threshold'])); ?> (after discounts).</p>
            </section>

            <section class="checkout-section">
                <h2>Payment Method</h2>
                <label class="radio-card">
                    <input type="radio" name="payment_method" value="cod" <?php echo $form['payment_method'] === 'cod' ? 'checked' : ''; ?> class="js-payment-method">
                    <span><strong>Cash on Delivery</strong> — pay in cash when your order arrives.</span>
                </label>
                <label class="radio-card">
                    <input type="radio" name="payment_method" value="card" <?php echo $form['payment_method'] === 'card' ? 'checked' : ''; ?> class="js-payment-method">
                    <span><strong>Card</strong> <span class="badge badge-demo">DEMO — no real payment is taken</span></span>
                </label>
                <div id="card-fields" class="card-fields" <?php echo $form['payment_method'] === 'card' ? '' : 'hidden'; ?>>
                    <p class="demo-note">Demo checkout only. Use a test number such as 4242 4242 4242 4242. Your card details are never stored.</p>
                    <div class="form-group">
                        <label for="co-card-name">Name on card *</label>
                        <input type="text" id="co-card-name" name="card_name" value="<?php echo e($form['card_name']); ?>" maxlength="100" autocomplete="cc-name">
                        <?php if (!empty($errors['card_name'])): ?><p class="field-error"><?php echo e($errors['card_name']); ?></p><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="co-card-number">Card number *</label>
                        <input type="text" id="co-card-number" name="card_number" value="<?php echo e($form['card_number']); ?>" maxlength="19" inputmode="numeric" autocomplete="cc-number" placeholder="4242 4242 4242 4242">
                        <?php if (!empty($errors['card_number'])): ?><p class="field-error"><?php echo e($errors['card_number']); ?></p><?php endif; ?>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="co-card-expiry">Expiry (MM/YY) *</label>
                            <input type="text" id="co-card-expiry" name="card_expiry" value="<?php echo e($form['card_expiry']); ?>" maxlength="5" inputmode="numeric" autocomplete="cc-exp" placeholder="12/28">
                            <?php if (!empty($errors['card_expiry'])): ?><p class="field-error"><?php echo e($errors['card_expiry']); ?></p><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="co-card-cvc">CVC *</label>
                            <input type="text" id="co-card-cvc" name="card_cvc" value="<?php echo e($form['card_cvc']); ?>" maxlength="4" inputmode="numeric" autocomplete="cc-csc" placeholder="123">
                            <?php if (!empty($errors['card_cvc'])): ?><p class="field-error"><?php echo e($errors['card_cvc']); ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="cart-summary checkout-summary">
            <h2>Order Summary</h2>
            <ul class="summary-items">
                <?php foreach ($cartItems as $item): ?>
                    <li>
                        <img src="<?php echo e(product_image_url($item['image'])); ?>" alt="" width="56" height="56" loading="lazy">
                        <span class="summary-item-name"><?php echo e($item['name']); ?><?php echo !empty($item['variant_name']) ? ' — ' . e($item['variant_name']) : ''; ?> × <?php echo e($item['quantity']); ?></span>
                        <span class="summary-item-price"><?php echo e(money($item['line_total'])); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="totals-list">
                <div><dt>Subtotal</dt><dd><?php echo e(money($totals['subtotal'])); ?></dd></div>
                <?php if ($totals['discount_amount'] > 0): ?>
                    <div><dt>Discount (<?php echo e($totals['discount_code']); ?>)</dt><dd>−<?php echo e(money($totals['discount_amount'])); ?></dd></div>
                <?php endif; ?>
                <div><dt>Shipping</dt><dd id="summary-shipping"><?php echo $totals['shipping_fee'] == 0 ? 'FREE' : e(money($totals['shipping_fee'])); ?></dd></div>
                <div><dt>Tax (12% VAT)</dt><dd><?php echo e(money($totals['tax_amount'])); ?></dd></div>
                <div class="totals-grand"><dt>Total</dt><dd id="summary-total"><?php echo e(money($totals['total'])); ?></dd></div>
            </dl>
            <button type="submit" class="btn btn-primary btn-block">Place Order</button>
            <p class="form-note">By placing this order you agree to our <a href="<?php echo e(url('shipping')); ?>">Shipping &amp; Returns</a> policy.</p>
        </aside>
    </form>
</div>

<script>
(function () {
    var freeThreshold = <?php echo json_encode($totals['free_shipping_threshold']); ?>;
    var discountedSubtotal = <?php echo json_encode($discountedSubtotal); ?>;
    var taxAmount = <?php echo json_encode($taxAmount); ?>;
    var shippingEl = document.getElementById('summary-shipping');
    var totalEl = document.getElementById('summary-total');
    function money(n) {
        return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    function updateTotals() {
        var checked = document.querySelector('input[name="shipping_method"]:checked');
        var fee = checked ? parseFloat(checked.getAttribute('data-shipping-fee')) : 150;
        if (discountedSubtotal >= freeThreshold) { fee = 0; }
        var total = discountedSubtotal + fee + taxAmount;
        if (shippingEl) { shippingEl.textContent = fee === 0 ? 'FREE' : money(fee); }
        if (totalEl) { totalEl.textContent = money(total); }
    }
    document.querySelectorAll('input[name="shipping_method"]').forEach(function (radio) {
        radio.addEventListener('change', updateTotals);
    });
    var cardFields = document.getElementById('card-fields');
    document.querySelectorAll('.js-payment-method').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (cardFields) { cardFields.hidden = document.querySelector('input[name="payment_method"]:checked').value !== 'card'; }
        });
    });
    updateTotals();
})();
</script>
