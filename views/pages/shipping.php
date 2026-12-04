<?php // FILE: /views/pages/shipping.php
// Shipping & Returns policy — static page rendered by PageController.
?>
<div class="container page-head">
    <h1>Shipping &amp; Returns</h1>
    <p class="page-head-sub">Delivery rates, times, and how returns work.</p>
</div>

<div class="container static-page">
    <section class="section">
        <h2>Shipping Rates</h2>
        <table class="info-table">
            <thead>
                <tr><th>Method</th><th>Fee</th><th>Delivery time</th></tr>
            </thead>
            <tbody>
                <tr><td>Standard Delivery</td><td><?php echo e(money(150)); ?></td><td>2–4 business days, nationwide</td></tr>
                <tr><td>Express Delivery</td><td><?php echo e(money(299)); ?></td><td>Next business day (Metro Cebu)</td></tr>
                <tr><td>Free Shipping</td><td>FREE</td><td>Any method, on orders over <?php echo e(money(2000)); ?> after discounts</td></tr>
            </tbody>
        </table>
        <p>Orders placed before 2:00 PM (PHT) on a business day ship the same day. You can track your order from <a href="<?php echo e(url('account/orders')); ?>">My Orders</a> once it is marked as shipped.</p>
    </section>

    <section class="section">
        <h2>Returns &amp; Exchanges — 14 Days</h2>
        <p>You may return unused, unopened products within 14 days of delivery for a full refund or an exchange. To start a return, <a href="<?php echo e(url('contact')); ?>">contact us</a> with your order number and the items you wish to return.</p>
        <ul class="values-list">
            <li><strong>Unused &amp; unopened:</strong> full refund to your original payment method, or a free exchange for another shade or product.</li>
            <li><strong>Damaged or faulty on arrival:</strong> send us a photo within 7 days and we will replace it or refund you — including return shipping.</li>
            <li><strong>Opened or used products:</strong> cannot be returned for hygiene reasons, unless faulty or damaged.</li>
            <li><strong>Sale items:</strong> can be exchanged, but not refunded.</li>
        </ul>
        <p>Refunds are processed within 5 business days of us receiving the returned items. Cash on Delivery refunds are issued via bank transfer or e-wallet.</p>
    </section>

    <section class="section">
        <h2>Order Changes &amp; Cancellations</h2>
        <p>You can cancel an order for free while it is still <em>Pending</em> — contact us with your order number as soon as possible. Once an order is marked <em>Processing</em> or <em>Shipped</em>, it can no longer be cancelled, but you can still return it under the policy above.</p>
    </section>
</div>
