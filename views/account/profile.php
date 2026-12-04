<?php // FILE: /views/account/profile.php ?>
<?php
// Edit profile form. Variables set by AccountController: $user (array),
// $errors (array), $formName, $formEmail, $formPhone (strings).
$user = $user ?? [];
$errors = $errors ?? [];
$formName = $formName ?? '';
$formEmail = $formEmail ?? '';
$formPhone = $formPhone ?? '';
?>
<div class="container account-page">
    <h1 class="page-title">Edit Profile</h1>

    <div class="account-layout">
        <aside class="account-nav card">
            <nav aria-label="Account navigation">
                <a href="<?php echo e(url('account')); ?>" class="account-nav-link">Dashboard</a>
                <a href="<?php echo e(url('account/orders')); ?>" class="account-nav-link">My Orders</a>
                <a href="<?php echo e(url('account/addresses')); ?>" class="account-nav-link">My Addresses</a>
                <a href="<?php echo e(url('account/profile')); ?>" class="account-nav-link is-active">Edit Profile</a>
                <a href="<?php echo e(url('account/password')); ?>" class="account-nav-link">Change Password</a>
                <a href="<?php echo e(url('wishlist')); ?>" class="account-nav-link">My Wishlist</a>
                <a href="<?php echo e(url('shop')); ?>" class="account-nav-link">Continue Shopping</a>
            </nav>
        </aside>

        <div class="account-content">
            <div class="card account-section">
                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo e(url('account/profile')); ?>" class="form" novalidate>
                    <?php echo csrf_field(); ?>
                    <div class="form-group">
                        <label for="profile-name">Full name</label>
                        <input type="text" id="profile-name" name="name" class="form-control" value="<?php echo e($formName); ?>" required autocomplete="name" maxlength="100">
                        <?php if (!empty($errors['name'])): ?>
                            <small class="form-error"><?php echo e($errors['name']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="profile-email">Email address</label>
                        <input type="email" id="profile-email" name="email" class="form-control" value="<?php echo e($formEmail); ?>" required autocomplete="email" maxlength="190">
                        <?php if (!empty($errors['email'])): ?>
                            <small class="form-error"><?php echo e($errors['email']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="profile-phone">Phone number <span class="form-optional">(optional)</span></label>
                        <input type="tel" id="profile-phone" name="phone" class="form-control" value="<?php echo e($formPhone); ?>" autocomplete="tel" maxlength="20">
                        <?php if (!empty($errors['phone'])): ?>
                            <small class="form-error"><?php echo e($errors['phone']); ?></small>
                        <?php endif; ?>
                    </div>
                    <p class="form-meta">Member since <?php echo e(date('F d, Y', strtotime((string)($user['created_at'] ?? 'now')))); ?></p>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="<?php echo e(url('account')); ?>" class="btn btn-outline">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>
