<?php // FILE: /views/pages/contact.php
// Contact page: form saves to contact_messages via PageController.
// Variables: $contactErrors, $contactForm.
?>
<div class="container page-head">
    <h1>Contact Us</h1>
    <p class="page-head-sub">We reply within 1–2 business days.</p>
</div>

<div class="container contact-layout">
    <section class="contact-info">
        <h2>Talk to a real person</h2>
        <p>Shade advice, order help, or a product question — send us a message and a member of the <?php echo e(SITE_NAME); ?> team will get back to you.</p>
        <ul class="contact-details">
            <li><strong>Email:</strong> hello@glowlab.ph</li>
            <li><strong>Phone:</strong> (032) 555-0134</li>
            <li><strong>Hours:</strong> Monday–Saturday, 9:00 AM – 6:00 PM (PHT)</li>
            <li><strong>Location:</strong> Cebu City, Philippines</li>
        </ul>
        <h3>Before you write</h3>
        <p>Order tracking lives in <a href="<?php echo e(url('account/orders')); ?>">My Orders</a>. Delivery and return questions are answered on our <a href="<?php echo e(url('shipping')); ?>">Shipping &amp; Returns</a> page, and common questions on the <a href="<?php echo e(url('faq')); ?>">FAQ</a>.</p>
    </section>

    <section class="contact-form-wrap">
        <?php if (!empty($contactErrors)): ?>
            <div class="alert alert-error" role="alert">
                <strong>Please fix the following:</strong>
                <ul>
                    <?php foreach ($contactErrors as $message): ?>
                        <li><?php echo e($message); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="post" action="<?php echo e(url('contact')); ?>" class="contact-form">
            <?php echo csrf_field(); ?>
            <div class="form-group">
                <label for="contact-name">Your name *</label>
                <input type="text" id="contact-name" name="name" value="<?php echo e($contactForm['name']); ?>" required maxlength="100" autocomplete="name">
                <?php if (!empty($contactErrors['name'])): ?><p class="field-error"><?php echo e($contactErrors['name']); ?></p><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="contact-email">Email *</label>
                <input type="email" id="contact-email" name="email" value="<?php echo e($contactForm['email']); ?>" required maxlength="150" autocomplete="email">
                <?php if (!empty($contactErrors['email'])): ?><p class="field-error"><?php echo e($contactErrors['email']); ?></p><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="contact-subject">Subject *</label>
                <input type="text" id="contact-subject" name="subject" value="<?php echo e($contactForm['subject']); ?>" required maxlength="150" placeholder="e.g. Shade advice for my skin tone">
                <?php if (!empty($contactErrors['subject'])): ?><p class="field-error"><?php echo e($contactErrors['subject']); ?></p><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="contact-message">Message *</label>
                <textarea id="contact-message" name="message" rows="6" required maxlength="3000" placeholder="Tell us how we can help…"><?php echo e($contactForm['message']); ?></textarea>
                <?php if (!empty($contactErrors['message'])): ?><p class="field-error"><?php echo e($contactErrors['message']); ?></p><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary">Send Message</button>
        </form>
    </section>
</div>
