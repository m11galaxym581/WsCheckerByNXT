"use strict";

const assert = require("assert");
const fs = require("fs");
const os = require("os");
const path = require("path");
const dns = require("dns").promises;
const { spawn } = require("child_process");

const ROOT = path.resolve(__dirname, "..");
const DIR = fs.mkdtempSync(path.join(os.tmpdir(), "ws-critical-"));
const OWNER_ID = 99900011;
const OWNER_PASSWORD = "OwnerStrongPass123";
const ADMIN_PASSWORD = "AdminStrongPass123";
const PORT = 31988;

process.env.DATA_DIR = DIR;
process.env.OWNER_ID = String(OWNER_ID);
process.env.OWNER_EMAILS = "critical-test@example.invalid";
process.env.ADMIN_USERNAME = "owner";
process.env.ADMIN_PASSWORD = OWNER_PASSWORD;
process.env.NODE_ENV = "test";
delete process.env.DATABASE_URL;

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function seedDatabase() {
    const db = require("../database");
    await db.initDB();
    db.ensureOwnerAccount({ ownerId: OWNER_ID, username: "owner", password: OWNER_PASSWORD, name: "Owner" });
    const admin = db.registerWebUser({ username: "subadmin", password: ADMIN_PASSWORD, name: "Sub Admin" });
    assert.strictEqual(admin.ok, true);
    const adminId = admin.user.id;
    db.addAdmin(adminId);
    const ownerPrimary = db.makeApiKey();
    const adminPrimary = db.makeApiKey();
    const adminSecondary = db.makeApiKey();
    const state = db.getDB();
    state.users[OWNER_ID].apiKey = ownerPrimary;
    state.users[adminId].apiKey = adminPrimary;
    state.users[adminId].apiKeys = [{ key: adminSecondary, createdAt: new Date().toISOString(), expiresAt: null, active: true }];
    state.users[adminId].webhookUrl = "https://example.com/webhook";
    state.users[adminId].webhookSecret = db.ensureWebhookSecret(adminId);
    db.saveDB(state);
    return { db, adminId, secrets: [ownerPrimary, adminPrimary, adminSecondary, state.users[adminId].webhookSecret] };
}

function startApp() {
    const child = spawn(process.execPath, ["index.js"], {
        cwd: ROOT,
        env: { ...process.env, PORT: String(PORT), NODE_API_HOST: "127.0.0.1" },
        stdio: ["ignore", "pipe", "pipe"],
    });
    let output = "";
    child.stdout.on("data", (chunk) => { output += chunk.toString(); });
    child.stderr.on("data", (chunk) => { output += chunk.toString(); });
    return { child, output: () => output };
}

async function waitReady(app) {
    for (let i = 0; i < 100; i++) {
        if (app.child.exitCode !== null) throw new Error(`App exited:\n${app.output()}`);
        try {
            const response = await fetch(`http://127.0.0.1:${PORT}/api/public-status`);
            if (response.ok) return;
        } catch (_) {}
        await sleep(100);
    }
    throw new Error(`App not ready:\n${app.output()}`);
}

async function stopApp(app) {
    if (!app || app.child.exitCode !== null) return;
    app.child.kill("SIGTERM");
    for (let i = 0; i < 50; i++) {
        if (app.child.exitCode !== null) return;
        await sleep(100);
    }
    app.child.kill("SIGKILL");
}

async function login(username, password) {
    const challengeResponse = await fetch(`http://127.0.0.1:${PORT}/api/human-challenge`);
    const challenge = (await challengeResponse.json()).challenge;
    const match = /^(\d+)\s*([+-])\s*(\d+)/.exec(challenge.question);
    assert.ok(match);
    const answer = match[2] === "+" ? Number(match[1]) + Number(match[3]) : Number(match[1]) - Number(match[3]);
    const response = await fetch(`http://127.0.0.1:${PORT}/api/login`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ identifier: username, password, challengeToken: challenge.token, challengeAnswer: String(answer) }),
    });
    assert.strictEqual(response.status, 200, await response.text());
    const cookies = response.headers.getSetCookie().map((line) => line.split(";", 1)[0]);
    return {
        auth: cookies.find((line) => line.startsWith("auth_token=")),
        csrf: cookies.find((line) => line.startsWith("csrf_token=")),
    };
}

function cookieHeader(session) {
    return `${session.auth}; ${session.csrf}`;
}

function csrfValue(session) {
    return session.csrf.slice(session.csrf.indexOf("=") + 1);
}

async function finding1OwnerReset(db) {
    const app = startApp();
    try {
        await waitReady(app);
        const admin = await login("subadmin", ADMIN_PASSWORD);
        const response = await fetch(`http://127.0.0.1:${PORT}/api/admin/user/${OWNER_ID}/reset-pass`, {
            method: "POST",
            headers: { Cookie: cookieHeader(admin), "X-CSRF-Token": csrfValue(admin), "Content-Type": "application/json" },
            body: "{}",
        });
        assert.strictEqual(response.status, 403);
        const fresh = db.getDB();
        assert.strictEqual(db.verifyUserPassword(fresh.users[OWNER_ID], OWNER_PASSWORD), true);
        const owner = await login("owner", OWNER_PASSWORD);
        assert.ok(owner.auth);
    } finally {
        await stopApp(app);
    }
    console.log("PASS 1/6 non-owner admin cannot reset the root owner password");
}

async function finding2AdminSecrets(seed) {
    const app = startApp();
    try {
        await waitReady(app);
        const admin = await login("subadmin", ADMIN_PASSWORD);
        for (const url of [`/api/admin/users/${OWNER_ID}`, `/api/admin/user/${OWNER_ID}`, `/api/admin/user/${seed.adminId}`]) {
            const response = await fetch(`http://127.0.0.1:${PORT}${url}`, { headers: { Cookie: cookieHeader(admin) } });
            assert.strictEqual(response.status, 200);
            const body = await response.text();
            for (const field of ['"passwordHash"', '"web_pass"', '"webhookSecret"', '"authSecret"']) {
                assert.ok(!body.includes(field), `${url} exposed ${field}`);
            }
            for (const secret of seed.secrets) assert.ok(!body.includes(secret), `${url} exposed a secret value`);
        }
    } finally {
        await stopApp(app);
    }
    console.log("PASS 2/6 admin list/detail responses omit password hashes and API/webhook/auth secrets");
}

async function finding3WebhookSsrf() {
    const safety = require("../webhook_safety");
    const originalLookup = dns.lookup;
    try {
        dns.lookup = async () => [{ address: "127.0.0.1", family: 4 }];
        await assert.rejects(() => safety.validateWebhookUrl("http://internal.example/hook", { allowHttp: true }));
        dns.lookup = async () => [{ address: "::1", family: 6 }];
        await assert.rejects(() => safety.validateWebhookUrl("http://internal.example/hook", { allowHttp: true }));
        dns.lookup = async () => [{ address: "8.8.8.8", family: 4 }, { address: "10.0.0.1", family: 4 }];
        await assert.rejects(() => safety.validateWebhookUrl("http://mixed.example/hook", { allowHttp: true }));
        for (const url of ["http://[::ffff:127.0.0.1]/hook", "http://[fc00::1]/hook", "http://[fe80::1]/hook", "http://169.254.169.254/latest/meta-data"]) {
            await assert.rejects(() => safety.validateWebhookUrl(url, { allowHttp: true }));
        }
        let lookups = 0;
        dns.lookup = async () => [{ address: lookups++ === 0 ? "8.8.8.8" : "127.0.0.1", family: 4 }];
        await assert.rejects(() => safety.safeWebhookFetch("http://rebind.example/hook", { event: "test" }, { allowHttp: true }));
    } finally {
        dns.lookup = originalLookup;
    }
    console.log("PASS 3/6 webhook DNS, mixed-answer, IPv6, and DNS-rebinding SSRF paths are blocked");
}

async function finding4RestartRevocation() {
    const app = startApp();
    let session;
    try {
        await waitReady(app);
        session = await login("subadmin", ADMIN_PASSWORD);
        const logout = await fetch(`http://127.0.0.1:${PORT}/api/logout`, {
            method: "POST",
            headers: { Cookie: cookieHeader(session), "X-CSRF-Token": csrfValue(session) },
        });
        assert.strictEqual(logout.status, 200);
        const immediate = await fetch(`http://127.0.0.1:${PORT}/api/me`, { headers: { Cookie: cookieHeader(session) } });
        assert.strictEqual(immediate.status, 401);
    } finally {
        await stopApp(app);
    }
    const restarted = startApp();
    try {
        await waitReady(restarted);
        const response = await fetch(`http://127.0.0.1:${PORT}/api/me`, { headers: { Cookie: cookieHeader(session) } });
        assert.strictEqual(response.status, 401);
    } finally {
        await stopApp(restarted);
    }
    console.log("PASS 4/6 logout revocation survives process restart");
}

async function finding5ServiceWorker() {
    const source = fs.readFileSync(path.join(ROOT, "sw.js"), "utf8");
    assert.ok(!source.includes("addAll"), "service worker still precaches pages");
    assert.ok(!source.includes("caches.match"), "service worker still serves cached responses");
    assert.ok(!source.includes("addEventListener('fetch'"), "service worker still intercepts requests");
    assert.ok(source.includes("caches.delete"), "old caches are not removed");
    console.log("PASS 5/6 service worker cannot cache or serve authenticated dashboard/API responses");
}

async function finding6QueryLogs() {
    const app = startApp();
    try {
        await waitReady(app);
        const response = await fetch(`http://127.0.0.1:${PORT}/api/ws/v1/check?key=AUDIT_FAKE_SECRET&number=919999999999`);
        assert.strictEqual(response.status, 400);
        const body = await response.text();
        assert.ok(!body.includes("AUDIT_FAKE_SECRET"));
    } finally {
        await stopApp(app);
    }
    const nginx = fs.readFileSync(path.join(ROOT, "docker/nginx.conf.template"), "utf8");
    assert.ok(nginx.includes("log_format safe_access"));
    assert.ok(nginx.includes("$request_method $uri $server_protocol"));
    assert.ok(nginx.includes("access_log /dev/stdout safe_access;"));
    assert.ok(nginx.includes('if ($arg_key != "") { return 400; }'), "Nginx must reject legacy key parameters before proxy error logging");
    assert.ok(nginx.includes('if ($arg_token != "") { return 400; }'));
    assert.ok(!nginx.includes("$http_referer"), "access log must not include referer query strings");
    console.log("PASS 6/6 query-string API keys are rejected before proxying and Nginx logs omit query strings/referrers");
}

function finding7IncidentAutoResolution() {
    const source = fs.readFileSync(path.join(ROOT, "web_server.js"), "utf8");
    assert.ok(source.includes("function computePlatformHealth(db, { applyIncidents = true } = {})"), "health calculation must support raw node state");
    assert.ok(source.includes("computePlatformHealth(db0, { applyIncidents: false })"), "automatic incident resolution must use node health before incident overlay");
    assert.ok(source.includes("existing.status = \"resolved\""), "automatic node incident must be marked resolved when a node returns");
    console.log("PASS 7/10 automatic node incidents resolve from real node health");
}

function finding8ApiHostRouting() {
    const nginx = fs.readFileSync(path.join(ROOT, "docker/nginx.conf.template"), "utf8");
    assert.ok(nginx.includes("server_name api.richxguyy.com;"), "dedicated API host must be routed by Nginx");
    assert.ok(nginx.includes("location = /healthz"), "API host must proxy the Node health probe");
    assert.ok(nginx.includes("location /api/"), "API host must retain the /api prefix");
    assert.ok(nginx.includes("proxy_pass http://127.0.0.1:3001;"), "API host must use the existing internal Node service");
    console.log("PASS 8/10 dedicated API host routes health and /api to the existing service");
}

function finding9BrowserApiCsp() {
    const headers = fs.readFileSync(path.join(ROOT, "docker/security-headers.conf"), "utf8");
    const match = headers.match(/add_header Content-Security-Policy "([^"]+)"/);
    assert.ok(match, "Content-Security-Policy header must be configured");
    const connectSrc = match[1].split(";").map((part) => part.trim()).find((part) => part.startsWith("connect-src "));
    assert.ok(connectSrc, "CSP must define connect-src");
    assert.ok(connectSrc.includes("'self'"), "same-origin API calls must remain allowed");
    assert.ok(connectSrc.includes("https://api.richxguyy.com"), "browser checker calls to the dedicated API origin must be allowed");
    assert.ok(!connectSrc.includes("*"), "CSP must not allow every network origin");
    console.log("PASS 9/10 browser CSP allows the dedicated API origin without a wildcard");
}

function finding10IncidentDetailRoute() {
    const router = fs.readFileSync(path.join(ROOT, "php/router.php"), "utf8");
    const status = fs.readFileSync(path.join(ROOT, "php/pages/status.php"), "utf8");
    const detail = fs.readFileSync(path.join(ROOT, "php/pages/incident.php"), "utf8");
    assert.ok(router.includes("#^/incidents/([a-zA-Z0-9_-]+)$#"), "incident detail route must accept public incident IDs");
    assert.ok(status.includes("/incidents/' . rawurlencode($incId)"), "incident list must link to detail pages");
    assert.ok(detail.includes("incident-detail-shell"), "incident detail page must render the dedicated layout");
    assert.ok(detail.includes("Affected components"), "incident detail page must show affected components");
    assert.ok(detail.includes("Updates"), "incident detail page must show incident updates");
    console.log("PASS 10/10 incident detail route, links, components, and update timeline are present");
}

async function main() {
    const seed = await seedDatabase();
    await finding1OwnerReset(seed.db);
    await finding2AdminSecrets(seed);
    await finding3WebhookSsrf();
    await finding4RestartRevocation();
    await finding5ServiceWorker();
    await finding6QueryLogs();
    finding7IncidentAutoResolution();
    finding8ApiHostRouting();
    finding9BrowserApiCsp();
    finding10IncidentDetailRoute();
    console.log("ALL 10 CRITICAL FINDINGS PASSED");
}

main().catch((err) => {
    console.error(err);
    process.exitCode = 1;
});
