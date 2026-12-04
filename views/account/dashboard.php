<?php // FILE: /views/account/dashboard.php ?>
<?php
// Account dashboard. Variables set by AccountController: $user (array),
// $orderCount (int), $totalSpent (float), $recentOrders (array),
// $addressCount (int), $wishlistCount (int), $defaultAddress (?array).
$user = $user ?? [];
$orderCount = $orderCount ?? 0;
$totalSpent = $totalSpent ?? 0.0;
$recentOrders = $recentOrders ?? [];
$addressCount = $addressCount ?? 0;
$wishlistCount = $wishlistCount ?? 0;
$defaultAddress = $defaultAddress ?? null;
?>
<div class="container account-page">
    <h1 class="page-title">Hello, <?php echo e($user['name'] ?? 'Glow lover'); ?></h1>
    <p class="page-subtitle">Welcome to your GlowLab account. Manage your orders, addresses and profile here.</p>

    <div class="account-layout">
        <aside class="account-nav card">
            <nav aria-label="Account navigation">
                <a href="<?php echo e(url('account')); ?>" class="account-nav-link is-active">Dashboard</a>
                <a href="<?php echo e(url('account/orders')); ?>" class="account-nav-link">My Orders</a>
                <a href="<?php echo e(url('account/addresses')); ?>" class="account-nav-link">My Addresses</a>
                <a href="<?php echo e(url('account/profile')); ?>" class="account-nav-link">Edit Profile</a>
                <a href="<?php echo e(url('account/password')); ?>" class="account-nav-link">Change Password</a>
                <a href="<?php echo e(url('wishlist')); ?>" class="account-nav-link">My Wishlist</a>
                <a href="<?php echo e(url('shop')); ?>" class="account-nav-link">Continue Shopping</a>
            </nav>
        </aside>

        <div class="account-content">
            <div class="stat-grid">
                <div class="stat-card card">
                    <span class="stat-value"><?php echo (int)$orderCount; ?></span>
                    <span class="stat-label">Orders placed</span>
                </div>
                <div class="stat-card card">
                    <span class="stat-value"><?php echo e(money($totalSpent)); ?></span>
                    <span class="stat-label">Total spent</span>
                </div>
                <div class="stat-card card">
                    <span class="stat-value"><?php echo (int)$wishlistCount; ?></span>
                    <span class="stat-label">Wishlist items</span>
                </div>
                <div class="stat-card card">
                    <span class="stat-value"><?php echo (int)$addressCount; ?></span>
                    <span class="stat-label">Saved addresses</span>
                </div>
            </div>

            <section class="card account-section">
                <h2>Recent Orders</h2>
                <?php if (empty($recentOrders)): ?>
                    <p>You have not placed any orders yet.</p>
                    <p><a href="<?php echo e(url('shop')); ?>" class="btn btn-primary">Start Shopping</a></p>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $recentOrder): ?>
                                <tr>
                                    <td><?php echo e($recentOrder['order_number']); ?></td>
                                    <td><?php echo e(date('M d, Y', strtotime((string)$recentOrder['created_at']))); ?></td>
                                    <td><span class="badge badge-status-<?php echo e($recentOrder['status']); ?>"><?php echo e(ucfirst((string)$recentOrder['status'])); ?></span></td>
                                    <td><?php echo e(money((float)$recentOrder['total'])); ?></td>
                                    <td><a href="<?php echo e(url('account/order?id=' . (int)$recentOrder['id'])); ?>" class="btn btn-sm btn-outline">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p><a href="<?php echo e(url('account/orders')); ?>">View all orders &rarr;</a></p>
                <?php endif; ?>
            </section>

            <section class="card account-section">
                <h2>Default Delivery Address</h2>
                <?php if ($defaultAddress === null): ?>
                    <p>No address saved yet. Add one to speed up checkout.</p>
                    <p><a href="<?php echo e(url('account/addresses')); ?>" class="btn btn-outline">Add an Address</a></p>
                <?php else: ?>
                    <address class="address-block">
                        <strong><?php echo e($defaultAddress['full_name']); ?></strong><br>
                        <?php echo e($defaultAddress['address_line']); ?><br>
                        <?php echo e($defaultAddress['city']); ?>, <?php echo e($defaultAddress['postal_code']); ?><br>
                        <?php echo e($defaultAddress['phone']); ?>
                    </address>
                    <p><a href="<?php echo e(url('account/addresses')); ?>">Manage addresses &rarr;</a></p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
