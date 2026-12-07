# WS CHECKER — WebOnly

**Version:** `v2.0.0`

**Branch:** `WebOnly`

A self-hosted WhatsApp number-checking dashboard with account management, linked
WhatsApp nodes, saved lists, resumable jobs, result exports, a REST API, webhooks,
proxy pooling, support tickets, and owner/admin tools.

This branch is the **web-only application**. It does not include the Telegram bot
or Telegram-specific commands.

---

## Features

- Browser registration and login with one-time human verification
- Secure password hashing, HTTP-only sessions, CSRF protection, and device-session
  revocation
- WhatsApp node pairing, reconnection, health tracking, and per-user sessions
- Single and batch number checks with bounded queues and resumable jobs
- Saved number lists, scan templates, history, and TXT/CSV exports
- PRO/VIP plans, vouchers, expiry handling, and owner-controlled plan settings
- Primary and secondary API keys with expiry and revocation
- Signed outbound webhooks with SSRF and DNS-rebinding protection
- Public/private proxy pool with sticky node assignment
- Admin console, audit logs, support tickets, maintenance mode, and incident
  management
- Public status page, sampled component uptime, incident history, and RSS feed
- PostgreSQL or file-backed persistence
- Installable PWA shell without caching authenticated pages or API responses

---

## Architecture

The production Docker image runs three processes:

```text
Browser
   |
   v
Nginx :PORT
   |-- PHP 8.2 pages and routing
   `-- Node.js API on 127.0.0.1:3001
          |-- WhatsApp checker engine
          |-- PostgreSQL or file storage
          `-- WhatsApp session files
```

Nginx is the only public listener. The Node API, PHP-FPM, session files, and
internal health checks are not exposed directly.

---

## Requirements

- Node.js **20+** for local API use; Node.js **22** is recommended
- Docker for the complete Nginx + PHP + Node deployment
- A public HTTPS domain for production
- Optional persistent disk for WhatsApp sessions, jobs, backups, and file storage
- Optional PostgreSQL database for durable cloud storage

---

## Quick start with Docker

```bash
git clone --branch WebOnly https://github.com/m11galaxym581/WsCheckerByNXT.git
cd WsCheckerByNXT
cp .env.example .env
```

Edit `.env` and set at least:

```env
NODE_ENV=production
ADMIN_USERNAME=admin
ADMIN_PASSWORD=replace-with-a-long-unique-password
OWNER_ID=1
DATA_DIR=/data
```

Then build and run:

```bash
docker build -t wschecker:webonly .
docker run --rm -p 10000:10000 \
  --env-file .env \
  -v wschecker-data:/data \
  wschecker:webonly
```

Open `http://localhost:10000`.

> On a fresh installation, the owner account is initialized from `OWNER_ID`,
> `ADMIN_USERNAME`, and `ADMIN_PASSWORD`. `ADMIN_PASSWORD` must contain at least
> 8 characters when the owner account does not already exist. Existing owner
> passwords are never overwritten on restart.

For local API-only development:

```bash
npm ci
cp .env.example .env
npm start
```

The Node server defaults to port `9812`. Use the Docker deployment for the full
PHP dashboard and production proxy layer.

---

## Deploy on Render

The repository includes `render.yaml` and a production `Dockerfile`.

1. Create a new Render Blueprint from this repository and select `WebOnly`.
2. Set the required environment variables listed below.
3. Attach a persistent disk and set `DATA_DIR` to its mount path, or configure
   `DATABASE_URL` for PostgreSQL persistence.
4. Deploy and open the generated HTTPS URL.

Render supplies `PORT` automatically. Set `TRUST_PROXY=true` when running behind
Render, Nginx, or another trusted reverse proxy.

### Persistent storage

Render's local filesystem is ephemeral unless a disk is attached. Use one of the
following production setups:

| Setup | Application data | WhatsApp sessions and job files |
| --- | --- | --- |
| Persistent disk | File backend in `DATA_DIR` | Stored on the same disk |
| PostgreSQL + disk | PostgreSQL | Session/job files remain on the disk |
| PostgreSQL only | PostgreSQL | Session/job files may be lost on redeploy |

For reliable WhatsApp nodes, use a persistent disk even when PostgreSQL is
enabled.

---

## Environment variables

| Variable | Required | Description |
| --- | --- | --- |
| `ADMIN_USERNAME` | Yes | Initial owner login username |
| `ADMIN_PASSWORD` | Yes on first boot | Initial owner password; minimum 8 characters |
| `OWNER_ID` | Yes | Numeric user ID for the root owner account |
| `NODE_ENV` | Production | Set to `production` for Secure cookies and HTTPS-only webhooks |
| `PORT` | Host-set | Public Nginx port; Render injects this automatically |
| `DATA_DIR` | Recommended | Writable directory for sessions, jobs, backups, and file storage |
| `DATABASE_URL` | Recommended | PostgreSQL connection string for durable application data |
| `PGSSLMODE` | Optional | PostgreSQL TLS mode, commonly `require` |
| `TRUST_PROXY` | Behind a proxy | Set to `true` when Nginx/Render is the trusted ingress |
| `WEB_SECRET` | Recommended | Long random secret used for encrypted backups |
| `DASHBOARD_URL` | Optional | Public dashboard URL; auto-detected on Render |
| `PROXY_FILE` | Optional | Path to a newline-separated proxy list |
| `PROXY_URL` | Optional | Single proxy URL |
| `CUSTOM_PAIRING_CODE` | Optional | Eight-character alphanumeric WhatsApp pairing code |
| `PAIRING_BRAND` | Optional | Brand label shown during pairing |
| `OWNER_EMAILS` | Optional | Comma-separated owner contact/access addresses |

Generate a strong `WEB_SECRET`:

```bash
node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"
```

If `WEB_SECRET` is omitted, the application creates and persists `.web_secret`
under `DATA_DIR`. Backups encrypted with an old `WEB_SECRET` cannot be restored
after that secret is changed unless the old secret is retained.

### Proxy file format

```text
http://username:password@gateway.provider.com:8000
http://username-session-node2:password@gateway.provider.com:8000
socks5://username:password@gateway.provider.com:1080
```

Configure proxy behavior from the dashboard or through `dynamic_config.json`.
For stable WhatsApp connections, use one sticky residential proxy per node.

---

## First login and roles

1. Start the application with the owner environment variables configured.
2. Open `/login`.
3. Sign in with `ADMIN_USERNAME` and `ADMIN_PASSWORD`.
4. Add a WhatsApp node from `/sessions` and complete pairing from WhatsApp.
5. Create additional users through `/signup` or the admin console.

Roles:

| Role | Capabilities |
| --- | --- |
| User | Checks, sessions, lists, history, API keys, webhooks, tickets |
| PRO/VIP | Higher limits, batch API, secondary API keys |
| Admin | User support, audit, vouchers, proxy and node administration |
| Owner | Owner-only security, plans, backups, feature flags, and system controls |

Administrators cannot reset the root owner's password or perform owner-only
actions.

---

## Main routes

```text
/                Landing page
/login           Sign in
/signup          Create account
/dashboard       Account overview
/checker         Number checker
/sessions        WhatsApp nodes and pairing
/history         Jobs, results, and exports
/lists           Saved number lists
/profile         Profile, API keys, webhooks, and security
/docs            Interactive API documentation
/tickets         Support tickets
/admin           Admin console
/admin-user      User management
/vouchers        Voucher manager
/proxies         Proxy pool
/audit           Audit logs
/status          Public service status
/status.rss      Status RSS feed
```

Legacy routes are consolidated automatically:

```text
/jobs       -> /history
/webhooks   -> /profile#webhooks
/settings   -> /profile#security
/plans      -> /profile
```

---

## REST API

The public API origin is `https://api.richxguyy.com`; endpoint paths retain the
`/api` prefix. Browser pages use this origin automatically through
`window.WS_API_BASE_URL` (PHP) or `WS_API_BASE_URL` (legacy single-page app).
Credentialed cross-origin requests are restricted to the project web, status,
API, and Render hosts. Additional trusted origins can be configured through the
comma-separated `CORS_ALLOWED_ORIGINS` environment variable.

API credentials must be sent in a request header:

```http
Authorization: Bearer YOUR_API_KEY
```

Alternatively:

```http
X-API-Key: YOUR_API_KEY
```

API keys in URL query strings are rejected. Do not append `key`, `token`, or
`api_key` parameters to requests.

### Check one number

```bash
curl "https://api.richxguyy.com/api/ws/v1/check?number=919999999999" \
  -H "Authorization: Bearer YOUR_API_KEY"
```

Example response:

```json
{
  "ok": true,
  "number": "919999999999",
  "exists": true,
  "isBusiness": false,
  "category": "N/A",
  "about": "N/A",
  "dp": "No DP"
}
```

### Batch check

```bash
curl -X POST "https://api.richxguyy.com/api/ws/v1/batch-check" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -d '{"numbers":["919999999999","918888888888"]}'
```

Batch requests accept up to 100 numbers. The API requires an active PRO/VIP
subscription and at least one connected WhatsApp node.

The interactive `/docs` page provides live examples for cURL, Node.js, Python,
and PHP.

### Public status API

```bash
curl https://api.richxguyy.com/api/public-status
```

The response includes:

- Overall platform status and maintenance state
- Web, API, database, and WhatsApp-node component states
- Sampled uptime observations and daily history
- Active and recent incidents
- Storage backend and durability information
- Last backup timestamp

Status responses are dynamic and served with `Cache-Control: no-store`.

---

## Webhooks

Configure a webhook URL from `/profile`. Deliveries are JSON `POST` requests with
the following headers:

```http
Content-Type: application/json
X-Blaze-Timestamp: 1700000000
X-Blaze-Signature: sha256=HEX_HMAC_SHA256
```

The signature is calculated over the timestamp and raw request body:

```javascript
const signature = crypto
  .createHmac("sha256", webhookSecret)
  .update(`${timestamp}.${rawBody}`)
  .digest("hex");
```

Webhook protections include:

- HTTPS required in production
- Public IPv4/IPv6 destinations only
- Private, loopback, link-local, reserved, and mapped addresses blocked
- DNS answers revalidated at connection time
- Redirects are not followed
- Request timeout and response-size limits
- Optional timestamped HMAC signature

---

## Storage and backups

### PostgreSQL

When `DATABASE_URL` is configured, application state is stored in the `app_state`
table as JSONB. The table is created automatically. Existing file data is imported
once when PostgreSQL is first initialized.

If PostgreSQL is unavailable, the application falls back to file storage and logs
a warning. Check the startup logs and `/api/public-status` storage fields after
deployment.

### File backend

Without `DATABASE_URL`, application data is stored in `DATA_DIR` (or the project
directory for local development).

Important files and directories:

```text
users.json              Application database for the file backend
.web_secret             Persisted web/backup secret when WEB_SECRET is unset
dynamic_config.json     Runtime limits, proxy, webhook, and checker settings
job_state/              Resumable job state
tmp_results/            Temporary export files
session_*/              WhatsApp session data
backups/                Encrypted backup files
```

### Encrypted backups

Owners can create, schedule, list, and restore encrypted backups from the admin
console. Backup encryption uses `WEB_SECRET`; restore verifies database integrity
and preserves the active authentication secret.

---

## Security model

- Passwords are hashed with scrypt and unique salts.
- Authentication uses signed, HTTP-only, SameSite cookies with an independent
  persisted authentication secret.
- Browser mutations require CSRF protection.
- Login and registration are rate-limited and require human verification.
- Device sessions are persisted and can be revoked server-side; revocation
  survives restarts.
- Owner and admin permissions are enforced on the server, not only in the UI.
- Admin API responses redact password hashes, API keys, and webhook secrets.
- API keys are accepted only through headers.
- Nginx never logs query strings or referrers and rejects legacy query-key
  parameters before proxying.
- Webhooks use DNS/IP validation, pinned connection checks, HTTPS, signatures,
  and hard timeouts.
- The service worker does not cache authenticated HTML, API responses, or user
  data.
- Production responses include CSP, HSTS, frame protection, MIME-sniffing
  protection, permissions policy, and a restrictive referrer policy.

---

## Status and incidents

`/status` displays live component health, sampled uptime, daily history, and
incident updates. Health is sampled every 60 seconds when the public status
endpoint is requested and periodically by the server.

When no WhatsApp node is connected after startup warm-up, the application can
open an automatic node incident. The incident resolves when a node reconnects.
Users can reconnect their node from `/sessions`.

RSS feed:

```text
/status.rss
```

---

## Upgrading from an older build

1. Back up the database and WhatsApp session directory.
2. Deploy the new image with the same `DATA_DIR` and/or `DATABASE_URL`.
3. Keep the existing `WEB_SECRET` if you need to restore older encrypted backups.
4. Expect existing browser sessions to be invalidated once when the independent
   authentication secret is introduced; sign in again.
5. Rotate any API keys that were previously sent in URL query strings.
6. Re-pair WhatsApp nodes from `/sessions` if they report logged out.
7. Purge any CDN cache and verify `/api/public-status`, `/status.rss`, and the
   login page.

---

## Validation

Run the complete local test suite:

```bash
npm test
```

The suite covers:

- PostgreSQL bridge and file fallback
- Authentication and authorization remediation
- Persisted sessions and logout revocation
- Admin response redaction
- Webhook SSRF/DNS/IPv6 protections
- Service-worker cache safety
- Query-secret and proxy-log protections

Syntax checks:

```bash
node --check web_server.js
node --check database.js
node --check index.js
node --check sw.js
```

Production health check:

```bash
curl --fail https://api.richxguyy.com/api/public-status
```

---

## Troubleshooting

### Login fails after upgrading

Clear cookies for the dashboard domain and sign in again. The security upgrade
intentionally invalidates old sessions. Confirm server time is correct and that
the configured owner/user password is unchanged.

### No WhatsApp nodes available

Open `/sessions`, reconnect the node, and complete WhatsApp pairing. Confirm the
session directory is on persistent storage. Check `/status` for the node component
state and any automatic incident.

### PostgreSQL is not being used

Confirm `DATABASE_URL` is set and reachable. Check startup logs for
`Storage backend: postgres` and inspect the `storage` object returned by
`/api/public-status`. If PostgreSQL initialization fails, the app falls back to
file storage.

### API returns HTTP 400 for a query key

This is expected. Move the key from the URL into `Authorization: Bearer ...` or
`X-API-Key`. Rotate any key that has already appeared in a URL or log.

### Webhook test is rejected

Use a public HTTPS URL in production. Private, loopback, link-local, reserved,
and IPv4-mapped private destinations are intentionally blocked.

### Proxy is not used

Set `ENABLE_PROXY=true`, configure `PROXY_FILE` or `PROXY_URL`, reload the proxy
pool from `/proxies`, and use a sticky proxy per WhatsApp node.

---

## License

See [COPYRIGHT.txt](COPYRIGHT.txt).
