<?php
declare(strict_types=1);

$ctx = app_context();
$pub = $ctx['publicStatus'] ?? [];
$maint = !empty($pub['maintenance']);
$overall = (string)($pub['status'] ?? 'operational');
$components = is_array($pub['components'] ?? null) ? $pub['components'] : [];
$wsUrl = ws_checker_origin();

render_hub_start('Verification Infrastructure & Checkers Suite', $ctx, '/');
?>

<!-- Flagship Startup Hero -->
<section class="hub-hero-shell">
  <div class="hub-hero-grid">
    <div>
      <div class="hub-emblem-row">
        <span class="hub-emblem-wrap">
          <img src="/assets/logo.svg?v=202612083" alt="The Blaze Checkers Hub Emblem" width="34" height="34">
        </span>
        <div class="hero-eyebrow" style="margin-bottom: 0;">
          <span class="status-dot <?= ($overall === 'operational' && !$maint) ? 'online' : 'warn' ?>"></span>
          <?= $maint ? 'Scheduled Maintenance Active' : ($overall === 'operational' ? 'The Blaze Platform Operational' : 'Degraded Service Notice') ?>
        </div>
      </div>

      <h1 class="hero-h1"><span style="font-style: italic; color: var(--accent-fg);">The Blaze</span> Checkers Hub.</h1>
      <p class="hero-lead">
        High-speed account &amp; number verification infrastructure built around isolated per-user workspaces, non-sequential 8-digit UIDs, private node pairing, and standardized <span class="mono">BLAZE-</span> REST APIs.
      </p>

      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="<?= e($wsUrl) ?>" class="btn btn-primary"><?= icon('search') ?> Launch WS Checker</a>
        <a href="/tools" class="btn btn-secondary">Explore Suite</a>
        <a href="/api-hub" class="btn btn-ghost"><?= icon('code') ?> Developer API</a>
        <a href="<?= e(status_origin()) ?>" class="btn btn-ghost"><?= icon('activity') ?> Live Status</a>
      </div>

      <div class="hub-kpi-strip">
        <div class="hub-kpi-item">
          <div class="hub-kpi-val">WS Checker</div>
          <div class="hub-kpi-lbl">Dedicated Flagship Host</div>
        </div>
        <div class="hub-kpi-item">
          <div class="hub-kpi-val mono">600 req/m</div>
          <div class="hub-kpi-lbl">REST API Rate Limit</div>
        </div>
        <div class="hub-kpi-item">
          <div class="hub-kpi-val mono">BLAZE-</div>
          <div class="hub-kpi-lbl">32-Hex Bearer Tokens</div>
        </div>
        <div class="hub-kpi-item">
          <div class="hub-kpi-val">Strict UID</div>
          <div class="hub-kpi-lbl">Private Node Isolation</div>
        </div>
      </div>
    </div>

    <!-- Interactive Live Engine Console Preview -->
    <div class="hub-console">
      <div class="hub-console-bar">
        <div class="hub-console-tabs" role="tablist" aria-label="Engine preview tabs">
          <button type="button" class="hub-console-tab active" onclick="switchHeroPreview('ws', this)">Single Check</button>
          <button type="button" class="hub-console-tab" onclick="switchHeroPreview('batch', this)">Batch API</button>
          <button type="button" class="hub-console-tab" onclick="switchHeroPreview('health', this)">Live Health</button>
        </div>
        <a href="<?= e(status_origin()) ?>" class="badge <?= ($overall === 'operational' && !$maint) ? 'badge-success' : 'badge-warning' ?>" style="text-decoration: none;">
          <?= $maint ? 'Maintenance' : ucfirst(str_replace('_', ' ', $overall)) ?>
        </a>
      </div>

      <div class="hub-console-body">
        <div id="hero-pane-ws">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <span class="mono small muted">GET api.richxguyy.com/api/ws/v1/check</span>
            <span class="badge badge-success">Baileys MD</span>
          </div>
          <pre class="code-block" style="margin: 0;">{
  "ok": true,
  "number": "919876543210",
  "exists": true,
  "isBusiness": true,
  "category": "Shopping &amp; Retail",
  "about": "Verified Business Profile",
  "dp": "https://pps.whatsapp.net/..."
}</pre>
          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px; gap: 10px; flex-wrap: wrap;">
            <span class="small muted">Runs on private linked nodes or opt-in pool</span>
            <a href="<?= e($wsUrl) ?>" class="btn btn-primary btn-sm">Open Workspace &rarr;</a>
          </div>
        </div>

        <div id="hero-pane-batch" class="hidden">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
            <span class="mono small muted">POST api.richxguyy.com/api/ws/v1/batch-check</span>
            <span class="badge badge-info">Up to 100 / POST</span>
          </div>
          <pre class="code-block" style="margin: 0;">{
  "ok": true,
  "count": 2,
  "results": [
    { "number": "919876543210", "exists": true },
    { "number": "14155550199", "exists": false }
  ]
}</pre>
          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px; gap: 10px; flex-wrap: wrap;">
            <span class="small muted">5-worker concurrent socket dispatch &amp; auto-dedupe</span>
            <a href="/api-hub" class="btn btn-secondary btn-sm">Read API Docs &rarr;</a>
          </div>
        </div>

        <div id="hero-pane-health" class="hidden">
          <div class="crm-kv-list">
            <?php foreach ($components as $comp):
              $cst = (string)($comp['status'] ?? 'operational');
            ?>
              <div class="crm-kv-row">
                <div>
                  <div style="font-weight: 600; color: var(--text); font-size: 13px;"><?= e((string)($comp['name'] ?? 'Service')) ?></div>
                  <div class="small muted"><?= e((string)($comp['description'] ?? '')) ?></div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                  <span class="mono small muted"><?= e((string)($comp['uptimePct'] ?? '100.00')) ?>%</span>
                  <span class="badge <?= $cst === 'operational' ? 'badge-success' : 'badge-warning' ?>">
                    <?= $cst === 'operational' ? 'Operational' : ucfirst(str_replace('_', ' ', $cst)) ?>
                  </span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Flagship Core Modules Spotlight -->
<section class="hub-section">
  <div class="hub-section-head">
    <div>
      <h2 class="hub-section-title">Flagship Engine &amp; API Gateway</h2>
      <p class="hub-section-sub">Built by The Blaze with strict workspace separation, persistent PostgreSQL storage, and webhook automation.</p>
    </div>
    <a href="/tools" class="btn btn-ghost btn-sm">View Directory &rarr;</a>
  </div>

  <div class="hub-featured-row">
    <!-- Flagship 1: WS Checker -->
    <div class="hub-featured-card">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; align-items: center; gap: 14px;">
            <span class="hub-logo-box">
              <img src="/assets/ws-logo.svg?v=202612083" alt="WS Checker" width="38" height="38">
            </span>
            <div>
              <h3 class="card-title" style="font-size: 17px;">WS Checker</h3>
              <div class="small mono muted">api.richxguyy.com</div>
            </div>
          </div>
          <span class="badge badge-success">Live Engine</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0; line-height: 1.55;">
          High-throughput WhatsApp verification powered by Baileys MD sockets. Inspect live registration, Business status, categories, About text, and display pictures with resumable bulk jobs.
        </p>
        <ul class="hub-tool-list">
          <li>Private per-UID WhatsApp node pairing &amp; optional public fallback pool</li>
          <li>Instant single lookup + bulk <span class="mono">.txt</span>/<span class="mono">.csv</span> scans with Saved Lists</li>
          <li>Server-persisted scan history, retry-failed queue, and ZIP/CSV export</li>
        </ul>
      </div>
      <div class="hub-tool-foot">
        <a href="<?= e($wsUrl) ?>" class="btn btn-primary btn-sm">Launch WS Checker &rarr;</a>
        <a href="/tools/ws-checker" class="btn btn-secondary btn-sm">Technical Specs</a>
      </div>
    </div>

    <!-- Flagship 2: Developer API & Webhooks -->
    <div class="hub-featured-card">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; align-items: center; gap: 14px;">
            <span class="hub-logo-box">
              <img src="/assets/logo.svg?v=202612083" alt="The Blaze API Gateway" width="36" height="36">
            </span>
            <div>
              <h3 class="card-title" style="font-size: 17px;">Developer API Hub</h3>
              <div class="small mono muted">/api/ws/v1/* · BLAZE- Keys</div>
            </div>
          </div>
          <span class="badge badge-success">Production Ready</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0; line-height: 1.55;">
          Integrate live number checks directly into CRM pipelines and scripts using scoped <span class="mono">BLAZE-</span> bearer keys, automatic expiring sub-keys, and SSRF-validated webhooks.
        </p>
        <ul class="hub-tool-list">
          <li>Single check (<span class="mono">/api/ws/v1/check</span>) &amp; 100-number concurrent <span class="mono">/batch-check</span></li>
          <li>600 req/min rate window per IP + interactive Explorer inside workspace</li>
          <li>Unified PostgreSQL usage metering, audit logging, and key revocation</li>
        </ul>
      </div>
      <div class="hub-tool-foot">
        <a href="/api-hub" class="btn btn-primary btn-sm">Open API Docs &rarr;</a>
        <a href="<?= e($wsUrl . '/docs') ?>" class="btn btn-secondary btn-sm">API Explorer</a>
      </div>
    </div>
  </div>
</section>

<!-- Suite Catalog with Interactive Filters -->
<section class="hub-section" id="suite">
  <div class="hub-section-head">
    <div>
      <h2 class="hub-section-title">The Blaze Checkers Suite</h2>
      <p class="hub-section-sub">Filter live production modules, workspace infrastructure, and upcoming Hub releases.</p>
    </div>
    <div class="hub-filter-bar" role="group" aria-label="Filter checkers">
      <button type="button" class="hub-filter-pill active" onclick="filterHubTools('all', this)">All Modules (6)</button>
      <button type="button" class="hub-filter-pill" onclick="filterHubTools('live', this)">Live Now</button>
      <button type="button" class="hub-filter-pill" onclick="filterHubTools('whatsapp', this)">WhatsApp</button>
      <button type="button" class="hub-filter-pill" onclick="filterHubTools('infra', this)">Network &amp; API</button>
      <button type="button" class="hub-filter-pill" onclick="filterHubTools('roadmap', this)">In Roadmap</button>
    </div>
  </div>

  <div class="hub-suite-grid">
    <article class="card hub-tool-card" data-cats="live whatsapp">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span class="hub-tool-ic"><?= icon('search') ?></span>
            <div>
              <h3 class="card-title">WS Checker</h3>
              <div class="small mono muted">api.richxguyy.com</div>
            </div>
          </div>
          <span class="badge badge-success">Live</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0;">Baileys MD WhatsApp registration, business category, About bio, and DP lookup engine.</p>
      </div>
      <div class="hub-tool-foot">
        <a href="<?= e($wsUrl) ?>" class="btn btn-primary btn-sm">Launch</a>
        <a href="/tools/ws-checker" class="btn btn-secondary btn-sm">Specs</a>
      </div>
    </article>

    <article class="card hub-tool-card" data-cats="live whatsapp">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span class="hub-tool-ic"><?= icon('wifi') ?></span>
            <div>
              <h3 class="card-title">Node Pairing &amp; Pool</h3>
              <div class="small mono muted">/sessions · Private/Public</div>
            </div>
          </div>
          <span class="badge badge-success">Live</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0;">8-digit pairing code manager linking private account nodes with optional shared fallback routing.</p>
      </div>
      <div class="hub-tool-foot">
        <a href="<?= e($wsUrl . '/sessions') ?>" class="btn btn-secondary btn-sm">Manage Nodes</a>
      </div>
    </article>

    <article class="card hub-tool-card" data-cats="live infra">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span class="hub-tool-ic"><?= icon('globe') ?></span>
            <div>
              <h3 class="card-title">Proxy Pool Verifier</h3>
              <div class="small mono muted">HTTP · SOCKS5</div>
            </div>
          </div>
          <span class="badge badge-success">Live</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0;">Automated latency and liveness validation routing clean proxies into active verification sockets.</p>
      </div>
      <div class="hub-tool-foot">
        <a href="<?= e($wsUrl . '/sessions') ?>" class="btn btn-secondary btn-sm">Inspect Pool</a>
      </div>
    </article>

    <article class="card hub-tool-card" data-cats="live infra">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span class="hub-tool-ic"><?= icon('code') ?></span>
            <div>
              <h3 class="card-title">Developer API Gateway</h3>
              <div class="small mono muted">REST · Webhooks</div>
            </div>
          </div>
          <span class="badge badge-success">Live</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0;">JSON endpoints under <span class="mono">/api/ws/v1/*</span> powered by <span class="mono">BLAZE-</span> bearer keys and webhook callbacks.</p>
      </div>
      <div class="hub-tool-foot">
        <a href="/api-hub" class="btn btn-secondary btn-sm">API Reference</a>
        <a href="<?= e($wsUrl . '/docs') ?>" class="btn btn-ghost btn-sm">Explorer</a>
      </div>
    </article>

    <article class="card hub-tool-card" data-cats="roadmap infra">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span class="hub-tool-ic"><?= icon('mail') ?></span>
            <div>
              <h3 class="card-title">Email &amp; MX Verifier</h3>
              <div class="small mono muted">DNS · SMTP</div>
            </div>
          </div>
          <span class="badge badge-info">In Roadmap</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0;">Disposable domain detection, MX resolution, and SMTP deliverability scoring.</p>
      </div>
      <div class="hub-tool-foot">
        <a href="/tools#roadmap" class="btn btn-ghost btn-sm">View Roadmap</a>
      </div>
    </article>

    <article class="card hub-tool-card" data-cats="roadmap infra">
      <div>
        <div class="hub-tool-top">
          <div style="display: flex; gap: 12px; align-items: center;">
            <span class="hub-tool-ic"><?= icon('list') ?></span>
            <div>
              <h3 class="card-title">E.164 Number Normalizer</h3>
              <div class="small mono muted">ISO · Dedupe</div>
            </div>
          </div>
          <span class="badge badge-info">In Roadmap</span>
        </div>
        <p class="small muted" style="margin: 12px 0 0;">Clean country-code formatting, validation, and deduplication directly into Saved Lists.</p>
      </div>
      <div class="hub-tool-foot">
        <a href="/tools#roadmap" class="btn btn-ghost btn-sm">View Roadmap</a>
      </div>
    </article>
  </div>
</section>

<!-- Core Architecture Pillars -->
<section class="hub-section">
  <div class="hub-section-head">
    <div>
      <h2 class="hub-section-title">Startup Core Architecture</h2>
      <p class="hub-section-sub">Security and reliability standards shared across every module in The Blaze Checkers Hub.</p>
    </div>
  </div>

  <div class="hub-pillars">
    <div class="card">
      <div class="hub-tool-ic" style="margin-bottom: 12px;"><?= icon('shield') ?></div>
      <h3 class="card-title" style="margin-bottom: 6px;">UID Tenant Isolation</h3>
      <p class="small muted" style="margin: 0; line-height: 1.55;">
        Randomized 8-digit UIDs isolate paired sessions, batch jobs, saved lists, and API keys strictly per user account.
      </p>
    </div>
    <div class="card">
      <div class="hub-tool-ic" style="margin-bottom: 12px;"><?= icon('wifi') ?></div>
      <h3 class="card-title" style="margin-bottom: 6px;">Private &amp; Pool Nodes</h3>
      <p class="small muted" style="margin: 0; line-height: 1.55;">
        Keep linked WhatsApp sockets 100% private or opt in to share capacity cleanly without ever leaking node identifiers.
      </p>
    </div>
    <div class="card">
      <div class="hub-tool-ic" style="margin-bottom: 12px;"><?= icon('history') ?></div>
      <h3 class="card-title" style="margin-bottom: 6px;">Resumable Checkpoints</h3>
      <p class="small muted" style="margin: 0; line-height: 1.55;">
        Bulk verification persists job progress continuously so worker restarts never discard completed scan batches.
      </p>
    </div>
    <div class="card">
      <div class="hub-tool-ic" style="margin-bottom: 12px;"><?= icon('key') ?></div>
      <h3 class="card-title" style="margin-bottom: 6px;">BLAZE- REST API</h3>
      <p class="small muted" style="margin: 0; line-height: 1.55;">
        Issued keys support expiring secondary credentials, webhook signature safety, and PostgreSQL usage auditing.
      </p>
    </div>
  </div>
</section>

<!-- Developer Quickstart & Account Tiers -->
<section class="hub-section">
  <div class="grid-2">
    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title">API Integration Preview</h2>
          <p class="card-subtitle">Trigger live checks directly via <span class="mono">api.richxguyy.com</span></p>
        </div>
        <a href="/api-hub" class="btn btn-ghost btn-sm">Full Reference &rarr;</a>
      </div>

      <div class="hub-code-tabs" role="tablist" aria-label="Code language selector">
        <button type="button" class="hub-filter-pill active" onclick="showHubCode('curl', this)">cURL</button>
        <button type="button" class="hub-filter-pill" onclick="showHubCode('node', this)">Node.js</button>
        <button type="button" class="hub-filter-pill" onclick="showHubCode('py', this)">Python</button>
        <button type="button" class="hub-filter-pill" onclick="showHubCode('php', this)">PHP</button>
      </div>

      <pre id="hub-code-block" class="code-block">curl "https://api.richxguyy.com/api/ws/v1/check?number=919876543210" -H "Authorization: Bearer BLAZE-YOUR_32_HEX_KEY"</pre>
    </div>

    <div class="card">
      <div class="card-header">
        <div>
          <h2 class="card-title">Workspace Access Tiers</h2>
          <p class="card-subtitle">Unified entitlements managed via voucher redemption or admin provisioning</p>
        </div>
        <a href="<?= e($wsUrl . '/signup') ?>" class="btn btn-primary btn-sm">Create Account</a>
      </div>
      <div class="crm-kv-list">
        <div class="crm-kv-row">
          <div>
            <div style="font-weight: 600;">Standard Free</div>
            <div class="small muted">Single &amp; starter batches using your paired private nodes</div>
          </div>
          <span class="badge">Standard</span>
        </div>
        <div class="crm-kv-row">
          <div>
            <div style="font-weight: 600;">PRO Tier</div>
            <div class="small muted">Expanded batch limits, <span class="mono">/api/ws/v1/*</span> keys, secondary tokens &amp; webhooks</div>
          </div>
          <span class="badge badge-success">PRO</span>
        </div>
        <div class="crm-kv-row">
          <div>
            <div style="font-weight: 600;">VIP / Reseller Tier</div>
            <div class="small muted">Highest batch throughput, voucher workflows &amp; priority support desk</div>
          </div>
          <span class="badge badge-warning">VIP</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Detailed FAQ -->
<section class="hub-section">
  <div class="hub-section-head">
    <div>
      <h2 class="hub-section-title">Frequently Asked Questions</h2>
      <p class="hub-section-sub">How The Blaze Checkers Hub, dedicated sub-domains, and isolation work together.</p>
    </div>
  </div>

  <div class="hub-faq">
    <details>
      <summary>Why is WS Checker hosted on ws-checker.richxguyy.com instead of the root domain?</summary>
      <p>
        Keeping <strong>richxguyy.com</strong> as <strong>The Blaze Checkers Hub</strong>, <strong>ws-checker.richxguyy.com</strong> as the dedicated WhatsApp workspace, and <strong>api.richxguyy.com</strong> as the public API origin cleanly isolates session cookies, live dashboards, and API traffic as the suite expands.
      </p>
    </details>
    <details>
      <summary>Are paired WhatsApp nodes private or shared across users?</summary>
      <p>
        Every paired node defaults to strict <strong>private</strong> ownership under your 8-digit UID. Only nodes explicitly switched to <strong>public</strong> contribute capacity to the shared fallback pool, and ordinary users never see private node identifiers belonging to other tenants.
      </p>
    </details>
    <details>
      <summary>What API key format does The Blaze Checkers Hub use?</summary>
      <p>
        Newly issued primary and expiring secondary keys follow the <span class="mono">BLAZE-&lt;32 uppercase hex&gt;</span> standard and can be rotated anytime under <span class="mono">Account &amp; API</span>.
      </p>
    </details>
    <details>
      <summary>Where can I monitor platform uptime or open a support ticket?</summary>
      <p>
        Live component availability and daily uptime bars are always public at <a href="<?= e(status_origin()) ?>">status.richxguyy.com</a>. Signed-in workspace users can open and track support tickets directly inside <a href="<?= e($wsUrl . '/tickets') ?>">Support Tickets</a>.
      </p>
    </details>
  </div>
</section>

<!-- Final Launch CTA -->
<section class="hub-section">
  <div class="card" style="display: flex; justify-content: space-between; align-items: center; gap: 18px; flex-wrap: wrap;">
    <div style="display: flex; align-items: center; gap: 14px;">
      <img src="/assets/logo.svg?v=202612083" alt="The Blaze Checkers Hub" width="40" height="40" style="border-radius: 10px;">
      <div>
        <h2 class="card-title" style="font-size: 18px;">Ready to verify inside The Blaze workspace?</h2>
        <p class="card-subtitle" style="margin-top: 4px;">Open your isolated workspace on <span class="mono">ws-checker.richxguyy.com</span>, pair a node, or connect via <span class="mono">api.richxguyy.com</span>.</p>
      </div>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
      <a href="<?= e($wsUrl) ?>" class="btn btn-primary">Launch WS Checker &rarr;</a>
      <a href="<?= e($wsUrl . '/signup') ?>" class="btn btn-secondary">Create Account</a>
    </div>
  </div>
</section>

<script>
function switchHeroPreview(tab, btn) {
  document.querySelectorAll('.hub-console-tab').forEach(function (b) { b.classList.remove('active'); });
  if (btn) btn.classList.add('active');
  ['ws', 'batch', 'health'].forEach(function (k) {
    const el = document.getElementById('hero-pane-' + k);
    if (el) el.classList.toggle('hidden', k !== tab);
  });
}

function filterHubTools(cat, btn) {
  document.querySelectorAll('#suite .hub-filter-pill').forEach(function (p) { p.classList.remove('active'); });
  if (btn) btn.classList.add('active');
  document.querySelectorAll('.hub-tool-card').forEach(function (card) {
    if (cat === 'all') { card.classList.remove('hidden'); return; }
    const cats = String(card.getAttribute('data-cats') || '').split(/\s+/);
    card.classList.toggle('hidden', cats.indexOf(cat) === -1);
  });
}

function showHubCode(lang, btn) {
  document.querySelectorAll('.hub-code-tabs .hub-filter-pill').forEach(function (p) { p.classList.remove('active'); });
  if (btn) btn.classList.add('active');
  const snippets = {
    curl: 'curl "https://api.richxguyy.com/api/ws/v1/check?number=919876543210" -H "Authorization: Bearer BLAZE-YOUR_32_HEX_KEY"',
    node: 'const res = await fetch("https://api.richxguyy.com/api/ws/v1/check?number=919876543210", { headers: { Authorization: "Bearer BLAZE-YOUR_32_HEX_KEY" } });\nconst data = await res.json();\nconsole.log(data.exists, data.isBusiness, data.category);',
    py: 'import requests\nr = requests.get("https://api.richxguyy.com/api/ws/v1/check", params={"number": "919876543210"}, headers={"Authorization": "Bearer BLAZE-YOUR_32_HEX_KEY"})\nprint(r.json())',
    php: '$json = file_get_contents("https://api.richxguyy.com/api/ws/v1/check?number=919876543210", false, stream_context_create(["http" => ["header" => "Authorization: Bearer BLAZE-YOUR_32_HEX_KEY"]]));\n$data = json_decode($json, true);'
  };
  const pre = document.getElementById('hub-code-block');
  if (pre) pre.textContent = snippets[lang] || snippets.curl;
}
</script>
<?php
render_hub_end($ctx);
