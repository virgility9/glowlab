<?php // FILE: /views/admin/products.php ?>
<?php
// Defaults so this view is safe on its own. At runtime AdminController
// (action 'products') sets all of these before including this file via
// gl_admin_render(); Intelephense analyses this file standalone, so
// without these lines it reports the variables as undefined (P1008).
$products = $products ?? [];
$categories = $categories ?? [];
$search = $search ?? '';
$filterCategory = $filterCategory ?? 0;
$filterStatus = $filterStatus ?? '';
?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Products <span class="muted">(<?php echo count($products); ?>)</span></h1>
        <a class="btn btn-primary" href="<?php echo url('admin/product/new'); ?>">+ Add Product</a>
    </div>

    <form method="get" action="<?php echo url('admin/products'); ?>" class="filter-bar">
        <input type="hidden" name="route" value="admin/products">
        <input type="search" name="q" placeholder="Search name or SKU..." value="<?php echo e($search); ?>" aria-label="Search products">
        <select name="category" aria-label="Filter by category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo (int)$cat['id']; ?>" <?php echo $filterCategory === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status" aria-label="Filter by status">
            <option value="">All statuses</option>
            <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $filterStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
        </select>
        <button type="submit" class="btn">Filter</button>
        <?php if ($search !== '' || $filterCategory > 0 || $filterStatus !== ''): ?>
            <a class="btn btn-ghost" href="<?php echo url('admin/products'); ?>">Clear</a>
        <?php endif; ?>
    </form>

    <?php if (empty($products)): ?>
        <div class="panel"><p class="muted">No products match these filters. <a href="<?php echo url('admin/product/new'); ?>">Add the first product</a>.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Product</th><th>Category</th><th>Brand</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <span class="table-thumb"><img src="<?php echo e(product_image_url($p)); ?>" alt="" width="48" height="48" loading="lazy"></span>
                                <strong><?php echo e($p['name']); ?></strong><br>
                                <span class="muted small">SKU: <?php echo e($p['sku']); ?></span>
                                <?php if (!empty($p['is_featured'])): ?> <span class="badge badge-pink">Featured</span><?php endif; ?>
                                <?php if (!empty($p['is_new'])): ?> <span class="badge badge-new">New</span><?php endif; ?>
                            </td>
                            <td><?php echo e($p['category_name'] ?? '—'); ?></td>
                            <td><?php echo e($p['brand_name'] ?? '—'); ?></td>
                            <td>
                                <?php if (!empty($p['sale_price'])): ?>
                                    <del class="muted"><?php echo money($p['price']); ?></del><br><strong><?php echo money($p['sale_price']); ?></strong>
                                <?php else: ?>
                                    <?php echo money($p['price']); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$p['stock'] === 0): ?>
                                    <span class="badge badge-danger">Out of stock</span>
                                <?php elseif ((int)$p['stock'] < 5): ?>
                                    <span class="badge badge-warning"><?php echo (int)$p['stock']; ?> left</span>
                                <?php else: ?>
                                    <?php echo (int)$p['stock']; ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?php echo $p['status'] === 'active' ? 'badge-success' : 'badge-muted'; ?>"><?php echo e(ucfirst($p['status'])); ?></span></td>
                            <td class="actions-cell">
                                <a class="btn btn-small" href="<?php echo url('product?id=' . (int)$p['id']); ?>" target="_blank" rel="noopener">View</a>
                                <a class="btn btn-small" href="<?php echo url('admin/product/edit?id=' . (int)$p['id']); ?>">Edit</a>
                                <form method="post" action="<?php echo url('admin/product/delete'); ?>" class="inline-form" data-confirm="Delete “<?php echo e($p['name']); ?>” permanently?">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="submit" class="btn btn-small btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
