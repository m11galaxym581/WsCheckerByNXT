<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$ctx = app_context();
$pub = $ctx['publicStatus'] ?? [];
$uStat = $ctx['userStatus'] ?? [];
$auth = $ctx['auth'];
$isLoggedIn = $auth !== null;
$isAdmin = !empty($auth['isAdmin']);
$selfStatusPath = is_status_host() ? '/' : '/status';
$statusBrandName = (is_hub_host() || is_status_host()) ? 'The Blaze Checkers Hub' : (string)($ctx['brand']['appName'] ?? 'WS CHECKER');

if ($isAdmin && is_post()) {
    if (!verify_post_csrf()) {
        set_flash('Security token mismatch.', 'error');
        redirect($selfStatusPath);
    }
    $act = trim((string)($_POST['action'] ?? ''));

    if ($act === 'create_incident') {
        $comps = isset($_POST['components']) && is_array($_POST['components']) ? array_values($_POST['components']) : ['web', 'api', 'db', 'nodes'];
        $r = api_request('POST', '/api/admin/incidents', [
            'title' => trim((string)($_POST['title'] ?? '')),
            'impact' => trim((string)($_POST['impact'] ?? 'degraded_performance')),
            'status' => trim((string)($_POST['incStatus'] ?? 'investigating')),
            'message' => trim((string)($_POST['message'] ?? '')),
            'components' => $comps,
        ], false, 6);
        $err = (string)($r['data']['error'] ?? $r['error'] ?? 'Could not create incident.');
        set_flash($r['ok'] ? 'Incident published to status page.' : $err, $r['ok'] ? 'success' : 'error');
        redirect($selfStatusPath);
    }

    if ($act === 'update_incident') {
        $incId = trim((string)($_POST['incidentId'] ?? ''));
        if ($incId !== '') {
            $r = api_request('POST', '/api/admin/incidents/' . rawurlencode($incId) . '/update', [
                'status' => trim((string)($_POST['incStatus'] ?? 'monitoring')),
                'message' => trim((string)($_POST['message'] ?? '')),
            ], false, 6);
            $err = (string)($r['data']['error'] ?? $r['error'] ?? 'Could not update incident.');
            set_flash($r['ok'] ? 'Incident update posted.' : $err, $r['ok'] ? 'success' : 'error');
        }
        redirect($selfStatusPath);
    }

    if ($act === 'delete_incident') {
        $incId = trim((string)($_POST['incidentId'] ?? ''));
        if ($incId !== '') {
            $r = api_request('DELETE', '/api/admin/incidents/' . rawurlencode($incId), null, false, 6);
            set_flash($r['ok'] ? 'Incident removed.' : 'Could not delete incident.', $r['ok'] ? 'success' : 'error');
        }
        redirect($selfStatusPath);
    }
}

$overall = (string)($pub['status'] ?? 'operational');
$maint = !empty($pub['maintenance']);
if ($maint && $overall === 'operational') {
    $overall = 'maintenance';
}
$components = is_array($pub['components'] ?? null) ? $pub['components'] : [];
$days90 = is_array($pub['days'] ?? null) ? $pub['days'] : [];
$activeIncidents = is_array($pub['activeIncidents'] ?? null) ? $pub['activeIncidents'] : [];
$incidents = is_array($pub['incidents'] ?? null) ? $pub['incidents'] : [];
$trackingSince = (string)($pub['trackingSince'] ?? gmdate('Y-m-d'));
$checkedAt = (string)($pub['checkedAt'] ?? gmdate('c'));

$statusMeta = [
    'operational' => [
        'headline' => "We're fully operational",
        'body' => "We're not aware of any issues affecting our systems.",
        'label' => 'Operational',
        'icon' => 'check-circle',
        'badge' => 'badge-success',
    ],
    'maintenance' => [
        'headline' => 'Scheduled maintenance active',
        'body' => 'Systems are currently in a scheduled maintenance window. Core checks will resume automatically once complete.',
        'label' => 'Maintenance',
        'icon' => 'settings',
        'badge' => 'badge-info',
    ],
    'degraded_performance' => [
        'headline' => 'Degraded performance detected',
        'body' => 'One or more platform components are operating in degraded state or awaiting execution nodes.',
        'label' => 'Degraded',
        'icon' => 'alert-triangle',
        'badge' => 'badge-warning',
    ],
    'partial_outage' => [
        'headline' => 'Partial system outage',
        'body' => 'Some verification subsystems are experiencing interruptions.',
        'label' => 'Partial Outage',
        'icon' => 'alert-triangle',
        'badge' => 'badge-warning',
    ],
    'full_outage' => [
        'headline' => 'Major service outage',
        'body' => 'Core services are currently disrupted. Our team is investigating.',
        'label' => 'Major Outage',
        'icon' => 'x-circle',
        'badge' => 'badge-danger',
    ],
];
$hero = $statusMeta[$overall] ?? $statusMeta['operational'];

$firstDate = !empty($days90[0]['date']) ? $days90[0]['date'] : gmdate('Y-m-d');
$lastDate = !empty($days90) ? (string)($days90[count($days90) - 1]['date'] ?? gmdate('Y-m-d')) : gmdate('Y-m-d');
$firstMY = gmdate('M Y', strtotime($firstDate . ' UTC'));
$lastMY = gmdate('M Y', strtotime($lastDate . ' UTC'));
$periodLabel = ($firstMY === $lastMY) ? $lastMY : ($firstMY . ' - ' . $lastMY);
$sinceLabel = gmdate('M j, Y', strtotime($trackingSince . ' UTC'));
$checkedLabel = gmdate('M j, H:i', strtotime($checkedAt));

$incLabels = [
    'investigating' => 'Investigating',
    'identified' => 'Identified',
    'monitoring' => 'Monitoring',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
];

$compNamesMap = ['web' => 'Web App', 'api' => 'API Engine', 'db' => 'Database', 'nodes' => 'WA Nodes'];

if (is_hub_host() || is_status_host()) {
    render_hub_start('System Status', $ctx, '/status');
} else {
    render_public_start('System Status', $ctx, '/status');
}
?>

<div class="status-shell">
  <!-- Status Top Header (Arena Style) -->
  <div class="status-headbar">
    <div class="status-head-left">
      <img src="<?= e(brand_logo_src($ctx['brand'])) ?>" alt="<?= e($statusBrandName) ?>" class="status-head-logo">
      <div>
        <h1 class="status-head-title"><?= e($statusBrandName) ?> Status</h1>
        <div class="status-head-sub">Last checked <time id="status-last-checked" class="local-dt" datetime="<?= e($checkedAt) ?>" data-fmt="short-tz"><?= e(gmdate('M j, H:i', strtotime($checkedAt))) ?></time> · <span id="status-sync-pill" class="muted">Live sync</span></div>
      </div>
    </div>
    <div class="status-head-actions">
      <a href="<?= e(is_status_host() ? '/status.rss' : status_origin() . '/status.rss') ?>" class="btn btn-secondary btn-sm"><?= icon('rss') ?> RSS</a>
      <button type="button" id="status-refresh-btn" class="btn btn-secondary btn-sm" onclick="refreshStatusLive(true)"><?= icon('refresh') ?> Refresh</button>
      <?php if ($isAdmin): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="toggleIncDrawer()">Report Incident</button>
      <?php elseif ($isLoggedIn): ?>
        <a href="<?= e(ws_checker_origin() . '/tickets') ?>" class="btn btn-ghost btn-sm"><?= icon('ticket') ?> Support</a>
      <?php else: ?>
        <a href="<?= e(ws_checker_origin() . '/login') ?>" class="btn btn-primary btn-sm">Sign In</a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($isAdmin): ?>
    <!-- Admin Incident Publisher (Hidden Until Clicked) -->
    <div id="inc-drawer" class="arena-card" style="display: none;">
      <div class="arena-card-head">
        <span class="arena-card-head-title"><?= icon('alert-triangle') ?> Publish Service Incident</span>
        <button type="button" class="btn btn-ghost btn-sm" onclick="toggleIncDrawer()">Close</button>
      </div>
      <div class="arena-card-body">
        <form method="POST" action="<?= e($selfStatusPath) ?>" style="display: grid; gap: 12px;">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="create_incident">
          <div class="form-row">
            <div class="form-group" style="margin-bottom: 0;">
              <label class="form-label" for="inc-title">Incident Title</label>
              <input id="inc-title" name="title" class="input" placeholder="e.g. Elevated API verification latency" required>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
              <label class="form-label" for="inc-impact">Severity</label>
              <select id="inc-impact" name="impact" class="select">
                <option value="degraded_performance">Degraded Performance</option>
                <option value="partial_outage">Partial Outage</option>
                <option value="full_outage">Major Outage</option>
                <option value="maintenance">Scheduled Maintenance</option>
              </select>
            </div>
          </div>
          <div class="form-row">
            <div class="form-group" style="margin-bottom: 0;">
              <label class="form-label" for="inc-status">Current State</label>
              <select id="inc-status" name="incStatus" class="select">
                <option value="investigating">Investigating</option>
                <option value="identified">Identified</option>
                <option value="monitoring">Monitoring</option>
                <option value="in_progress">In Progress</option>
                <option value="resolved">Resolved</option>
              </select>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
              <label class="form-label">Affected Components</label>
              <div style="display: flex; flex-wrap: wrap; gap: 10px; padding-top: 6px; font-size: 13px;">
                <label><input type="checkbox" name="components[]" value="web" checked> Web App</label>
                <label><input type="checkbox" name="components[]" value="api" checked> API Engine</label>
                <label><input type="checkbox" name="components[]" value="db"> Database</label>
                <label><input type="checkbox" name="components[]" value="nodes"> WA Nodes</label>
              </div>
            </div>
          </div>
          <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label" for="inc-msg">Initial Update Message</label>
            <textarea id="inc-msg" name="message" rows="2" class="textarea" placeholder="Describe the issue or update..." required></textarea>
          </div>
          <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <button type="submit" class="btn btn-primary btn-sm">Publish Incident</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <!-- Heads-Up Banner Card (Arena Style) -->
  <div id="heads-up-card" class="arena-card arena-<?= e($overall) ?>" data-testid="heads-up">
    <div class="arena-card-head">
      <div class="arena-card-head-title">
        <span class="arena-status-ic" style="display: inline-flex;"><?= icon($hero['icon']) ?></span>
        <span id="heads-up-headline"><?= e($hero['headline']) ?></span>
      </div>
      <span id="heads-up-label" class="badge <?= e($hero['badge']) ?>"><?= e($hero['label']) ?></span>
    </div>
    <div id="heads-up-body" class="arena-card-body">
      <?php if (!empty($activeIncidents)): ?>
        <div style="display: grid; gap: 12px;">
          <?php foreach ($activeIncidents as $ai):
            $latestUpd = $ai['updates'][0] ?? null;
          ?>
            <div>
              <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                <strong style="color: var(--text); font-size: 14px;"><?= e((string)($ai['title'] ?? 'Active Incident')) ?></strong>
                <span class="badge badge-warning"><?= e($incLabels[$ai['status'] ?? 'investigating'] ?? 'Active') ?></span>
              </div>
              <?php if ($latestUpd): ?>
                <div style="margin-top: 4px;"><?= e((string)($latestUpd['message'] ?? '')) ?></div>
                <div class="muted" style="font-size: 11.5px; margin-top: 3px;"><?= time_local($latestUpd['ts'] ?? $ai['updatedAt'] ?? null, 'datetime-tz') ?></div>
                <?php if (in_array('nodes', (array)($ai['components'] ?? []), true)): ?>
                  <div style="margin-top: 8px;"><a href="<?= e(ws_checker_origin() . '/sessions') ?>" class="btn btn-secondary btn-sm"><?= icon('wifi') ?> Open Sessions</a></div>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <?= e($hero['body']) ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- System Status + 90-Day Uptime Bars (Arena Style) -->
  <div class="arena-card" data-testid="system-status">
    <div class="arena-card-head">
      <div class="arena-card-head-title">
        <span>System status</span>
      </div>
      <div class="arena-period-nav">
        <span id="status-period-label" class="mono"><?= e($periodLabel) ?></span>
      </div>
    </div>
    <div class="comp-list">
      <?php if (empty($components)): ?>
        <div class="arena-card-body">Status telemetry is temporarily unavailable.</div>
      <?php else: ?>
        <?php foreach ($components as $comp):
          $cid = (string)($comp['id'] ?? 'comp');
          $cStatus = (string)($comp['status'] ?? 'operational');
          $cMeta = $statusMeta[$cStatus] ?? $statusMeta['operational'];
          $cDays = is_array($comp['days'] ?? null) ? $comp['days'] : [];
          $cPct = (string)($comp['uptimePct'] ?? '100.00');
          $trackedDays = (int)($comp['trackedDays'] ?? 0);
        ?>
          <div class="comp-row" data-comp-id="<?= e($cid) ?>">
            <div class="comp-top">
              <div class="comp-name-wrap">
                <span class="arena-status-ic" id="comp-icon-<?= e($cid) ?>" style="display: inline-flex; color: <?= $cStatus === 'operational' ? '#10b981' : ($cStatus === 'maintenance' ? '#3b82f6' : ($cStatus === 'full_outage' ? '#ef4444' : '#f59e0b')) ?>;">
                  <?= icon($cMeta['icon']) ?>
                </span>
                <div>
                  <div class="comp-name"><?= e((string)($comp['name'] ?? 'Service')) ?></div>
                  <?php if (!empty($comp['description'])): ?>
                    <div class="comp-desc" id="comp-desc-<?= e($cid) ?>"><?= e((string)$comp['description']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
              <div class="comp-right">
                <span id="comp-badge-<?= e($cid) ?>" class="badge <?= e($cMeta['badge']) ?>"><?= e($cMeta['label']) ?></span>
                <span id="comp-uptime-<?= e($cid) ?>" class="comp-uptime" title="Based on one observation per minute; maintenance is excluded"><?= $cPct === null || $cPct === '' ? 'No samples yet' : e($cPct) . '% observed uptime' ?></span>
              </div>
            </div>

            <div class="uptime-bars" role="group" aria-label="<?= e((string)($comp['name'] ?? 'Service')) ?> uptime history">
              <?php
                $totalCDays = count($cDays);
                foreach ($cDays as $idx => $d):
                  $dDate = (string)($d['date'] ?? '');
                  $dStat = (string)($d['status'] ?? 'no_data');
                  $dLabel = $dStat === 'no_data' ? 'No recorded data' : ($statusMeta[$dStat]['label'] ?? ucfirst(str_replace('_', ' ', $dStat)));
                  $mobHide = ($totalCDays > 45 && $idx < ($totalCDays - 45)) ? ' ubar-mob-hide' : '';
              ?>
                <button
                  type="button"
                  class="ubar ubar-<?= e($dStat) ?><?= $mobHide ?>"
                  data-comp="<?= e((string)($comp['name'] ?? 'Service')) ?>"
                  data-date="<?= e($dDate) ?>"
                  data-status="<?= e($dStat) ?>"
                  data-label="<?= e($dLabel) ?>"
                  aria-label="<?= e($dDate . ': ' . $dLabel) ?>"
                ></button>
              <?php endforeach; ?>
            </div>

            <div class="comp-legend">
              <span>
                <?php if ($totalCDays <= 1): ?>
                  Since <span class="js-since-date"><?= e($sinceLabel) ?></span>
                <?php else: ?>
                  <span class="comp-legend-desk"><?= $totalCDays ?> days ago</span><span class="comp-legend-mob"><?= min(45, $totalCDays) ?> days ago</span>
                <?php endif; ?>
              </span>
              <span><?php if ($totalCDays > 1): ?>Since <span class="js-since-date"><?= e($sinceLabel) ?></span> &middot; <?php endif; ?><?= $trackedDays ?> <?= $trackedDays === 1 ? 'day recorded' : 'days recorded' ?></span>
              <span>Today</span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Incident Calendar Card (Arena Style) -->
  <div class="arena-card" data-testid="incident-calendar-card">
    <div class="arena-card-head">
      <div class="arena-card-head-title">
        <?= icon('calendar') ?>
        <span>Calendar</span>
      </div>
      <div class="arena-period-nav">
        <button type="button" class="icon-step-btn" id="cal-prev" aria-label="Previous month" onclick="stepCalMonth(-1)"><?= icon('chevron-left') ?></button>
        <span id="cal-month-label" class="mono" style="min-width: 78px; text-align: center;"><?= e(gmdate('M Y')) ?></span>
        <button type="button" class="icon-step-btn" id="cal-next" aria-label="Next month" onclick="stepCalMonth(1)" disabled><?= icon('chevron-right') ?></button>
      </div>
    </div>
    <div>
      <div class="cal-weekdays" aria-hidden="true">
        <div>M</div><div>T</div><div>W</div><div>T</div><div>F</div><div>S</div><div>S</div>
      </div>
      <div class="cal-grid" id="cal-grid"></div>
      <div class="cal-detail-bar" id="cal-detail">
        <span>Select any date to inspect recorded availability and incidents.</span>
      </div>
    </div>
  </div>

  <!-- Past Incidents Timeline -->
  <div class="arena-card" data-testid="past-incidents">
    <div class="arena-card-head">
      <div class="arena-card-head-title">
        <span>Past Incidents</span>
      </div>
      <span class="small muted"><?= count($incidents) ?> logged</span>
    </div>
    <?php if (empty($incidents)): ?>
      <div class="arena-card-body">No incidents reported in this monitoring window.</div>
    <?php else: ?>
      <div class="inc-list">
        <?php foreach ($incidents as $inc):
          $incId = (string)($inc['id'] ?? '');
          $incSt = (string)($inc['status'] ?? 'investigating');
          $incImp = (string)($inc['impact'] ?? 'degraded_performance');
          $impBadge = $incImp === 'maintenance' ? 'badge-info' : ($incImp === 'full_outage' ? 'badge-danger' : 'badge-warning');
          $stBadge = $incSt === 'resolved' ? 'badge-success' : $impBadge;
        ?>
          <div class="inc-item">
            <div class="inc-item-head">
              <div>
                <a href="<?= e((is_status_host() ? '' : status_origin()) . '/incidents/' . rawurlencode($incId)) ?>" style="font-weight: 600; font-size: 14px; color: var(--text);"><?= e((string)($inc['title'] ?? 'Incident')) ?></a>
                <div class="small muted" style="margin-top: 3px;">
                  <?= time_local($inc['createdAt'] ?? null, 'datetime-tz') ?>
                  <?php if (!empty($inc['resolvedAt'])): ?>
                    &middot; Resolved <?= time_local($inc['resolvedAt'], 'short-tz') ?>
                  <?php endif; ?>
                  <?php if (!empty($inc['components'])): ?>
                    &middot; <?= e(implode(', ', array_map(static fn($c) => $compNamesMap[$c] ?? $c, (array)$inc['components']))) ?>
                  <?php endif; ?>
                </div>
              </div>
              <span class="badge <?= e($stBadge) ?>"><?= e($incLabels[$incSt] ?? ucfirst($incSt)) ?></span>
            </div>

            <?php if (!empty($inc['updates'])): ?>
              <div class="inc-timeline">
                <?php foreach ($inc['updates'] as $upd): ?>
                  <div class="inc-step">
                    <div class="inc-step-meta">
                      <strong><?= e($incLabels[$upd['status'] ?? ''] ?? ucfirst((string)($upd['status'] ?? ''))) ?></strong>
                      &middot; <?= time_local($upd['ts'] ?? null, 'datetime-tz') ?>
                    </div>
                    <div><?= e((string)($upd['message'] ?? '')) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if ($isAdmin && $incId !== ''): ?>
              <div style="margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--border); display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                <?php if ($incSt !== 'resolved'): ?>
                  <form method="POST" action="<?= e($selfStatusPath) ?>" class="inline-form" style="flex: 1 1 320px;">
                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update_incident">
                    <input type="hidden" name="incidentId" value="<?= e($incId) ?>">
                    <select name="incStatus" class="select" style="max-width: 140px;">
                      <option value="monitoring">Monitoring</option>
                      <option value="identified">Identified</option>
                      <option value="resolved" selected>Resolved</option>
                    </select>
                    <input name="message" class="input inline-stretch" placeholder="Post update or resolution note..." required>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                  </form>
                <?php endif; ?>
                <form method="POST" action="<?= e($selfStatusPath) ?>" style="margin-left: auto;">
                  <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete_incident">
                  <input type="hidden" name="incidentId" value="<?= e($incId) ?>">
                  <button type="submit" class="btn btn-ghost btn-sm" style="color: var(--danger-fg);">Remove</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div id="ubar-popover" class="ubar-popover" role="status" aria-hidden="true"></div>

<script>
(function () {
  var daysData = <?= json_encode($days90, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;
  var incidentsData = <?= json_encode($incidents, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;

  function pad2(n) { return n < 10 ? '0' + n : String(n); }
  function localDayKey(dObj) {
    return dObj.getFullYear() + '-' + pad2(dObj.getMonth() + 1) + '-' + pad2(dObj.getDate());
  }

  var fmtMonthYear = new Intl.DateTimeFormat('en-US', { month: 'short', year: 'numeric' });
  var fmtFullDate = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  var localNow = new Date();
  var todayStr = localDayKey(localNow);
  var totalBars = (daysData || []).length || 90;

  var statusMap = {};
  var dateLabelMap = {};
  var firstTrackedLocalDate = null;
  (daysData || []).forEach(function (d, idx) {
    var daysAgo = (daysData.length - 1) - idx;
    var dLocal = new Date(localNow.getFullYear(), localNow.getMonth(), localNow.getDate() - daysAgo);
    var key = localDayKey(dLocal);
    var st = (d && d.status) ? d.status : 'no_data';
    statusMap[key] = st;
    dateLabelMap[key] = fmtFullDate.format(dLocal);
    if (st !== 'no_data' && !firstTrackedLocalDate) firstTrackedLocalDate = dLocal;
  });

  var firstRangeDate = new Date(localNow.getFullYear(), localNow.getMonth(), localNow.getDate() - (totalBars - 1));
  var periodEl = document.getElementById('status-period-label');
  if (periodEl) {
    var startMY = fmtMonthYear.format(firstRangeDate);
    var endMY = fmtMonthYear.format(localNow);
    periodEl.textContent = (startMY === endMY) ? endMY : (startMY + ' - ' + endMY);
  }
  if (firstTrackedLocalDate) {
    document.querySelectorAll('.js-since-date').forEach(function (el) {
      el.textContent = fmtFullDate.format(firstTrackedLocalDate);
    });
  }

  document.querySelectorAll('.comp-row').forEach(function (row) {
    var bars = row.querySelectorAll('.ubar');
    bars.forEach(function (btn, idx) {
      var daysAgo = (bars.length - 1) - idx;
      var dLocal = new Date(localNow.getFullYear(), localNow.getMonth(), localNow.getDate() - daysAgo);
      var key = localDayKey(dLocal);
      var niceDate = fmtFullDate.format(dLocal) + (daysAgo === 0 ? ' (Today)' : '');
      btn.setAttribute('data-date', key);
      btn.setAttribute('data-date-label', niceDate);
      btn.setAttribute('aria-label', niceDate + ': ' + (btn.getAttribute('data-label') || ''));
    });
  });

  var incByDay = {};
  (incidentsData || []).forEach(function (inc) {
    if (!inc || !inc.createdAt) return;
    var dObj = new Date(inc.createdAt);
    if (Number.isNaN(dObj.getTime())) return;
    var dt = localDayKey(dObj);
    if (!incByDay[dt]) incByDay[dt] = [];
    incByDay[dt].push(inc);
  });

  var labelNames = {
    operational: 'Operational',
    maintenance: 'Scheduled Maintenance',
    degraded_performance: 'Degraded Performance',
    partial_outage: 'Partial Outage',
    full_outage: 'Major Outage',
    no_data: 'No telemetry recorded'
  };

  // Interactive uptime bar hover / tap popover
  var pop = document.getElementById('ubar-popover');
  function showBarTip(btn) {
    if (!pop) return;
    var dt = btn.getAttribute('data-date') || '';
    var dtLabel = btn.getAttribute('data-date-label') || dt;
    var comp = btn.getAttribute('data-comp') || '';
    var lbl = btn.getAttribute('data-label') || '';
    var st = btn.getAttribute('data-status') || 'no_data';
    var dayIncs = incByDay[dt] || [];
    pop.textContent = '';
    var head = document.createElement('div');
    head.style.fontWeight = '600';
    head.textContent = dtLabel + ' — ' + lbl;
    pop.appendChild(head);
    var sub = document.createElement('div');
    sub.style.color = 'var(--text-dim)';
    sub.style.marginTop = '2px';
    sub.textContent = comp + (dayIncs.length ? (' · ' + dayIncs.length + ' incident(s)') : (st === 'no_data' ? '' : ' · 0 incidents'));
    pop.appendChild(sub);

    pop.classList.add('show');
    var rect = btn.getBoundingClientRect();
    var pw = pop.offsetWidth || 190;
    var ph = pop.offsetHeight || 54;
    var left = Math.min(Math.max(8, rect.left + rect.width / 2 - pw / 2), window.innerWidth - pw - 8);
    var top = rect.top - ph - 8;
    if (top < 8) top = rect.bottom + 8;
    pop.style.left = left + 'px';
    pop.style.top = top + 'px';
  }
  function hideBarTip() { if (pop) pop.classList.remove('show'); }

  document.querySelectorAll('.ubar').forEach(function (btn) {
    btn.addEventListener('mouseenter', function () { showBarTip(btn); });
    btn.addEventListener('focus', function () { showBarTip(btn); });
    btn.addEventListener('click', function () { showBarTip(btn); });
    btn.addEventListener('mouseleave', hideBarTip);
    btn.addEventListener('blur', hideBarTip);
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest || !e.target.closest('.ubar')) hideBarTip();
  });

  // Incident Calendar renderer (visitor local clock & timezone)
  var curYear = localNow.getFullYear();
  var curMonth = localNow.getMonth();
  var minMonthDate = firstTrackedLocalDate
    ? new Date(firstTrackedLocalDate.getFullYear(), firstTrackedLocalDate.getMonth(), 1)
    : new Date(curYear, curMonth, 1);
  var minDate = minMonthDate;
  var maxDate = new Date(curYear, curMonth, 1);
  var viewYear = curYear;
  var viewMonth = curMonth;
  var selectedDate = todayStr;

  function renderCalendar() {
    var grid = document.getElementById('cal-grid');
    var labelEl = document.getElementById('cal-month-label');
    var prevBtn = document.getElementById('cal-prev');
    var nextBtn = document.getElementById('cal-next');
    if (!grid || !labelEl) return;

    var curMonthObj = new Date(viewYear, viewMonth, 1);
    labelEl.textContent = fmtMonthYear.format(curMonthObj);
    if (prevBtn) prevBtn.disabled = curMonthObj <= minDate;
    if (nextBtn) nextBtn.disabled = curMonthObj >= maxDate;

    grid.textContent = '';
    var firstDow = curMonthObj.getDay(); // 0=Sun..6=Sat
    var leadingEmpty = (firstDow + 6) % 7; // Convert to Mon=0..Sun=6
    var totalDays = new Date(viewYear, viewMonth + 1, 0).getDate();

    for (var e = 0; e < leadingEmpty; e++) {
      var emptyCell = document.createElement('div');
      emptyCell.className = 'cal-cell is-empty';
      grid.appendChild(emptyCell);
    }

    for (var day = 1; day <= totalDays; day++) {
      var dateStr = viewYear + '-' + pad2(viewMonth + 1) + '-' + pad2(day);
      var st = statusMap[dateStr] || 'no_data';
      var dayIncs = incByDay[dateStr] || [];
      if (dayIncs.length && st === 'no_data') st = dayIncs[0].impact || 'degraded_performance';

      var cell = document.createElement('div');
      cell.className = 'cal-cell' + (dateStr === todayStr ? ' is-today' : '');

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cal-day-btn cal-day-' + st + (dateStr === selectedDate ? ' is-selected' : '');
      btn.setAttribute('data-date', dateStr);
      btn.textContent = String(day);
      btn.addEventListener('click', (function (ds, s) {
        return function () {
          selectedDate = ds;
          renderCalendar();
          updateCalDetail(ds, s);
        };
      })(dateStr, st));
      cell.appendChild(btn);
      grid.appendChild(cell);
    }

    var remainder = (leadingEmpty + totalDays) % 7;
    if (remainder !== 0) {
      for (var t = 0; t < 7 - remainder; t++) {
        var trail = document.createElement('div');
        trail.className = 'cal-cell is-empty';
        grid.appendChild(trail);
      }
    }
    updateCalDetail(selectedDate, statusMap[selectedDate] || 'no_data');
  }

  function updateCalDetail(ds, st) {
    var box = document.getElementById('cal-detail');
    if (!box) return;
    var parts = ds.split('-').map(Number);
    var prettyDate = dateLabelMap[ds] || (parts.length === 3 ? fmtFullDate.format(new Date(parts[0], parts[1] - 1, parts[2])) : ds);
    var dayIncs = incByDay[ds] || [];
    box.textContent = '';
    var left = document.createElement('span');
    var strong = document.createElement('strong');
    strong.textContent = prettyDate;
    left.appendChild(strong);
    left.appendChild(document.createTextNode(' — ' + (labelNames[st] || st)));
    box.appendChild(left);

    var right = document.createElement('span');
    right.className = 'muted';
    if (dayIncs.length) {
      right.textContent = dayIncs.map(function (x) { return x.title; }).join(' · ');
    } else {
      right.textContent = st === 'no_data' ? 'No monitoring data before activation' : 'No incidents reported';
    }
    box.appendChild(right);
  }

  window.stepCalMonth = function (delta) {
    var d = new Date(viewYear, viewMonth + delta, 1);
    if (d < minDate || d > maxDate) return;
    viewYear = d.getFullYear();
    viewMonth = d.getMonth();
    renderCalendar();
  };

  window.toggleIncDrawer = function () {
    var d = document.getElementById('inc-drawer');
    if (!d) return;
    d.style.display = d.style.display === 'none' ? 'block' : 'none';
  };

  window.refreshStatusLive = async function (manual) {
    var pill = document.getElementById('status-sync-pill');
    var btn = document.getElementById('status-refresh-btn');
    if (manual && btn) btn.disabled = true;
    if (pill) pill.textContent = 'Syncing...';
    try {
      var res = await fetch(window.apiUrl('/api/public-status?t=' + Date.now()), { cache: 'no-store' });
      var data = await res.json();
      if (!data || !data.ok) throw new Error('Invalid status');

      var timeEl = document.getElementById('status-last-checked');
      if (timeEl && data.checkedAt) {
        timeEl.setAttribute('datetime', data.checkedAt);
        if (window.hydrateLocalTimes) window.hydrateLocalTimes(timeEl.parentNode);
      }

      var overall = (data.maintenance && data.status === 'operational') ? 'maintenance' : (data.status || 'operational');
      var metaMap = {
        operational: { headline: "We're fully operational", body: "We're not aware of any issues affecting our systems.", label: 'Operational', badge: 'badge-success' },
        maintenance: { headline: 'Scheduled maintenance active', body: 'Systems are currently in a scheduled maintenance window. Core checks will resume automatically once complete.', label: 'Maintenance', badge: 'badge-info' },
        degraded_performance: { headline: 'Degraded performance detected', body: 'One or more platform components are operating in degraded state or awaiting execution nodes.', label: 'Degraded', badge: 'badge-warning' },
        partial_outage: { headline: 'Partial system outage', body: 'Some verification subsystems are experiencing interruptions.', label: 'Partial Outage', badge: 'badge-warning' },
        full_outage: { headline: 'Major service outage', body: 'Core services are currently disrupted. Our team is investigating.', label: 'Major Outage', badge: 'badge-danger' }
      };
      var m = metaMap[overall] || metaMap.operational;
      var card = document.getElementById('heads-up-card');
      if (card) card.className = 'arena-card arena-' + overall;
      var hl = document.getElementById('heads-up-headline');
      if (hl) hl.textContent = m.headline;
      var lb = document.getElementById('heads-up-label');
      if (lb) { lb.className = 'badge ' + m.badge; lb.textContent = m.label; }
      var bd = document.getElementById('heads-up-body');
      if (bd && (!data.activeIncidents || !data.activeIncidents.length)) bd.textContent = m.body;

      (data.components || []).forEach(function (comp) {
        var cSt = comp.status || 'operational';
        var cMeta = metaMap[cSt] || metaMap.operational;
        var bEl = document.getElementById('comp-badge-' + comp.id);
        if (bEl) { bEl.className = 'badge ' + cMeta.badge; bEl.textContent = cMeta.label; }
        var uEl = document.getElementById('comp-uptime-' + comp.id);
        if (uEl && comp.uptimePct) uEl.textContent = comp.uptimePct + '% uptime';
        var dEl = document.getElementById('comp-desc-' + comp.id);
        if (dEl && comp.description) dEl.textContent = comp.description;
      });
      if (pill) pill.textContent = 'Live sync';
      if (manual && window.toast) window.toast('Status synchronized', 'success');
    } catch (_) {
      if (pill) pill.textContent = 'Sync retry';
      if (manual) location.replace('/?_=' + Date.now());
    } finally {
      if (manual && btn) btn.disabled = false;
    }
  };

  renderCalendar();
  refreshStatusLive(false);
  setInterval(function () { if (document.visibilityState === 'visible') refreshStatusLive(false); }, 15000);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') refreshStatusLive(false);
  });
})();
</script>
<?php
if (is_hub_host() || is_status_host()) {
    render_hub_end($ctx);
} else {
    render_public_end($ctx);
}
