<?php // FILE: /views/admin/dashboard.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<?php
$totalSales = $totalSales ?? 0;
$totalOrders = $totalOrders ?? 0;
$salesToday = $salesToday ?? 0;
$ordersToday = $ordersToday ?? 0;
$totalCustomers = $totalCustomers ?? 0;
$totalProducts = $totalProducts ?? 0;
$pendingReviews = $pendingReviews ?? 0;
$unreadMessages = $unreadMessages ?? 0;
$chartData = $chartData ?? [];
$chartMax = $chartMax ?? 1.0;
$topProducts = $topProducts ?? [];
$lowStock = $lowStock ?? [];
$recentOrders = $recentOrders ?? [];
?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Dashboard</h1>
        <p class="muted">Today is <?php echo e(date('l, F j, Y')); ?>.</p>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-label">Total Sales</span>
            <span class="stat-value"><?php echo money($totalSales); ?></span>
            <span class="stat-sub"><?php echo (int)$totalOrders; ?> orders all time</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Sales Today</span>
            <span class="stat-value"><?php echo money($salesToday); ?></span>
            <span class="stat-sub"><?php echo (int)$ordersToday; ?> orders today</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Customers</span>
            <span class="stat-value"><?php echo (int)$totalCustomers; ?></span>
            <span class="stat-sub"><?php echo (int)$totalProducts; ?> products listed</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Needs Attention</span>
            <span class="stat-value"><?php echo (int)$pendingReviews + (int)$unreadMessages; ?></span>
            <span class="stat-sub"><?php echo (int)$pendingReviews; ?> pending reviews &middot; <?php echo (int)$unreadMessages; ?> unread messages</span>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="panel">
            <h2>Sales — Last 7 Days</h2>
            <div class="chart" role="img" aria-label="Bar chart of sales for the last 7 days">
                <?php foreach ($chartData as $bar): ?>
                    <?php $height = $chartMax > 0 ? max(4, round(($bar['sales'] / $chartMax) * 100)) : 4; ?>
                    <div class="chart-bar-wrap" title="<?php echo e($bar['label']); ?> — <?php echo money($bar['sales']); ?> (<?php echo (int)$bar['orders']; ?> orders)">
                        <div class="chart-bar" style="height: <?php echo (int)$height; ?>%;"></div>
                        <span class="chart-value"><?php echo money($bar['sales']); ?></span>
                        <span class="chart-label"><?php echo e(date('D', strtotime($bar['day']))); ?><br><?php echo e(date('d M', strtotime($bar['day']))); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="muted small">Hover a bar to see the exact sales and order count for that day.</p>
        </div>

        <div class="panel">
            <h2>Top Products</h2>
            <?php if (empty($topProducts)): ?>
                <p class="muted">No sales yet. Top products will appear here once orders come in.</p>
            <?php else: ?>
                <ol class="top-list">
                    <?php foreach ($topProducts as $top): ?>
                        <li>
                            <span class="top-name"><?php echo e($top['product_name']); ?></span>
                            <span class="top-meta"><?php echo (int)$top['total_qty']; ?> sold &middot; <?php echo money($top['total_revenue']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </div>

    <div class="admin-grid-2">
        <div class="panel">
            <h2>Low Stock <span class="badge badge-warning"><?php echo count($lowStock); ?></span></h2>
            <?php if (empty($lowStock)): ?>
                <p class="muted">All products have 5 or more units in stock.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Product</th><th>SKU</th><th>Stock</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($lowStock as $p): ?>
                            <tr>
                                <td><?php echo e($p['name']); ?></td>
                                <td><?php echo e($p['sku']); ?></td>
                                <td><span class="badge <?php echo (int)$p['stock'] === 0 ? 'badge-danger' : 'badge-warning'; ?>"><?php echo (int)$p['stock']; ?> left</span></td>
                                <td><a class="btn btn-small" href="<?php echo url('admin/product/edit?id=' . (int)$p['id']); ?>">Restock</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2>Recent Orders</h2>
            <?php if (empty($recentOrders)): ?>
                <p class="muted">No orders yet.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Order</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                            <tr>
                                <td><a href="<?php echo url('admin/order?id=' . (int)$o['id']); ?>"><?php echo e($o['order_number']); ?></a></td>
                                <td><?php echo money($o['total']); ?></td>
                                <td><span class="badge badge-status-<?php echo e($o['status']); ?>"><?php echo e(ucfirst($o['status'])); ?></span></td>
                                <td><?php echo e(date('d M Y', strtotime($o['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
            <p><a class="btn btn-small" href="<?php echo url('admin/orders'); ?>">View all orders &rarr;</a></p>
        </div>
    </div>
</section>
