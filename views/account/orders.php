<?php // FILE: /views/account/orders.php ?>
<?php
// Order history list. Variables set by AccountController: $orders (array).
$orders = $orders ?? [];
?>
<div class="container account-page">
    <h1 class="page-title">My Orders</h1>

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
            <div class="card account-section">
                <?php if (empty($orders)): ?>
                    <p>You have not placed any orders yet.</p>
                    <p><a href="<?php echo e(url('shop')); ?>" class="btn btn-primary">Start Shopping</a></p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Date</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $orderRow): ?>
                                <tr>
                                    <td><?php echo e($orderRow['order_number']); ?></td>
                                    <td><?php echo e(date('M d, Y', strtotime((string)$orderRow['created_at']))); ?></td>
                                    <td><?php echo $orderRow['payment_method'] === 'card' ? 'Card (Demo)' : 'Cash on Delivery'; ?></td>
                                    <td><span class="badge badge-status-<?php echo e($orderRow['status']); ?>"><?php echo e(ucfirst((string)$orderRow['status'])); ?></span></td>
                                    <td><?php echo e(money((float)$orderRow['total'])); ?></td>
                                    <td>
                                        <a href="<?php echo e(url('account/order?id=' . (int)$orderRow['id'])); ?>" class="btn btn-sm btn-outline">View Details</a>
                                        <a href="<?php echo e(url('invoice?id=' . (int)$orderRow['id'])); ?>" class="btn btn-sm btn-outline">Invoice</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
