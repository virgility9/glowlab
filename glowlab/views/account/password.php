<?php // FILE: /views/account/password.php ?>
<?php
// Change password form. Variables set by AccountController: $errors (array).
$errors = $errors ?? [];
?>
<div class="container account-page">
    <h1 class="page-title">Change Password</h1>

    <div class="account-layout">
        <aside class="account-nav card">
            <nav aria-label="Account navigation">
                <a href="<?php echo e(url('account')); ?>" class="account-nav-link">Dashboard</a>
                <a href="<?php echo e(url('account/orders')); ?>" class="account-nav-link">My Orders</a>
                <a href="<?php echo e(url('account/addresses')); ?>" class="account-nav-link">My Addresses</a>
                <a href="<?php echo e(url('account/profile')); ?>" class="account-nav-link">Edit Profile</a>
                <a href="<?php echo e(url('account/password')); ?>" class="account-nav-link is-active">Change Password</a>
                <a href="<?php echo e(url('wishlist')); ?>" class="account-nav-link">My Wishlist</a>
                <a href="<?php echo e(url('shop')); ?>" class="account-nav-link">Continue Shopping</a>
            </nav>
        </aside>

        <div class="account-content">
            <div class="card account-section">
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo e(url('account/password')); ?>" class="form" novalidate>
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="password-current">Current password</label>
                        <input type="password" id="password-current" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Your current password">
                        <?php if (!empty($errors['current_password'])): ?>
                            <small class="form-error"><?php echo e($errors['current_password']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="password-new">New password</label>
                        <input type="password" id="password-new" name="new_password" class="form-control" required autocomplete="new-password" placeholder="At least 8 characters">
                        <?php if (!empty($errors['new_password'])): ?>
                            <small class="form-error"><?php echo e($errors['new_password']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="password-confirm">Confirm new password</label>
                        <input type="password" id="password-confirm" name="password_confirm" class="form-control" required autocomplete="new-password" placeholder="Repeat your new password">
                        <?php if (!empty($errors['password_confirm'])): ?>
                            <small class="form-error"><?php echo e($errors['password_confirm']); ?></small>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                    <a href="<?php echo e(url('account')); ?>" class="btn btn-outline">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
