<?php
declare(strict_types=1);

require_once __DIR__ . '/api.php';

function e(mixed $val): string
{
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $location, int $status = 302): never
{
    header('Location: ' . $location, true, $status);
    exit;
}

function current_host(): string
{
    $h = strtolower(trim((string)($_SERVER['HTTP_HOST'] ?? '')));
    return (string)(preg_replace('/:\d+$/', '', $h) ?? '');
}

function api_origin(): string
{
    $host = current_host();
    if (in_array($host, ['richxguyy.com', 'www.richxguyy.com', 'ws-checker.richxguyy.com', 'status.richxguyy.com', 'api.richxguyy.com'], true)) {
        return 'https://api.richxguyy.com';
    }
    return (request_is_https() ? 'https' : 'http') . '://' . $host;
}

function is_hub_host(): bool
{
    return in_array(current_host(), ['richxguyy.com', 'www.richxguyy.com'], true);
}

function is_status_host(): bool
{
    return current_host() === 'status.richxguyy.com';
}

function status_origin(): string
{
    return 'https://status.richxguyy.com';
}

function ws_checker_origin(): string
{
    $h = current_host();
    if ($h === 'ws-checker.richxguyy.com' || $h === 'theblaze-checkers-hub.onrender.com' || $h === 'wschecker-web.onrender.com' || str_contains($h, 'localhost') || str_contains($h, '127.0.0.1')) {
        return (request_is_https() ? 'https' : 'http') . '://' . $h;
    }
    return 'https://ws-checker.richxguyy.com';
}

function hub_origin(): string
{
    return 'https://richxguyy.com';
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    return (string)($_COOKIE['csrf_token'] ?? '');
}

function verify_post_csrf(): bool
{
    $cookie = (string)($_COOKIE['csrf_token'] ?? '');
    $posted = (string)($_POST['_csrf'] ?? '');
    if ($cookie === '' || $posted === '') {
        return false;
    }
    return hash_equals($cookie, $posted);
}

function sanitize_hex_color(?string $color, string $fallback = '#16a34a'): string
{
    $c = trim((string)($color ?? ''));
    if (preg_match('/^#[0-9a-fA-F]{6}$/', $c)) {
        return strtolower($c);
    }
    if (preg_match('/^#[0-9a-fA-F]{3}$/', $c)) {
        return strtolower($c);
    }
    return $fallback;
}

function set_flash(string $message, string $type = 'info'): void
{
    $payload = base64_encode(json_encode(['msg' => $message, 'type' => $type], JSON_UNESCAPED_UNICODE));
    setcookie('ws_flash', $payload, [
        'expires' => time() + 120,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => request_is_https(),
    ]);
}

function pop_flash(): ?array
{
    static $popped = false;
    static $cached = null;
    if ($popped) {
        return $cached;
    }
    $popped = true;
    $raw = (string)($_COOKIE['ws_flash'] ?? '');
    if ($raw === '') {
        return null;
    }
    setcookie('ws_flash', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => request_is_https(),
    ]);
    $json = base64_decode($raw, true);
    if (!is_string($json)) {
        return null;
    }
    $data = json_decode($json, true);
    if (!is_array($data) || empty($data['msg'])) {
        return null;
    }
    $cached = [
        'msg' => (string)$data['msg'],
        'type' => in_array($data['type'] ?? 'info', ['success', 'error', 'warning', 'info'], true) ? $data['type'] : 'info',
    ];
    return $cached;
}

function clear_auth_cookies(): void
{
    $h = current_host();
    $domains = [''];
    if ($h === 'richxguyy.com' || str_ends_with($h, '.richxguyy.com')) {
        $domains[] = '.richxguyy.com';
    }
    foreach ($domains as $dom) {
        foreach (['auth_token', 'csrf_token'] as $name) {
            $opts = [
                'expires' => time() - 3600,
                'path' => '/',
                'samesite' => 'Lax',
                'secure' => request_is_https(),
                'httponly' => $name === 'auth_token',
            ];
            if ($dom !== '') {
                $opts['domain'] = $dom;
            }
            setcookie($name, '', $opts);
        }
    }
}

/**
 * Loads shared request context: brand, public-status, and current authenticated user (if cookie set).
 */
function app_context(): array
{
    static $ctx = null;
    if ($ctx !== null) {
        return $ctx;
    }
    if (!is_post()) {
        pop_flash();
    }

    $brand = [
        'appName' => 'WS CHECKER',
        'poweredBy' => 'WS CHECKER',
        'footer' => '© ' . date('Y') . ' WS CHECKER. All rights reserved.',
        'primaryColor' => '#16a34a',
        'logoData' => '',
    ];

    $stRes = api_request('GET', '/api/public-status', null, false, 3);
    $publicStatus = $stRes['ok'] ? ($stRes['data'] ?? []) : ['ok' => false, 'status' => 'operational', 'maintenance' => false];

    $auth = null;
    $notifs = [];
    $userStatus = null;
    if (!empty($_COOKIE['auth_token'])) {
        $me = api_request('GET', '/api/me', null, false, 4);
        if ($me['ok'] && !empty($me['data']['user'])) {
            $auth = $me['data'];
            $uid = (string)$auth['user']['id'];
            $notifUrl = !empty($auth['isAdmin']) ? '/api/admin/notifs/' . rawurlencode($uid) : '/api/notifications';
            $nr = api_request('GET', $notifUrl, null, false, 3);
            if ($nr['ok'] && is_array($nr['data']['notifs'] ?? null)) {
                $notifs = $nr['data']['notifs'];
            }
            $sr = api_request('GET', '/api/status', null, false, 3);
            if ($sr['ok']) {
                $userStatus = $sr['data'];
            }
        }
    }

    $ctx = [
        'brand' => $brand,
        'publicStatus' => $publicStatus,
        'userStatus' => $userStatus,
        'auth' => $auth,
        'user' => $auth['user'] ?? null,
        'notifs' => $notifs,
        'maintenance' => !empty($publicStatus['maintenance']),
    ];
    return $ctx;
}

function check_maintenance_gate(): void
{
    $ctx = app_context();
    if (!$ctx['maintenance']) {
        return;
    }
    if (!empty($ctx['auth']['isAdmin'])) {
        return;
    }
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (in_array($path, ['/login', '/status'], true) || ($path === '/' && is_status_host())) {
        return;
    }
    http_response_code(503);
    require __DIR__ . '/../pages/maintenance.php';
    exit;
}

function require_login(): array
{
    check_maintenance_gate();
    $ctx = app_context();
    if ($ctx['auth'] === null) {
        if (!empty($_COOKIE['auth_token'])) {
            clear_auth_cookies();
        }
        $reqUri = (string)($_SERVER['REQUEST_URI'] ?? '/dashboard');
        $next = str_starts_with($reqUri, '/') && !str_starts_with($reqUri, '//') ? $reqUri : '/dashboard';
        set_flash('Please sign in to access this page.', 'info');
        redirect('/login?next=' . rawurlencode($next));
    }
    return $ctx;
}

function require_admin(): array
{
    $ctx = require_login();
    if (empty($ctx['auth']['isAdmin'])) {
        render_http_error(403, 'Administrator Access Required', 'Your account does not have administrator permissions for this section.');
    }
    return $ctx;
}

function require_owner(): array
{
    $ctx = require_login();
    if (empty($ctx['auth']['isOwner'])) {
        render_http_error(403, 'Owner Access Required', 'Only the system owner account can modify this configuration.');
    }
    return $ctx;
}

function render_http_error(int $code, string $title, string $message): never
{
    http_response_code($code);
    $errCode = $code;
    $errTitle = $title;
    $errMessage = $message;
    require __DIR__ . '/../pages/error.php';
    exit;
}

function user_tier_label(?array $auth): string
{
    if (!$auth) {
        return 'Guest';
    }
    $tier = !empty($auth['isFreeMode']) ? 'Free Mode' : (!empty($auth['isVIP']) ? 'VIP' : (!empty($auth['isPro']) ? 'PRO' : 'Free'));
    if (!empty($auth['isOwner'])) {
        return $tier . ' · Owner';
    }
    if (!empty($auth['isAdmin'])) {
        return $tier . ' · Admin';
    }
    return $tier;
}

function fmt_expiry(?array $user): string
{
    if (!$user) {
        return '—';
    }
    if (!empty($user['vipExpiry'])) {
        return 'VIP until ' . date('M j, Y', (int)round(((float)$user['vipExpiry']) / 1000));
    }
    if (!empty($user['proExpiry'])) {
        return 'PRO until ' . date('M j, Y', (int)round(((float)$user['proExpiry']) / 1000));
    }
    return 'Standard';
}

function fmt_uptime(float|int $sec): string
{
    $s = max(0, (int)floor($sec));
    $d = intdiv($s, 86400);
    $h = intdiv($s % 86400, 3600);
    $m = intdiv($s % 3600, 60);
    if ($d > 0) {
        return "{$d}d {$h}h {$m}m";
    }
    if ($h > 0) {
        return "{$h}h {$m}m";
    }
    return "{$m}m " . ($s % 60) . 's';
}

function fmt_iso_short(?string $iso): string
{
    if (!$iso) {
        return '—';
    }
    $ts = strtotime($iso);
    return $ts ? gmdate('M j, Y · H:i', $ts) : $iso;
}

function time_local(?string $iso, string $fmt = 'datetime'): string
{
    if (!$iso) {
        return '—';
    }
    $ts = strtotime($iso);
    if (!$ts) {
        return e($iso);
    }
    $isoUtc = gmdate('c', $ts);
    $fallback = match ($fmt) {
        'date'        => gmdate('M j, Y', $ts),
        'month'       => gmdate('M Y', $ts),
        'short'       => gmdate('M j, H:i', $ts),
        'short-tz'    => gmdate('M j, H:i', $ts),
        'datetime-tz' => gmdate('M j, Y, H:i', $ts),
        default       => gmdate('M j, Y · H:i', $ts),
    };
    return '<time class="local-dt" datetime="' . e($isoUtc) . '" data-fmt="' . e($fmt) . '">' . e($fallback) . '</time>';
}
