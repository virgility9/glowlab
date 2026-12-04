<?php // FILE: /views/auth/reset.php ?>
<?php
// Reset-password form. Variables set by AuthController: $errors (array),
// $token (string), $tokenValid (bool). The controller redirects away when
// the token is invalid or expired, so this form only renders for a valid one.
$errors = $errors ?? [];
$token = $token ?? '';
$tokenValid = $tokenValid ?? false;
?>
<div class="container auth-page">
    <div class="auth-card card">
        <h1 class="page-title">Reset Your Password</h1>

        <?php if ($tokenValid): ?>
            <p class="auth-subtitle">Choose a new password for your GlowLab account. It must be at least 8 characters long.</p>

            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
            <?php endif; ?>

            <form method="post" action="<?php echo e(url('reset')); ?>" class="form" novalidate>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="token" value="<?php echo e($token); ?>">
                <div class="form-group">
                    <label for="reset-password">New password</label>
                    <input type="password" id="reset-password" name="new_password" class="form-control" required autocomplete="new-password" placeholder="At least 8 characters">
                    <?php if (!empty($errors['new_password'])): ?>
                        <small class="form-error"><?php echo e($errors['new_password']); ?></small>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="reset-password-confirm">Confirm new password</label>
                    <input type="password" id="reset-password-confirm" name="password_confirm" class="form-control" required autocomplete="new-password" placeholder="Repeat your new password">
                    <?php if (!empty($errors['password_confirm'])): ?>
                        <small class="form-error"><?php echo e($errors['password_confirm']); ?></small>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
            </form>
        <?php else: ?>
            <div class="alert alert-danger">This reset link is invalid or has expired.</div>
            <p><a href="<?php echo e(url('forgot')); ?>" class="btn btn-primary">Request a New Reset Link</a></p>
        <?php endif; ?>

        <p class="auth-links">
            <a href="<?php echo e(url('login')); ?>">Back to login</a>
        </p>
    </div>
</div>
