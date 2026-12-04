<?php // FILE: /views/admin/orders.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Orders <span class="muted">(<?php echo count($orders); ?>)</span></h1>
    </div>

    <form method="get" action="<?php echo url('admin/orders'); ?>" class="filter-bar">
        <input type="hidden" name="route" value="admin/orders">
        <select name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <?php foreach (['pending' => 'Pending', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                <option value="<?php echo $value; ?>" <?php echo $filterStatus === $value ? 'selected' : ''; ?>><?php echo $label; ?> (<?php echo (int)($statusCounts[$value] ?? 0); ?>)</option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="q" placeholder="Search order no., name or phone..." value="<?php echo e($search); ?>" aria-label="Search orders">
        <button type="submit" class="btn">Filter</button>
        <?php if ($filterStatus !== '' || $search !== ''): ?>
            <a class="btn btn-ghost" href="<?php echo url('admin/orders'); ?>">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($orders)): ?>
        <div class="panel"><p class="muted">No orders match these filters.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><strong><?php echo e($o['order_number']); ?></strong></td>
                            <td>
                                <?php echo e($o['shipping_name']); ?><br>
                                <span class="muted small"><?php echo e($o['customer_email'] ?? 'Guest checkout'); ?></span>
                            </td>
                            <td><?php echo $o['payment_method'] === 'card' ? 'Card (demo)' : 'Cash on Delivery'; ?><br><span class="muted small"><?php echo e(ucfirst($o['payment_status'] ?? 'unpaid')); ?></span></td>
                            <td><strong><?php echo money($o['total']); ?></strong></td>
                            <td><span class="badge badge-status-<?php echo e($o['status']); ?>"><?php echo e(ucfirst($o['status'])); ?></span></td>
                            <td><?php echo e(date('d M Y, h:i A', strtotime($o['created_at']))); ?></td>
                            <td><a class="btn btn-small" href="<?php echo url('admin/order?id=' . (int)$o['id']); ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
