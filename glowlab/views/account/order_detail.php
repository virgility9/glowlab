<?php // FILE: /views/account/order_detail.php ?>
<?php
// Single order detail (owner only). Variables set by AccountController:
// $order (array), $orderItems (array of order_items rows, each with
// product_image and product_slug when the product still exists).
$order = $order ?? [];
$orderItems = $orderItems ?? [];
?>
<div class="container account-page">
    <h1 class="page-title">Order <?php echo e($order['order_number'] ?? ''); ?></h1>
    <p class="page-subtitle">
        Placed on <?php echo e(date('F d, Y \a\t h:i A', strtotime((string)($order['created_at'] ?? 'now')))); ?>
        &middot; <span class="badge badge-status-<?php echo e($order['status'] ?? 'pending'); ?>"><?php echo e(ucfirst((string)($order['status'] ?? 'pending'))); ?></span>
    </p>

    <div class="account-layout">
        <aside class="account-nav card">
            <nav aria-label="Account navigation">
                <a href="<?php echo e(url('account')); ?>" class="account-nav-link">Dashboard</a>
                <a href="<?php echo e(url('account/orders')); ?>" class="account-nav-link is-active">My Orders</a>
                <a href="<?php echo e(url('account/addresses')); ?>" class="account-nav-link">My Addresses</a>
                <a href="<?php echo e(url('account/profile')); ?>" class="account-nav-link">Edit Profile</a>
                <a href="<?php echo e(url('account/password')); ?>" class="account-nav-link">Change Password</a>
                <a href="<?php echo e(url('wishlist')); ?>" class="account-nav-link">My Wishlist</a>
                <a href="<?php echo e(url('shop')); ?>" class="account-nav-link">Continue Shopping</a>
            </nav>
        </aside>

        <div class="account-content">
            <section class="card account-section">
                <h2>Items</h2>
                <?php if (empty($orderItems)): ?>
                    <p>No items were found for this order.</p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Shade / Variant</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderItems as $item): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($item['product_slug'])): ?>
                                            <a href="<?php echo e(url('product?id=' . (int)$item['product_id'])); ?>"><?php echo e($item['product_name']); ?></a>
                                        <?php else: ?>
                                            <?php echo e($item['product_name']); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo e($item['variant_name'] ?? '—'); ?></td>
                                    <td><?php echo e(money((float)$item['price'])); ?></td>
                                    <td><?php echo (int)$item['quantity']; ?></td>
                                    <td><?php echo e(money((float)$item['price'] * (int)$item['quantity'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <table class="table totals-table">
                    <tbody>
                        <tr>
                            <th>Subtotal</th>
                            <td><?php echo e(money((float)($order['subtotal'] ?? 0))); ?></td>
                        </tr>
                        <?php if ((float)($order['discount_amount'] ?? 0) > 0): ?>
                            <tr>
                                <th>Discount<?php echo !empty($order['discount_code']) ? ' (' . e($order['discount_code']) . ')' : ''; ?></th>
                                <td>&minus;<?php echo e(money((float)$order['discount_amount'])); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Shipping</th>
                            <td><?php echo e(money((float)($order['shipping_fee'] ?? 0))); ?></td>
                        </tr>
                        <tr>
                            <th>Tax</th>
                            <td><?php echo e(money((float)($order['tax_amount'] ?? 0))); ?></td>
                        </tr>
                        <tr class="totals-grand">
                            <th>Total</th>
                            <td><?php echo e(money((float)($order['total'] ?? 0))); ?></td>
                        </tr>
                    </tbody>
                </table>
            </section>

            <section class="card account-section">
                <h2>Delivery &amp; Payment</h2>
                <div class="order-meta-grid">
                    <div>
                        <h3>Ship to</h3>
                        <address class="address-block">
                            <strong><?php echo e($order['shipping_name'] ?? ''); ?></strong><br>
                            <?php echo e($order['shipping_address'] ?? ''); ?><br>
                            <?php echo e($order['shipping_city'] ?? ''); ?>, <?php echo e($order['shipping_postal'] ?? ''); ?><br>
                            <?php echo e($order['shipping_phone'] ?? ''); ?>
                        </address>
                    </div>
                    <div>
                        <h3>Payment</h3>
                        <p>
                            <?php echo ($order['payment_method'] ?? 'cod') === 'card' ? 'Card (Demo)' : 'Cash on Delivery'; ?>
                            &middot; <?php echo e(ucfirst((string)($order['payment_status'] ?? 'pending'))); ?>
                        </p>
                        <?php if (!empty($order['notes'])): ?>
                            <h3>Order notes</h3>
                            <p><?php echo e($order['notes']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <p>
                    <a href="<?php echo e(url('invoice?id=' . (int)($order['id'] ?? 0))); ?>" class="btn btn-primary">View Printable Invoice</a>
                    <a href="<?php echo e(url('account/orders')); ?>" class="btn btn-outline">Back to My Orders</a>
                </p>
            </section>
        </div>
    </div>
</div>
