<?php // FILE: /views/admin/order_detail.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Order <?php echo e($order['order_number']); ?></h1>
        <a class="btn btn-ghost" href="<?php echo url('admin/orders'); ?>">&larr; Back to orders</a>
    </div>

    <div class="admin-grid-2">
        <div class="panel">
            <h2>Items</h2>
            <table class="table">
                <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Line total</th></tr></thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td>
                                <?php echo e($item['product_name']); ?>
                                <?php if (!empty($item['variant_name'])): ?><br><span class="muted small">Shade: <?php echo e($item['variant_name']); ?></span><?php endif; ?>
                            </td>
                            <td><?php echo money($item['price']); ?></td>
                            <td><?php echo (int)$item['quantity']; ?></td>
                            <td><?php echo money($item['price'] * $item['quantity']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <dl class="totals-list">
                <div><dt>Subtotal</dt><dd><?php echo money($order['subtotal']); ?></dd></div>
                <?php if ((float)$order['discount_amount'] > 0): ?><div><dt>Discount</dt><dd>&minus;<?php echo money($order['discount_amount']); ?></dd></div><?php endif; ?>
                <div><dt>Shipping</dt><dd><?php echo money($order['shipping_fee']); ?></dd></div>
                <div><dt>Tax</dt><dd><?php echo money($order['tax_amount']); ?></dd></div>
                <div class="total-row"><dt>Total</dt><dd><?php echo money($order['total']); ?></dd></div>
            </dl>
            <p class="muted small">Payment: <?php echo $order['payment_method'] === 'card' ? 'Card (demo — no real charge)' : 'Cash on Delivery'; ?> &middot; <?php echo e(ucfirst($order['payment_status'] ?? 'unpaid')); ?></p>
        </div>

        <div>
            <div class="panel">
                <h2>Status</h2>
                <p>Current status: <span class="badge badge-status-<?php echo e($order['status']); ?>"><?php echo e(ucfirst($order['status'])); ?></span></p>
                <?php if (!empty($statusError)): ?>
                    <div class="alert alert-error" role="alert"><?php echo e($statusError); ?></div>
                <?php endif; ?>
                <form method="post" action="<?php echo url('admin/order?id=' . (int)$order['id']); ?>" class="form">
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="order-status">Update status</label>
                        <select id="order-status" name="status">
                            <?php foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                                <option value="<?php echo $value; ?>" <?php echo $order['status'] === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <p class="muted small">Cancelling an order restocks every item in it. Re-activating a cancelled order deducts the stock again.</p>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </form>
            </div>

            <div class="panel">
                <h2>Customer &amp; Shipping</h2>
                <p>
                    <strong><?php echo e($order['shipping_name']); ?></strong><br>
                    <?php echo e($order['customer_email'] ?? 'Guest checkout'); ?><br>
                    <?php echo e($order['shipping_address']); ?><br>
                    <?php echo e($order['shipping_city']); ?> <?php echo e($order['shipping_postal']); ?><br>
                    <?php echo e($order['shipping_phone']); ?>
                </p>
                <?php if (!empty($order['notes'])): ?>
                    <p><strong>Order notes:</strong><br><?php echo e($order['notes']); ?></p>
                <?php endif; ?>
                <p class="muted small">Placed <?php echo e(date('d M Y, h:i A', strtotime($order['created_at']))); ?></p>
                <p><a class="btn btn-small" href="<?php echo url('invoice?id=' . (int)$order['id']); ?>" target="_blank" rel="noopener">Print invoice</a></p>
            </div>
        </div>
    </div>
</section>
