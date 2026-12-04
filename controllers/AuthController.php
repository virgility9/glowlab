<?php // FILE: /controllers/AuthController.php
// GlowLab customer auth — single controller, self-dispatching on the route.
// The front controller (index.php, Agent A) includes this file for the
// login, register, logout, forgot and reset routes. It may optionally set
// $action before including; otherwise the route string decides.
// Every POST handler calls verify_csrf() before any other work.
// Login throttling: 5 failed attempts locks customer login for 15 minutes
// (session-based, see models/User.php). On login the session id is
// regenerated and the guest (session) cart is merged into the customer's
// database cart via Agent B's merge helper when it exists.

require_once __DIR__ . '/../models/User.php';

if (!function_exists('gl_auth_render')) {
    // Prints header + auth view + footer. $pageTitle must be set by caller.
    function gl_auth_render($viewFile) {
        require __DIR__ . '/../includes/header.php';
        require __DIR__ . '/../views/auth/' . $viewFile;
        require __DIR__ . '/../includes/footer.php';
    }
}

if (!function_exists('gl_auth_is_post')) {
    function gl_auth_is_post() {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }
}

if (!function_exists('gl_auth_merge_guest_cart')) {
    // Merge the guest (session) cart into the logged-in customer's cart.
    // Agent B owns the cart merge helper; its exact name is not fixed by
    // the contract, so try the likely names and do nothing when none exist
    // (the guest cart simply stays in the session until checkout).
    function gl_auth_merge_guest_cart($pdo, $userId) {
        if (function_exists('mergeGuestCart')) {
            mergeGuestCart($pdo, (int)$userId);
            return;
        }
        if (function_exists('merge_guest_cart')) {
            merge_guest_cart($pdo, (int)$userId);
            return;
        }
        if (function_exists('mergeCartOnLogin')) {
            mergeCartOnLogin($pdo, (int)$userId);
            return;
        }
        if (class_exists('Cart') && method_exists('Cart', 'mergeGuestCart')) {
            Cart::mergeGuestCart($pdo, (int)$userId);
            return;
        }
        if (class_exists('Cart') && method_exists('Cart', 'mergeGuestCartOnLogin')) {
            Cart::mergeGuestCartOnLogin($pdo, (int)$userId);
            return;
        }
    }
}

// ---- Resolve the action ---------------------------------------------------
$route = trim($_GET['route'] ?? '', '/');
if (!isset($action) || $action === '') {
    $action = $route;
}
$action = trim((string)$action, '/');
$actionMap = [
    'login' => 'login',
    'register' => 'register',
    'logout' => 'logout',
    'forgot' => 'forgot',
    'reset' => 'reset',
];
if (isset($actionMap[$action])) {
    $action = $actionMap[$action];
}

// ---- Login ----------------------------------------------------------------
if ($action === 'login') {
    $pageTitle = 'Login';
    $errors = [];
    $formEmail = '';
    if (current_user()) {
        redirect(url('account'));
    }
    if (gl_auth_is_post()) {
        verify_csrf();
        $formEmail = strtolower(trim($_POST['email'] ?? ''));
        $formPassword = (string)($_POST['password'] ?? '');
        if ($formEmail === '' || !filter_var($formEmail, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if ($formPassword === '') {
            $errors['password'] = 'Please enter your password.';
        }
        if ($errors === []) {
            $result = verifyLogin($pdo, $formEmail, $formPassword);
            if ($result['ok']) {
                $user = $result['user'];
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                gl_auth_merge_guest_cart($pdo, (int)$user['id']);
                $target = $_SESSION['redirect_after_login'] ?? 'account';
                unset($_SESSION['redirect_after_login']);
                flash('success', 'Welcome back, ' . $user['name'] . '!');
                redirect(url($target));
            } else {
                $errors['general'] = $result['error'];
            }
        }
    }
    gl_auth_render('login.php');
    return;
}

// ---- Register -------------------------------------------------------------
if ($action === 'register') {
    $pageTitle = 'Create Account';
    $errors = [];
    $formName = '';
    $formEmail = '';
    $formPhone = '';
    if (current_user()) {
        redirect(url('account'));
    }
    if (gl_auth_is_post()) {
        verify_csrf();
        $formName = trim($_POST['name'] ?? '');
        $formEmail = strtolower(trim($_POST['email'] ?? ''));
        $formPhone = trim($_POST['phone'] ?? '');
        $result = registerUser($pdo, [
            'name' => $formName,
            'email' => $formEmail,
            'phone' => $formPhone,
            'password' => (string)($_POST['password'] ?? ''),
            'password_confirm' => (string)($_POST['password_confirm'] ?? ''),
        ]);
        if ($result['ok']) {
            $user = findById($pdo, (int)$result['user_id']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$result['user_id'];
            gl_auth_merge_guest_cart($pdo, (int)$result['user_id']);
            unset($_SESSION['redirect_after_login']);
            flash('success', 'Welcome to GlowLab, ' . ($user['name'] ?? $formName) . '! Your account is ready.');
            redirect(url('account'));
        } else {
            $errors = $result['errors'];
        }
    }
    gl_auth_render('register.php');
    return;
}

// ---- Logout ---------------------------------------------------------------
if ($action === 'logout') {
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    flash('success', 'You have been logged out. See you soon!');
    redirect(url(''));
}

// ---- Forgot password ------------------------------------------------------
if ($action === 'forgot') {
    $pageTitle = 'Forgot Password';
    $errors = [];
    $formEmail = '';
    $submitted = false;
    $resetLink = null;
    $resetToken = null;
    if (gl_auth_is_post()) {
        verify_csrf();
        $formEmail = strtolower(trim($_POST['email'] ?? ''));
        if ($formEmail === '' || !filter_var($formEmail, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } else {
            $submitted = true;
            $token = createPasswordResetToken($pdo, $formEmail);
            if ($token !== null) {
                $resetToken = $token;
                $resetLink = url('reset?token=' . urlencode($token));
            }
        }
    }
    gl_auth_render('forgot.php');
    return;
}

// ---- Reset password -------------------------------------------------------
if ($action === 'reset') {
    $pageTitle = 'Reset Password';
    $errors = [];
    $token = '';
    $tokenValid = false;
    if (gl_auth_is_post()) {
        verify_csrf();
        $token = trim((string)($_POST['token'] ?? ''));
        $resetRow = findResetToken($pdo, $token);
        $tokenValid = $resetRow !== null;
        if (!$tokenValid) {
            flash('error', 'This reset link is invalid or has expired. Please request a new one.');
            redirect(url('forgot'));
        }
        $result = resetPassword($pdo, $token, (string)($_POST['new_password'] ?? ''), (string)($_POST['password_confirm'] ?? ''));
        if ($result['ok']) {
            flash('success', 'Your password has been reset. Please log in with your new password.');
            redirect(url('login'));
        } else {
            $errors = $result['errors'];
        }
    } else {
        $token = trim((string)($_GET['token'] ?? ''));
        $tokenValid = findResetToken($pdo, $token) !== null;
        if (!$tokenValid) {
            flash('error', 'This reset link is invalid or has expired. Please request a new one.');
            redirect(url('forgot'));
        }
    }
    gl_auth_render('reset.php');
    return;
}

// Unknown auth route — hand back to the storefront 404.
http_response_code(404);
$pageTitle = 'Page Not Found';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/pages/404.php';
require __DIR__ . '/../includes/footer.php';
