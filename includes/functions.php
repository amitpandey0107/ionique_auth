<?php
/**
 * General helpers: escaping, redirects, CSRF, flash messages, validation.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session expired. Please go back and refresh the page.');
    }
}

/* ---------------- Flash + old input ---------------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function set_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function old(string $key, string $default = ''): string
{
    return (string) ($_SESSION['_old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function render_flashes(): string
{
    $html = '';
    foreach (get_flashes() as $f) {
        $type = in_array($f['type'], ['success', 'error', 'info'], true) ? $f['type'] : 'info';
        $html .= '<div class="alert alert-' . $type . '" role="alert">' . e($f['message']) . '</div>';
    }
    return $html;
}

/* ---------------- Request info ---------------- */

function client_ip(): string
{
    // REMOTE_ADDR is the only header that cannot be spoofed by the client.
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function user_agent(): string
{
    return mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
}

/* ---------------- Validation ---------------- */

function clean_text(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', $value));
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function is_valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 190;
}

/** Keep a leading + and digits only. "+91 98765-43210" => "+919876543210" */
function normalize_mobile(string $mobile): string
{
    $mobile = trim($mobile);
    $plus   = strpos($mobile, '+') === 0 ? '+' : '';
    return $plus . preg_replace('/\D+/', '', $mobile);
}

function is_valid_mobile(string $mobile): bool
{
    return (bool) preg_match('/^\+?\d{8,15}$/', $mobile);
}

/** a****@gmail.com */
function mask_email(string $email): string
{
    [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
    $visible = mb_substr($local, 0, min(2, mb_strlen($local)));
    return $visible . str_repeat('•', max(2, mb_strlen($local) - 2)) . '@' . $domain;
}

function format_dt(?string $dt): string
{
    return $dt ? date('d M Y, h:i A', strtotime($dt)) : '—';
}
