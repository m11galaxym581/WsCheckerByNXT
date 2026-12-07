<?php
declare(strict_types=1);

$ctx = require_login();
$auth = $ctx['auth'];
$user = $ctx['user'];
$uid = (string)$user['id'];
$secondaryKeyGenerated = '';

if (is_post()) {
    if (!verify_post_csrf()) {
        set_flash('Security token mismatch.', 'error');
        redirect('/profile');
    }
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'request_upgrade') {
        $r = api_request('POST', '/api/premium-request', [], false, 6);
        set_flash($r['ok'] ? 'Upgrade request sent to administrators.' : (string)($r['error'] ?: 'Request failed.'), $r['ok'] ? 'success' : 'error');
        redirect('/profile');
    }

    if ($action === 'redeem_voucher') {
        $code = trim((string)($_POST['code'] ?? ''));
        $r = api_request('POST', '/api/user/redeem-voucher', ['code' => $code], false, 6);
        set_flash($r['ok'] ? ('Voucher activated: ' . ($r['data']['type'] ?? 'PRO') . ' (' . ($r['data']['days'] ?? 30) . ' days)!') : (string)($r['error'] ?: 'Invalid or expired voucher code.'), $r['ok'] ? 'success' : 'error');
        redirect('/profile');
    }

    if ($action === 'reset_engine') {
        $r = api_request('POST', '/api/reset', ['uid' => (int)$uid], false, 6);
        set_flash($r['ok'] ? 'Checker lock reset cleanly.' : 'Reset failed.', $r['ok'] ? 'success' : 'error');
        redirect('/profile');
    }

    if ($action === 'generate_api') {
        $r = api_request('POST', '/api/user/generate-api', ['uid' => (int)$uid], false, 6);
        set_flash($r['ok'] ? 'New primary API key generated.' : (string)($r['error'] ?: 'PRO/VIP tier required.'), $r['ok'] ? 'success' : 'error');
        redirect('/profile');
    }

    if ($action === 'revoke_api') {
        $r = api_request('POST', '/api/api-key/revoke', [], false, 6);
        set_flash($r['ok'] ? 'Primary API key revoked.' : 'Could not revoke API key.', $r['ok'] ? 'success' : 'error');
        redirect('/profile');
    }

    if ($action === 'secondary_api') {
        $exp = (string)($_POST['expiry'] ?? 'never');
        $r = api_request('POST', '/api/api-key/secondary', ['expiry' => $exp], false, 6);
        if ($r['ok'] && !empty($r['data']['key'])) {
            $secondaryKeyGenerated = (string)$r['data']['key'];
            set_flash('Secondary API key generated. Copy it below now.', 'success');
        } else {
            set_flash((string)($r['error'] ?: 'Could not create secondary key.'), 'error');
            redirect('/profile');
        }
    }

    if ($action === 'save_webhook') {
        $webhook = trim((string)($_POST['webhook'] ?? ''));
        $r = api_request('POST', '/api/user/set-webhook', ['webhook' => $webhook], false, 12);
        set_flash($r['ok'] ? 'Webhook URL saved.' : (string)($r['error'] ?: 'Invalid webhook URL.'), $r['ok'] ? 'success' : 'error');
        redirect('/profile#webhooks');
    }

    if ($action === 'test_webhook') {
        $r = api_request('POST', '/api/webhook/test', [], false, 10);
        set_flash($r['ok'] ? 'Webhook test delivered!' : (string)($r['error'] ?: 'Webhook test failed.'), $r['ok'] ? 'success' : 'error');
        redirect('/profile#webhooks');
    }

    if ($action === 'change_password') {
        $cur = (string)($_POST['currentPassword'] ?? '');
        $new = (string)($_POST['newPassword'] ?? '');
        if (strlen($new) < 8) {
            set_flash('New password must be at least 8 characters.', 'error');
            redirect('/profile#security');
        }
        $r = api_request('POST', '/api/user/change-password', ['currentPassword' => $cur, 'newPassword' => $new], false, 8);
        set_flash($r['ok'] ? 'Password changed successfully.' : (string)($r['error'] ?: 'Incorrect current password.'), $r['ok'] ? 'success' : 'error');
        redirect('/profile#security');
    }

    if ($action === 'logout_all') {
        api_request('POST', '/api/security/logout-all', [], true, 6);
        clear_auth_cookies();
        set_flash('All active device sessions have been revoked.', 'success');
        redirect('/login');
    }
}

$usageRes = api_request('GET', '/api/user/api-usage', null, false, 4);
$whLogsRes = api_request('GET', '/api/webhook/logs', null, false, 4);
$sessRes = api_request('GET', '/api/security/sessions', null, false, 4);

$usage = $usageRes['data']['usage'] ?? [];
$whLogs = $whLogsRes['data']['logs'] ?? [];
$devices = $sessRes['data']['sessions'] ?? [];
$apiKey = (string)($user['apiKey'] ?? '');
$webhookUrl = (string)($user['webhookUrl'] ?? '');
$webhookSecretRes = api_request('GET', '/api/user/webhook-secret', null, false, 4);
$webhookSecret = (string)($webhookSecretRes['data']['webhookSecret'] ?? '');

render_app_start('Account & API', $activeRoute ?? '/profile', $ctx);
?>
<div class="grid-2" style="align-items: start;">
  <!-- Account & Tier -->
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Account Summary</h2>
        <p class="card-subtitle"><?= e($user['name'] ?: $user['username']) ?> &middot; @<?= e($user['username']) ?></p>
      </div>
      <span class="badge <?= (!empty($auth['isVIP']) || !empty($auth['isOwner'])) ? 'badge-warning' : 'badge-success' ?>">
        <?= e(user_tier_label($auth)) ?>
      </span>
    </div>

    <div class="stats-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
      <div class="stat-card">
        <div class="stat-label">User ID</div>
        <div class="stat-value mono" style="font-size: 18px;">#<?= e($uid) ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Membership</div>
        <div class="stat-value" style="font-size: 16px;"><?= e(fmt_expiry($user)) ?></div>
      </div>
    </div>

    <div class="inline-form" style="margin-bottom: 18px;">
      <form method="POST" action="/profile" style="margin: 0;">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="request_upgrade">
        <button type="submit" class="btn btn-amber btn-sm">Request Tier Upgrade</button>
      </form>
      <form method="POST" action="/profile" style="margin: 0;">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="reset_engine">
        <button type="submit" class="btn btn-ghost btn-sm">Reset Checker Lock</button>
      </form>
    </div>

    <div style="border-top: 1px solid var(--border); padding-top: 16px;">
      <h3 class="card-title" style="font-size: 14px; margin-bottom: 8px;">Redeem Promo Voucher</h3>
      <form method="POST" action="/profile" class="inline-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="redeem_voucher">
        <input class="input mono" name="code" type="text" placeholder="Enter voucher code (e.g. PRO-XXXX)" style="flex: 1;" required>
        <button type="submit" class="btn btn-primary btn-sm">Redeem</button>
      </form>
    </div>
  </div>

  <!-- REST API Keys -->
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">REST API Keys</h2>
        <p class="card-subtitle">Authenticate `/api/ws/v1/check` and `/api/ws/v1/batch-check`</p>
      </div>
      <a href="/docs" class="btn btn-ghost btn-sm">API Docs</a>
    </div>

    <div class="form-group">
      <label class="form-label">Primary API Key</label>
      <div class="inline-form">
        <input type="text" class="input mono" readonly value="<?= e($apiKey !== '' ? $apiKey : 'No API key generated yet') ?>" style="flex: 1;">
        <?php if ($apiKey !== ''): ?>
          <button type="button" class="btn btn-secondary btn-sm" onclick="copyText(<?= e(json_encode($apiKey)) ?>, 'API Key copied')"><?= icon('copy') ?> Copy</button>
        <?php endif; ?>
      </div>
    </div>

    <div class="inline-form" style="margin-bottom: 16px;">
      <form method="POST" action="/profile" style="margin: 0;">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="generate_api">
        <button type="submit" class="btn btn-primary btn-sm"><?= $apiKey !== '' ? 'Regenerate Primary Key' : 'Generate API Key' ?></button>
      </form>
      <?php if ($apiKey !== ''): ?>
        <form method="POST" action="/profile" style="margin: 0;" onsubmit="return confirm('Revoke your primary API key immediately?');">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="revoke_api">
          <button type="submit" class="btn btn-danger btn-sm"><?= icon('trash') ?> Revoke Key</button>
        </form>
      <?php endif; ?>
    </div>

    <div style="padding: 12px; border-radius: var(--radius-md); background: var(--surface-2); border: 1px solid var(--border); margin-bottom: 16px;">
      <div class="small muted" style="margin-bottom: 6px;">Create Secondary Key</div>
      <form method="POST" action="/profile" class="inline-form">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="secondary_api">
        <select name="expiry" class="select" style="width: auto; min-width: 140px;">
          <option value="never">No Expiry</option>
          <option value="7">7 Days</option>
          <option value="30">30 Days</option>
        </select>
        <button type="submit" class="btn btn-secondary btn-sm">Generate Secondary</button>
      </form>
      <?php if ($secondaryKeyGenerated !== ''): ?>
        <div class="alert alert-success" style="margin-top: 10px; margin-bottom: 0;">
          <span class="mono small"><?= e($secondaryKeyGenerated) ?></span>
          <button type="button" class="btn btn-ghost btn-sm" onclick="copyText(<?= e(json_encode($secondaryKeyGenerated)) ?>, 'Secondary key copied')">Copy</button>
        </div>
      <?php endif; ?>
    </div>

    <div class="stats-grid" style="margin-bottom: 0; grid-template-columns: repeat(3, minmax(0, 1fr));">
      <div class="stat-card" style="padding: 10px 12px;">
        <div class="stat-label">Requests</div>
        <div class="stat-value mono" style="font-size: 18px;"><?= (int)($usage['requests'] ?? 0) ?></div>
      </div>
      <div class="stat-card" style="padding: 10px 12px;">
        <div class="stat-label">Success</div>
        <div class="stat-value mono" style="font-size: 18px; color: var(--accent-fg);"><?= (int)($usage['success'] ?? 0) ?></div>
      </div>
      <div class="stat-card" style="padding: 10px 12px;">
        <div class="stat-label">Failed</div>
        <div class="stat-value mono" style="font-size: 18px; color: var(--danger);"><?= (int)($usage['fail'] ?? 0) ?></div>
      </div>
    </div>
  </div>
</div>

<!-- Webhooks & Delivery Logs -->
<div class="card" id="webhooks">
  <div class="card-header">
    <div>
      <h2 class="card-title">Webhook Delivery</h2>
      <p class="card-subtitle">Receive scan JSON callbacks and inspect recent delivery logs.</p>
    </div>
    <?php if ($webhookUrl !== ''): ?>
      <form method="POST" action="/profile" style="margin: 0;">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="test_webhook">
        <button type="submit" class="btn btn-secondary btn-sm"><?= icon('send') ?> Send Test Event</button>
      </form>
    <?php endif; ?>
  </div>

  <form method="POST" action="/profile" class="inline-form" style="margin-bottom: 16px;">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_webhook">
    <input type="url" name="webhook" class="input mono" value="<?= e($webhookUrl) ?>" placeholder="https://your-server.com/webhooks/wschecker" style="flex: 1; min-width: 240px;" required>
    <button type="submit" class="btn btn-primary btn-sm">Save Webhook URL</button>
    <?php if ($webhookSecret !== ''): ?>
      <div class="alert alert-info" style="margin-top: 10px; margin-bottom: 0;">
        <div><strong>Signing secret</strong> — verify <span class="mono">X-Blaze-Signature</span> as HMAC-SHA256 over <span class="mono">timestamp + "." + rawBody</span>.</div>
        <div style="display: flex; align-items: center; gap: 8px; margin-top: 6px;">
          <code class="mono small"><?= e($webhookSecret) ?></code>
          <button type="button" class="btn btn-ghost btn-sm" onclick="copyText(<?= e(json_encode($webhookSecret)) ?>, 'Signing secret copied')">Copy</button>
        </div>
      </div>
    <?php endif; ?>
  </form>

  <?php if (!empty($whLogs)): ?>
    <div class="table-wrap" style="max-height: 220px; overflow-y: auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Status</th>
            <th>Type</th>
            <th>Timestamp</th>
            <th class="num-col">HTTP</th>
            <th>Note</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_slice($whLogs, 0, 12) as $log):
            $ok = !empty($log['ok']);
          ?>
            <tr>
              <td><span class="badge <?= $ok ? 'badge-success' : 'badge-danger' ?>"><?= $ok ? 'Delivered' : 'Failed' ?></span></td>
              <td class="mono small"><?= e($log['type'] ?? 'webhook') ?></td>
              <td class="small"><?= time_local($log['ts'] ?? null, 'short-tz') ?></td>
              <td class="num-col mono"><?= e((string)($log['status'] ?? '—')) ?></td>
              <td class="small muted"><?= e($log['error'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Password & Active Sessions -->
<div class="grid-2" id="security" style="margin-top: 16px; align-items: start;">
  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Change Password</h2>
        <p class="card-subtitle">Update your account sign-in password.</p>
      </div>
    </div>
    <form method="POST" action="/profile">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="change_password">
      <div class="form-group">
        <label class="form-label" for="cur-pass">Current Password</label>
        <input class="input" id="cur-pass" name="currentPassword" type="password" autocomplete="current-password" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="new-pass">New Password (min 8 characters)</label>
        <input class="input" id="new-pass" name="newPassword" type="password" autocomplete="new-password" minlength="8" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Update Password</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Active Sessions (<?= count($devices) ?>)</h2>
        <p class="card-subtitle">Browsers holding active session cookies</p>
      </div>
      <form method="POST" action="/profile" style="margin: 0;" onsubmit="return confirm('Sign out of every browser and device immediately?');">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="logout_all">
        <button type="submit" class="btn btn-danger btn-sm">Log Out All</button>
      </form>
    </div>

    <?php if (empty($devices)): ?>
      <div class="empty-state">No active device sessions recorded.</div>
    <?php else: ?>
      <div class="table-wrap" style="max-height: 240px; overflow-y: auto;">
        <table class="data-table">
          <thead>
            <tr>
              <th>Session</th>
              <th>IP</th>
              <th>Last Login</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($devices as $dev): ?>
              <tr>
                <td>
                  <span class="badge <?= !empty($dev['current']) ? 'badge-success' : '' ?>">
                    <?= !empty($dev['current']) ? 'Current' : 'Other' ?>
                  </span>
                </td>
                <td class="mono small"><?= e($dev['ip'] ?? '—') ?></td>
                <td class="small"><?= time_local($dev['lastLogin'] ?? null, 'datetime-tz') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php
render_app_end($ctx);
