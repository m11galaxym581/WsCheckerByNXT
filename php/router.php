<?php
declare(strict_types=1);

ob_start();
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($rawPath, '/');
if ($path === '') {
    $path = '/';
}

// Public share link: /share/{id}
if (preg_match('#^/share/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
    check_maintenance_gate();
    $shareId = $matches[1];
    require __DIR__ . '/pages/share.php';
    exit;
}

// Legacy paths consolidated cleanly
$redirects = [
    '/jobs'     => '/history',
    '/webhooks' => '/profile#webhooks',
    '/settings' => '/profile#security',
    '/plans'    => '/profile',
];
if (isset($redirects[$path])) {
    redirect($redirects[$path], 301);
}

if ($path === '/status.rss') {
    require __DIR__ . '/pages/status_rss.php';
    exit;
}

if (preg_match('#^/incidents/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
    $incidentId = $matches[1];
    require __DIR__ . '/pages/incident.php';
    exit;
}

if ($path === '/status') {
    $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
    if (is_status_host()) {
        redirect('/' . $qs, 301);
    }
    redirect(status_origin() . $qs, 301);
}

if ($path === '/hub') {
    if (is_hub_host()) {
        redirect('/', 301);
    }
    if (is_status_host()) {
        redirect(hub_origin(), 302);
    }
    $activeRoute = '/';
    require __DIR__ . '/pages/hub.php';
    exit;
}

if (is_status_host()) {
    $hubPaths = ['/tools', '/tools/ws-checker', '/api-hub'];
    if (in_array($path, $hubPaths, true)) {
        redirect(hub_origin() . $path, 302);
    }
    $wsAppPaths = ['/login', '/signup', '/register', '/dashboard', '/checker', '/sessions', '/lists', '/history', '/profile', '/api', '/docs', '/tickets', '/admin', '/admin-user', '/admin-user/notes', '/admin-user/payments', '/admin-user/scans', '/admin-user/nodes', '/admin-tickets', '/vouchers', '/proxies', '/audit'];
    if (in_array($path, $wsAppPaths, true)) {
        $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
        redirect(ws_checker_origin() . $path . $qs, 302);
    }
}

if (is_hub_host()) {
    $wsAppPaths = ['/login', '/signup', '/register', '/dashboard', '/checker', '/sessions', '/lists', '/history', '/profile', '/api', '/docs', '/tickets', '/admin', '/admin-user', '/admin-user/notes', '/admin-user/payments', '/admin-user/scans', '/admin-user/nodes', '/admin-tickets', '/vouchers', '/proxies', '/audit'];
    if (in_array($path, $wsAppPaths, true)) {
        $qs = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
        redirect(ws_checker_origin() . $path . $qs, 302);
    }
}

$routes = [
    '/'                    => is_status_host() ? (__DIR__ . '/pages/status.php') : (is_hub_host() ? (__DIR__ . '/pages/hub.php') : (__DIR__ . '/pages/home.php')),
    '/tools'               => __DIR__ . '/pages/hub_tools.php',
    '/tools/ws-checker'    => __DIR__ . '/pages/hub_wschecker.php',
    '/api-hub'             => __DIR__ . '/pages/hub_api.php',
    '/login'               => __DIR__ . '/pages/login.php',
    '/signup'              => __DIR__ . '/pages/signup.php',
    '/register'            => __DIR__ . '/pages/signup.php',
    '/logout'              => __DIR__ . '/pages/logout.php',
    '/dashboard'           => __DIR__ . '/pages/dashboard.php',
    '/checker'             => __DIR__ . '/pages/checker.php',
    '/sessions'            => __DIR__ . '/pages/sessions.php',
    '/history'             => __DIR__ . '/pages/history.php',
    '/lists'               => __DIR__ . '/pages/lists.php',
    '/profile'             => __DIR__ . '/pages/profile.php',
    '/api'                 => __DIR__ . '/pages/profile.php',
    '/docs'                => __DIR__ . '/pages/docs.php',
    '/tickets'             => __DIR__ . '/pages/tickets.php',
    '/status'              => __DIR__ . '/pages/status.php',
    '/admin'               => __DIR__ . '/pages/admin.php',
    '/admin-user'          => __DIR__ . '/pages/admin_user.php',
    '/admin-user/notes'    => __DIR__ . '/pages/admin_user.php',
    '/admin-user/payments' => __DIR__ . '/pages/admin_user.php',
    '/admin-user/scans'    => __DIR__ . '/pages/admin_user.php',
    '/admin-user/nodes'    => __DIR__ . '/pages/admin_user.php',
    '/admin-tickets'       => __DIR__ . '/pages/admin_tickets.php',
    '/vouchers'            => __DIR__ . '/pages/vouchers.php',
    '/proxies'             => __DIR__ . '/pages/proxies.php',
    '/audit'               => __DIR__ . '/pages/audit.php',
];

if (!isset($routes[$path])) {
    render_http_error(404, 'Page Not Found', 'The requested page does not exist.');
}

$activeRoute = str_starts_with($path, '/admin-user') ? '/admin' : ($path === '/register' ? '/signup' : (($path === '/' && is_status_host()) ? '/status' : $path));
require $routes[$path];
