<?php // FILE: /models/Review.php
// GlowLab product review model.
// Reviews table (database/install.sql) has no `status` column: approval is
// `is_approved` (0 = pending moderation, 1 = approved and visible) and
// verified purchase is `is_verified` (1 = buyer with a delivered order).
// One review per customer per product is enforced by the UNIQUE KEY
// uk_review (product_id, user_id) as well as by canReview() below.
// All queries use prepared statements only.

if (!function_exists('hasReview')) {
    /** True when the customer already left any review for this product. */
    function hasReview(PDO $pdo, int $userId, int $productId): bool
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = :user_id AND product_id = :product_id');
        $stmt->execute([':user_id' => $userId, ':product_id' => $productId]);
        return (int)$stmt->fetchColumn() > 0;
    }
}

if (!function_exists('canReview')) {
    /**
     * Check whether a customer may review a product.
     * Rules: the product must exist and be active, the customer must be a
     * verified buyer (delivered order containing the product), and must not
     * have reviewed it already.
     * Returns ['ok' => bool, 'reason' => string] (reason is '' when ok).
     */
    function canReview(PDO $pdo, int $userId, int $productId): array
    {
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = :id AND status = 'active' LIMIT 1");
        $stmt->execute([':id' => $productId]);
        if ($stmt->fetchColumn() === false) {
            return ['ok' => false, 'reason' => 'This product is no longer available.'];
        }
        if (!isVerifiedBuyer($pdo, $userId, $productId)) {
            return ['ok' => false, 'reason' => 'Only verified buyers can review a product. Buy it first and come back once your order is delivered.'];
        }
        if (hasReview($pdo, $userId, $productId)) {
            return ['ok' => false, 'reason' => 'You have already reviewed this product.'];
        }
        return ['ok' => true, 'reason' => ''];
    }
}

if (!function_exists('addReview')) {
    /**
     * Add a review as pending approval (is_approved = 0, is_verified = 1).
     * Validates rating (1-5), title (optional, max 160 chars) and comment
     * (required, 10-1000 chars), then re-checks canReview().
     * Returns ['ok' => bool, 'errors' => [field => message]].
     */
    function addReview(PDO $pdo, int $userId, int $productId, int $rating, string $title, string $comment): array
    {
        $errors = [];
        $title = trim($title);
        $comment = trim($comment);

        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'Please choose a rating from 1 to 5 stars.';
        }
        if (mb_strlen($title) > 160) {
            $errors['title'] = 'Title must be 160 characters or fewer.';
        }
        if ($comment === '') {
            $errors['comment'] = 'Please write a few words about the product.';
        } elseif (mb_strlen($comment) < 10) {
            $errors['comment'] = 'Your review must be at least 10 characters long.';
        } elseif (mb_strlen($comment) > 1000) {
            $errors['comment'] = 'Your review must be 1000 characters or fewer.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $check = canReview($pdo, $userId, $productId);
        if (!$check['ok']) {
            return ['ok' => false, 'errors' => ['general' => $check['reason']]];
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, title, comment, is_verified, is_approved, created_at) VALUES (:product_id, :user_id, :rating, :title, :comment, 1, 0, NOW())');
            $stmt->execute([
                ':product_id' => $productId,
                ':user_id' => $userId,
                ':rating' => $rating,
                ':title' => $title !== '' ? $title : null,
                ':comment' => $comment,
            ]);
        } catch (PDOException $e) {
            // UNIQUE KEY uk_review (product_id, user_id) — a review was saved
            // between the check and the insert (e.g. double submit).
            if ((string)$e->getCode() === '23000') {
                return ['ok' => false, 'errors' => ['general' => 'You have already reviewed this product.']];
            }
            return ['ok' => false, 'errors' => ['general' => 'Could not save your review. Please try again.']];
        }
        return ['ok' => true, 'errors' => []];
    }
}

if (!function_exists('getApprovedByProduct')) {
    /** Approved reviews for a product, newest first, with the reviewer name. */
    function getApprovedByProduct(PDO $pdo, int $productId, int $limit = 10, int $offset = 0): array
    {
        $stmt = $pdo->prepare('SELECT r.*, u.name AS user_name FROM reviews r INNER JOIN users u ON u.id = r.user_id WHERE r.product_id = :product_id AND r.is_approved = 1 ORDER BY r.created_at DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('countApprovedByProduct')) {
    /** Number of approved reviews for a product. */
    function countApprovedByProduct(PDO $pdo, int $productId): int
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE product_id = :product_id AND is_approved = 1');
        $stmt->execute([':product_id' => $productId]);
        return (int)$stmt->fetchColumn();
    }
}

if (!function_exists('getAverage')) {
    /**
     * Average rating of a product from approved reviews only.
     * Returns ['average' => float, 'count' => int].
     */
    function getAverage(PDO $pdo, int $productId): array
    {
        $stmt = $pdo->prepare('SELECT COALESCE(AVG(rating), 0) AS average, COUNT(*) AS review_count FROM reviews WHERE product_id = :product_id AND is_approved = 1');
        $stmt->execute([':product_id' => $productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return [
            'average' => round((float)($row['average'] ?? 0), 1),
            'count' => (int)($row['review_count'] ?? 0),
        ];
    }
}
