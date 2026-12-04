<?php // FILE: /views/admin/subscribers.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Newsletter Subscribers <span class="muted">(<?php echo count($subscribers); ?>)</span></h1>
        <a class="btn btn-primary" href="<?php echo url('admin/export/subscribers'); ?>">Export CSV</a>
    </div>

    <?php if (empty($subscribers)): ?>
        <div class="panel"><p class="muted">No subscribers yet. Signups from the home page newsletter form will appear here.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Email</th><th>Subscribed</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($subscribers as $s): ?>
                        <tr>
                            <td><a href="mailto:<?php echo e($s['email']); ?>"><?php echo e($s['email']); ?></a></td>
                            <td><?php echo e(date('d M Y, h:i A', strtotime($s['created_at']))); ?></td>
                            <td>
                                <form method="post" action="<?php echo url('admin/subscribers'); ?>" class="inline-form" data-confirm="Remove <?php echo e($s['email']); ?> from the newsletter list?">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
                                    <input type="hidden" name="subscriber_action" value="delete">
                                    <button type="submit" class="btn btn-small btn-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
