<?php // FILE: /includes/auth.php
// Authentication, role checks, and login throttling.
// Customer session: $_SESSION['user_id']. Admin session: $_SESSION['admin_id'] (separate).
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $stmt = getPDO()->prepare('SELECT id, name, email, role, phone, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $cached = $stmt->fetch() ?: null;
    return $cached;
}
function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $stmt = getPDO()->prepare("SELECT id, name, email, role, phone, created_at FROM users WHERE id = ? AND role = 'admin' LIMIT 1");
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $cached = $stmt->fetch() ?: null;
    return $cached;
}
function is_logged_in(): bool
{
    return current_user() !== null;
}
function is_admin(): bool
{
    return current_admin() !== null;
}
function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Please log in to continue.');
        redirect('login');
    }
}
function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Please log in as an administrator.');
        redirect('admin/login');
    }
}
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
    if (class_exists('Cart')) {
        Cart::mergeSessionCart((int)$user['id']);
    }
}
function login_admin(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$user['id'];
    unset($_SESSION['admin_login_attempts'], $_SESSION['admin_login_lock_until']);
}
function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
}
function logout_admin(): void
{
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}
// Login throttling: 5 failed attempts locks the account for 15 minutes (session-based).
function login_locked(string $scope = 'user'): bool
{
    $key = $scope === 'admin' ? 'admin_login_lock_until' : 'login_lock_until';
    return !empty($_SESSION[$key]) && time() < (int)$_SESSION[$key];
}
function login_lock_remaining(string $scope = 'user'): int
{
    $key = $scope === 'admin' ? 'admin_login_lock_until' : 'login_lock_until';
    return max(0, (int)($_SESSION[$key] ?? 0) - time());
}
function record_failed_login(string $scope = 'user'): void
{
    $attemptKey = $scope === 'admin' ? 'admin_login_attempts' : 'login_attempts';
    $lockKey = $scope === 'admin' ? 'admin_login_lock_until' : 'login_lock_until';
    $_SESSION[$attemptKey] = (int)($_SESSION[$attemptKey] ?? 0) + 1;
    if ($_SESSION[$attemptKey] >= 5) {
        $_SESSION[$lockKey] = time() + 900;
        $_SESSION[$attemptKey] = 0;
    }
}
function clear_failed_logins(string $scope = 'user'): void
{
    $attemptKey = $scope === 'admin' ? 'admin_login_attempts' : 'login_attempts';
    $lockKey = $scope === 'admin' ? 'admin_login_lock_until' : 'login_lock_until';
    unset($_SESSION[$attemptKey], $_SESSION[$lockKey]);
}
