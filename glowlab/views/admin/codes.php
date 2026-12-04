<?php // FILE: /views/admin/codes.php ?>
<?php require __DIR__ . '/_nav.php'; ?>
<section class="admin-page">
    <div class="admin-head">
        <h1>Discount Codes <span class="muted">(<?php echo count($codes); ?>)</span></h1>
    </div>

    <div class="admin-grid-2">
        <div class="panel">
            <h2><?php echo $editCode ? 'Edit Code' : 'Add Discount Code'; ?></h2>
            <?php if (!empty($codeErrors)): ?>
                <div class="alert alert-error" role="alert"><ul><?php foreach ($codeErrors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="<?php echo url('admin/codes'); ?>" class="form" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="code_action" value="<?php echo $editCode ? 'edit' : 'add'; ?>">
                <?php if ($editCode): ?><input type="hidden" name="id" value="<?php echo (int)$editCode['id']; ?>"><?php endif; ?>
                <div class="form-group">
                    <label for="code-code">Code *</label>
                    <input type="text" id="code-code" name="code" value="<?php echo e($editCode['code'] ?? ''); ?>" required maxlength="32" placeholder="e.g. GLOW10" style="text-transform: uppercase;">
                </div>
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="code-type">Type *</label>
                        <select id="code-type" name="type">
                            <option value="percent" <?php echo ($editCode['type'] ?? 'percent') === 'percent' ? 'selected' : ''; ?>>Percent (%)</option>
                            <option value="fixed" <?php echo ($editCode['type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>Fixed amount (₱)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="code-value">Value *</label>
                        <input type="number" id="code-value" name="value" value="<?php echo e($editCode['value'] ?? ''); ?>" step="0.01" min="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="code-min">Minimum order (₱)</label>
                        <input type="number" id="code-min" name="min_order" value="<?php echo e($editCode['min_order'] ?? '0'); ?>" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label for="code-limit">Usage limit <span class="muted">— blank = unlimited</span></label>
                        <input type="number" id="code-limit" name="usage_limit" value="<?php echo e($editCode['usage_limit'] ?? ''); ?>" step="1" min="1">
                    </div>
                    <div class="form-group">
                        <label for="code-expires">Expires on</label>
                        <input type="date" id="code-expires" name="expires_at" value="<?php echo e($editCode['expires_at'] ?? ''); ?>">
                    </div>
                    <div class="form-group checkbox-row">
                        <label><input type="checkbox" name="is_active" value="1" <?php echo ($editCode ? (int)($editCode['is_active'] ?? 0) : 1) ? 'checked' : ''; ?>> Active</label>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $editCode ? 'Save Changes' : 'Add Code'; ?></button>
                    <?php if ($editCode): ?><a class="btn btn-ghost" href="<?php echo url('admin/codes'); ?>">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="panel">
            <h2>All Codes</h2>
            <?php if (empty($codes)): ?>
                <p class="muted">No discount codes yet.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Code</th><th>Discount</th><th>Min order</th><th>Used</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($codes as $c): ?>
                            <tr>
                                <td><strong><?php echo e($c['code']); ?></strong></td>
                                <td><?php echo $c['type'] === 'percent' ? e(rtrim(rtrim(number_format((float)$c['value'], 2), '0'), '.')) . '%' : money($c['value']); ?></td>
                                <td><?php echo money($c['min_order']); ?></td>
                                <td><?php echo (int)($c['used_count'] ?? 0); ?><?php echo !empty($c['usage_limit']) ? ' / ' . (int)$c['usage_limit'] : ''; ?></td>
                                <td><?php echo !empty($c['expires_at']) ? e(date('d M Y', strtotime($c['expires_at']))) : 'Never'; ?></td>
                                <td><span class="badge <?php echo !empty($c['is_active']) ? 'badge-success' : 'badge-muted'; ?>"><?php echo !empty($c['is_active']) ? 'Active' : 'Inactive'; ?></span></td>
                                <td class="actions-cell">
                                    <a class="btn btn-small" href="<?php echo url('admin/codes?edit=' . (int)$c['id']); ?>">Edit</a>
                                    <form method="post" action="<?php echo url('admin/codes'); ?>" class="inline-form" data-confirm="Delete the code “<?php echo e($c['code']); ?>”?">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="code_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>">
                                        <button type="submit" class="btn btn-small btn-danger">Delete</button>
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
