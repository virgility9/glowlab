<?php // FILE: /models/User.php
// GlowLab customer account model.
// Plain functions taking PDO as the first argument. All queries use prepared
// statements only. Passwords are handled with password_hash / password_verify
// only. Login throttling is session-based, mirroring the admin controller:
// 5 failed attempts locks the account for 15 minutes.
// Table columns follow database/install.sql exactly:
//   users(id, name, email, password, role, phone, created_at, updated_at)
//   addresses(id, user_id, label, full_name, phone, address_line, city,
//             postal_code, is_default, created_at)
//   password_resets(id, email, token, expires_at, created_at)
//   orders / order_items as defined in the contract.

if (!function_exists('registerUser')) {
    /**
     * Register a new customer. Validates name, email (unique), phone and
     * password (min 8 chars, must match confirmation).
     * Returns ['ok' => bool, 'errors' => [field => message], 'user_id' => ?int].
     */
    function registerUser(PDO $pdo, array $data): array
    {
        $errors = [];
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $phone = trim((string)($data['phone'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $confirm = (string)($data['password_confirm'] ?? '');

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['name'] = 'Please enter your full name (at least 2 characters).';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (mb_strlen($email) > 190) {
            $errors['email'] = 'Email address is too long.';
        } elseif (findByEmail($pdo, $email) !== null) {
            $errors['email'] = 'An account with this email already exists. Try logging in instead.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'user_id' => null];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, created_at, updated_at) VALUES (:name, :email, :password, :role, :phone, NOW(), NOW())');
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => $hash,
            ':role' => 'customer',
            ':phone' => $phone !== '' ? $phone : null,
        ]);
        return ['ok' => true, 'errors' => [], 'user_id' => (int)$pdo->lastInsertId()];
    }
}

if (!function_exists('findByEmail')) {
    /** Find a user row by email address (case-insensitive match on the stored lower-case value). Returns null when not found. */
    function findByEmail(PDO $pdo, string $email): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user === false ? null : $user;
    }
}

if (!function_exists('findById')) {
    /** Find a user row by id. Returns null when not found. */
    function findById(PDO $pdo, int $userId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user === false ? null : $user;
    }
}

if (!function_exists('loginLockRemaining')) {
    /** Seconds remaining on the customer login lock, or 0 when not locked. */
    function loginLockRemaining(): int
    {
        $until = (int)($_SESSION['login_lock_until'] ?? 0);
        if ($until <= time()) {
            return 0;
        }
        return $until - time();
    }
}

if (!function_exists('recordLoginFailure')) {
    /** Record one failed customer login; locks logins for 15 minutes after 5 failures. */
    function recordLoginFailure(): void
    {
        $attempts = (int)($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['login_attempts'] = $attempts;
        if ($attempts >= 5) {
            $_SESSION['login_lock_until'] = time() + 15 * 60;
            $_SESSION['login_attempts'] = 0;
        }
    }
}

if (!function_exists('clearLoginFailures')) {
    /** Clear the failed-login counter and any lock after a successful login. */
    function clearLoginFailures(): void
    {
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
    }
}

if (!function_exists('verifyLogin')) {
    /**
     * Check customer credentials with throttling support.
     * Returns ['ok' => bool, 'user' => ?array, 'error' => string,
     *          'locked' => bool, 'lock_seconds' => int].
     * The error message never reveals whether the email exists.
     */
    function verifyLogin(PDO $pdo, string $email, string $password): array
    {
        $lockSeconds = loginLockRemaining();
        if ($lockSeconds > 0) {
            return [
                'ok' => false,
                'user' => null,
                'error' => 'Too many failed attempts. Please wait ' . (int)ceil($lockSeconds / 60) . ' minute(s) and try again.',
                'locked' => true,
                'lock_seconds' => $lockSeconds,
            ];
        }
        $user = findByEmail($pdo, $email);
        if ($user === null || !password_verify($password, (string)$user['password'])) {
            recordLoginFailure();
            $locked = loginLockRemaining() > 0;
            return [
                'ok' => false,
                'user' => null,
                'error' => $locked
                    ? 'Too many failed attempts. Customer login is locked for 15 minutes.'
                    : 'Invalid email or password.',
                'locked' => $locked,
                'lock_seconds' => loginLockRemaining(),
            ];
        }
        clearLoginFailures();
        return ['ok' => true, 'user' => $user, 'error' => '', 'locked' => false, 'lock_seconds' => 0];
    }
}

if (!function_exists('updateProfile')) {
    /**
     * Update a customer's name, email and phone.
     * Returns ['ok' => bool, 'errors' => [field => message]].
     */
    function updateProfile(PDO $pdo, int $userId, array $data): array
    {
        $errors = [];
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $phone = trim((string)($data['phone'] ?? ''));

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['name'] = 'Please enter your full name (at least 2 characters).';
        } elseif (mb_strlen($name) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (mb_strlen($email) > 190) {
            $errors['email'] = 'Email address is too long.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id');
            $stmt->execute([':email' => $email, ':id' => $userId]);
            if ((int)$stmt->fetchColumn() > 0) {
                $errors['email'] = 'Another account already uses this email address.';
            }
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stmt = $pdo->prepare('UPDATE users SET name = :name, email = :email, phone = :phone, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':id' => $userId,
        ]);
        return ['ok' => true, 'errors' => []];
    }
}

if (!function_exists('changePassword')) {
    /**
     * Change a customer's password after verifying the current one.
     * Returns ['ok' => bool, 'errors' => [field => message]].
     */
    function changePassword(PDO $pdo, int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        $errors = [];
        $user = findById($pdo, $userId);
        if ($user === null) {
            return ['ok' => false, 'errors' => ['general' => 'Account not found. Please log in again.']];
        }
        if ($currentPassword === '' || !password_verify($currentPassword, (string)$user['password'])) {
            $errors['current_password'] = 'Your current password is incorrect.';
        }
        if (mb_strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters long.';
        } elseif ($newPassword === $currentPassword) {
            $errors['new_password'] = 'New password must be different from your current password.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['password_confirm'] = 'New passwords do not match.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $stmt = $pdo->prepare('UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':password' => password_hash($newPassword, PASSWORD_DEFAULT), ':id' => $userId]);
        return ['ok' => true, 'errors' => []];
    }
}

if (!function_exists('validateAddressData')) {
    /** Shared server-side validation for address forms. Returns [clean data, errors]. */
    function validateAddressData(array $data): array
    {
        $errors = [];
        $clean = [
            'label' => trim((string)($data['label'] ?? '')),
            'full_name' => trim((string)($data['full_name'] ?? '')),
            'phone' => trim((string)($data['phone'] ?? '')),
            'address_line' => trim((string)($data['address_line'] ?? '')),
            'city' => trim((string)($data['city'] ?? '')),
            'postal_code' => trim((string)($data['postal_code'] ?? '')),
        ];
        if ($clean['label'] === '') {
            $clean['label'] = 'Home';
        } elseif (mb_strlen($clean['label']) > 60) {
            $errors['label'] = 'Label must be 60 characters or fewer.';
        }
        if ($clean['full_name'] === '') {
            $errors['full_name'] = 'Recipient name is required.';
        } elseif (mb_strlen($clean['full_name']) > 120) {
            $errors['full_name'] = 'Recipient name must be 120 characters or fewer.';
        }
        if ($clean['phone'] === '') {
            $errors['phone'] = 'Phone number is required.';
        } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $clean['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if ($clean['address_line'] === '') {
            $errors['address_line'] = 'Street address is required.';
        } elseif (mb_strlen($clean['address_line']) > 255) {
            $errors['address_line'] = 'Street address must be 255 characters or fewer.';
        }
        if ($clean['city'] === '') {
            $errors['city'] = 'City is required.';
        } elseif (mb_strlen($clean['city']) > 100) {
            $errors['city'] = 'City must be 100 characters or fewer.';
        }
        if ($clean['postal_code'] === '') {
            $errors['postal_code'] = 'Postal code is required.';
        } elseif (mb_strlen($clean['postal_code']) > 20) {
            $errors['postal_code'] = 'Postal code must be 20 characters or fewer.';
        }
        return [$clean, $errors];
    }
}

if (!function_exists('getAddresses')) {
    /** All addresses of a customer, default address first, then newest first. */
    function getAddresses(PDO $pdo, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id = :user_id ORDER BY is_default DESC, id DESC');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('findAddress')) {
    /** One address belonging to a customer, or null (owner check built in). */
    function findAddress(PDO $pdo, int $userId, int $addressId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM addresses WHERE id = :id AND user_id = :user_id LIMIT 1');
        $stmt->execute([':id' => $addressId, ':user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }
}

if (!function_exists('addAddress')) {
    /**
     * Add an address for a customer. The first address, or one saved with
     * "set as default" checked, becomes the default (others are cleared).
     * Returns ['ok' => bool, 'errors' => [], 'address_id' => ?int].
     */
    function addAddress(PDO $pdo, int $userId, array $data): array
    {
        [$clean, $errors] = validateAddressData($data);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'address_id' => null];
        }
        $makeDefault = !empty($data['is_default']);
        $pdo->beginTransaction();
        try {
            if ($makeDefault) {
                $clear = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = :user_id');
                $clear->execute([':user_id' => $userId]);
            }
            $stmt = $pdo->prepare('INSERT INTO addresses (user_id, label, full_name, phone, address_line, city, postal_code, is_default, created_at) VALUES (:user_id, :label, :full_name, :phone, :address_line, :city, :postal_code, :is_default, NOW())');
            $stmt->execute([
                ':user_id' => $userId,
                ':label' => $clean['label'],
                ':full_name' => $clean['full_name'],
                ':phone' => $clean['phone'],
                ':address_line' => $clean['address_line'],
                ':city' => $clean['city'],
                ':postal_code' => $clean['postal_code'],
                ':is_default' => $makeDefault ? 1 : 0,
            ]);
            $addressId = (int)$pdo->lastInsertId();
            if (!$makeDefault) {
                // First address of the customer is always the default.
                $count = $pdo->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = :user_id');
                $count->execute([':user_id' => $userId]);
                if ((int)$count->fetchColumn() === 1) {
                    $set = $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = :id');
                    $set->execute([':id' => $addressId]);
                }
            }
            $pdo->commit();
            return ['ok' => true, 'errors' => [], 'address_id' => $addressId];
        } catch (PDOException $e) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['general' => 'Could not save the address. Please try again.'], 'address_id' => null];
        }
    }
}

if (!function_exists('updateAddress')) {
    /**
     * Update one of the customer's own addresses (owner check built in).
     * Returns ['ok' => bool, 'errors' => []].
     */
    function updateAddress(PDO $pdo, int $userId, int $addressId, array $data): array
    {
        if (findAddress($pdo, $userId, $addressId) === null) {
            return ['ok' => false, 'errors' => ['general' => 'Address not found.']];
        }
        [$clean, $errors] = validateAddressData($data);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }
        $makeDefault = !empty($data['is_default']);
        $pdo->beginTransaction();
        try {
            if ($makeDefault) {
                $clear = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = :user_id');
                $clear->execute([':user_id' => $userId]);
            }
            $stmt = $pdo->prepare('UPDATE addresses SET label = :label, full_name = :full_name, phone = :phone, address_line = :address_line, city = :city, postal_code = :postal_code, is_default = :is_default WHERE id = :id AND user_id = :user_id');
            $stmt->execute([
                ':label' => $clean['label'],
                ':full_name' => $clean['full_name'],
                ':phone' => $clean['phone'],
                ':address_line' => $clean['address_line'],
                ':city' => $clean['city'],
                ':postal_code' => $clean['postal_code'],
                ':is_default' => $makeDefault ? 1 : 0,
                ':id' => $addressId,
                ':user_id' => $userId,
            ]);
            $pdo->commit();
            return ['ok' => true, 'errors' => []];
        } catch (PDOException $e) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['general' => 'Could not update the address. Please try again.']];
        }
    }
}

if (!function_exists('deleteAddress')) {
    /** Delete one of the customer's own addresses. Returns true on success. */
    function deleteAddress(PDO $pdo, int $userId, int $addressId): bool
    {
        $address = findAddress($pdo, $userId, $addressId);
        if ($address === null) {
            return false;
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('DELETE FROM addresses WHERE id = :id AND user_id = :user_id');
            $stmt->execute([':id' => $addressId, ':user_id' => $userId]);
            if ((int)$address['is_default'] === 1) {
                // Promote the newest remaining address to default, if any.
                $next = $pdo->prepare('SELECT id FROM addresses WHERE user_id = :user_id ORDER BY id DESC LIMIT 1');
                $next->execute([':user_id' => $userId]);
                $nextId = $next->fetchColumn();
                if ($nextId !== false) {
                    $set = $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = :id');
                    $set->execute([':id' => (int)$nextId]);
                }
            }
            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            return false;
        }
    }
}

if (!function_exists('setDefaultAddress')) {
    /** Mark one of the customer's own addresses as the default. Returns true on success. */
    function setDefaultAddress(PDO $pdo, int $userId, int $addressId): bool
    {
        if (findAddress($pdo, $userId, $addressId) === null) {
            return false;
        }
        $pdo->beginTransaction();
        try {
            $clear = $pdo->prepare('UPDATE addresses SET is_default = 0 WHERE user_id = :user_id');
            $clear->execute([':user_id' => $userId]);
            $set = $pdo->prepare('UPDATE addresses SET is_default = 1 WHERE id = :id AND user_id = :user_id');
            $set->execute([':id' => $addressId, ':user_id' => $userId]);
            $pdo->commit();
            return true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            return false;
        }
    }
}

if (!function_exists('getOrders')) {
    /** Orders of a customer, newest first. Pass $limit > 0 for recent orders only. */
    function getOrders(PDO $pdo, int $userId, int $limit = 0): array
    {
        $sql = 'SELECT * FROM orders WHERE user_id = :user_id ORDER BY created_at DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int)$limit;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('getOrderDetail')) {
    /**
     * One order with its items, owner-only: returns null unless the order
     * belongs to the given customer. Items include the product image/slug
     * for display. Returns ['order' => [...], 'items' => [...]] or null.
     */
    function getOrderDetail(PDO $pdo, int $userId, int $orderId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :user_id LIMIT 1');
        $stmt->execute([':id' => $orderId, ':user_id' => $userId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($order === false) {
            return null;
        }
        $itemsStmt = $pdo->prepare('SELECT oi.*, p.image AS product_image, p.slug AS product_slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = :order_id ORDER BY oi.id ASC');
        $itemsStmt->execute([':order_id' => $orderId]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        return ['order' => $order, 'items' => $items];
    }
}

if (!function_exists('createPasswordResetToken')) {
    /**
     * Create a 1-hour password reset token for the given email.
     * Returns the raw token (to show in the reset link on screen, since
     * there is no mail server), or null when no account uses that email.
     * Old tokens for the email are removed first.
     */
    function createPasswordResetToken(PDO $pdo, string $email): ?string
    {
        $email = strtolower(trim($email));
        if (findByEmail($pdo, $email) === null) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);
        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare('DELETE FROM password_resets WHERE email = :email');
            $del->execute([':email' => $email]);
            $ins = $pdo->prepare('INSERT INTO password_resets (email, token, expires_at, created_at) VALUES (:email, :token, :expires_at, NOW())');
            $ins->execute([':email' => $email, ':token' => $token, ':expires_at' => $expiresAt]);
            $pdo->commit();
            return $token;
        } catch (PDOException $e) {
            $pdo->rollBack();
            return null;
        }
    }
}

if (!function_exists('findResetToken')) {
    /** Find a password reset row by token, only when it has not expired yet. Returns null otherwise. */
    function findResetToken(PDO $pdo, string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $stmt = $pdo->prepare('SELECT * FROM password_resets WHERE token = :token AND expires_at > NOW() LIMIT 1');
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }
}

if (!function_exists('resetPassword')) {
    /**
     * Set a new password using a reset token. Validates the token (must
     * exist and be unexpired), the new password (min 8 chars, must match
     * confirmation), updates the account, then deletes the token and any
     * other tokens for that email.
     * Returns ['ok' => bool, 'errors' => [field => message]].
     */
    function resetPassword(PDO $pdo, string $token, string $newPassword, string $confirmPassword): array
    {
        $errors = [];
        $reset = findResetToken($pdo, $token);
        if ($reset === null) {
            return ['ok' => false, 'errors' => ['general' => 'This reset link is invalid or has expired. Please request a new one.']];
        }
        if (mb_strlen($newPassword) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters long.';
        }
        if ($newPassword !== $confirmPassword) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE users SET password = :password, updated_at = NOW() WHERE email = :email');
            $stmt->execute([':password' => password_hash($newPassword, PASSWORD_DEFAULT), ':email' => $reset['email']]);
            $del = $pdo->prepare('DELETE FROM password_resets WHERE email = :email');
            $del->execute([':email' => $reset['email']]);
            $pdo->commit();
            return ['ok' => true, 'errors' => []];
        } catch (PDOException $e) {
            $pdo->rollBack();
            return ['ok' => false, 'errors' => ['general' => 'Could not reset your password. Please try again.']];
        }
    }
}

if (!function_exists('isVerifiedBuyer')) {
    /**
     * True when the customer has a delivered order that contains the product.
     * Delivered is the completed state in GlowLab (no separate 'completed'
     * status exists in the orders table).
     */
    function isVerifiedBuyer(PDO $pdo, int $userId, int $productId): bool
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o INNER JOIN order_items oi ON oi.order_id = o.id WHERE o.user_id = :user_id AND oi.product_id = :product_id AND o.status = 'delivered'");
        $stmt->execute([':user_id' => $userId, ':product_id' => $productId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
