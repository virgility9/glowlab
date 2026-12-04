<?php // FILE: /views/admin/messages.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Contact Messages <span class="muted">(<?php echo count($messages); ?>)</span></h1>
    </div>

    <?php if (empty($messages)): ?>
        <div class="panel"><p class="muted">No contact messages yet. Messages sent from the storefront Contact page will appear here.</p></div>
    <?php else: ?>
        <div class="message-list">
            <?php foreach ($messages as $m): ?>
                <?php $isRead = !empty($m['is_read']); ?>
                <article class="panel message-item <?php echo $isRead ? 'is-read' : 'is-unread'; ?>">
                    <div class="message-head">
                        <strong><?php echo e($m['name']); ?></strong>
                        <a href="mailto:<?php echo e($m['email']); ?>"><?php echo e($m['email']); ?></a>
                        <span class="muted small"><?php echo e(date('d M Y, h:i A', strtotime($m['created_at']))); ?></span>
                        <span class="badge <?php echo $isRead ? 'badge-muted' : 'badge-warning'; ?>"><?php echo $isRead ? 'Read' : 'Unread'; ?></span>
                    </div>
                    <?php if (!empty($m['subject'])): ?><h3><?php echo e($m['subject']); ?></h3><?php endif; ?>
                    <p><?php echo nl2br(e($m['message'])); ?></p>
                    <div class="message-actions">
                        <?php if (!$isRead): ?>
                            <form method="post" action="<?php echo url('admin/messages'); ?>" class="inline-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                                <input type="hidden" name="message_action" value="read">
                                <button type="submit" class="btn btn-small">Mark as read</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?php echo url('admin/messages'); ?>" class="inline-form" data-confirm="Delete this message permanently?">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
                            <input type="hidden" name="message_action" value="delete">
                            <button type="submit" class="btn btn-small btn-danger">Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
