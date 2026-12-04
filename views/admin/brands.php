<?php // FILE: /views/admin/brands.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Brands <span class="muted">(<?php echo count($brands); ?>)</span></h1>
    </div>

    <div class="admin-grid-2">
        <div class="panel">
            <h2><?php echo $editBrand ? 'Edit Brand' : 'Add Brand'; ?></h2>
            <?php if (!empty($brandErrors)): ?>
                <div class="alert alert-error" role="alert"><ul><?php foreach ($brandErrors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="<?php echo url('admin/brands'); ?>" class="form" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="brand_action" value="<?php echo $editBrand ? 'edit' : 'add'; ?>">
                <?php if ($editBrand): ?><input type="hidden" name="id" value="<?php echo (int)$editBrand['id']; ?>"><?php endif; ?>
                <div class="form-group">
                    <label for="brand-name">Name *</label>
                    <input type="text" id="brand-name" name="name" value="<?php echo e($editBrand['name'] ?? ''); ?>" required maxlength="100">
                </div>
                <div class="form-group">
                    <label for="brand-slug">Slug</label>
                    <input type="text" id="brand-slug" name="slug" value="<?php echo e($editBrand['slug'] ?? ''); ?>" maxlength="100" placeholder="auto-generated from the name">
                </div>
                <div class="form-group">
                    <label for="brand-desc">Description</label>
                    <textarea id="brand-desc" name="description" rows="3"><?php echo e($editBrand['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $editBrand ? 'Save Changes' : 'Add Brand'; ?></button>
                    <?php if ($editBrand): ?><a class="btn btn-ghost" href="<?php echo url('admin/brands'); ?>">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="panel">
            <h2>All Brands</h2>
            <?php if (empty($brands)): ?>
                <p class="muted">No brands yet.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($brands as $brand): ?>
                            <tr>
                                <td><strong><?php echo e($brand['name']); ?></strong><?php if (!empty($brand['description'])): ?><br><span class="muted small"><?php echo e($brand['description']); ?></span><?php endif; ?></td>
                                <td><?php echo e($brand['slug']); ?></td>
                                <td><?php echo (int)($brand['product_count'] ?? 0); ?></td>
                                <td class="actions-cell">
                                    <a class="btn btn-small" href="<?php echo url('admin/brands?edit=' . (int)$brand['id']); ?>">Edit</a>
                                    <form method="post" action="<?php echo url('admin/brands'); ?>" class="inline-form" data-confirm="Delete the brand “<?php echo e($brand['name']); ?>”? Products using it must be moved first.">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="brand_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$brand['id']; ?>">
                                        <button type="submit" class="btn btn-small btn-danger" <?php echo (int)($brand['product_count'] ?? 0) > 0 ? 'disabled' : ''; ?>>Delete</button>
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
