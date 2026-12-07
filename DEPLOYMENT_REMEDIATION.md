# WS Checker remediation deployment runbook

## Scope

This change set remediates the security, reliability, and status-reporting findings from the 2026-12-07 audit. It is compatible with the existing Nginx -> PHP-FPM -> Express architecture:

- Nginx remains public on `0.0.0.0:$PORT`.
- Express remains internal on `127.0.0.1:3001`.
- No Telegram checker is added.
- Private WhatsApp nodes remain scoped to their owner.
- `/admin-user*` inspector routes remain outside sidebar navigation.

## Pre-deployment

1. Take a manual PostgreSQL backup from the Render dashboard. Do not rely on the old plaintext rotating file backups.
2. Confirm these environment variables on `wschecker-web`:
   - `DATABASE_URL`: reachable PostgreSQL connection string.
   - `ADMIN_PASSWORD`: at least 8 characters. Existing owner passwords are preserved; this value is only used for first-time owner bootstrap.
   - `WEB_SECRET`: a stable, high-entropy value of at least 32 characters. Keep it stable so encrypted backups remain restorable.
   - `TRUST_PROXY=true`.
   - `NODE_ENV=production`.
3. Ensure the PostgreSQL database is reachable from Render. The new backup scheduler refuses to claim a durable backup when only Render's ephemeral filesystem is available.

## Deploy

Push the remediation commit to `m11galaxym581/WsCheckerByNXT`, branch `WebOnly`. Render will rebuild from the Dockerfile and deploy automatically.

The first boot generates a new independent session-signing secret in PostgreSQL. This intentionally invalidates all existing web sessions and any tokens forged with the previously exposed signing key. Users must sign in again.

After deployment, purge Cloudflare cache for `ws-checker.richxguyy.com`, `richxguyy.com`, and `status.richxguyy.com`. PHP asset requests now use version `202612075`.

## Restore WhatsApp verification

The code cannot reconnect a WhatsApp account that received `401 loggedOut`. The account owner must:

1. Sign in to WS Checker.
2. Open **Sessions**.
3. Start a new private node pairing flow.
4. Scan the QR code or enter the pairing code from the owner's WhatsApp account.
5. Wait for the node to show **Connected**.
6. Run one small verification batch.

The status page will automatically open a node incident after two minutes without an execution node and resolve it after a node reconnects. Do not manually mark the incident resolved before a real verification succeeds.

## API migration

Single-check API keys must no longer be placed in URLs. Use either:

```http
GET /api/ws/v1/check?number=919999999999
Authorization: Bearer <API_KEY>
```

or:

```http
GET /api/ws/v1/check?number=919999999999
X-API-Key: <API_KEY>
```

Batch requests accept the same headers. The legacy JSON body `key` field remains accepted for batch compatibility. Query-string keys are rejected with HTTP 400 at Nginx before proxying, so upstream error logs cannot capture them. Nginx access logs also omit query strings and referrers.

Because historical logs may already contain keys sent in URLs, rotate every API key that was ever used in a query string. Use the profile/admin key-revocation controls, update clients to use headers, and purge or retain historical logs according to your incident-response policy.

## Enable encrypted backups

From an authenticated owner session, call:

```http
POST /api/admin/backup-schedule
Content-Type: application/json
X-CSRF-Token: <CSRF_TOKEN>

{"enabled":true,"intervalHours":6,"keep":10}
```

Backups are AES-256-GCM encrypted and stored in PostgreSQL with retention. `GET /api/admin/backups` lists metadata only. Restore accepts `{"backupId":"..."}` or the legacy base64 `data` field.

## Post-deployment verification

1. `npm test` passes in the repository.
2. `GET /api/public-status` returns four components and truthful node state.
3. `/status` and `/status.rss` load on the status host.
4. Security headers are present on PHP, API, static, and error responses.
5. Authenticated PHP/API responses use `Cache-Control: no-store`.
6. `/sw.js` no longer caches `/dashboard` or API responses.
7. Admin user-list and detail responses contain no password hashes, web passwords, API key values, webhook secrets, or session-signing secrets.
8. Login and signup require the human-verification challenge.
9. Logout remains revoked after a restart.
10. A real WhatsApp check succeeds before declaring the incident resolved.
