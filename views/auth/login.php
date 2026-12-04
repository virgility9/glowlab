<?php // FILE: /views/auth/login.php ?>
<?php
// Login form. Variables set by AuthController: $errors (array), $formEmail (string).
$errors = $errors ?? [];
$formEmail = $formEmail ?? '';
?>
<div class="container auth-page">
    <div class="auth-card card">
        <h1 class="page-title">Welcome Back</h1>
        <p class="auth-subtitle">Log in to your GlowLab account to shop, track orders and save your favourites.</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?php echo e($errors['general']); ?></div>
        <?php endif; ?>

        <form method="post" action="<?php echo e(url('login')); ?>" class="form" novalidate>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="login-email">Email address</label>
                <input type="email" id="login-email" name="email" class="form-control" value="<?php echo e($formEmail); ?>" required autocomplete="email" placeholder="you@example.com">
                <?php if (!empty($errors['email'])): ?>
                    <small class="form-error"><?php echo e($errors['email']); ?></small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="login-password">Password</label>
                <input type="password" id="login-password" name="password" class="form-control" required autocomplete="current-password" placeholder="Your password">
                <?php if (!empty($errors['password'])): ?>
                    <small class="form-error"><?php echo e($errors['password']); ?></small>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>

        <p class="auth-links">
            <a href="<?php echo e(url('forgot')); ?>">Forgot your password?</a>
        </p>
        <p class="auth-links">
            New to GlowLab? <a href="<?php echo e(url('register')); ?>">Create an account</a>
        </p>
        <p class="auth-demo">
            Demo customer: maria@example.com / customer123
        </p>
    </div>
</div>
