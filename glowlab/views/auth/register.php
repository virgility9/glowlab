<?php // FILE: /views/auth/register.php ?>
<?php
// Registration form. Variables set by AuthController: $errors (array),
// $formName, $formEmail, $formPhone (strings).
$errors = $errors ?? [];
$formName = $formName ?? '';
$formEmail = $formEmail ?? '';
$formPhone = $formPhone ?? '';
?>
<div class="container auth-page">
    <div class="auth-card card">
        <h1 class="page-title">Create Your Account</h1>
        <p class="auth-subtitle">Join GlowLab for faster checkout, order tracking, wishlists and exclusive offers.</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
        <?php endif; ?>

        <form method="post" action="<?php echo e(url('register')); ?>" class="form" novalidate>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="register-name">Full name</label>
                <input type="text" id="register-name" name="name" class="form-control" value="<?php echo e($formName); ?>" required autocomplete="name" placeholder="Maria Dela Cruz" maxlength="100">
                <?php if (!empty($errors['name'])): ?>
                    <small class="form-error"><?php echo e($errors['name']); ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="register-email">Email address</label>
                <input type="email" id="register-email" name="email" class="form-control" value="<?php echo e($formEmail); ?>" required autocomplete="email" placeholder="you@example.com" maxlength="190">
                <?php if (!empty($errors['email'])): ?>
                    <small class="form-error"><?php echo e($errors['email']); ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="register-phone">Phone number <span class="form-optional">(optional)</span></label>
                <input type="tel" id="register-phone" name="phone" class="form-control" value="<?php echo e($formPhone); ?>" autocomplete="tel" placeholder="0917 123 4567" maxlength="20">
                <?php if (!empty($errors['phone'])): ?>
                    <small class="form-error"><?php echo e($errors['phone']); ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="register-password">Password</label>
                <input type="password" id="register-password" name="password" class="form-control" required autocomplete="new-password" placeholder="At least 8 characters">
                <?php if (!empty($errors['password'])): ?>
                    <small class="form-error"><?php echo e($errors['password']); ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="register-password-confirm">Confirm password</label>
                <input type="password" id="register-password-confirm" name="password_confirm" class="form-control" required autocomplete="new-password" placeholder="Repeat your password">
                <?php if (!empty($errors['password_confirm'])): ?>
                    <small class="form-error"><?php echo e($errors['password_confirm']); ?></small>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p class="auth-links">
            Already have an account? <a href="<?php echo e(url('login')); ?>">Log in</a>
        </p>
    </div>
</div>
