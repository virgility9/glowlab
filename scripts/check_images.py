#!/usr/bin/env python3
# FILE: /scripts/check_images.py
# Guard against the cart-page image blow-up (2026-12-04): every <img> in
# views/includes must be size-bounded — either width+height attributes, or a
# CSS rule that fixes its rendered box (a bare <img> with no size renders at
# the photo's natural size, up to 3840px, and fills the screen).
# Also flags any class used in a view that has no rule in style.css, which
# is how the unstyled cart layout happened in the first place.
# Run: python3 scripts/check_images.py   (exit 1 on any failure)
#
# PHP handling: <?php ... ?> and <?= ... ?> blocks are stripped BEFORE
# scanning, because a raw regex over PHP source truncates
# <img src="<?php ... ?>"> at the "?>" (hiding the width/height attributes
# that follow it) and turns dynamic class attributes such as
# class="badge-status-<?php echo e($o['status']); ?>" into garbage tokens
# (badge-status-, echo, e($o['status']);, ?>). A class attribute that still
# contains "<?" after stripping (unclosed block) is skipped wholesale.
# views/invoice.php is excluded from the class-coverage check ONLY: it is a
# standalone document with its own inline <style>, so its classes live
# there, not in style.css. Its <img> tags are still checked.
import re, sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
CSS = (ROOT / "public" / "css" / "style.css").read_text()
css_classes = set(re.findall(r"\.([A-Za-z0-9_-]+)", CSS))

PHP_BLOCK = re.compile(r"<\?(?:php|=).*?\?>", re.S)

def strip_php(text):
    return PHP_BLOCK.sub("", text)

# A CSS rule fixes an <img>'s box only if it sets BOTH width and height
# (real properties, not max-width/max-height alone — a max-width-only rule
# still lets a tall photo render at its natural height).
def _has_width_and_height(rule_body):
    return (re.search(r"(?<![\w-])width\s*:", rule_body) is not None
            and re.search(r"(?<![\w-])height\s*:", rule_body) is not None)

# ".some-class img { width: ...; height: ... }" — ancestor-boxed images
# (e.g. .category-card-photo img inside its fixed 150px box).
img_box_ancestors = set()
for m in re.finditer(r"\.([A-Za-z0-9_-]+)\s+img\s*\{([^}]*)\}", CSS):
    if _has_width_and_height(m.group(2)):
        img_box_ancestors.add(m.group(1))
# ".some-class { width: ...; height: ... }" — images carrying that class
# themselves (e.g. .form-preview-img).
sized_classes = set()
for m in re.finditer(r"\.([A-Za-z0-9_-]+)\s*\{([^}]*)\}", CSS):
    if _has_width_and_height(m.group(2)):
        sized_classes.add(m.group(1))

fails = []
FILES = sorted((ROOT / "views").rglob("*.php")) + sorted((ROOT / "includes").glob("*.php"))

# 1. Every <img> must be size-bounded: width+height attributes, or a CSS
# rule that fixes its box (its own class, or an ancestor class on the same
# source line, e.g. <span class="category-card-photo"><img ...>).
for php in FILES:
    text = strip_php(php.read_text())
    rel = php.relative_to(ROOT)
    for m in re.finditer(r"<img[^>]*>", text):
        img = m.group(0)
        if 'width="' in img and 'height="' in img:
            continue
        bounded = False
        for attr in re.findall(r'class="([^"]+)"', img):
            if any(name in sized_classes for name in attr.split()):
                bounded = True
        if not bounded:
            line_start = text.rfind("\n", 0, m.start()) + 1
            line_end = text.find("\n", m.end())
            line = text[line_start:line_end if line_end != -1 else len(text)]
            for attr in re.findall(r'class="([^"]+)"', line):
                if any(name in img_box_ancestors for name in attr.split()):
                    bounded = True
        if not bounded:
            fails.append(f"{rel}: <img> without width+height and no fixed CSS box: {img[:110]}")

# 2. Every class used in a view must have a CSS rule.
# Skipped: js-* (JS hooks, not styles), is-* (state flags), cat-* (dynamic
# per-category suffixes), js-toast, and bare dynamic prefixes left over
# after stripping (badge-status-, alert-) whose suffix is rendered by PHP.
for php in FILES:
    rel = php.relative_to(ROOT)
    if rel == Path("views/invoice.php"):
        continue  # standalone document, own inline <style>
    text = strip_php(php.read_text())
    for attr in re.findall(r'class="([^"]+)"', text):
        if "<?" in attr:
            continue
        for name in attr.split():
            if not re.fullmatch(r"[A-Za-z0-9_-]+", name):
                continue
            if name.startswith(("js-", "is-", "cat-")) or name == "js-toast":
                continue
            if name.endswith("-"):
                continue  # bare dynamic prefix, e.g. badge-status-
            if name not in css_classes:
                fails.append(f"{rel}: class .{name} has no CSS rule")

if fails:
    print(f"FAIL: {len(fails)} problem(s)")
    for f in fails:
        print(" -", f)
    sys.exit(1)
print("OK: every <img> is size-bounded and every view class has a CSS rule")
