-- FILE: /database/update_images_to_jpg.sql
-- Run this ONCE in phpMyAdmin (SQL tab) on a database that was installed
-- from the OLD install.sql, where product images are still p01.svg ... p30.svg.
-- It points the products and product_images tables at the new real photos
-- (p01.jpg ... p30.jpg) that ship in public/img/products/.
-- Fresh installs do NOT need this: the current install.sql already seeds .jpg.
USE glowlab;
UPDATE products SET image = REPLACE(image, '.svg', '.jpg') WHERE image LIKE '%.svg';
UPDATE product_images SET image = REPLACE(image, '.svg', '.jpg') WHERE image LIKE '%.svg';
