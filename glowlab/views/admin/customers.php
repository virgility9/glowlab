<?php // FILE: /views/admin/customers.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Customers <span class="muted">(<?php echo count($customers); ?>)</span></h1>
    </div>

    <form method="get" action="<?php echo url('admin/customers'); ?>" class="filter-bar">
        <input type="hidden" name="route" value="admin/customers">
        <input type="search" name="q" placeholder="Search name or email..." value="<?php echo e($search); ?>" aria-label="Search customers">
        <button type="submit" class="btn">Search</button>
        <?php if ($search !== ''): ?><a class="btn btn-ghost" href="<?php echo url('admin/customers'); ?>">Clear</a><?php endif; ?>
    </form>

    <?php if (empty($customers)): ?>
        <div class="panel"><p class="muted">No customers found.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total spent</th><th>Joined</th></tr></thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                        <?php $cStats = $stats[(int)$c['id']] ?? ['order_count' => 0, 'total_spent' => 0]; ?>
                        <tr>
                            <td><strong><?php echo e($c['name']); ?></strong></td>
                            <td><?php echo e($c['email']); ?></td>
                            <td><?php echo e($c['phone'] ?? '—'); ?></td>
                            <td><?php echo (int)$cStats['order_count']; ?></td>
                            <td><?php echo money($cStats['total_spent']); ?></td>
                            <td><?php echo e(date('d M Y', strtotime($c['created_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
