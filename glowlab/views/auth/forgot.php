<?php // FILE: /views/auth/forgot.php ?>
<?php
// Forgot-password form. Variables set by AuthController: $errors (array),
// $formEmail (string), $submitted (bool), $resetLink (?string), $resetToken (?string).
// GlowLab has no mail server, so when a token is created the reset link is
// shown on screen instead of being emailed.
$errors = $errors ?? [];
$formEmail = $formEmail ?? '';
$submitted = $submitted ?? false;
$resetLink = $resetLink ?? null;
$resetToken = $resetToken ?? null;
?>
<div class="container auth-page">
    <div class="auth-card card">
        <h1 class="page-title">Forgot Password</h1>
        <p class="auth-subtitle">Enter the email address you registered with and we will show you a password reset link.</p>

        <?php if ($submitted && $resetLink !== null): ?>
            <div class="alert alert-success">
                <strong>Your reset link is ready.</strong><br>
                GlowLab has no mail server in this demo setup, so your reset link is shown here instead of being emailed. It expires in 1 hour.
            </div>
            <p class="reset-link-box">
                <a href="<?php echo e($resetLink); ?>"><?php echo e($resetLink); ?></a>
            </p>
            <p class="auth-links">
                <a href="<?php echo e(url('reset?token=' . urlencode((string)$resetToken))); ?>" class="btn btn-primary">Continue to Reset Password</a>
            </p>
        <?php elseif ($submitted): ?>
            <div class="alert alert-info">
                If an account exists with that email address, a password reset link would have been sent. Please check the email address and try again if you do not receive one.
            </div>
        <?php endif; ?>

        <?php if ($resetLink === null): ?>
            <form method="post" action="<?php echo e(url('forgot')); ?>" class="form" novalidate>
                <?php echo csrf_field(); ?>
                <div class="form-group">
                    <label for="forgot-email">Email address</label>
                    <input type="email" id="forgot-email" name="email" class="form-control" value="<?php echo e($formEmail); ?>" required autocomplete="email" placeholder="you@example.com">
                    <?php if (!empty($errors['email'])): ?>
                        <small class="form-error"><?php echo e($errors['email']); ?></small>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Show My Reset Link</button>
            </form>
        <?php endif; ?>

        <p class="auth-links">
            <a href="<?php echo e(url('login')); ?>">Back to login</a>
        </p>
    </div>
</div>
