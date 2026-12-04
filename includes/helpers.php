<?php // FILE: /includes/helpers.php
// Output, URL, flash, and formatting helpers.
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function money($n): string
{
    return '₱' . number_format((float)$n, 2);
}
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}
function asset(string $path): string
{
    return BASE_URL . ltrim($path, '/');
}
function redirect(string $path): void
{
    // Idempotent: callers pass either a bare route ('admin/products'),
    // a full url() result (BASE_URL . 'admin/products'), or an absolute URL.
    // Never prepend BASE_URL twice.
    if ($path === '' || $path === '/') {
        $location = url('');
    } elseif (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, BASE_URL)) {
        $location = $path;
    } else {
        $location = url($path);
    }
    header('Location: ' . $location);
    exit;
}
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function get_flash(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}
function old(string $key, string $default = ''): string
{
    return $_SESSION['old_input'][$key] ?? $default;
}
function set_old(array $input): void
{
    $_SESSION['old_input'] = $input;
}
function clear_old(): void
{
    unset($_SESSION['old_input']);
}
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text ?? '', '-');
}
function product_image_url(string|array|null $image): string
{
    if (is_array($image)) {
        $image = $image['image'] ?? $image['image_path'] ?? null;
    }
    if (!empty($image)) {
        $base = basename((string)$image);
        // Real photos (pNN.jpg) win over the old SVG placeholders (pNN.svg).
        if (str_ends_with(strtolower($base), '.svg')) {
            $jpg = substr($base, 0, -4) . '.jpg';
            $jpgFile = __DIR__ . '/../public/img/products/' . $jpg;
            if (is_file($jpgFile)) {
                return asset('public/img/products/' . $jpg);
            }
        }
        $file = __DIR__ . '/../public/img/products/' . $base;
        if (is_file($file)) {
            return asset('public/img/products/' . $base);
        }
        $upload = __DIR__ . '/../public/uploads/' . basename($image);
        if (is_file($upload)) {
            return asset('public/uploads/' . basename($image));
        }
    }
    return asset('public/img/placeholder.svg');
}
function paginate(int $total, int $perPage, int $currentPage): array
{
    $totalPages = max(1, (int)ceil($total / max(1, $perPage)));
    $currentPage = max(1, min($currentPage, $totalPages));
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => ($currentPage - 1) * $perPage,
    ];
}
function pagination_links(array $page, string $baseUrl): string
{
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $page['total_pages']; $i++) {
        $sep = (strpos($baseUrl, '?') === false) ? '?' : '&';
        $active = ($i === $page['current']) ? ' class="active" aria-current="page"' : '';
        $html .= '<a href="' . e($baseUrl . $sep . 'page=' . $i) . '"' . $active . '>' . $i . '</a>';
    }
    $html .= '</nav>';
    return $html;
}
