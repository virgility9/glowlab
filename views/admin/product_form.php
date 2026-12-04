<?php // FILE: /views/admin/product_form.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1><?php echo $isEdit ? 'Edit Product' : 'Add Product'; ?></h1>
        <a class="btn btn-ghost" href="<?php echo url('admin/products'); ?>">&larr; Back to products</a>
    </div>

    <?php if (!empty($formErrors)): ?>
        <div class="alert alert-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                <?php foreach ($formErrors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo $isEdit ? url('admin/product/edit?id=' . $productId) : url('admin/product/new'); ?>" enctype="multipart/form-data" class="form form-wide" novalidate>
        <?php echo csrf_field(); ?>
        <div class="form-grid-2">
            <div class="form-group">
                <label for="pf-name">Product name *</label>
                <input type="text" id="pf-name" name="name" value="<?php echo e($form['name']); ?>" required maxlength="255">
                <?php if (!empty($formErrors['name'])): ?><span class="field-error"><?php echo e($formErrors['name']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-slug">Slug</label>
                <input type="text" id="pf-slug" name="slug" value="<?php echo e($form['slug']); ?>" maxlength="255" placeholder="auto-generated from the name">
                <?php if (!empty($formErrors['slug'])): ?><span class="field-error"><?php echo e($formErrors['slug']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-category">Category *</label>
                <select id="pf-category" name="category_id" required>
                    <option value="">Choose a category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int)$cat['id']; ?>" <?php echo (int)$form['category_id'] === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($formErrors['category_id'])): ?><span class="field-error"><?php echo e($formErrors['category_id']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-brand">Brand *</label>
                <select id="pf-brand" name="brand_id" required>
                    <option value="">Choose a brand...</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo (int)$brand['id']; ?>" <?php echo (int)$form['brand_id'] === (int)$brand['id'] ? 'selected' : ''; ?>><?php echo e($brand['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($formErrors['brand_id'])): ?><span class="field-error"><?php echo e($formErrors['brand_id']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-price">Price (₱) *</label>
                <input type="number" id="pf-price" name="price" value="<?php echo e($form['price']); ?>" step="0.01" min="0" required>
                <?php if (!empty($formErrors['price'])): ?><span class="field-error"><?php echo e($formErrors['price']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-sale">Sale price (₱) <span class="muted">— optional, must be below the price</span></label>
                <input type="number" id="pf-sale" name="sale_price" value="<?php echo e($form['sale_price']); ?>" step="0.01" min="0">
                <?php if (!empty($formErrors['sale_price'])): ?><span class="field-error"><?php echo e($formErrors['sale_price']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-sku">SKU *</label>
                <input type="text" id="pf-sku" name="sku" value="<?php echo e($form['sku']); ?>" required maxlength="64">
                <?php if (!empty($formErrors['sku'])): ?><span class="field-error"><?php echo e($formErrors['sku']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pf-stock">Stock *</label>
                <input type="number" id="pf-stock" name="stock" value="<?php echo e($form['stock']); ?>" step="1" min="0" required>
                <?php if (!empty($formErrors['stock'])): ?><span class="field-error"><?php echo e($formErrors['stock']); ?></span><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="pf-desc">Description</label>
            <textarea id="pf-desc" name="description" rows="4"><?php echo e($form['description']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="pf-ingredients">Ingredients</label>
            <textarea id="pf-ingredients" name="ingredients" rows="3" placeholder="Comma-separated ingredient list..."><?php echo e($form['ingredients']); ?></textarea>
        </div>

        <div class="form-group">
            <label for="pf-image">Product image <span class="muted">— JPG, PNG, WebP or GIF, max 2 MB</span></label>
            <?php if (!empty($form['image'])): ?>
                <p><img src="<?php echo e(product_image_url($product ?? ['image' => $form['image']])); ?>" alt="Current product image" class="form-preview-img"></p>
                <p class="muted small">Current image: <?php echo e($form['image']); ?>. Upload a new one to replace it.</p>
            <?php endif; ?>
            <input type="file" id="pf-image" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">
            <?php if (!empty($formErrors['image'])): ?><span class="field-error"><?php echo e($formErrors['image']); ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="pf-status">Status</label>
            <select id="pf-status" name="status">
                <option value="active" <?php echo $form['status'] === 'active' ? 'selected' : ''; ?>>Active — visible on the storefront</option>
                <option value="inactive" <?php echo $form['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive — hidden from the storefront</option>
            </select>
        </div>

        <div class="form-group checkbox-row">
            <label><input type="checkbox" name="is_featured" value="1" <?php echo !empty($form['is_featured']) ? 'checked' : ''; ?>> Featured (shows on the home page)</label>
            <label><input type="checkbox" name="is_new" value="1" <?php echo !empty($form['is_new']) ? 'checked' : ''; ?>> New arrival</label>
        </div>

        <fieldset class="panel variants-panel">
            <legend>Shades / Variants</legend>
            <?php if (!empty($variants)): ?>
                <table class="table">
                    <thead><tr><th>Shade name</th><th>Colour</th><th>Stock</th><th>Price adjust (₱)</th><th>Delete?</th></tr></thead>
                    <tbody>
                        <?php foreach ($variants as $v): ?>
                            <tr>
                                <td>
                                    <input type="hidden" name="variant_id[]" value="<?php echo (int)$v['id']; ?>">
                                    <input type="text" name="variant_name[]" value="<?php echo e($v['name']); ?>" maxlength="100" aria-label="Shade name">
                                </td>
                                <td><input type="color" name="variant_hex[]" value="<?php echo e($v['hex_code'] ?? '#e8a2a8'); ?>" aria-label="Shade colour"></td>
                                <td><input type="number" name="variant_stock[]" value="<?php echo (int)$v['stock']; ?>" min="0" step="1" aria-label="Variant stock"></td>
                                <td><input type="number" name="variant_price_adjust[]" value="<?php echo e($v['price_adjust']); ?>" step="0.01" aria-label="Variant price adjustment"></td>
                                <td><label class="small"><input type="checkbox" name="delete_variant[]" value="<?php echo (int)$v['id']; ?>"> Delete</label></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="muted">No shades yet. Add new ones below.</p>
            <?php endif; ?>
            <h3>Add new shades</h3>
            <table class="table">
                <thead><tr><th>Shade name</th><th>Colour</th><th>Stock</th><th>Price adjust (₱)</th></tr></thead>
                <tbody>
                    <?php for ($i = 0; $i < 3; $i++): ?>
                        <tr>
                            <td><input type="text" name="new_variant_name[]" maxlength="100" placeholder="e.g. Rosewood" aria-label="New shade name"></td>
                            <td><input type="color" name="new_variant_hex[]" value="#e8a2a8" aria-label="New shade colour"></td>
                            <td><input type="number" name="new_variant_stock[]" value="0" min="0" step="1" aria-label="New variant stock"></td>
                            <td><input type="number" name="new_variant_price_adjust[]" value="0" step="0.01" aria-label="New variant price adjustment"></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Save Changes' : 'Add Product'; ?></button>
            <a class="btn btn-ghost" href="<?php echo url('admin/products'); ?>">Cancel</a>
        </div>
    </form>
</section>
