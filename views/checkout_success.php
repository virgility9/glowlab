<?php // FILE: /views/checkout_success.php
// Order confirmation page. Variables from CheckoutController:
// $order, $orderItems.
?>
<div class="container">
    <div class="order-success">
        <span class="success-check" aria-hidden="true">✓</span>
        <h1>Thank you! Your order is confirmed.</h1>
        <p>Order number: <strong><?php echo e($order['order_number']); ?></strong></p>
        <p>We have received your order and will prepare it right away. A confirmation has been saved to your account<?php echo $order['payment_method'] === 'cod' ? ' — please prepare ' . e(money((float)$order['total'])) . ' in cash for delivery' : ''; ?>.</p>

        <div class="order-summary-box">
            <h2>Order Summary</h2>
            <dl class="totals-list">
                <div><dt>Order number</dt><dd><?php echo e($order['order_number']); ?></dd></div>
                <div><dt>Placed on</dt><dd><?php echo e(date('M j, Y g:i A', strtotime($order['created_at']))); ?></dd></div>
                <div><dt>Payment</dt><dd><?php echo $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card (demo)'; ?> — <?php echo e(ucfirst($order['payment_status'])); ?></dd></div>
                <div><dt>Deliver to</dt><dd><?php echo e($order['shipping_name']); ?>, <?php echo e($order['shipping_address']); ?>, <?php echo e($order['shipping_city']); ?> <?php echo e($order['shipping_postal']); ?></dd></div>
            </dl>
            <ul class="summary-items">
                <?php foreach ($orderItems as $item): ?>
                    <li>
                        <span class="summary-item-name"><?php echo e($item['product_name']); ?><?php echo !empty($item['variant_name']) ? ' — ' . e($item['variant_name']) : ''; ?> × <?php echo e((int)$item['quantity']); ?></span>
                        <span class="summary-item-price"><?php echo e(money((float)$item['price'] * (int)$item['quantity'])); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="totals-list">
                <div><dt>Subtotal</dt><dd><?php echo e(money((float)$order['subtotal'])); ?></dd></div>
                <?php if ((float)$order['discount_amount'] > 0): ?>
                    <div><dt>Discount</dt><dd>−<?php echo e(money((float)$order['discount_amount'])); ?></dd></div>
                <?php endif; ?>
                <div><dt>Shipping</dt><dd><?php echo (float)$order['shipping_fee'] == 0 ? 'FREE' : e(money((float)$order['shipping_fee'])); ?></dd></div>
                <div><dt>Tax (12% VAT)</dt><dd><?php echo e(money((float)$order['tax_amount'])); ?></dd></div>
                <div class="totals-grand"><dt>Total</dt><dd><?php echo e(money((float)$order['total'])); ?></dd></div>
            </dl>
        </div>

        <div class="order-success-actions">
            <a class="btn btn-primary" href="<?php echo e(url('invoice?id=' . (int)$order['id'])); ?>" target="_blank" rel="noopener">View / Print Receipt</a>
            <a class="btn btn-outline" href="<?php echo e(url('account/orders')); ?>">Track My Orders</a>
            <a class="btn btn-outline" href="<?php echo e(url('shop')); ?>">Continue Shopping</a>
        </div>
    </div>
</div>
