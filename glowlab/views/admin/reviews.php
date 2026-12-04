<?php // FILE: /views/admin/reviews.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Review Moderation <span class="muted">(<?php echo count($reviews); ?>)</span></h1>
    </div>

    <div class="filter-bar">
        <a class="btn <?php echo $filterStatus === '' ? 'btn-primary' : 'btn-ghost'; ?>" href="<?php echo url('admin/reviews'); ?>">All</a>
        <a class="btn <?php echo $filterStatus === 'pending' ? 'btn-primary' : 'btn-ghost'; ?>" href="<?php echo url('admin/reviews?status=pending'); ?>">Pending</a>
        <a class="btn <?php echo $filterStatus === 'approved' ? 'btn-primary' : 'btn-ghost'; ?>" href="<?php echo url('admin/reviews?status=approved'); ?>">Approved</a>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="panel"><p class="muted">No reviews in this list. Reviews from verified buyers wait here for approval before they appear on the storefront.</p></div>
    <?php else: ?>
        <div class="review-list">
            <?php foreach ($reviews as $r): ?>
                <?php $reviewText = $r['comment'] ?? $r['review'] ?? $r['content'] ?? ''; ?>
                <article class="panel review-item">
                    <div class="review-head">
                        <strong><?php echo e($r['user_name'] ?? 'Customer'); ?></strong>
                        <span class="muted small"><?php echo e($r['user_email'] ?? ''); ?></span>
                        <span class="stars" aria-label="<?php echo (int)$r['rating']; ?> out of 5 stars">
                            <?php for ($i = 1; $i <= 5; $i++): echo $i <= (int)$r['rating'] ? '★' : '☆'; endfor; ?>
                        </span>
                        <span class="badge <?php echo !empty($r['is_approved']) ? 'badge-success' : 'badge-warning'; ?>"><?php echo !empty($r['is_approved']) ? 'Approved' : 'Pending'; ?></span>
                        <?php if (!empty($r['is_verified'])): ?><span class="badge badge-pink">Verified buyer</span><?php endif; ?>
                    </div>
                    <p class="muted small">Product: <a href="<?php echo url('product?id=' . (int)$r['product_id']); ?>" target="_blank" rel="noopener"><?php echo e($r['product_name'] ?? 'Product #' . (int)$r['product_id']); ?></a> &middot; <?php echo e(date('d M Y, h:i A', strtotime($r['created_at']))); ?></p>
                    <?php if (!empty($r['title'])): ?><h3><?php echo e($r['title']); ?></h3><?php endif; ?>
                    <p><?php echo e($reviewText); ?></p>
                    <div class="review-actions">
                        <?php if (empty($r['is_approved'])): ?>
                            <form method="post" action="<?php echo url('admin/reviews'); ?>" class="inline-form">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <input type="hidden" name="review_action" value="approve">
                                <button type="submit" class="btn btn-small btn-primary">Approve</button>
                            </form>
                        <?php endif; ?>
                        <?php if (empty($r['is_approved'])): ?>
                            <form method="post" action="<?php echo url('admin/reviews'); ?>" class="inline-form" data-confirm="Reject this review? It will be removed permanently.">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                                <input type="hidden" name="review_action" value="reject">
                                <button type="submit" class="btn btn-small">Reject</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?php echo url('admin/reviews'); ?>" class="inline-form" data-confirm="Delete this review permanently?">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                            <input type="hidden" name="review_action" value="delete">
                            <button type="submit" class="btn btn-small btn-danger">Delete</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
