<?php // FILE: /views/invoice.php
// Printable invoice. Standalone document — no site header/footer chrome.
// Variables from CheckoutController: $order, $orderItems.
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt <?php echo e($order['order_number']); ?> — <?php echo e(SITE_NAME); ?></title>
<style>
    body { font-family: Georgia, 'Times New Roman', serif; color: #2b2b2b; background: #fff; margin: 0; padding: 24px; }
    .invoice { max-width: 760px; margin: 0 auto; }
    .invoice-head { display: flex; justify-content: space-between; border-bottom: 3px solid #e8a2a8; padding-bottom: 16px; margin-bottom: 24px; }
    .invoice-head h1 { font-size: 28px; margin: 0; color: #2b2b2b; }
    .invoice-logo { height: 88px; width: auto; display: block; margin-bottom: 8px; }
    .invoice-head p { margin: 2px 0; color: #666; }
    .invoice-meta { text-align: right; }
    .invoice-meta p { margin: 2px 0; }
    h2 { font-size: 16px; text-transform: uppercase; letter-spacing: 1px; color: #b06a72; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0; }
    th, td { border-bottom: 1px solid #e5d9d9; padding: 10px 8px; text-align: left; }
    th { background: #fff8f3; }
    td.num, th.num { text-align: right; }
    .totals { width: 320px; margin-left: auto; }
    .totals td { border-bottom: 1px solid #e5d9d9; }
    .totals tr.grand td { font-weight: bold; font-size: 18px; border-top: 2px solid #e8a2a8; }
    .invoice-actions { margin-top: 24px; text-align: center; }
    .btn-print { display: inline-block; background: #2b2b2b; color: #fff; border: none; padding: 10px 22px; font-size: 15px; cursor: pointer; border-radius: 4px; }
    .invoice-foot { margin-top: 32px; font-size: 13px; color: #666; text-align: center; }
    @media print {
        body { padding: 0; }
        .invoice-actions { display: none; }
    }
</style>
</head>
<body>
<div class="invoice">
    <div class="invoice-head">
        <div>
            <img class="invoice-logo" src="<?php echo e(asset('public/img/logo-header.png')); ?>" alt="<?php echo e(SITE_NAME); ?> logo" width="240" height="176">
            <h1 class="sr-only"><?php echo e(SITE_NAME); ?></h1>
            <p>Clean beauty, made to glow</p>
            <p>Cebu City, Philippines</p>
        </div>
        <div class="invoice-meta">
            <h2>Receipt / Invoice</h2>
            <p>Receipt No. <strong><?php echo e($order['order_number']); ?></strong></p>
            <p><?php echo e(date('M j, Y', strtotime($order['created_at']))); ?></p>
            <p>Status: <?php echo e(ucfirst($order['status'])); ?></p>
        </div>
    </div>

    <h2>Bill / Ship To</h2>
    <p>
        <?php echo e($order['shipping_name']); ?><br>
        <?php echo e($order['shipping_address']); ?><br>
        <?php echo e($order['shipping_city']); ?> <?php echo e($order['shipping_postal']); ?><br>
        <?php echo e($order['shipping_phone']); ?>
    </p>
    <p>Payment: <?php echo $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card (demo)'; ?> — <?php echo e(ucfirst($order['payment_status'])); ?></p>

    <h2>Items</h2>
    <table>
        <thead>
            <tr><th>Product</th><th>Shade</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Amount</th></tr>
        </thead>
        <tbody>
            <?php foreach ($orderItems as $item): ?>
                <tr>
                    <td><?php echo e($item['product_name']); ?></td>
                    <td><?php echo e($item['variant_name'] ?? '—'); ?></td>
                    <td class="num"><?php echo e(money((float)$item['price'])); ?></td>
                    <td class="num"><?php echo e((int)$item['quantity']); ?></td>
                    <td class="num"><?php echo e(money((float)$item['price'] * (int)$item['quantity'])); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num"><?php echo e(money((float)$order['subtotal'])); ?></td></tr>
        <?php if ((float)$order['discount_amount'] > 0): ?>
            <tr><td>Discount</td><td class="num">−<?php echo e(money((float)$order['discount_amount'])); ?></td></tr>
        <?php endif; ?>
        <tr><td>Shipping</td><td class="num"><?php echo (float)$order['shipping_fee'] == 0 ? 'FREE' : e(money((float)$order['shipping_fee'])); ?></td></tr>
        <tr><td>Tax (12% VAT)</td><td class="num"><?php echo e(money((float)$order['tax_amount'])); ?></td></tr>
        <tr class="grand"><td>Total</td><td class="num"><?php echo e(money((float)$order['total'])); ?></td></tr>
    </table>

    <?php if (!empty($order['notes'])): ?>
        <p><strong>Order notes:</strong> <?php echo e($order['notes']); ?></p>
    <?php endif; ?>

    <div class="invoice-actions">
        <button type="button" class="btn-print" onclick="window.print()">Print Receipt</button>
        <p><a href="<?php echo e(url('order/success?id=' . (int)$order['id'])); ?>">← Back to order confirmation</a></p>
    </div>

    <p class="invoice-foot">Thank you for shopping with <?php echo e(SITE_NAME); ?>. For returns or exchanges, see our Shipping &amp; Returns policy within 14 days of delivery.</p>
</div>
</body>
</html>
