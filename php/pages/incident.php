<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$ctx = app_context();
$incidentId = (string)($incidentId ?? '');
$incidents = is_array($ctx['publicStatus']['incidents'] ?? null) ? $ctx['publicStatus']['incidents'] : [];
$incident = null;
foreach ($incidents as $row) {
    if ((string)($row['id'] ?? '') === $incidentId) {
        $incident = $row;
        break;
    }
}
if (!is_array($incident)) {
    render_http_error(404, 'Incident Not Found', 'The requested incident could not be found.');
}

$incidentStatus = (string)($incident['status'] ?? 'investigating');
$incidentImpact = (string)($incident['impact'] ?? 'degraded_performance');
$incidentLabels = [
    'investigating' => 'Investigating',
    'identified' => 'Identified',
    'monitoring' => 'Monitoring',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
];
$impactLabels = [
    'degraded_performance' => 'Degraded performance',
    'partial_outage' => 'Partial outage',
    'full_outage' => 'Major outage',
    'maintenance' => 'Maintenance',
];
$componentNames = ['web' => 'Website', 'api' => 'API Engine', 'db' => 'Database', 'nodes' => 'WhatsApp Nodes'];
$updates = is_array($incident['updates'] ?? null) ? $incident['updates'] : [];
$latest = $updates[0] ?? ['status' => $incidentStatus, 'message' => '', 'ts' => $incident['updatedAt'] ?? null];
$components = is_array($incident['components'] ?? null) ? $incident['components'] : [];
$statusBadge = $incidentStatus === 'resolved' ? 'badge-success' : (($incidentImpact === 'full_outage' || $incidentImpact === 'partial_outage') ? 'badge-danger' : 'badge-warning');
$impactBadge = $incidentImpact === 'maintenance' ? 'badge-info' : (($incidentImpact === 'full_outage' || $incidentImpact === 'partial_outage') ? 'badge-danger' : 'badge-warning');
$statusPath = is_status_host() ? '/' : status_origin();
$rssPath = is_status_host() ? '/status.rss' : status_origin() . '/status.rss';
$fmtTs = static function (mixed $value, string $fallbackFormat = 'M j, H:i'): string {
    $raw = trim((string)($value ?? ''));
    $ts = $raw === '' ? false : strtotime($raw);
    return e(gmdate($fallbackFormat, $ts !== false ? $ts : time()));
};

if (is_hub_host() || is_status_host()) {
    render_hub_start((string)($incident['title'] ?? 'Incident'), $ctx, '/status');
} else {
    render_public_start((string)($incident['title'] ?? 'Incident'), $ctx, '/status');
}
?>
<div class="incident-detail-shell">
  <div class="arena-card incident-detail-hero">
    <div class="incident-detail-topline">
      <a href="<?= e($statusPath) ?>" class="link-btn">← Back to status</a>
      <a href="<?= e($rssPath) ?>" class="btn btn-secondary btn-sm"><?= icon('rss') ?> Subscribe to updates</a>
    </div>
    <h1 class="incident-detail-title"><?= e((string)($incident['title'] ?? 'Incident')) ?></h1>
    <div class="incident-detail-badges">
      <span class="badge <?= e($statusBadge) ?>"><?= e($incidentLabels[$incidentStatus] ?? ucfirst($incidentStatus)) ?></span>
      <span class="badge <?= e($impactBadge) ?>"><?= e($impactLabels[$incidentImpact] ?? ucfirst(str_replace('_', ' ', $incidentImpact))) ?></span>
    </div>
    <p class="incident-detail-summary"><?= e((string)($latest['message'] ?? '')) ?></p>
    <div class="incident-detail-meta">
      <time class="local-dt" datetime="<?= e((string)($latest['ts'] ?? '')) ?>" data-fmt="datetime-tz"><?= $fmtTs($latest['ts'] ?? null, 'M j, Y, H:i') ?></time>
      <?php if (!empty($incident['resolvedAt'])): ?>
        <span>· Resolved <time class="local-dt" datetime="<?= e((string)$incident['resolvedAt']) ?>" data-fmt="short-tz"><?= $fmtTs($incident['resolvedAt']) ?></time></span>
      <?php endif; ?>
      <span>· <?= e((string)($incident['id'] ?? '')) ?></span>
      <a href="#updates" class="link-btn">View all updates</a>
    </div>
  </div>

  <div class="incident-detail-grid">
    <section class="arena-card" id="updates">
      <div class="arena-card-head">
        <div class="arena-card-head-title"><?= icon('activity') ?> Updates</div>
        <span class="small muted"><?= count($updates) ?> update<?= count($updates) === 1 ? '' : 's' ?></span>
      </div>
      <div class="incident-updates">
        <?php if (empty($updates)): ?>
          <div class="arena-card-body">No updates have been posted for this incident.</div>
        <?php else: ?>
          <?php foreach ($updates as $update): ?>
            <?php
              $updateStatus = (string)($update['status'] ?? $incidentStatus);
              $updateBadge = $updateStatus === 'resolved' ? 'badge-success' : (($incidentImpact === 'full_outage' || $incidentImpact === 'partial_outage') ? 'badge-danger' : 'badge-warning');
            ?>
            <article class="incident-update">
              <div class="incident-update-state">
                <span class="badge <?= e($updateBadge) ?>"><?= e($incidentLabels[$updateStatus] ?? ucfirst($updateStatus)) ?></span>
                <time class="incident-update-time local-dt" datetime="<?= e((string)($update['ts'] ?? '')) ?>" data-fmt="short-tz"><?= $fmtTs($update['ts'] ?? null) ?></time>
              </div>
              <div class="incident-update-message"><?= e((string)($update['message'] ?? '')) ?></div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <aside class="arena-card incident-components">
      <div class="arena-card-head">
        <div class="arena-card-head-title"><?= icon('server') ?> Affected components</div>
      </div>
      <div class="incident-component-list">
        <?php if (empty($components)): ?>
          <div class="arena-card-body">No affected components were specified.</div>
        <?php else: ?>
          <?php foreach ($components as $component): ?>
            <div class="incident-component-row">
              <span class="status-dot <?= $incidentStatus === 'resolved' ? 'online' : 'warn' ?>"></span>
              <div>
                <div class="incident-component-name"><?= e($componentNames[(string)$component] ?? (string)$component) ?></div>
                <div class="small muted"><?= e($impactLabels[$incidentImpact] ?? ucfirst(str_replace('_', ' ', $incidentImpact))) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="incident-component-footer">
        <div class="small muted">Incident started</div>
        <time class="local-dt mono" datetime="<?= e((string)($incident['createdAt'] ?? '')) ?>" data-fmt="short-tz"><?= $fmtTs($incident['createdAt'] ?? null) ?></time>
      </div>
    </aside>
  </div>
</div>
<?php
if (is_hub_host() || is_status_host()) {
    render_hub_end($ctx);
} else {
    render_public_end($ctx);
}
