<?php
declare(strict_types=1);

$ctx = require_login();
$user = $ctx['user'];
$apiKey = (string)($user['apiKey'] ?? 'YOUR_API_KEY');
$origin = api_origin();

render_app_start('API Documentation', '/docs', $ctx);
?>
<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Interactive Endpoint Explorer</h2>
      <p class="card-subtitle">Test `/api/ws/v1/check` live against your own API key.</p>
    </div>
  </div>

  <div class="inline-form" style="margin-bottom: 14px;">
    <input type="text" id="docs-key" class="input mono" value="<?= e($apiKey) ?>" placeholder="Your API Key" style="flex: 1; min-width: 200px;">
    <input type="text" id="docs-number" class="input mono" value="919999999999" placeholder="Phone number e.g. 919999999999" style="width: 220px;">
    <button type="button" class="btn btn-primary" onclick="runApiTry()">Send Test Request</button>
  </div>

  <div class="grid-2">
    <div>
      <div class="form-label" style="margin-bottom: 6px;">Request Examples</div>
      <pre class="code-block" id="docs-code">curl "<?= e($origin) ?>/api/ws/v1/check?number=919999999999" \
  -H "Authorization: Bearer <?= e($apiKey) ?>"

# Node.js
fetch("<?= e($origin) ?>/api/ws/v1/check?number=919999999999", {
  headers: { "Authorization": "Bearer <?= e($apiKey) ?>" }
})

# Python
requests.get("<?= e($origin) ?>/api/ws/v1/check",
  params={"number": "919999999999"},
  headers={"Authorization": "Bearer <?= e($apiKey) ?>"})

# PHP
file_get_contents("<?= e($origin) ?>/api/ws/v1/check?number=919999999999", false,
  stream_context_create(["http" => ["header" => "Authorization: Bearer <?= e($apiKey) ?>"]]))</pre>
    </div>
    <div>
      <div class="form-label" style="margin-bottom: 6px;">Live Response</div>
      <pre class="code-block" id="docs-response">Click "Send Test Request" to inspect live output...</pre>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Batch Verification Endpoint</h2>
      <p class="card-subtitle">Check multiple numbers in a single authenticated JSON request.</p>
    </div>
  </div>
  <pre class="code-block">POST <?= e($origin) ?>/api/ws/v1/batch-check
Content-Type: application/json
Authorization: Bearer <?= e($apiKey) ?>

{
  "numbers": ["919876543210", "14155550199"]
}</pre>
</div>

<script>
async function runApiTry() {
  const key = (document.getElementById('docs-key')?.value || '').trim();
  const num = (document.getElementById('docs-number')?.value || '').trim();
  if (!key || !num) return window.toast('Enter both API Key and Phone Number', 'error');
  const url = '/api/ws/v1/check?number=' + encodeURIComponent(num);
  const full = window.WS_API_BASE_URL + url;
  const codeBox = document.getElementById('docs-code');
  const respBox = document.getElementById('docs-response');
  if (codeBox) {
    codeBox.textContent = 'curl "' + full + '" -H "Authorization: Bearer ' + key + '"\n\n# Node.js\nfetch("' + full + '", { headers: { "Authorization": "Bearer ' + key + '" } })\n\n# Python\nrequests.get("' + window.WS_API_BASE_URL + '/api/ws/v1/check", params={"number": "' + num + '"}, headers={"Authorization": "Bearer ' + key + '"})';
  }
  if (respBox) respBox.textContent = 'Requesting...';
  try {
    const r = await fetch(window.WS_API_BASE_URL + url, { credentials: 'include', headers: { Authorization: 'Bearer ' + key } });
    const d = await r.json();
    if (respBox) respBox.textContent = JSON.stringify(d, null, 2);
  } catch (e) {
    if (respBox) respBox.textContent = 'Error: ' + e.message;
  }
}
</script>
<?php
render_app_end($ctx);
