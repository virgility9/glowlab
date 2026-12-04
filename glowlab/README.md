# GlowLab — Makeup & Cosmetics E-Commerce

GlowLab is a complete, fully working makeup and cosmetics online store built with
plain PHP 8.1+ (PDO), MySQL/MariaDB, HTML5, CSS3 and vanilla JavaScript.
No Composer, no frameworks, no paid services, and no internet connection is
needed to run it. All product images are local SVG placeholders, so the site
works fully offline.

Palette: blush pink, cream and charcoal. Serif headings, clean sans-serif body.
Mobile-first and responsive, with a hamburger menu on mobile.

## Features

**Storefront**

- Home page: hero, featured categories, best sellers, new arrivals, newsletter signup (saved to the database)
- Catalog: Face, Eyes, Lips, Cheeks, Skincare and Tools, with brand / price / shade filters, sorting and pagination
- Live search with AJAX suggestions
- Product page: gallery, description, ingredients, shade swatches, stock status, quantity stepper, reviews/ratings, related products
- Cart: guest (session) and logged-in (database), merged on login, AJAX add / update / remove, discount codes, shipping and tax calculated server-side
- Wishlist (logged-in customers)
- Checkout: address, shipping method, Cash on Delivery or a clearly labelled **demo** card flow, stock deducted inside a database transaction, order confirmation page and printable invoice
- Reviews: verified buyers only, one review per product, admin approval before publishing
- Static pages: About, Contact (messages saved to the database), FAQ, Shipping & Returns, custom 404 page

**Accounts**

- Register, login, logout, forgot / reset password (the reset token is saved in the database and the reset link is shown on screen, since there is no mail server)
- Profile edit, change password, address book, order history with order details

**Admin panel (`/admin`)**

- Separate login, role check on every page
- Dashboard: total sales, orders today, low-stock alerts, top products, and a pure CSS bar chart of the last 7 days of sales
- Full CRUD for products (image upload, variants/shades, sale price, SKU, stock), categories, brands and discount codes
- Orders: list, filter by status, view details, update status, automatic restock on cancellation
- Customers, review moderation, contact messages, newsletter subscribers with CSV export

## Folder Structure

```text
glowlab/
├── .htaccess                      Friendly URLs (rewrites to index.php)
├── index.php                      Front controller / router
├── install.php                    Web installer (delete after installing)
├── install.sql                    Full database: tables, keys, seed data
├── README.md
├── config/
│   └── config.php                 SITE_NAME = "GlowLab", DB settings, BASE_URL
├── includes/
│   ├── bootstrap.php              Session, loads db/csrf/auth/helpers, $pdo
│   ├── db.php                     PDO connection (prepared statements, emulation off)
│   ├── csrf.php                   CSRF token generation / verification
│   ├── auth.php                   require_login(), require_admin(), throttling
│   ├── helpers.php                e(), money(), url(), asset(), flash(), old(), ...
│   ├── header.php                 Site header + navigation
│   └── footer.php                 Site footer + scripts
├── models/
│   ├── Product.php                Product queries
│   ├── Cart.php                   Cart logic (guest + logged-in, merge)
│   ├── Order.php                  Order creation, stock deduction
│   ├── User.php                   User / account queries
│   └── Review.php                 Review queries
├── controllers/
│   ├── HomeController.php         Home page
│   ├── ShopController.php         Catalog, filters, sorting, pagination
│   ├── ProductController.php      Product page
│   ├── CartController.php         Cart actions + discount codes
│   ├── CheckoutController.php     Checkout, order placement, invoice
│   ├── WishlistController.php     Wishlist toggle
│   ├── PageController.php         About, Contact, FAQ, Shipping, 404
│   ├── ApiController.php          Live search JSON API
│   ├── AuthController.php         Login / register / forgot / reset
│   ├── AccountController.php      Profile, password, addresses, orders
│   ├── ReviewController.php       Submit a review
│   └── AdminController.php        Whole admin panel (all admin routes)
├── views/
│   ├── home.php  shop.php  product.php  cart.php
│   ├── checkout.php  checkout_success.php  invoice.php  wishlist.php
│   ├── partials/product_card.php
│   ├── auth/  login.php  register.php  forgot.php  reset.php
│   ├── account/  dashboard.php  profile.php  password.php  addresses.php
│   │             orders.php  order_detail.php
│   ├── pages/  about.php  contact.php  faq.php  shipping.php  404.php
│   └── admin/
│       ├── login.php  dashboard.php  products.php  product_form.php
│       ├── categories.php  brands.php  codes.php
│       ├── orders.php  order_detail.php  customers.php
│       ├── reviews.php  messages.php  subscribers.php
│       └── _nav.php
├── public/
│   ├── css/style.css              Complete mobile-first stylesheet
│   ├── js/app.js                  Vanilla JS (nav, search, cart, wishlist...)
│   ├── img/products/p01.svg … p30.svg   Local product images
│   ├── img/placeholder.svg
│   └── uploads/                   Product uploads (PHP execution blocked)
└── database/
    └── install.sql                Copy of the root install.sql
```

## XAMPP Setup (Windows)

### 1. Install XAMPP

1. Download XAMPP for Windows (PHP 8.1 or newer) from
   <https://www.apachefriends.org> and install it, for example to `C:\xampp`.
2. Open the **XAMPP Control Panel**.

### 2. Copy the project

Copy the `glowlab` folder into the web root:

```text
C:\xampp\htdocs\glowlab\
```

So `index.php` is at `C:\xampp\htdocs\glowlab\index.php`.

### 3. Start Apache and MySQL

In the XAMPP Control Panel, click **Start** next to **Apache** and **MySQL**.
Both rows should turn green. If Apache will not start, see
“Troubleshooting — port 80 conflict” below.

### 4. Create the database — pick ONE method

**Method A — web installer (easiest):**

1. Open <http://localhost/glowlab/install.php> in your browser.
2. Check the database settings (host `localhost`, user `root`, empty password,
   database `glowlab` — these match a default XAMPP install). Change them only
   if your MySQL setup is different.
3. Click **Install**. The installer creates the database, all tables and the
   seed data, then shows the default login credentials.
4. **Delete `install.php` immediately afterwards** — leaving it in place would
   let anyone re-create the database.

**Method B — phpMyAdmin:**

1. Open <http://localhost/phpmyadmin>.
2. Click the **Import** tab.
3. Choose `C:\xampp\htdocs\glowlab\install.sql` and click **Go**.
4. The import creates the `glowlab` database with all tables and seed data.

### 5. Open the store

Go to <http://localhost/glowlab/> — you should see the GlowLab home page
with products, categories and no PHP errors or warnings.

### 6. Check the database settings (only if the defaults differ)

`config/config.php` holds the site name (`SITE_NAME`), the database
credentials and the `BASE_URL` auto-detection. On a default XAMPP install
nothing needs changing: user `root`, no password, database `glowlab`.

## Default Credentials

| Role     | Email               | Password     | Where to sign in                          |
|----------|---------------------|--------------|-------------------------------------------|
| Admin    | `admin@glowlab.ph`  | `admin123`   | <http://localhost/glowlab/admin/login>    |
| Customer | `maria@example.com` | `customer123`| <http://localhost/glowlab/login>          |

> Change both passwords after your first login (admin: there is no
> self-service admin password change in the panel — update the `users` table
> with a fresh `password_hash()` value; customers can change theirs from
> **Account → Change Password**).

## Discount Codes (seeded)

| Code       | Discount        | Minimum order |
|------------|-----------------|---------------|
| `GLOW10`   | 10% off         | —             |
| `WELCOME15`| 15% off         | ₱500          |
| `FREESHIP` | ₱150 fixed off  | ₱1,000        |

Codes are applied on the cart page and managed in the admin panel under
**Discount Codes**.

## How to Test Each Feature (end-to-end checklist)

### Storefront

- [ ] **Home** — open <http://localhost/glowlab/>: hero, categories, best
      sellers and new arrivals all render; the newsletter form accepts an
      email and the address appears in **Admin → Subscribers**.
- [ ] **Catalog** — open **Shop**: all six categories (Face, Eyes, Lips,
      Cheeks, Skincare, Tools) are listed. Filter by brand and price, sort by
      price/name, and page through the results.
- [ ] **Live search** — type at least 2 letters (for example `lip`) in the
      header search box: a suggestion dropdown appears; clicking a suggestion
      opens that product.
- [ ] **Product page** — open any product: gallery image, description,
      ingredients, shade swatches (clicking a swatch updates the selected
      shade), stock status, quantity stepper, reviews and related products.
- [ ] **Cart as a guest** — add products without logging in, change quantities
      and remove items (AJAX, no page reload for add/remove). Close and reopen
      the browser tab: the guest cart is still there (session).
- [ ] **Discount code** — on the cart page enter `GLOW10`: the total drops by
      10%. Try `WELCOME15` with a cart under ₱500: it is rejected with a
      friendly message.
- [ ] **Wishlist** — click the heart on a product while logged in: it fills
      in; the product appears on the **Wishlist** page; click again to remove.
- [ ] **Register & login** — register a new account, log out, log back in.
      A guest cart created before login is merged into the account cart.
- [ ] **Forgot password** — request a reset: the reset link is shown on
      screen (no mail server). Open it, set a new password, log in with it.
- [ ] **Checkout (COD)** — add items, go to checkout, fill in the address,
      choose a shipping method and **Cash on Delivery**, place the order:
      you land on the order confirmation page and the product stock has
      decreased (check the product page or the admin panel).
- [ ] **Checkout (card, demo)** — repeat checkout choosing **Card**: the card
      fields appear with a clear “Demo — no real payment is processed” label.
      No real charge is ever made.
- [ ] **Out of stock** — a product with 0 stock shows “Out of stock” and
      cannot be added to the cart; checkout refuses an order if stock ran out.
- [ ] **Invoice** — from the order confirmation or **Account → Orders**,
      open **Invoice** and use the browser print function: the print view
      hides the header, footer and buttons.
- [ ] **Reviews** — after a delivered order, leave a review on a product you
      bought (verified buyer badge). A second review for the same product is
      refused. The review stays hidden until an admin approves it.
- [ ] **Static pages** — About, Contact (sending a message saves it;
      it appears in **Admin → Messages**), FAQ, Shipping & Returns, and a
      made-up URL such as `/glowlab/this-page-does-not-exist` shows the
      custom 404 page.
- [ ] **Mobile** — shrink the browser window below 768 px: the hamburger
      menu appears, product grids collapse to two columns, tables scroll
      horizontally.

### Admin panel

- [ ] **Login** — sign in at `/admin/login` with the admin credentials above.
      Five wrong passwords in a row locks admin login for 15 minutes.
      Customer accounts cannot sign in here.
- [ ] **Dashboard** — total sales, orders today, low-stock list, top products
      and the 7-day sales bar chart all show figures from the seeded data.
- [ ] **Add a product** — **Products → Add Product**: fill in the form,
      upload a JPG/PNG/WebP/GIF image (max 2 MB), add two shades, save.
      The product appears on the storefront immediately.
- [ ] **Edit a product** — change the price and add a sale price: the
      storefront shows the struck-through price. Set stock to 0: the
      storefront shows “Out of stock”.
- [ ] **Upload validation** — try uploading a `.php` file or a file over
      2 MB: it is rejected with a friendly error and nothing is saved.
- [ ] **Categories & brands** — add, edit and delete a category/brand.
      Deleting one that still has products is refused.
- [ ] **Discount codes** — add a new code, then use it on the storefront
      cart; deactivate it and confirm it no longer works.
- [ ] **Orders** — filter the order list by status. Open an order, change
      its status to **Cancelled**: the ordered items are restocked
      (product stock goes back up). Change it back: stock is deducted again.
- [ ] **Customers** — the customer list shows order counts and total spent.
- [ ] **Reviews** — approve a pending review: it appears on the product page.
      Reject or delete others.
- [ ] **Messages** — read a contact message, mark it as read, delete it.
- [ ] **Subscribers** — export the subscriber list as CSV and open it in a
      spreadsheet app.

## Security Notes

- All database access uses PDO prepared statements with emulated prepares off.
- Passwords are stored with `password_hash()` / verified with `password_verify()`.
- Every POST form and AJAX request carries a CSRF token; every POST handler verifies it.
- All output is escaped with `htmlspecialchars()` via `e()`.
- Uploads are checked with `finfo` MIME detection plus an extension whitelist,
  a 2 MB limit, and random filenames; `public/uploads/.htaccess` blocks PHP execution.
- Admin and customer sessions are separate (`$_SESSION['admin_id']` vs
  `$_SESSION['user_id']`); every admin page calls `require_admin()`.
- Prices, discounts, shipping and tax are always recalculated server-side —
  nothing from the client is trusted. Stock is deducted inside a database
  transaction at checkout.
- Login is throttled: 5 failed admin attempts locks the login for 15 minutes.

## Troubleshooting

### The site shows a blank page or PHP errors

- Turn on error display temporarily to see the message: in `php.ini`
  (`C:\xampp\php\php.ini`) set `display_errors = On` and restart Apache.
  Remember to turn it off again afterwards.
- Make sure the files are in `C:\xampp\htdocs\glowlab\` and you are opening
  <http://localhost/glowlab/> — not opening `index.php` directly from
  Explorer (double-clicking a PHP file does not run it).

### mod_rewrite / friendly URLs do not work (links show `?route=` or 404)

- Check that Apache's rewrite module is enabled: in
  `C:\xampp\apache\conf\httpd.conf` the line
  `LoadModule rewrite_module modules/mod_rewrite.so` must NOT start with `#`.
- Check that `.htaccess` files are honoured: in the same file, the
  `<Directory "C:/xampp/htdocs">` section must say
  `AllowOverride All` (not `AllowOverride None`).
- Restart Apache after changing `httpd.conf`.
- Confirm `.htaccess` was actually copied: Windows Explorer sometimes hides
  it. In the `glowlab` folder it must exist next to `index.php`.
- If the store still works with `?route=shop` URLs but not with `/shop`,
  rewrite is the problem — the fix above covers it.

### Database connection fails ("could not find driver" / "Access denied")

- **“could not find driver”**: the PDO MySQL extension is off. In
  `C:\xampp\php\php.ini` make sure `extension=pdo_mysql` is uncommented,
  then restart Apache.
- **“Access denied for user 'root'”**: your MySQL root account has a password
  (default XAMPP has none). Edit the password in `config/config.php` to
  match, or set the root password back to empty in phpMyAdmin.
- **“Unknown database 'glowlab'”**: the database was not created. Run
  `install.php` or import `install.sql` in phpMyAdmin (step 4 above).
- **MySQL will not start at all**: check the XAMPP Control Panel logs —
  usually another MySQL instance is already running, or the data folder is
  locked. Stop the other MySQL service first.

### Uploads fail ("Could not save the uploaded image")

- Make sure `C:\xampp\htdocs\glowlab\public\uploads\` exists and is writable:
  right-click the folder → **Properties** → uncheck **Read-only**, or give
  the Windows user that runs Apache write access to it.
- In `php.ini`, `upload_max_filesize` and `post_max_size` must each be at
  least `2M` (the app also enforces a 2 MB limit itself).
- Uploads larger than the PHP limits fail before the app ever sees them —
  the browser just gets an empty upload. Raise the limits and restart Apache.

### BASE_URL / links point to the wrong place

- `BASE_URL` is auto-detected in `config/config.php` from the request host
  and script directory, so a subfolder install such as
  `http://localhost/glowlab/` works without editing anything.
- If you move the project (for example to `http://localhost/store/glowlab/`),
  just move the folder — the detection follows it.
- If links still point at the old location, clear the browser cache and
  check that `config/config.php` was not edited to hard-code a URL.
- If you run Apache on a different port (for example 8080), use the full
  address in the browser: `http://localhost:8080/glowlab/`.

### Apache will not start — port 80 conflict

- Another program is already using port 80 (common culprits: Skype, IIS,
  another Apache, or Windows' built-in World Wide Web Publishing Service).
- In the XAMPP Control Panel, click **Netstat** to see what owns port 80,
  then stop that program or service.
- Alternative: change Apache's port in `C:\xampp\apache\conf\httpd.conf`
  (`Listen 80` → `Listen 8080` and `ServerName localhost:80` →
  `ServerName localhost:8080`), restart Apache, and open
  `http://localhost:8080/glowlab/`.

### Images do not show

- Product images are local SVG files in `public/img/products/`. If they are
  missing, run the generator script (see `scripts/generate_images.php`) or
  re-copy the `public/img/` folder.
- Uploaded images live in `public/uploads/` — if an uploaded image 404s,
  check the file actually exists there and that the folder is readable.

### "Page not found" on a real page

- Check the route spelling against the route list in `index.php`
  (`shop`, `product?id=1`, `cart`, `checkout`, `admin`, ...).
- If every pretty URL 404s but `index.php?route=shop` works, see
  “mod_rewrite” above.

## License

Built as a self-contained demo store. All product data, images and copy are
placeholders — replace them with your real catalog before going live.
