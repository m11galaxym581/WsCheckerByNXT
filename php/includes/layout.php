<?php
declare(strict_types=1);

/**
 * Clean inline SVG stroke icon helper (Lucide-inspired geometry).
 */
function icon(string $name, string $class = 'ic'): string
{
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>',
        'history'   => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        'jobs'      => '<path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>',
        'wifi'      => '<path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><circle cx="12" cy="20" r="1"/>',
        'list'      => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'layers'    => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'folder'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'key'       => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'webhook'   => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'code'      => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'help'      => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'activity'  => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'info'      => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'chat'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'ticket'    => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2z"/><path d="M13 5v2M13 17v2M13 11v2"/>',
        'globe'     => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'palette'   => '<circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'sun'       => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'menu'      => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'credit'    => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'alert'     => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'award'     => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'upload'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'copy'      => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'refresh'   => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'play'           => '<polygon points="5 3 19 12 5 21 5 3"/>',
        'stop'           => '<rect x="4" y="4" width="16" height="16" rx="2"/>',
        'send'           => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'chevron-left'   => '<polyline points="15 18 9 12 15 6"/>',
        'chevron-right'  => '<polyline points="9 18 15 12 9 6"/>',
        'check-circle'   => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'alert-triangle' => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'x-circle'       => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
        'rss'            => '<circle cx="6" cy="18" r="2"/><path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/>',
        'calendar'       => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    ];
    $d = $paths[$name] ?? '<circle cx="12" cy="12" r="9"/>';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

function clean_ui_text(string $text): string
{
    $clean = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2300}-\x{23FF}\x{FE0F}]/u', '', $text);
    return trim((string)($clean ?? $text));
}

function notif_icon_name(string $type): string
{
    return match ($type) {
        'success' => 'check',
        'error'   => 'alert',
        'gold'    => 'award',
        default   => 'bell',
    };
}

function public_status_summary(array $pub): array
{
    $status = (string)($pub['status'] ?? 'operational');
    if (!empty($pub['maintenance']) && $status === 'operational') $status = 'maintenance';
    $labels = [
        'operational' => 'All systems operational',
        'maintenance' => 'Scheduled maintenance',
        'degraded_performance' => 'Degraded performance',
        'partial_outage' => 'Partial system outage',
        'full_outage' => 'Major system outage',
    ];
    $class = match ($status) {
        'operational' => 'online',
        'maintenance' => 'warn',
        'degraded_performance', 'partial_outage' => 'warn',
        default => 'danger',
    };
    return ['label' => $labels[$status] ?? 'Status unavailable', 'class' => $class];
}

function render_head(string $title, array $brand): void
{
    $accent = sanitize_hex_color($brand['primaryColor'] ?? '#16a34a', '#16a34a');
    $appName = (string)($brand['appName'] ?? 'WS CHECKER');
    $csrf = csrf_token();
    $ver = '2026120802';
    ?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta name="theme-color" content="#0b0e13">
  <title><?= e($title) ?> — <?= e($appName) ?></title>
  <link rel="manifest" href="/manifest.json">
  <link rel="icon" type="image/png" href="/assets/favicon-64.png?v=<?= e($ver) ?>">
  <link rel="apple-touch-icon" href="/assets/icon-180.png?v=<?= e($ver) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
  <script>
    window.WS_API_BASE_URL = <?= json_encode(api_origin(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.WS_API_FALLBACK_ORIGIN = location.origin;
  </script>
  <script>
    (function(){
      try {
        var t = localStorage.getItem('ws_theme') || 'dark';
        document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
      } catch(e) {}
    })();
  </script>
  <link rel="stylesheet" href="/php-assets/app.css?v=<?= e($ver) ?>">
  <?php if ($accent !== '#16a34a'): ?>
  <style>:root { --accent: <?= e($accent) ?>; --accent-fg: <?= e($accent) ?>; }</style>
  <?php endif; ?>
</head>
<?php
}

function brand_logo_src(array $brand): string
{
    $logo = (string)($brand['logoData'] ?? '');
    if (str_starts_with($logo, 'data:image/') || str_starts_with($logo, 'https://') || str_starts_with($logo, 'http://') || str_starts_with($logo, '/')) {
        return $logo;
    }
    return '/assets/logo.png?v=202612076';
}

function render_public_start(string $title, array $ctx, string $activePath = '/'): void
{
    $brand = $ctx['brand'];
    $auth = $ctx['auth'];
    $pub = $ctx['publicStatus'];
    render_head($title, $brand);
    ?>
<body class="public-body">
  <header class="pub-header">
    <div class="pub-header-inner">
      <a href="/" class="brand-link">
        <img src="<?= e(brand_logo_src($brand)) ?>" alt="<?= e($brand['appName']) ?>" class="brand-logo" width="32" height="32">
        <span class="brand-name"><?= e($brand['appName']) ?></span>
      </a>
      <nav class="pub-nav" aria-label="Primary">
        <a href="<?= e(hub_origin()) ?>" class="pub-nav-link">Checkers Hub</a>
        <a href="<?= e(status_origin()) ?>" class="pub-nav-link <?= $activePath === '/status' ? 'active' : '' ?>">Status</a>
        <button type="button" class="icon-btn" onclick="toggleTheme()" title="Toggle color theme" aria-label="Toggle theme"><?= icon('sun') ?></button>
        <?php if ($auth): ?>
          <a href="/dashboard" class="btn btn-primary btn-sm">Open Workspace</a>
        <?php else: ?>
          <a href="/login" class="btn btn-ghost btn-sm <?= $activePath === '/login' ? 'active' : '' ?>">Sign In</a>
          <a href="/signup" class="btn btn-primary btn-sm <?= $activePath === '/signup' ? 'active' : '' ?>">Create Account</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <main class="pub-main">
    <?php render_flash_banner(); ?>
<?php
}

function render_public_end(array $ctx): void
{
    $brand = $ctx['brand'];
    $pub = $ctx['publicStatus'];
    $statusSummary = public_status_summary($pub);
    ?>
  </main>
  <footer class="pub-footer">
    <div class="pub-footer-inner">
      <span><?= e($brand['footer']) ?></span>
      <div class="footer-links">
        <a href="<?= e(hub_origin()) ?>">Checkers Hub</a>
        <a href="<?= e(status_origin()) ?>">Status</a>
        <span class="footer-meta">
          <span class="status-dot <?= e($statusSummary['class']) ?>"></span>
          <?= e($statusSummary['label']) ?>
        </span>
      </div>
    </div>
  </footer>
  <div id="toast-stack" class="toast-stack" aria-live="polite"></div>
  <script src="/php-assets/app.js?v=2026120802"></script>
</body>
</html>
<?php
}

function render_hub_start(string $title, array $ctx, string $activePath = '/'): void
{
    $brand = $ctx['brand'];
    $wsUrl = ws_checker_origin();
    $hubBase = is_status_host() ? hub_origin() : '';
    $statusHref = is_status_host() ? '/' : status_origin();
    $pub = $ctx['publicStatus'];
    render_head($title, array_merge($brand, ['appName' => 'The Blaze Checkers Hub']));
    ?>
<body class="public-body hub-body">
  <header class="pub-header">
    <div class="pub-header-inner">
      <a href="<?= e($hubBase !== '' ? $hubBase : '/') ?>" class="brand-link">
        <img src="<?= e(brand_logo_src($brand)) ?>" alt="The Blaze Checkers Hub" class="brand-logo" width="32" height="32">
        <div style="display: flex; flex-direction: column; line-height: 1.15;">
          <span class="brand-name" style="font-style: italic; letter-spacing: 0.02em;">THE BLAZE</span>
          <span style="font-size: 10.5px; color: var(--accent-fg); font-weight: 600; letter-spacing: 0.06em;">CHECKERS HUB</span>
        </div>
      </a>
      <nav class="pub-nav" aria-label="Checkers Hub">
        <a href="<?= e($hubBase . '/') ?>" class="pub-nav-link <?= $activePath === '/' ? 'active' : '' ?>">Overview</a>
        <a href="<?= e($hubBase . '/tools') ?>" class="pub-nav-link <?= $activePath === '/tools' ? 'active' : '' ?>">All Checkers</a>
        <a href="<?= e($hubBase . '/tools/ws-checker') ?>" class="pub-nav-link <?= $activePath === '/tools/ws-checker' ? 'active' : '' ?>">WS Checker</a>
        <a href="<?= e($hubBase . '/api-hub') ?>" class="pub-nav-link <?= $activePath === '/api-hub' ? 'active' : '' ?>">API Hub</a>
        <a href="<?= e($statusHref) ?>" class="pub-nav-link <?= $activePath === '/status' ? 'active' : '' ?>">Status</a>
        <button type="button" class="icon-btn" onclick="toggleTheme()" title="Toggle color theme" aria-label="Toggle theme"><?= icon('sun') ?></button>
        <a href="<?= e($wsUrl) ?>" class="btn btn-primary btn-sm">Launch WS Checker</a>
        <button type="button" class="icon-btn hub-mob-btn" onclick="document.getElementById('hub-mob-menu')?.classList.toggle('open')" aria-label="Toggle navigation"><?= icon('menu') ?></button>
      </nav>
    </div>
    <div id="hub-mob-menu" class="hub-mob-drawer">
      <a href="<?= e($hubBase . '/') ?>" class="<?= $activePath === '/' ? 'active' : '' ?>">Overview</a>
      <a href="<?= e($hubBase . '/tools') ?>" class="<?= $activePath === '/tools' ? 'active' : '' ?>">All Checkers</a>
      <a href="<?= e($hubBase . '/tools/ws-checker') ?>" class="<?= $activePath === '/tools/ws-checker' ? 'active' : '' ?>">WS Checker</a>
      <a href="<?= e($hubBase . '/api-hub') ?>" class="<?= $activePath === '/api-hub' ? 'active' : '' ?>">API Hub</a>
      <a href="<?= e($statusHref) ?>" class="<?= $activePath === '/status' ? 'active' : '' ?>">System Status</a>
      <a href="<?= e($wsUrl) ?>" style="color: var(--accent-fg); font-weight: 600;">Launch WS Checker &rarr;</a>
    </div>
  </header>
  <main class="pub-main">
    <?php render_flash_banner(); ?>
<?php
}

function render_hub_end(array $ctx): void
{
    $pub = $ctx['publicStatus'];
    $statusSummary = public_status_summary($pub);
    $wsUrl = ws_checker_origin();
    $hubBase = is_status_host() ? hub_origin() : '';
    $statusHref = is_status_host() ? '/' : status_origin();
    ?>
  </main>
  <footer class="pub-footer">
    <div class="pub-footer-inner">
      <span>&copy; <?= e(gmdate('Y')) ?> The Blaze Checkers Hub. Verification Infrastructure.</span>
      <div class="footer-links">
        <a href="<?= e($hubBase . '/tools') ?>">All Checkers</a>
        <a href="<?= e($hubBase . '/tools/ws-checker') ?>">WS Checker</a>
        <a href="<?= e($hubBase . '/api-hub') ?>">API Hub</a>
        <a href="<?= e($wsUrl) ?>">Workspace</a>
        <a href="<?= e($statusHref) ?>">Status</a>
        <span class="footer-meta">
          <span class="status-dot <?= e($statusSummary['class']) ?>"></span>
          <?= e($statusSummary['label']) ?>
        </span>
      </div>
    </div>
  </footer>
  <div id="toast-stack" class="toast-stack" aria-live="polite"></div>
  <script src="/php-assets/app.js?v=2026120802"></script>
</body>
</html>
<?php
}

function render_flash_banner(): void
{
    $flash = pop_flash();
    if (!$flash) {
        return;
    }
    $type = $flash['type'];
    $ic = match ($type) {
        'success' => 'check',
        'error', 'warning' => 'alert',
        default => 'info',
    };
    ?>
    <div class="alert alert-<?= e($type) ?>" role="status">
      <span class="alert-body"><?= icon($ic) ?><span><?= e(clean_ui_text($flash['msg'])) ?></span></span>
      <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Dismiss">&times;</button>
    </div>
    <?php
}

function render_app_start(string $title, string $activePath, array $ctx): void
{
    $brand = $ctx['brand'];
    $auth = $ctx['auth'];
    $user = $ctx['user'];
    $pub = $ctx['publicStatus'];
    $notifs = $ctx['notifs'];

    $isAdmin = !empty($auth['isAdmin']);
    $isOwner = !empty($auth['isOwner']);
    $uStat = $ctx['userStatus'] ?? [];
    if ($isAdmin) {
        $sessList = is_array($uStat['sessions'] ?? null) ? $uStat['sessions'] : [];
        $connNodes = count(array_filter($sessList, static fn($s) => ($s['status'] ?? '') === 'Connected'));
        $queueCount = (int)($uStat['queue'] ?? 0);
        $dotOnline = $connNodes > 0;
        $pillText = "{$connNodes} cluster " . ($connNodes === 1 ? 'node' : 'nodes') . " · {$queueCount} queue";
        $pillHref = '/admin';
    } else {
        $myNodes = (int)($uStat['myNodes'] ?? 0);
        $poolNodes = (int)($uStat['publicPoolNodes'] ?? 0);
        $myJobs = (int)($uStat['myRunning'] ?? 0) + (int)($uStat['myQueueCount'] ?? 0);
        $dotOnline = ($myNodes + $poolNodes) > 0;
        $pillText = "My nodes: {$myNodes}" . ($poolNodes > 0 ? " · Pool: {$poolNodes}" : '') . ($myJobs > 0 ? " · {$myJobs} running" : '');
        $pillHref = '/sessions';
    }

    $navGroups = [
        'Workspace' => [
            ['/dashboard', 'Dashboard', 'dashboard'],
            ['/checker',   'Number Checker', 'search'],
            ['/sessions',  'WhatsApp Nodes', 'wifi'],
            ['/lists',     'Saved Lists', 'list'],
            ['/history',   'Scan History', 'history'],
        ],
        'Account & API' => [
            ['/profile',   'Account & API', 'key'],
            ['/docs',      'API Docs', 'code'],
            ['/tickets',   'Support Tickets', 'chat'],
        ],
    ];

    if ($isAdmin) {
        $navGroups['Administration'] = [
            ['/admin',         'Admin Console', 'shield'],
            ['/admin-tickets', 'Ticket Desk', 'chat'],
            ['/vouchers',      'Vouchers', 'ticket'],
            ['/proxies',       'Proxy Pool', 'globe'],
            ['/audit',         'Audit Logs', 'file'],
        ];
    }

    render_head($title, $brand);
    ?>
<body class="app-body" data-uid="<?= e((string)($user['id'] ?? '')) ?>" data-admin="<?= $isAdmin ? '1' : '0' ?>" data-owner="<?= $isOwner ? '1' : '0' ?>">
  <div id="sidebar-backdrop" class="sidebar-backdrop" onclick="toggleSidebar(false)"></div>

  <aside id="app-sidebar" class="sidebar" aria-label="Workspace navigation">
    <div class="sidebar-brand">
      <a href="/dashboard" class="brand-link">
        <img src="<?= e(brand_logo_src($brand)) ?>" alt="<?= e($brand['appName']) ?>" class="brand-logo" width="30" height="30">
        <div class="brand-stack">
          <span class="brand-name"><?= e($brand['appName']) ?></span>
          <span class="brand-sub"><?= e(user_tier_label($auth)) ?></span>
        </div>
      </a>
      <button type="button" class="icon-btn mobile-only" onclick="toggleSidebar(false)" aria-label="Close navigation">&times;</button>
    </div>

    <div class="sidebar-scroll">
      <?php foreach ($navGroups as $groupName => $items): ?>
        <div class="nav-group">
          <div class="nav-group-label"><?= e($groupName) ?></div>
          <?php foreach ($items as [$href, $label, $ic]):
            $isActive = ($activePath === $href) || ($activePath === '/api' && $href === '/profile');
          ?>
            <a href="<?= e($href) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
              <?= icon($ic, 'nav-ic') ?>
              <span><?= e($label) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="sidebar-footer">
      <div class="user-card">
        <div class="user-avatar"><?= e(strtoupper(substr((string)($user['name'] ?: $user['username'] ?: 'U'), 0, 1))) ?></div>
        <div class="user-meta">
          <div class="user-name"><?= e($user['name'] ?: $user['username']) ?></div>
          <div class="user-sub">@<?= e($user['username']) ?> &middot; #<?= e($user['id']) ?></div>
        </div>
      </div>
      <form method="POST" action="/logout" class="logout-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit" class="btn btn-ghost btn-sm btn-block">
          <?= icon('logout') ?> Sign Out
        </button>
      </form>
    </div>
  </aside>

  <div class="app-shell">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="icon-btn mobile-only" onclick="toggleSidebar(true)" aria-label="Open menu">
          <?= icon('menu') ?>
        </button>
        <h1 class="page-heading"><?= e($title) ?></h1>
      </div>

      <div class="topbar-right">
        <a href="<?= e($pillHref) ?>" class="status-pill" id="live-status-pill" title="Your active nodes">
          <span class="status-dot <?= $dotOnline ? 'online' : 'warn' ?>"></span>
          <span id="live-status-text"><?= e($pillText) ?></span>
        </a>

        <div class="notif-wrap">
          <button type="button" class="icon-btn" id="notif-toggle" onclick="toggleNotifMenu()" aria-label="Notifications" title="Notifications">
            <?= icon('bell') ?>
            <span id="notif-count" class="notif-badge <?= count($notifs) > 0 ? '' : 'hidden' ?>"><?= count($notifs) ?></span>
          </button>
          <div id="notif-menu" class="notif-dropdown hidden">
            <div class="notif-head">
              <strong>Notifications</strong>
              <button type="button" class="link-btn" onclick="clearNotifications()">Clear all</button>
            </div>
            <div id="notif-items" class="notif-list">
              <?php if (empty($notifs)): ?>
                <div class="notif-empty">No notifications yet.</div>
              <?php else: ?>
                <?php foreach (array_slice($notifs, 0, 15) as $n):
                  $nType = (string)($n['type'] ?? 'info');
                ?>
                  <div class="notif-item">
                    <?= icon(notif_icon_name($nType), 'notif-ic') ?>
                    <div class="notif-content">
                      <div class="notif-msg"><?= e(clean_ui_text((string)($n['text'] ?? ''))) ?></div>
                      <div class="notif-time"><?= e((string)($n['time'] ?? '')) ?></div>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <button type="button" class="icon-btn" onclick="toggleTheme()" title="Toggle dark/light theme" aria-label="Toggle theme">
          <?= icon('sun') ?>
        </button>
      </div>
    </header>

    <main class="workspace-main">
      <?php render_flash_banner(); ?>
<?php
}

function render_app_end(array $ctx, array $scripts = []): void
{
    $brand = $ctx['brand'];
    ?>
    </main>

    <footer class="workspace-footer">
      <span><?= e($brand['footer']) ?></span>
      <div class="footer-links">
        <a href="/tickets">Support</a>
        <a href="/docs">API Docs</a>
        <a href="/profile">Account &amp; API</a>
        <a href="<?= e(status_origin()) ?>">Status</a>
      </div>
    </footer>
  </div>

  <div id="toast-stack" class="toast-stack" aria-live="polite"></div>
  <script src="/php-assets/app.js?v=2026120802"></script>
  <?php foreach ($scripts as $src): ?>
    <script src="<?= e($src) ?>?v=2026120802"></script>
  <?php endforeach; ?>
</body>
</html>
<?php
}
