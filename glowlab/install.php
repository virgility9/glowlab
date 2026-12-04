<?php // FILE: /install.php
// GlowLab web installer. Creates the database, tables, and seed data from database/install.sql.
// This file does NOT overwrite config.php. DELETE install.php after a successful install.
require_once __DIR__ . '/config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(32));
}
$errors = [];
$success = false;
$ran = false;
$host = DB_HOST;
$user = DB_USER;
$pass = DB_PASS;
$dbname = DB_NAME;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $ran = true;
    $token = $_POST['install_token'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals($_SESSION['install_token'] ?? '', $token)) {
        $errors[] = 'Security token mismatch. Please reload the page and try again.';
    }
    $host = trim($_POST['db_host'] ?? DB_HOST);
    $user = trim($_POST['db_user'] ?? DB_USER);
    $pass = (string)($_POST['db_pass'] ?? DB_PASS);
    $dbname = trim($_POST['db_name'] ?? DB_NAME);
    if ($host === '' || $user === '' || $dbname === '') {
        $errors[] = 'Database host, username, and database name are required.';
    }
    $sqlFile = __DIR__ . '/database/install.sql';
    if (!is_file($sqlFile)) {
        $errors[] = 'database/install.sql was not found. Please re-upload the GlowLab files.';
    }
    if (empty($errors)) {
        try {
            $pdo = new PDO('mysql:host=' . $host . ';charset=utf8mb4', $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $dbname) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo->exec('USE `' . str_replace('`', '', $dbname) . '`');
            $sql = file_get_contents($sqlFile);
            // Remove full-line -- comments, then split on semicolon at end of a line.
            $lines = explode("\n", $sql);
            $clean = [];
            foreach ($lines as $line) {
                if (preg_match('/^\s*--/', $line)) {
                    continue;
                }
                $clean[] = $line;
            }
            $statements = preg_split('/;\s*\n/', implode("\n", $clean));
            $executed = 0;
            foreach ($statements as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '') {
                    continue;
                }
                $pdo->exec($stmt);
                $executed++;
            }
            if ($executed < 10) {
                throw new RuntimeException('Only ' . $executed . ' statements ran; install.sql may be incomplete.');
            }
            $success = true;
        } catch (Throwable $e) {
            $errors[] = 'Installation failed: ' . $e->getMessage();
        }
    }
}
function ie($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Install GlowLab</title>
<style>
body{font-family:Georgia,serif;background:#fff8f3;color:#2b2b2b;max-width:640px;margin:40px auto;padding:0 16px;line-height:1.6}
h1{color:#b06a7a}label{display:block;margin:12px 0 4px;font-weight:bold}
input{width:100%;padding:10px;border:1px solid #e8a2a8;border-radius:6px;box-sizing:border-box}
button{background:#e8a2a8;color:#fff;border:0;padding:12px 24px;border-radius:6px;cursor:pointer;font-size:16px;margin-top:16px}
.error{background:#fde8e8;border:1px solid #d64545;padding:12px;border-radius:6px}
.ok{background:#e6f4ea;border:1px solid #4caf50;padding:16px;border-radius:6px}
.warn{background:#fff3cd;border:1px solid #d9a800;padding:16px;border-radius:6px;margin-top:16px}
code{background:#f7d6d9;padding:2px 6px;border-radius:4px}
</style>
</head>
<body>
<h1>Install GlowLab</h1>
<p>This installer creates the database, tables, and seed data from <code>database/install.sql</code>. It does not change <code>config/config.php</code> — if your MySQL credentials differ from the defaults below, update them here <strong>and</strong> in <code>config/config.php</code> so the store can connect afterwards.</p>
<?php if ($ran && !$success): ?>
<div class="error"><strong>Installation did not complete.</strong><ul><?php foreach ($errors as $err): ?><li><?php echo ie($err); ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="ok">
  <h2>Installation successful</h2>
  <p>GlowLab is ready. <a href="<?php echo ie(rtrim(BASE_URL, '/') . '/'); ?>">Open the store</a> or <a href="<?php echo ie(rtrim(BASE_URL, '/') . '/admin/login'); ?>">open the admin panel</a>.</p>
  <p><strong>Admin:</strong> admin@glowlab.ph / admin123<br>
  <strong>Customer:</strong> maria@example.com / customer123</p>
  <p>Change both passwords after your first login.</p>
</div>
<div class="warn"><strong>Important: DELETE install.php now.</strong> Leaving the installer on the server lets anyone re-run it and wipe your data.</div>
<?php else: ?>
<form method="post" action="install.php">
  <input type="hidden" name="install_token" value="<?php echo ie($_SESSION['install_token']); ?>">
  <label for="db_host">Database host</label>
  <input type="text" id="db_host" name="db_host" value="<?php echo ie($host); ?>" required>
  <label for="db_name">Database name</label>
  <input type="text" id="db_name" name="db_name" value="<?php echo ie($dbname); ?>" required>
  <label for="db_user">Database username</label>
  <input type="text" id="db_user" name="db_user" value="<?php echo ie($user); ?>" required>
  <label for="db_pass">Database password</label>
  <input type="password" id="db_pass" name="db_pass" value="<?php echo ie($pass); ?>">
  <button type="submit">Install GlowLab</button>
</form>
<p>Prerequisites: Apache + MySQL/MariaDB running in XAMPP, PHP 8.1+, and the <code>mod_rewrite</code> module enabled.</p>
<?php endif; ?>
</body>
</html>
