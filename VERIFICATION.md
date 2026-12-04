# GlowLab — Fix-up & Verification Report

Date: 2026-12-04. Scope: cross-agent inconsistency fixes only — the site was
not rebuilt. All fixes were edited in place under `~/workspace/glowlab/`.

## Fixes applied

1. **`includes/helpers.php` — `redirect()` double-URL (fixed).**
   `redirect()` used to do `header('Location: ' . url($path))` unconditionally,
   but ~39 call sites already pass `url('...')`, which would have produced
   `BASE_URL . BASE_URL . 'route'`. `redirect()` is now idempotent: a path
   already starting with `http://`, `https://`, or `BASE_URL` is used as-is;
   anything else is passed through `url()`. No call sites were edited.
2. **`index.php` — controller scope (fixed).**
   `glowlab_controller()` now declares `global $pdo, $route, $method;` before
   requiring the controller file, so every controller inherits the shared
   variables. Verified: `AccountController`, `AdminController`,
   `AuthController`, and `ReviewController` all use `$pdo` with no `global`
   of their own and now work without per-file edits.
3. **`includes/bootstrap.php` — guest cart badge (fixed).**
   `cart_count()` used to query `cart_items` by `session_id` for guests, but
   guest carts live in `$_SESSION['cart']` (see `models/Cart.php`). Guests
   now get the sum of `$_SESSION['cart']` quantities, accepting plain int
   values as well as `['qty' => n]` / `['quantity' => n]` array entries.
   Logged-in users still query the DB. `try/catch` kept.
4. **Admin reviews schema mismatch (fixed).**
   `database/install.sql` has `reviews.is_approved TINYINT` (0 = pending,
   1 = approved) and **no** `status` column. Fixed in
   `controllers/AdminController.php`: dashboard pending count is now
   `WHERE is_approved = 0`; the list filter maps `pending` → `is_approved = 0`
   and `approved` → `is_approved = 1`; approve runs
   `UPDATE reviews SET is_approved = 1`; reject **deletes** the row (no
   rejected state exists). `views/admin/reviews.php`: removed the Rejected
   filter button; badge and Approve/Reject buttons now key off
   `is_approved`. Grep after fixing: zero remaining `reviews` + `status`
   column references (the only `?status=pending/approved` hits are the URL
   query parameter name, which the controller maps to `is_approved`; all
   other `status` hits are the unrelated `orders.status` column). No
   `reviews.status` column was added, per instructions.
5. **`includes/helpers.php` — `product_image_url()` (fixed).**
   Signature widened from `?string` to `string|array|null`; an array argument
   uses `$image['image'] ?? $image['image_path'] ?? null`. This covers
   `views/admin/products.php` (passes the whole product row `$p`) and
   `views/admin/product_form.php` (passes an array). All other call sites
   pass strings (gallery image filenames, `$item['image']`) and were already
   correct — no other mismatch found.
6. **Secondary mismatches (checked, fixed where real).**
   - Newsletter CSV export (`AdminController.php`): removed the `Name` column
     — `newsletter_subscribers` has no name column. Header is now
     `ID, Email, Subscribed At`. Also removed the dead `Name` column from
     `views/admin/subscribers.php` (it always rendered `—`).
   - `includes/header.php`: `<meta name="csrf-token">` was already present;
     added the missing `<meta name="base-url" content="BASE_URL">` that
     `public/js/app.js` (`baseUrl()` / `glUrl()`) reads.
   - `old()` signature: already `old(string $key, string $default = '')`, so
     the admin login view's `old('email', '')` call was already valid —
     no change needed.
   - `address_line` / `address_line1/2`: no mismatch — `install.sql`,
     `models/User.php`, `controllers/AccountController.php`,
     `controllers/CheckoutController.php`, and all views consistently use
     the single `address_line` column. No change needed.
   - No schema change was required, so root `install.sql` and
     `database/install.sql` remain byte-identical (`diff` clean).

7. **Extra fix found during verification — `.htaccess` `RewriteBase /`
   (fixed).** `RewriteBase /` forces rewrites to the document root, which
   breaks every route when the site lives in a subfolder such as
   `http://localhost/glowlab/` (the stated XAMPP target). Removed the line
   with an explanatory comment; the relative substitution now resolves
   against the `.htaccess` directory, which is correct at both a domain
   root and in a subfolder.

## Verification results

- **PHP syntax:** PHP 8.3.6 was installed on this VM via apt
  (`apt-get install -y php-cli php-mbstring`) so `php -l` could run.
  **Result: all 66 `.php` files pass, 0 failures** (run after every edit).
- **TODO / pseudo-code grep:** zero hits for `TODO`, `FIXME`, `XXX`, or
  `add your code here` in all project files (excluding `CONTRACT.md`). The
  only literal `...` hits are legitimate UI text (`Search products...`
  placeholder) and a docblock — not pseudo-code.
- **Routes:** all 49 routes listed in `CONTRACT.md` have a `case` in
  `index.php`. A scripted audit of all 175 `url('...')` call sites found
  **zero unknown targets**; the only raw `href` not using `url()` is
  `install.php`, which is a real file. Nav, admin nav, footer, checkout,
  and invoice links spot-checked against the route list.
- **Images:** 30 product SVGs (`public/img/products/p01.svg` … `p30.svg`)
  exist, plus `public/img/placeholder.svg`.
- **Brace/paren scan:** an early crude scan flagged files, but a corrected
  scan plus the authoritative `php -l` run (66/66) showed those flags were
  scanner artifacts (quotes/apostrophes in CSS/strings). No real imbalance.
- **Package:** `~/workspace/glowlab.zip` — 124 files, 167,224 bytes
  (~163 KB). Contains `install.php`, `install.sql`, `database/install.sql`,
  `index.php`, `README.md`, `config/`, `controllers/`, `views/`,
  `public/css/`, `public/js/`, and both `.htaccess` files
  (`glowlab/.htaccess` and `glowlab/public/uploads/.htaccess`).
  `CONTRACT.md` and any `agents/` internals are excluded (no `agents/`
  directory exists in the project).

## Remaining known limits (not fixed here)

- **No live MySQL end-to-end test was possible on this VM.** There is no
  MySQL/MariaDB server or Apache here, so register → login → cart →
  checkout → order, stock deduction, and the installer were verified only
  statically (syntax, route/link audit, schema-vs-code grep). The first
  real test must be on XAMPP: import `install.sql` (or run `install.php`)
  and walk the README test checklist.
- `install.sql` was not executed against a live database here, so a MySQL
  import has not been proven on this machine — but the file is unchanged
  from the build agents' version and `php -l` + schema/code consistency
  checks pass.
- The `VERIFICATION.md` file itself was added after the zip was first
  built; the zip was rebuilt to include it.
