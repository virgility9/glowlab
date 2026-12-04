<?php // FILE: /controllers/PageController.php
// Controllers run inside index.php's glowlab_controller() function scope,
// so $pdo and $route must be imported from the global scope.
global $pdo, $route;
$route = $route ?? ($_GET['route'] ?? 'about');

// ---- Newsletter signup (POST from the home page footer section) ----
if ($route === 'newsletter' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a valid email address to subscribe.');
    } else {
        // newsletter_subscribers has a UNIQUE email key and no is_active
        // column — a repeat signup is silently ignored.
        $stmt = $pdo->prepare("INSERT IGNORE INTO newsletter_subscribers (email, created_at) VALUES (:email, NOW())");
        $stmt->execute([':email' => $email]);
        flash('success', 'Welcome to the GlowLab list! Beauty tips and offers are on their way to ' . $email . '.');
    }
    // redirect() prepends BASE_URL, so a full referer URL needs a raw header.
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $base = url('');
    if ($referer !== '' && strpos($referer, $base) === 0) {
        header('Location: ' . $referer);
        exit;
    }
    redirect('');
}

// ---- Contact form ----
$contactErrors = [];
$contactForm = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
if ($route === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $contactForm['name'] = trim((string)($_POST['name'] ?? ''));
    $contactForm['email'] = trim((string)($_POST['email'] ?? ''));
    $contactForm['subject'] = trim((string)($_POST['subject'] ?? ''));
    $contactForm['message'] = trim((string)($_POST['message'] ?? ''));
    if ($contactForm['name'] === '') {
        $contactErrors['name'] = 'Please enter your name.';
    }
    if ($contactForm['email'] === '' || !filter_var($contactForm['email'], FILTER_VALIDATE_EMAIL)) {
        $contactErrors['email'] = 'Please enter a valid email address.';
    }
    if ($contactForm['subject'] === '') {
        $contactErrors['subject'] = 'Please enter a subject.';
    }
    if ($contactForm['message'] === '') {
        $contactErrors['message'] = 'Please write your message.';
    } elseif (mb_strlen($contactForm['message']) < 10) {
        $contactErrors['message'] = 'Please write a little more (at least 10 characters).';
    }
    if (empty($contactErrors)) {
        $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (:name, :email, :subject, :message, NOW())");
        $stmt->execute([
            ':name' => $contactForm['name'],
            ':email' => $contactForm['email'],
            ':subject' => $contactForm['subject'],
            ':message' => $contactForm['message'],
        ]);
        flash('success', 'Thank you, ' . $contactForm['name'] . '! Your message has been sent. We reply within 1–2 business days.');
        redirect('contact');
    }
    set_old($_POST);
}

switch ($route) {
    case 'about':
        $pageTitle = 'About GlowLab';
        $view = 'about';
        break;
    case 'contact':
        $pageTitle = 'Contact Us';
        $view = 'contact';
        break;
    case 'faq':
        $pageTitle = 'Frequently Asked Questions';
        $view = 'faq';
        break;
    case 'shipping':
        $pageTitle = 'Shipping & Returns';
        $view = 'shipping';
        break;
    default:
        $pageTitle = 'About GlowLab';
        $view = 'about';
        break;
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../views/pages/' . $view . '.php';
require __DIR__ . '/../includes/footer.php';
