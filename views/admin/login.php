<?php // FILE: /views/admin/login.php ?>
<section class="auth-page">
    <div class="auth-card">
        <h1>Admin Login</h1>
        <p class="muted">Sign in to manage the GlowLab store.</p>
        <?php if (!empty($loginError)): ?>
            <div class="alert alert-error" role="alert"><?php echo e($loginError); ?></div>
        <?php endif; ?>
        <form method="post" action="<?php echo url('admin/login'); ?>" class="form" novalidate>
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="admin-email">Email</label>
                <input type="email" id="admin-email" name="email" value="<?php echo e(old('email', '')); ?>" required autocomplete="username" autofocus>
            </div>
            <div class="form-group">
                <label for="admin-password">Password</label>
                <input type="password" id="admin-password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log In</button>
        </form>
        <p class="muted small">Admin access only. Customer accounts sign in on the <a href="<?php echo url('login'); ?>">customer login page</a>.</p>
        <p class="muted small">Demo admin: admin@glowlab.ph / admin123</p>
        <p><a href="<?php echo url(''); ?>">&larr; Back to the store</a></p>
    </div>
</section>
