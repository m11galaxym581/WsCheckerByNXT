<?php
declare(strict_types=1);

$ctx = app_context();
$wsUrl = ws_checker_origin();

render_hub_start('Checkers Directory', $ctx, '/tools');
?>
<div class="card" style="margin-bottom: 20px;">
  <div class="card-header">
    <div>
      <h1 class="card-title" style="font-size: 20px;">All Checkers &amp; Sub-Modules Directory</h1>
      <p class="card-subtitle">Complete capability breakdown across live production engines and planned Hub tools</p>
    </div>
    <a href="<?= e($wsUrl) ?>" class="btn btn-primary btn-sm">Launch WS Checker &rarr;</a>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Module</th>
          <th>Protocol / Target</th>
          <th>Execution Model</th>
          <th>API / Export</th>
          <th>State</th>
          <th class="num-col">Access</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td><strong>WS Checker</strong></td>
          <td class="mono small">WhatsApp (Baileys MD)</td>
          <td class="small">Private paired nodes or shared opt-in pool + checkpoint resume</td>
          <td class="small">JSON (<span class="mono">/api/ws/v1/check</span>, <span class="mono">/batch-check</span>), TXT/CSV export, webhooks</td>
          <td><span class="badge badge-success">Live</span></td>
          <td class="num-col"><a href="/tools/ws-checker" class="btn btn-secondary btn-sm">Specs</a></td>
        </tr>
        <tr>
          <td><strong>Proxy Pool Verifier</strong></td>
          <td class="mono small">HTTP / HTTPS / SOCKS5</td>
          <td class="small">Automated health checks &amp; per-socket rotation inside WS Checker</td>
          <td class="small">Admin Proxy Pool telemetry (<span class="mono">/proxies</span>)</td>
          <td><span class="badge badge-success">Active Sub-Module</span></td>
          <td class="num-col"><a href="<?= e($wsUrl . '/sessions') ?>" class="btn btn-ghost btn-sm">Sessions</a></td>
        </tr>
        <tr>
          <td><strong>Developer API Hub</strong></td>
          <td class="mono small">REST JSON &amp; Webhooks</td>
          <td class="small"><span class="mono">BLAZE-</span> bearer auth, 600 req/min limiter, SSRF-safe callback checks</td>
          <td class="small">cURL, Node.js, Python, PHP explorer</td>
          <td><span class="badge badge-success">Live</span></td>
          <td class="num-col"><a href="/api-hub" class="btn btn-ghost btn-sm">Docs</a></td>
        </tr>
        <tr>
          <td><strong>Email &amp; MX Verifier</strong></td>
          <td class="mono small">DNS MX &amp; SMTP</td>
          <td class="small">Disposable domain filtering + mail exchanger handshake</td>
          <td class="small">Planned JSON &amp; CSV report</td>
          <td><span class="badge badge-info">In Roadmap</span></td>
          <td class="num-col muted small">Planned</td>
        </tr>
        <tr>
          <td><strong>E.164 Number Normalizer</strong></td>
          <td class="mono small">ISO / Country Rules</td>
          <td class="small">Clean prefix formatting, deduplication &amp; list preparation</td>
          <td class="small">Direct integration with Saved Lists</td>
          <td><span class="badge badge-info">In Roadmap</span></td>
          <td class="num-col muted small">Planned</td>
        </tr>
      </tbody>
    </table>
  </div>
</div>

<div class="card" id="roadmap">
  <div class="card-header">
    <div>
      <h2 class="card-title">Hub Expansion Roadmap</h2>
      <p class="card-subtitle">Each upcoming checker deploys onto its own clean subdomain while sharing unified accounts and <span class="mono">BLAZE-</span> API keys</p>
    </div>
  </div>
  <div class="grid-3">
    <div style="padding: 14px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--surface-2);">
      <div class="badge badge-info" style="margin-bottom: 8px;">Phase 1 · Live</div>
      <h3 class="card-title" style="margin-bottom: 6px;">WS Checker Separation</h3>
      <p class="small muted" style="margin: 0;">Standalone WhatsApp workspace moved to <span class="mono">ws-checker.richxguyy.com</span> with Hub overview on <span class="mono">richxguyy.com</span>.</p>
    </div>
    <div style="padding: 14px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--surface-2);">
      <div class="badge" style="margin-bottom: 8px;">Phase 2 · Planned</div>
      <h3 class="card-title" style="margin-bottom: 6px;">Network &amp; Email Engines</h3>
      <p class="small muted" style="margin: 0;">Standalone E.164 Normalizer and Email MX/SMTP checker sharing existing PRO/VIP plan tiers.</p>
    </div>
    <div style="padding: 14px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--surface-2);">
      <div class="badge" style="margin-bottom: 8px;">Phase 3 · Planned</div>
      <h3 class="card-title" style="margin-bottom: 6px;">Reseller Telemetry &amp; Queues</h3>
      <p class="small muted" style="margin: 0;">Expanded multi-module webhook pipelines, usage quotas, and shared Hub monitoring.</p>
    </div>
  </div>
</div>
<?php
render_hub_end($ctx);
