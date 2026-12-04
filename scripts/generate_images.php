<?php // FILE: /scripts/generate_images.php
// Generates the 30 seeded product placeholder SVGs (p01.svg .. p30.svg).
// Run from the project root:  php scripts/generate_images.php
// Each image has a distinct pastel gradient, the product initial, and a category label.
$products = [
    ['Velvet Matte Foundation', 'FACE'], ['Radiant Glow BB Cream', 'FACE'],
    ['Silk Finish Setting Powder', 'FACE'], ['Poreless Primer', 'FACE'],
    ['Full Coverage Concealer', 'FACE'], ['Dewy Finish Cushion Foundation', 'FACE'],
    ['Everyday Eyeshadow Palette', 'EYES'], ['Volumizing Mascara', 'EYES'],
    ['Precision Liquid Eyeliner', 'EYES'], ['Brow Defining Pencil', 'EYES'],
    ['Shimmer Eyeshadow Duo', 'EYES'], ['Velvet Matte Lipstick', 'LIPS'],
    ['Hydrating Lip Tint', 'LIPS'], ['Long-Wear Liquid Lipstick', 'LIPS'],
    ['Nourishing Lip Balm', 'LIPS'], ['Glossy Lip Oil', 'LIPS'],
    ['Plumping Lip Gloss', 'LIPS'], ['Powder Blush', 'CHEEKS'],
    ['Cream Blush Stick', 'CHEEKS'], ['Baked Bronzer', 'CHEEKS'],
    ['Liquid Blush Drops', 'CHEEKS'], ['Hydrating Face Serum', 'SKINCARE'],
    ['Gentle Foaming Cleanser', 'SKINCARE'], ['Daily Moisturizer SPF 30', 'SKINCARE'],
    ['Vitamin C Brightening Serum', 'SKINCARE'], ['Overnight Repair Night Cream', 'SKINCARE'],
    ['Soothing Rose Toner', 'SKINCARE'], ['Pro Blend Makeup Brush Set', 'TOOLS'],
    ['Beauty Blending Sponge Duo', 'TOOLS'], ['LED Vanity Mirror', 'TOOLS'],
];
$gradients = [
    ['#f7d6d9', '#e8a2a8'], ['#fbe3d8', '#f2b8a0'], ['#fdeef0', '#eec3d6'],
    ['#fff1e6', '#f2c9a0'], ['#f6e3f0', '#d9a8c8'], ['#fbe9e7', '#ef9a9a'],
    ['#fce4ec', '#f48fb1'], ['#f3e5f5', '#ce93d8'], ['#fff8e1', '#ffe082'],
    ['#e8f5e9', '#a5d6a7'], ['#e3f2fd', '#90caf9'], ['#ede7f6', '#b39ddb'],
];
$outDir = __DIR__ . '/../public/img/products/';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}
$count = 0;
foreach ($products as $i => $p) {
    $n = $i + 1;
    [$c1, $c2] = $gradients[$i % count($gradients)];
    $initial = htmlspecialchars(mb_substr($p[0], 0, 1), ENT_QUOTES, 'UTF-8');
    $label = htmlspecialchars($p[1], ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($p[0], ENT_QUOTES, 'UTF-8');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600" role="img" aria-label="' . $name . '">' . "\n"
        . '  <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $c1 . '"/><stop offset="1" stop-color="' . $c2 . '"/></linearGradient></defs>' . "\n"
        . '  <rect width="600" height="600" fill="url(#g)"/>' . "\n"
        . '  <circle cx="300" cy="270" r="150" fill="#ffffff" fill-opacity="0.35"/>' . "\n"
        . '  <circle cx="300" cy="270" r="110" fill="#ffffff" fill-opacity="0.45"/>' . "\n"
        . '  <text x="300" y="300" font-family="Georgia, serif" font-size="120" fill="#2b2b2b" text-anchor="middle">' . $initial . '</text>' . "\n"
        . '  <text x="300" y="470" font-family="Georgia, serif" font-size="26" fill="#2b2b2b" text-anchor="middle">' . $label . '</text>' . "\n"
        . '  <text x="300" y="505" font-family="Georgia, serif" font-size="18" fill="#2b2b2b" text-anchor="middle" opacity="0.7">GlowLab</text>' . "\n"
        . '</svg>' . "\n";
    file_put_contents($outDir . sprintf('p%02d.svg', $n), $svg);
    $count++;
}
echo "Generated {$count} product images in {$outDir}\n";
