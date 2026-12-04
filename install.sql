-- FILE: /database/install.sql
-- GlowLab database installer. Import via phpMyAdmin or run install.php.
CREATE DATABASE IF NOT EXISTS glowlab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE glowlab;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `wishlist`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `addresses`;
DROP TABLE IF EXISTS `discount_codes`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `newsletter_subscribers`;
DROP TABLE IF EXISTS `brands`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  phone VARCHAR(30) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE addresses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  label VARCHAR(60) NOT NULL DEFAULT 'Home',
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address_line VARCHAR(255) NOT NULL,
  city VARCHAR(100) NOT NULL,
  postal_code VARCHAR(20) NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_addresses_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE brands (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_brands_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  brand_id INT NOT NULL,
  name VARCHAR(160) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  description TEXT NOT NULL,
  ingredients TEXT NULL,
  price DECIMAL(10,2) NOT NULL,
  sale_price DECIMAL(10,2) NULL,
  sku VARCHAR(60) NOT NULL UNIQUE,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  is_new TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE RESTRICT,
  INDEX idx_products_category (category_id),
  INDEX idx_products_brand (brand_id),
  INDEX idx_products_slug (slug),
  INDEX idx_products_featured (is_featured),
  INDEX idx_products_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE product_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  image VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_product_images_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE product_variants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  hex_code VARCHAR(7) NULL,
  stock INT NOT NULL DEFAULT 0,
  price_adjust DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_variants_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  session_id VARCHAR(128) NULL,
  product_id INT NOT NULL,
  variant_id INT NULL,
  quantity INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  INDEX idx_cart_user (user_id),
  INDEX idx_cart_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE wishlist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_wishlist (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  INDEX idx_wishlist_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  order_number VARCHAR(40) NOT NULL UNIQUE,
  status ENUM('pending','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  payment_method ENUM('cod','card') NOT NULL DEFAULT 'cod',
  payment_status VARCHAR(30) NOT NULL DEFAULT 'pending',
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount_code VARCHAR(40) NULL,
  shipping_name VARCHAR(120) NOT NULL,
  shipping_address VARCHAR(255) NOT NULL,
  shipping_city VARCHAR(100) NOT NULL,
  shipping_postal VARCHAR(20) NOT NULL,
  shipping_phone VARCHAR(30) NOT NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_orders_user (user_id),
  INDEX idx_orders_status (status),
  INDEX idx_orders_number (order_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  variant_id INT NULL,
  product_name VARCHAR(160) NOT NULL,
  variant_name VARCHAR(100) NULL,
  price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
  INDEX idx_order_items_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL,
  title VARCHAR(160) NULL,
  comment TEXT NOT NULL,
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  is_approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_review (product_id, user_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_reviews_product (product_id),
  INDEX idx_reviews_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE discount_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  value DECIMAL(10,2) NOT NULL,
  min_order DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  usage_limit INT NULL,
  used_count INT NOT NULL DEFAULT 0,
  expires_at DATE NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_codes_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  token VARCHAR(128) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_resets_email (email),
  INDEX idx_resets_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(160) NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_contact_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE newsletter_subscribers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_newsletter_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed users
INSERT INTO users (id, name, email, password, role, phone) VALUES
(1, 'GlowLab Admin', 'admin@glowlab.ph', '$2b$10$yAX5zJLIIncfFGMNJ47o9edW1lqMAEM3S/I2fT/VX24Rzs4eVxlhG', 'admin', '09171234567'),
(2, 'Maria Dela Cruz', 'maria@example.com', '$2b$10$Ba6.N0Xgvm7COlFcQfCgn.o3Lz.xF64KdVUD0yOxwLLwpM2yaeG1y', 'customer', '09179876543');
INSERT INTO addresses (user_id, label, full_name, phone, address_line, city, postal_code, is_default) VALUES
(2, 'Home', 'Maria Dela Cruz', '09179876543', '123 Mango Street, Barangay Lahug', 'Cebu City', '6000', 1);
INSERT INTO categories (id, name, slug, description) VALUES
(1, 'Face', 'face', 'Flawless base makeup for every skin tone.'),
(2, 'Eyes', 'eyes', 'Palettes, mascaras, liners and brows.'),
(3, 'Lips', 'lips', 'Lipsticks, tints, glosses and balms.'),
(4, 'Cheeks', 'cheeks', 'Blush, bronzer and glow for a healthy flush.'),
(5, 'Skincare', 'skincare', 'Cleanse, hydrate and protect your skin.'),
(6, 'Tools', 'tools', 'Brushes, sponges and mirrors for pro results.');
INSERT INTO brands (id, name, slug, description) VALUES
(1, 'GlowLab', 'glowlab', 'Clean, skin-loving formulas made for everyday glow.'),
(2, 'Lumière', 'lumiere', 'Parisian-inspired luxury with a luminous finish.'),
(3, 'Velvetine', 'velvetine', 'Rich colour and velvet textures that last all day.'),
(4, 'Petal & Co', 'petal-and-co', 'Gentle botanical beauty inspired by fresh petals.'),
(5, 'Dewdrop', 'dewdrop', 'Hydration-first skincare and makeup for dewy skin.'),
(6, 'Matte Muse', 'matte-muse', 'Bold mattes and long-wear colour for statement looks.'),
(7, 'Golden Hour', 'golden-hour', 'Warm, sun-kissed shades for that golden-hour glow.'),
(8, 'PureBlush', 'pureblush', 'Simple, honest beauty with gentle ingredients.');
INSERT INTO products (id, category_id, brand_id, name, slug, description, ingredients, price, sale_price, sku, stock, image, is_featured, is_new, status) VALUES
(1, 1, 1, 'Velvet Matte Foundation', 'velvet-matte-foundation', 'A weightless matte foundation that blurs pores and evens skin tone for up to 12 hours. Its breathable, buildable formula blends seamlessly and never looks cakey, leaving a soft-focus velvet finish that photographs beautifully in any light.', 'Water, Cyclopentasiloxane, Titanium Dioxide, Niacinamide, Glycerin, Silica, Vitamin E, Hyaluronic Acid, Iron Oxides.', 899.00, 749.00, 'GL-001', 45, 'p01.jpg', 1, 0, 'active'),
(2, 1, 5, 'Radiant Glow BB Cream', 'radiant-glow-bb-cream', 'A multitasking BB cream that hydrates, primes, and perfects in one step. Sheer-to-medium coverage with a radiant, lit-from-within glow, plus SPF 25 to protect skin every day.', 'Water, Glycerin, Niacinamide, Titanium Dioxide, Squalane, Panthenol, Green Tea Extract, Vitamin E.', 649.00, NULL, 'GL-002', 60, 'p02.jpg', 0, 1, 'active'),
(3, 1, 2, 'Silk Finish Setting Powder', 'silk-finish-setting-powder', 'A feather-light translucent powder that locks makeup in place, controls shine, and smooths the look of fine lines without settling into them. Sets in seconds and stays comfortable all day.', 'Silica, Talc, Mica, Rice Powder, Vitamin E, Squalane.', 549.00, NULL, 'GL-003', 38, 'p03.jpg', 0, 0, 'active'),
(4, 1, 1, 'Poreless Primer', 'poreless-primer', 'A smoothing primer that instantly minimises the look of pores and fine lines, creating a flawless canvas for foundation. Makeup applies more evenly and lasts hours longer.', 'Water, Dimethicone, Glycerin, Niacinamide, Silica, Allantoin, Chamomile Extract.', 499.00, 399.00, 'GL-004', 52, 'p04.jpg', 1, 0, 'active'),
(5, 1, 3, 'Full Coverage Concealer', 'full-coverage-concealer', 'A creamy, full-coverage concealer that hides dark circles, blemishes, and redness without creasing. Blends like a dream and stays put from morning to midnight.', 'Water, Cyclopentasiloxane, Titanium Dioxide, Glycerin, Vitamin E, Caffeine, Hyaluronic Acid.', 429.00, NULL, 'GL-005', 64, 'p05.jpg', 0, 0, 'active'),
(6, 1, 4, 'Dewy Finish Cushion Foundation', 'dewy-finish-cushion-foundation', 'A cushion foundation soaked in a hydrating serum formula. Tap on for dewy, second-skin coverage that plumps and brightens, with buildable coverage and a fresh, healthy glow.', 'Water, Glycerin, Niacinamide, Squalane, Hyaluronic Acid, Rosehip Oil, Titanium Dioxide, Vitamin E.', 999.00, NULL, 'GL-006', 27, 'p06.jpg', 0, 1, 'active'),
(7, 2, 7, 'Everyday Eyeshadow Palette', 'everyday-eyeshadow-palette', 'Twelve buttery mattes and shimmers in warm neutrals, soft pinks, and rich browns. Blendable, highly pigmented, and made for everything from a soft daytime look to a smoky evening eye.', 'Talc, Mica, Iron Oxides, Silica, Vitamin E, Jojoba Oil, Squalane.', 1299.00, 999.00, 'GL-007', 33, 'p07.jpg', 1, 0, 'active'),
(8, 2, 6, 'Volumizing Mascara', 'volumizing-mascara', 'A volumizing mascara that lifts, lengthens, and thickens every lash without clumping or flaking. The hourglass brush coats even the smallest corner lashes for wide-awake eyes.', 'Water, Carnauba Wax, Beeswax, Castor Oil, Panthenol, Vitamin E, Iron Oxides.', 449.00, NULL, 'GL-008', 80, 'p08.jpg', 0, 0, 'active'),
(9, 2, 2, 'Precision Liquid Eyeliner', 'precision-liquid-eyeliner', 'A jet-black liquid liner with a fine felt tip for razor-sharp wings and precise lines. Smudge-proof, waterproof, and quick-drying, so your liner stays exactly where you put it.', 'Water, Acrylates Copolymer, Carbon Black, Glycerin, Panthenol, Vitamin E.', 379.00, NULL, 'GL-009', 72, 'p09.jpg', 0, 0, 'active'),
(10, 2, 8, 'Brow Defining Pencil', 'brow-defining-pencil', 'A slim, retractable brow pencil with a spoolie on the other end. Draws hair-like strokes that fill sparse areas naturally, with a waxy formula that holds brows in place all day.', 'Hydrogenated Vegetable Oil, Iron Oxides, Carnauba Wax, Vitamin E, Castor Oil.', 299.00, NULL, 'GL-010', 90, 'p10.jpg', 0, 1, 'active'),
(11, 2, 3, 'Shimmer Eyeshadow Duo', 'shimmer-eyeshadow-duo', 'Two complementary shimmer shades that add instant dimension and light to the eyes. Wear alone for a soft glow or layer over mattes for a sparkling finish.', 'Mica, Talc, Iron Oxides, Silica, Squalane, Vitamin E.', 549.00, NULL, 'GL-011', 41, 'p11.jpg', 0, 0, 'active'),
(12, 3, 6, 'Velvet Matte Lipstick', 'velvet-matte-lipstick', 'A richly pigmented matte lipstick with a velvety, comfortable finish. One swipe delivers full colour that lasts for hours without drying out your lips, thanks to a nourishing shea butter base.', 'Shea Butter, Jojoba Oil, Carnauba Wax, Vitamin E, Iron Oxides, Hyaluronic Acid.', 499.00, NULL, 'GL-012', 58, 'p12.jpg', 1, 0, 'active'),
(13, 3, 5, 'Hydrating Lip Tint', 'hydrating-lip-tint', 'A lightweight lip tint that stains lips with a fresh wash of colour while keeping them soft and hydrated. Build it up for a bolder look or wear one layer for a just-bitten effect.', 'Water, Glycerin, Hyaluronic Acid, Rosehip Oil, Vitamin E, Iron Oxides.', 349.00, NULL, 'GL-013', 76, 'p13.jpg', 0, 1, 'active'),
(14, 3, 3, 'Long-Wear Liquid Lipstick', 'long-wear-liquid-lipstick', 'A transfer-proof liquid lipstick that survives coffee, lunch, and long days. Intense colour in one coat, with a flexible matte finish that never cracks or flakes.', 'Isododecane, Dimethicone, Silica, Vitamin E, Jojoba Oil, Iron Oxides.', 549.00, NULL, 'GL-014', 47, 'p14.jpg', 0, 0, 'active'),
(15, 3, 8, 'Nourishing Lip Balm', 'nourishing-lip-balm', 'A buttery lip balm packed with shea butter and coconut oil. Repairs dry, chapped lips overnight and keeps them soft and smooth all day, with a subtle natural sheen.', 'Shea Butter, Coconut Oil, Beeswax, Vitamin E, Jojoba Oil.', 199.00, NULL, 'GL-015', 120, 'p15.jpg', 0, 0, 'active'),
(16, 3, 1, 'Glossy Lip Oil', 'glossy-lip-oil', 'A non-sticky lip oil that gives lips a glassy shine while deeply nourishing them. The tinted formula enhances your natural lip colour with a juicy, healthy glow.', 'Jojoba Oil, Squalane, Rosehip Oil, Vitamin E, Iron Oxides, Hyaluronic Acid.', 399.00, NULL, 'GL-016', 66, 'p16.jpg', 0, 1, 'active'),
(17, 3, 7, 'Plumping Lip Gloss', 'plumping-lip-gloss', 'A high-shine gloss with a gentle plumping effect for fuller-looking lips. The cushiony formula feels comfortable, never sticky, and wears beautifully alone or over lipstick.', 'Hydrogenated Polyisobutene, Jojoba Oil, Vitamin E, Peppermint Oil, Iron Oxides.', 429.00, NULL, 'GL-017', 54, 'p17.jpg', 0, 0, 'active'),
(18, 4, 4, 'Powder Blush', 'powder-blush', 'A silky powder blush that melts into skin for a natural, healthy flush. Buildable colour that blends effortlessly and lasts all day without fading or looking powdery.', 'Talc, Mica, Iron Oxides, Silica, Vitamin E, Jojoba Oil.', 449.00, NULL, 'GL-018', 63, 'p18.jpg', 1, 0, 'active'),
(19, 4, 5, 'Cream Blush Stick', 'cream-blush-stick', 'A creamy blush stick that glides on and blends with fingertips for a dewy, lit-from-within flush. Perfect for cheeks, lips, and anywhere you want a touch of colour.', 'Shea Butter, Jojoba Oil, Squalane, Vitamin E, Iron Oxides, Rosehip Oil.', 499.00, NULL, 'GL-019', 49, 'p19.jpg', 0, 1, 'active'),
(20, 4, 7, 'Baked Bronzer', 'baked-bronzer', 'A sun-kissed baked bronzer that warms up the complexion with a natural, golden glow. The finely milled powder blends seamlessly and never looks orange or muddy.', 'Mica, Talc, Iron Oxides, Silica, Vitamin E, Jojoba Oil.', 599.00, NULL, 'GL-020', 36, 'p20.jpg', 0, 0, 'active'),
(21, 4, 1, 'Liquid Blush Drops', 'liquid-blush-drops', 'Concentrated liquid blush drops that deliver a fresh, dewy flush with just one drop. Mix with foundation or moisturiser for an all-over glow, or dab on cheeks for targeted colour.', 'Water, Glycerin, Hyaluronic Acid, Squalane, Vitamin E, Iron Oxides, Rosehip Extract.', 549.00, NULL, 'GL-021', 44, 'p21.jpg', 0, 0, 'active'),
(22, 5, 5, 'Hydrating Face Serum', 'hydrating-face-serum', 'A lightweight hyaluronic acid serum that floods skin with moisture and plumps fine lines. Skin feels instantly hydrated and looks bouncier, smoother, and more radiant.', 'Water, Hyaluronic Acid, Glycerin, Niacinamide, Panthenol, Vitamin B5, Green Tea Extract.', 899.00, NULL, 'GL-022', 42, 'p22.jpg', 1, 0, 'active'),
(23, 5, 8, 'Gentle Foaming Cleanser', 'gentle-foaming-cleanser', 'A gentle foaming cleanser that removes makeup, sunscreen, and impurities without stripping skin. Leaves skin clean, soft, and never tight or dry.', 'Water, Glycerin, Cocamidopropyl Betaine, Chamomile Extract, Panthenol, Vitamin E.', 399.00, NULL, 'GL-023', 85, 'p23.jpg', 0, 0, 'active'),
(24, 5, 1, 'Daily Moisturizer SPF 30', 'daily-moisturizer-spf-30', 'A daily moisturiser with broad-spectrum SPF 30 that hydrates and protects in one step. Absorbs quickly with no white cast, and layers beautifully under makeup.', 'Water, Glycerin, Niacinamide, Titanium Dioxide, Squalane, Hyaluronic Acid, Vitamin E.', 649.00, NULL, 'GL-024', 57, 'p24.jpg', 0, 1, 'active'),
(25, 5, 2, 'Vitamin C Brightening Serum', 'vitamin-c-brightening-serum', 'A potent 15% vitamin C serum that brightens dull skin, fades dark spots, and boosts collagen for firmer, more even-toned skin. Noticeably more radiant skin in four weeks.', 'Water, Ascorbic Acid, Glycerin, Ferulic Acid, Vitamin E, Hyaluronic Acid, Orange Extract.', 999.00, NULL, 'GL-025', 31, 'p25.jpg', 0, 0, 'active'),
(26, 5, 3, 'Overnight Repair Night Cream', 'overnight-repair-night-cream', 'A rich overnight cream that repairs skin while you sleep. Ceramides and retinol work together to smooth texture, reduce fine lines, and wake up to softer, healthier skin.', 'Water, Shea Butter, Ceramides, Retinol, Squalane, Niacinamide, Vitamin E, Glycerin.', 799.00, NULL, 'GL-026', 39, 'p26.jpg', 0, 0, 'active'),
(27, 5, 4, 'Soothing Rose Toner', 'soothing-rose-toner', 'An alcohol-free rose toner that gently refreshes, hydrates, and balances skin after cleansing. Preps skin to absorb serums and moisturisers more effectively.', 'Rose Water, Glycerin, Hyaluronic Acid, Chamomile Extract, Panthenol, Vitamin E.', 449.00, NULL, 'GL-027', 68, 'p27.jpg', 0, 0, 'active'),
(28, 6, 1, 'Pro Blend Makeup Brush Set', 'pro-blend-makeup-brush-set', 'A 12-piece professional brush set with ultra-soft synthetic bristles for flawless foundation, blush, and eyeshadow application. Includes a vegan leather roll-up case for storage and travel.', 'Synthetic Taklon bristles, aluminium ferrules, wooden handles, vegan leather case.', 1499.00, 1199.00, 'GL-028', 24, 'p28.jpg', 1, 0, 'active'),
(29, 6, 8, 'Beauty Blending Sponge Duo', 'beauty-blending-sponge-duo', 'Two latex-free blending sponges that expand when wet for a seamless, airbrushed finish. Use damp for foundation and concealer, dry for powder products.', 'Latex-free polyurethane foam.', 299.00, NULL, 'GL-029', 95, 'p29.jpg', 0, 0, 'active'),
(30, 6, 7, 'LED Vanity Mirror', 'led-vanity-mirror', 'A Hollywood-style LED vanity mirror with three adjustable light temperatures and a touch dimmer. The crystal-clear glass and 10x magnifying spot mirror make every detail easy to see.', 'LED bulbs, tempered glass, ABS frame, USB power cable included.', 1999.00, NULL, 'GL-030', 18, 'p30.jpg', 0, 1, 'active');
INSERT INTO product_images (product_id, image, sort_order) VALUES
(1, 'p01.jpg', 0),
(2, 'p02.jpg', 0),
(3, 'p03.jpg', 0),
(4, 'p04.jpg', 0),
(5, 'p05.jpg', 0),
(6, 'p06.jpg', 0),
(7, 'p07.jpg', 0),
(8, 'p08.jpg', 0),
(9, 'p09.jpg', 0),
(10, 'p10.jpg', 0),
(11, 'p11.jpg', 0),
(12, 'p12.jpg', 0),
(13, 'p13.jpg', 0),
(14, 'p14.jpg', 0),
(15, 'p15.jpg', 0),
(16, 'p16.jpg', 0),
(17, 'p17.jpg', 0),
(18, 'p18.jpg', 0),
(19, 'p19.jpg', 0),
(20, 'p20.jpg', 0),
(21, 'p21.jpg', 0),
(22, 'p22.jpg', 0),
(23, 'p23.jpg', 0),
(24, 'p24.jpg', 0),
(25, 'p25.jpg', 0),
(26, 'p26.jpg', 0),
(27, 'p27.jpg', 0),
(28, 'p28.jpg', 0),
(29, 'p29.jpg', 0),
(30, 'p30.jpg', 0);
INSERT INTO product_variants (product_id, name, hex_code, stock, price_adjust) VALUES
(1, 'Porcelain', '#f5d7c4', 12, 0.00),
(1, 'Natural Beige', '#e8b98f', 15, 0.00),
(1, 'Honey', '#d69c66', 10, 0.00),
(1, 'Warm Tan', '#b57a45', 8, 0.00),
(5, 'Fair', '#f2d3b8', 20, 0.00),
(5, 'Light', '#e6b98a', 22, 0.00),
(5, 'Medium', '#d29a63', 22, 0.00),
(6, 'Porcelain', '#f5d7c4', 9, 0.00),
(6, 'Natural', '#e8b98f', 10, 0.00),
(6, 'Honey', '#d69c66', 8, 0.00),
(7, 'Champagne', '#e8cfa0', 0, 0.00),
(7, 'Rose Gold', '#d9a08a', 0, 0.00),
(7, 'Bronze', '#a8763e', 0, 0.00),
(7, 'Smoky Plum', '#6b4a5a', 0, 0.00),
(11, 'Pearl Pink', '#f2c9d4', 0, 0.00),
(11, 'Copper Glow', '#c98a5a', 0, 0.00),
(12, 'Classic Red', '#c1272d', 15, 0.00),
(12, 'Dusty Rose', '#c97b84', 15, 0.00),
(12, 'Nude Beige', '#c9a186', 14, 0.00),
(12, 'Berry Wine', '#7a2e4a', 14, 0.00),
(13, 'Cherry', '#d6455a', 20, 0.00),
(13, 'Coral', '#e87a5a', 20, 0.00),
(13, 'Rose', '#d97b8f', 18, 0.00),
(13, 'Berry', '#8e3a5a', 18, 0.00),
(14, 'Ruby', '#b91c2e', 12, 0.00),
(14, 'Mauve', '#a86a7a', 12, 0.00),
(14, 'Terracotta', '#c06a45', 12, 0.00),
(14, 'Plum', '#6d2f4a', 11, 0.00),
(16, 'Rose', '#e8a0a8', 18, 0.00),
(16, 'Peach', '#f0b090', 16, 0.00),
(16, 'Berry', '#b05a7a', 16, 0.00),
(17, 'Clear Shine', '#f5d6d6', 14, 0.00),
(17, 'Pink Sugar', '#e89aa8', 14, 0.00),
(17, 'Coral Pop', '#f08070', 13, 0.00),
(18, 'Soft Pink', '#f2a0a8', 16, 0.00),
(18, 'Peachy Coral', '#f09a7a', 16, 0.00),
(18, 'Mauve', '#c98a9a', 15, 0.00),
(18, 'Rosewood', '#b06a7a', 16, 0.00),
(19, 'Petal Pink', '#f2a0a8', 13, 0.00),
(19, 'Sunset Coral', '#ee8a6a', 12, 0.00),
(19, 'Berry Flush', '#b05a7a', 12, 0.00),
(21, 'Rose Glow', '#e89aa0', 12, 0.00),
(21, 'Peach Glow', '#f0a080', 11, 0.00),
(21, 'Berry Glow', '#c06080', 11, 0.00);
INSERT INTO discount_codes (code, type, value, min_order, usage_limit, used_count, expires_at, is_active) VALUES
('GLOW10', 'percent', 10.00, 0.00, NULL, 0, '2027-12-31', 1),
('WELCOME15', 'percent', 15.00, 500.00, 100, 0, '2027-06-30', 1),
('FREESHIP', 'fixed', 150.00, 1000.00, 200, 0, '2027-12-31', 1);
INSERT INTO reviews (product_id, user_id, rating, title, comment, is_verified, is_approved) VALUES
(1,2,5,'My everyday foundation now','Covers beautifully without feeling heavy. The velvet finish lasts all day even in Cebu heat. Will repurchase!',1,1),
(7,2,5,'Best neutral palette','Every shade is usable and blends like a dream. The shimmers are stunning without fallout.',1,1),
(12,2,5,'Perfect red','Classic Red is the perfect blue-red for my skin tone. Comfortable matte that does not dry my lips.',1,1),
(18,2,4,'Natural flush','Soft Pink gives the most natural flush. Very buildable and lasts through the afternoon.',1,1),
(22,2,5,'Skin feels plump','My skin drinks this up. Makeup sits so much better since I started using it morning and night.',1,1),
(28,2,5,'Worth every peso','Brushes are so soft and blend foundation flawlessly. The case keeps everything tidy.',1,1),
(2,2,4,'Glow in a tube','Light coverage with a lovely glow. Great for no-makeup days.',1,1),
(16,2,5,'Not sticky at all','Finally a lip oil that is actually glossy without being sticky. Rose is my favourite shade.',1,1);
INSERT INTO orders (id, user_id, order_number, status, payment_method, payment_status, subtotal, discount_amount, shipping_fee, tax_amount, total, discount_code, shipping_name, shipping_address, shipping_city, shipping_postal, shipping_phone, notes, created_at) VALUES
(1, 2, 'GL-2026-0001', 'delivered', 'cod', 'paid', 1398.00, 0.00, 150.00, 167.76, 1715.76, NULL, 'Maria Dela Cruz', '123 Mango Street, Barangay Lahug', 'Cebu City', '6000', '09179876543', NULL, '2026-11-20 10:15:00'),
(2, 2, 'GL-2026-0002', 'processing', 'card', 'paid', 1299.00, 129.90, 150.00, 155.88, 1474.98, 'GLOW10', 'Maria Dela Cruz', '123 Mango Street, Barangay Lahug', 'Cebu City', '6000', '09179876543', 'Please leave at the guard house.', '2026-12-01 14:30:00');
INSERT INTO order_items (order_id, product_id, variant_id, product_name, variant_name, price, quantity) VALUES
(1, 1, 2, 'Velvet Matte Foundation', 'Natural Beige', 749.00, 1),
(1, 12, 13, 'Velvet Matte Lipstick', 'Classic Red', 499.00, 1),
(1, 15, NULL, 'Nourishing Lip Balm', NULL, 199.00, 1),
(2, 7, NULL, 'Everyday Eyeshadow Palette', NULL, 999.00, 1),
(2, 8, NULL, 'Volumizing Mascara', NULL, 449.00, 1);
INSERT INTO newsletter_subscribers (email) VALUES ('maria@example.com'), ('beautylover@example.com');
INSERT INTO contact_messages (name, email, subject, message, is_read) VALUES ('Ana Santos', 'ana@example.com', 'Shade help', 'Hi GlowLab team, which foundation shade suits warm undertones? Thank you!', 0);
