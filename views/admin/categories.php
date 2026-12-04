<?php // FILE: /views/admin/categories.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Categories <span class="muted">(<?php echo count($categories); ?>)</span></h1>
    </div>

    <div class="admin-grid-2">
        <div class="panel">
            <h2><?php echo $editCategory ? 'Edit Category' : 'Add Category'; ?></h2>
            <?php if (!empty($catErrors)): ?>
                <div class="alert alert-error" role="alert"><ul><?php foreach ($catErrors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="<?php echo url('admin/categories'); ?>" class="form" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="cat_action" value="<?php echo $editCategory ? 'edit' : 'add'; ?>">
                <?php if ($editCategory): ?><input type="hidden" name="id" value="<?php echo (int)$editCategory['id']; ?>"><?php endif; ?>
                <div class="form-group">
                    <label for="cat-name">Name *</label>
                    <input type="text" id="cat-name" name="name" value="<?php echo e($editCategory['name'] ?? ''); ?>" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="cat-slug">Slug</label>
                    <input type="text" id="cat-slug" name="slug" value="<?php echo e($editCategory['slug'] ?? ''); ?>" maxlength="100" placeholder="auto-generated from the name">
                </div>
                <div class="form-group">
                    <label for="cat-desc">Description</label>
                    <textarea id="cat-desc" name="description" rows="3"><?php echo e($editCategory['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $editCategory ? 'Save Changes' : 'Add Category'; ?></button>
                    <?php if ($editCategory): ?><a class="btn btn-ghost" href="<?php echo url('admin/categories'); ?>">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="panel">
            <h2>All Categories</h2>
            <?php if (empty($categories)): ?>
                <p class="muted">No categories yet.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><strong><?php echo e($cat['name']); ?></strong><?php if (!empty($cat['description'])): ?><br><span class="muted small"><?php echo e($cat['description']); ?></span><?php endif; ?></td>
                                <td><?php echo e($cat['slug']); ?></td>
                                <td><?php echo (int)($cat['product_count'] ?? 0); ?></td>
                                <td class="actions-cell">
                                    <a class="btn btn-small" href="<?php echo url('admin/categories?edit=' . (int)$cat['id']); ?>">Edit</a>
                                    <form method="post" action="<?php echo url('admin/categories'); ?>" class="inline-form" data-confirm="Delete the category “<?php echo e($cat['name']); ?>”? Products in it must be moved first.">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="cat_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                                        <button type="submit" class="btn btn-small btn-danger" <?php echo (int)($cat['product_count'] ?? 0) > 0 ? 'disabled' : ''; ?>>Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</section>
