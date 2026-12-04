<?php // FILE: /config/config.php
// GlowLab configuration. SITE_NAME is defined ONLY here.
define('SITE_NAME', 'GlowLab');
define('DB_HOST', 'localhost');
define('DB_NAME', 'glowlab');
define('DB_USER', 'root');
define('DB_PASS', '');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);
define('TAX_RATE', 0.12);
define('SHIPPING_FLAT', 150.00);
define('FREE_SHIPPING_OVER', 2000.00);
define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');
// Auto-detect BASE_URL from the current request; always ends with /.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
if ($scriptDir === '/' || $scriptDir === '.') {
    $scriptDir = '';
}
define('BASE_URL', $scheme . '://' . $host . $scriptDir . '/');
