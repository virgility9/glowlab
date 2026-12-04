<?php // FILE: /views/pages/faq.php
// Frequently asked questions — static page rendered by PageController.
?>
<div class="container page-head">
    <h1>Frequently Asked Questions</h1>
    <p class="page-head-sub">Quick answers to the things customers ask us most.</p>
</div>

<div class="container static-page">
    <section class="faq-list">
        <details class="faq-item" open>
            <summary>How do I choose the right shade?</summary>
            <p>Every lip, cheek, and eye product shows shade swatches with their real hex colours. If you are between shades, pick the lighter one — our formulas build up easily. Still unsure? <a href="<?php echo e(url('contact')); ?>">Message us</a> with a photo in natural light and we will suggest a match.</p>
        </details>
        <details class="faq-item">
            <summary>How long does delivery take?</summary>
            <p>Standard delivery takes 2–4 business days nationwide; Express arrives the next business day in Metro Cebu. Orders placed before 2:00 PM ship the same day. See <a href="<?php echo e(url('shipping')); ?>">Shipping &amp; Returns</a> for rates.</p>
        </details>
        <details class="faq-item">
            <summary>What payment methods do you accept?</summary>
            <p>Cash on Delivery, and card payments (Visa / Mastercard) through our secure demo checkout. Card payments are marked as a demo in this store — no real charge is made.</p>
        </details>
        <details class="faq-item">
            <summary>Can I return or exchange a product?</summary>
            <p>Yes — unused, unopened products can be returned within 14 days of delivery for a refund or exchange. Used products can only be returned if they arrived damaged or faulty. Full details are on the <a href="<?php echo e(url('shipping')); ?>">Shipping &amp; Returns</a> page.</p>
        </details>
        <details class="faq-item">
            <summary>Are your products cruelty-free?</summary>
            <p>Yes. Nothing we sell is tested on animals, and we favour vegan formulas wherever possible. Each product page lists its full ingredients.</p>
        </details>
        <details class="faq-item">
            <summary>Do I need an account to order?</summary>
            <p>No — you can check out as a guest. Creating an account saves your addresses, keeps your order history in one place, and lets you write verified-buyer reviews.</p>
        </details>
        <details class="faq-item">
            <summary>How do discount codes work?</summary>
            <p>Enter a code on the cart page before checkout. One code per order. Codes have minimum order amounts and expiry dates — the cart will tell you if a code does not apply. Try GLOW10 for 10% off.</p>
        </details>
        <details class="faq-item">
            <summary>How do reviews work?</summary>
            <p>Only verified buyers — customers who actually purchased the product — can leave a review, and each customer can review a product once. Reviews are published after a quick admin check to keep out spam.</p>
        </details>
    </section>
    <p class="static-cta">Still stuck? <a href="<?php echo e(url('contact')); ?>">Contact us</a> — we reply within 1–2 business days.</p>
</div>
