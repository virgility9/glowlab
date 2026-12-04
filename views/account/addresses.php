<?php // FILE: /views/account/addresses.php ?>
<?php
// Address book. Variables set by AccountController: $addresses (array),
// $editAddress (?array, the address being edited), $form (array of field
// values), $errors (array).
$addresses = $addresses ?? [];
$editAddress = $editAddress ?? null;
$form = $form ?? ['label' => '', 'full_name' => '', 'phone' => '', 'address_line' => '', 'city' => '', 'postal_code' => '', 'is_default' => false];
$errors = $errors ?? [];
$isEditing = $editAddress !== null;
$editAddressId = is_array($editAddress) ? (int)($editAddress['id'] ?? 0) : 0;
?>
<div class="container account-page">
    <h1 class="page-title">My Addresses</h1>

    <div class="account-layout">
        <aside class="account-nav card">
            <nav aria-label="Account navigation">
                <a href="<?php echo e(url('account')); ?>" class="account-nav-link">Dashboard</a>
                <a href="<?php echo e(url('account/orders')); ?>" class="account-nav-link">My Orders</a>
                <a href="<?php echo e(url('account/addresses')); ?>" class="account-nav-link is-active">My Addresses</a>
                <a href="<?php echo e(url('account/profile')); ?>" class="account-nav-link">Edit Profile</a>
                <a href="<?php echo e(url('account/password')); ?>" class="account-nav-link">Change Password</a>
                <a href="<?php echo e(url('wishlist')); ?>" class="account-nav-link">My Wishlist</a>
                <a href="<?php echo e(url('shop')); ?>" class="account-nav-link">Continue Shopping</a>
            </nav>
        </aside>

        <div class="account-content">
            <section class="card account-section">
                <h2>Saved Addresses</h2>
                <?php if (empty($addresses)): ?>
                    <p>You have no saved addresses yet. Add your first delivery address below.</p>
                <?php else: ?>
                    <div class="address-list">
                        <?php foreach ($addresses as $address): ?>
                            <article class="address-card">
                                <div class="address-card-head">
                                    <strong><?php echo e($address['label']); ?></strong>
                                    <?php if ((int)$address['is_default'] === 1): ?>
                                        <span class="badge badge-success">Default</span>
                                    <?php endif; ?>
                                </div>
                                <address class="address-block">
                                    <?php echo e($address['full_name']); ?><br>
                                    <?php echo e($address['address_line']); ?><br>
                                    <?php echo e($address['city']); ?>, <?php echo e($address['postal_code']); ?><br>
                                    <?php echo e($address['phone']); ?>
                                </address>
                                <div class="address-card-actions">
                                    <a href="<?php echo e(url('account/addresses?edit=' . (int)$address['id'])); ?>" class="btn btn-sm btn-outline">Edit</a>
                                    <?php if ((int)$address['is_default'] !== 1): ?>
                                        <form method="post" action="<?php echo e(url('account/addresses')); ?>" class="inline-form">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="address_action" value="set_default">
                                            <input type="hidden" name="address_id" value="<?php echo (int)$address['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline">Set as Default</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="<?php echo e(url('account/addresses')); ?>" class="inline-form" onsubmit="return confirm('Delete this address?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="address_action" value="delete">
                                        <input type="hidden" name="address_id" value="<?php echo (int)$address['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="card account-section">
                <h2><?php echo $isEditing ? 'Edit Address' : 'Add a New Address'; ?></h2>
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo e(url('account/addresses')); ?>" class="form" novalidate>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="address_action" value="<?php echo $isEditing ? 'update' : 'add'; ?>">
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="address_id" value="<?php echo $editAddressId; ?>">
                    <?php endif; ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="address-label">Label</label>
                            <input type="text" id="address-label" name="label" class="form-control" value="<?php echo e($form['label']); ?>" placeholder="Home, Office..." maxlength="60">
                            <?php if (!empty($errors['label'])): ?>
                                <small class="form-error"><?php echo e($errors['label']); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="address-full-name">Recipient name</label>
                            <input type="text" id="address-full-name" name="full_name" class="form-control" value="<?php echo e($form['full_name']); ?>" required maxlength="120">
                            <?php if (!empty($errors['full_name'])): ?>
                                <small class="form-error"><?php echo e($errors['full_name']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address-phone">Phone number</label>
                        <input type="tel" id="address-phone" name="phone" class="form-control" value="<?php echo e($form['phone']); ?>" required maxlength="20">
                        <?php if (!empty($errors['phone'])): ?>
                            <small class="form-error"><?php echo e($errors['phone']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="address-line">Street address</label>
                        <input type="text" id="address-line" name="address_line" class="form-control" value="<?php echo e($form['address_line']); ?>" required placeholder="House number, street, barangay" maxlength="255">
                        <?php if (!empty($errors['address_line'])): ?>
                            <small class="form-error"><?php echo e($errors['address_line']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="address-city">City</label>
                            <input type="text" id="address-city" name="city" class="form-control" value="<?php echo e($form['city']); ?>" required maxlength="100">
                            <?php if (!empty($errors['city'])): ?>
                                <small class="form-error"><?php echo e($errors['city']); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="address-postal">Postal code</label>
                            <input type="text" id="address-postal" name="postal_code" class="form-control" value="<?php echo e($form['postal_code']); ?>" required maxlength="20">
                            <?php if (!empty($errors['postal_code'])): ?>
                                <small class="form-error"><?php echo e($errors['postal_code']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group form-check">
                        <label>
                            <input type="checkbox" name="is_default" value="1"<?php echo !empty($form['is_default']) ? ' checked' : ''; ?>>
                            Set as my default delivery address
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo $isEditing ? 'Update Address' : 'Add Address'; ?></button>
                    <?php if ($isEditing): ?>
                        <a href="<?php echo e(url('account/addresses')); ?>" class="btn btn-outline">Cancel</a>
                    <?php endif; ?>
                </form>
            </section>
        </div>
    </div>
</div>
