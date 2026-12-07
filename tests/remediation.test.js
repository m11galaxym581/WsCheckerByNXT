"use strict";

const assert = require("assert");
const fs = require("fs");
const os = require("os");
const path = require("path");
const crypto = require("crypto");
const { spawn } = require("child_process");

const ROOT = path.resolve(__dirname, "..");
const UNIT_DIR = fs.mkdtempSync(path.join(os.tmpdir(), "ws-unit-"));
process.env.DATA_DIR = UNIT_DIR;
process.env.OWNER_ID = "99900001";
process.env.OWNER_EMAILS = "owner-test@example.invalid";
process.env.ADMIN_PASSWORD = "StrongTestPass123";
process.env.NODE_ENV = "test";
delete process.env.DATABASE_URL;

function sleep(ms) { return new Promise((resolve) => setTimeout(resolve, ms)); }

async function unitTests() {
    const safety = require("../webhook_safety");
    for (const value of [
        "http://127.0.0.1/hook",
        "http://localhost/hook",
        "http://10.1.2.3/hook",
        "http://169.254.169.254/latest/meta-data",
        "http://[::1]/hook",
        "http://[::ffff:127.0.0.1]/hook",
        "file:///etc/passwd",
        "https://user:pass@example.com/hook",
    ]) {
        await assert.rejects(() => safety.validateWebhookUrl(value, { allowHttp: true }), undefined, value);
    }
    const publicUrl = await safety.validateWebhookUrl("https://8.8.8.8/hook");
    assert.strictEqual(publicUrl.hostname, "8.8.8.8");
    const signature = safety.signatureFor("secret", "payload", "123");
    assert.strictEqual(signature, crypto.createHmac("sha256", "secret").update("123.").update("payload").digest("hex"));
    assert.notStrictEqual(signature, safety.signatureFor("other", "payload", "123"));

    const backup = require("../backup");
    const database = require("../database");
    await database.initDB();
    const short = database.registerWebUser({ username: "shortpw", password: "1234567" });
    assert.strictEqual(short.ok, false);
    const registered = database.registerWebUser({ username: "testuser", password: "StrongPass123", email: "owner-test@example.invalid" });
    assert.strictEqual(registered.ok, true);
    assert.strictEqual(database.isOwner(registered.user.id), false, "email must never grant owner role");
    const generated = database.generateWebPass(registered.user.id);
    assert.ok(generated.length >= 16);
    assert.strictEqual(database.verifyUserPassword(database.getDB().users[registered.user.id], generated), true);

    database.ensureOwnerAccount({ ownerId: 99900001, username: "owner", password: "StrongTestPass123" });
    database.ensureOwnerAccount({ ownerId: 99900001, username: "owner", password: "DifferentPass456" });
    assert.strictEqual(database.verifyUserPassword(database.getDB().users[99900001], "StrongTestPass123"), true);
    assert.strictEqual(database.verifyUserPassword(database.getDB().users[99900001], "DifferentPass456"), false);

    const snapshot = database.getDB();
    const created = await backup.createBackup(snapshot, "test-backup-secret", { keep: 2 });
    assert.strictEqual(created.storage, "local");
    const listed = await backup.listBackups();
    assert.ok(listed.some((item) => item.id === created.id));
    const encrypted = await backup.readBackup(created.id);
    assert.deepStrictEqual(backup.decryptDatabase(encrypted, "test-backup-secret").users, snapshot.users);
    assert.throws(() => backup.decryptDatabase(Buffer.from("invalid"), "test-backup-secret"));
    const tampered = Buffer.from(encrypted);
    tampered[tampered.length - 1] ^= 1;
    assert.throws(() => backup.decryptDatabase(tampered, "test-backup-secret"));

    const jobs = require("../job_store");
    const job = { id: crypto.randomBytes(8).toString("hex"), uid: registered.user.id, numbers: ["919999999999"], queuedAt: new Date().toISOString() };
    assert.strictEqual(await jobs.saveJob(job), true);
    assert.ok((await jobs.listJobs()).some((item) => item.id === job.id));
    assert.strictEqual(await jobs.deleteJob(job.id), true);
    assert.ok(!(await jobs.listJobs()).some((item) => item.id === job.id));
    await database.syncDB();
    console.log("PASS webhook SSRF checks, signatures, passwords, owner isolation, encrypted backups, durable jobs");
}

function startApp(dataDir, port) {
    const env = {
        ...process.env,
        DATA_DIR: dataDir,
        PORT: String(port),
        NODE_API_HOST: "127.0.0.1",
        NODE_ENV: "test",
        OWNER_ID: "99900002",
        OWNER_EMAILS: "owner-test@example.invalid",
        ADMIN_USERNAME: "owner",
        ADMIN_PASSWORD: "StrongTestPass123",
    };
    delete env.DATABASE_URL;
    const child = spawn(process.execPath, ["index.js"], { cwd: ROOT, env, stdio: ["ignore", "pipe", "pipe"] });
    let output = "";
    child.stdout.on("data", (chunk) => { output += chunk.toString(); });
    child.stderr.on("data", (chunk) => { output += chunk.toString(); });
    return { child, output: () => output };
}

async function waitReady(instance, port) {
    for (let i = 0; i < 100; i++) {
        if (instance.child.exitCode !== null) throw new Error(`App exited during startup:\n${instance.output()}`);
        let response;
        try {
            response = await fetch(`http://127.0.0.1:${port}/api/public-status`);
        } catch (_) {}
        try {
            const response = await fetch(`http://127.0.0.1:${port}/api/public-status`);
            if (response.ok) {
                const health = await fetch(`http://127.0.0.1:${port}/healthz`);
                assert.strictEqual(health.status, 200);
                assert.strictEqual((await health.json()).ok, true);
                const allowedOrigin = "https://richxguyy.com";
                const allowed = await fetch(`http://127.0.0.1:${port}/api/public-status`, { headers: { Origin: allowedOrigin } });
                assert.strictEqual(allowed.headers.get("Access-Control-Allow-Origin"), allowedOrigin);
                assert.strictEqual(allowed.headers.get("Access-Control-Allow-Credentials"), "true");
                const preflight = await fetch(`http://127.0.0.1:${port}/api/ws/v1/batch-check`, {
                    method: "OPTIONS",
                    headers: {
                        Origin: allowedOrigin,
                        "Access-Control-Request-Method": "POST",
                        "Access-Control-Request-Headers": "authorization,content-type,x-csrf-token",
                    },
                });
                assert.strictEqual(preflight.status, 204);
                assert.strictEqual(preflight.headers.get("Access-Control-Allow-Origin"), allowedOrigin);
                assert.strictEqual(preflight.headers.get("Access-Control-Allow-Credentials"), "true");
                assert.match(preflight.headers.get("Access-Control-Allow-Headers") || "", /authorization/i);
                const denied = await fetch(`http://127.0.0.1:${port}/api/public-status`, { headers: { Origin: "https://evil.example" } });
                assert.strictEqual(denied.headers.get("Access-Control-Allow-Origin"), null);
                return;
            }
        } catch (err) {
            if (err?.code === 'ERR_ASSERTION') throw err;
        }
        await sleep(100);
    }
    throw new Error(`App did not become ready:\n${instance.output()}`);
}

async function stopApp(instance) {
    if (instance.child.exitCode !== null) return;
    instance.child.kill("SIGTERM");
    for (let i = 0; i < 50; i++) {
        if (instance.child.exitCode !== null) return;
        await sleep(100);
    }
    instance.child.kill("SIGKILL");
}

async function login(port) {
    const challengeResponse = await fetch(`http://127.0.0.1:${port}/api/human-challenge`);
    const challengeData = await challengeResponse.json();
    const match = /^(\d+)\s*([+-])\s*(\d+)/.exec(challengeData.challenge.question);
    assert.ok(match);
    const answer = match[2] === "+" ? Number(match[1]) + Number(match[3]) : Number(match[1]) - Number(match[3]);
    const response = await fetch(`http://127.0.0.1:${port}/api/login`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ identifier: "owner", password: "StrongTestPass123", challengeToken: challengeData.challenge.token, challengeAnswer: String(answer) }),
    });
    assert.strictEqual(response.status, 200, await response.text());
    const cookies = response.headers.getSetCookie().map((line) => line.split(";", 1)[0]);
    return { auth: cookies.find((line) => line.startsWith("auth_token=")), csrf: cookies.find((line) => line.startsWith("csrf_token=")) };
}

async function integrationTests() {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), "ws-integration-"));
    const port = 31987;
    let instance = startApp(dir, port);
    try {
        await waitReady(instance, port);
        const first = await login(port);
        assert.ok(first.auth && first.csrf);
        const me = await fetch(`http://127.0.0.1:${port}/api/me`, { headers: { Cookie: `${first.auth}; ${first.csrf}` } });
        assert.strictEqual(me.status, 200);
        const users = await fetch(`http://127.0.0.1:${port}/api/admin/users/99900002`, { headers: { Cookie: `${first.auth}; ${first.csrf}` } });
        assert.strictEqual(users.status, 200);
        const usersBody = await users.text();
        for (const forbidden of ["passwordHash", "web_pass", "webhookSecret", "authSecret"]) assert.ok(!usersBody.includes(`"${forbidden}"`), forbidden);
        const malformed = await fetch(`http://127.0.0.1:${port}/api/login`, { method: "POST", headers: { "Content-Type": "application/json" }, body: "{" });
        assert.strictEqual(malformed.status, 400);
        const noNode = await fetch(`http://127.0.0.1:${port}/api/ws/v1/check?number=919999999999`, { headers: { Authorization: "Bearer invalid" } });
        assert.strictEqual(noNode.status, 401);
        const legacyPath = await fetch(`http://127.0.0.1:${port}/api/v1/check?number=919999999999`, { headers: { Authorization: "Bearer invalid" } });
        assert.strictEqual(legacyPath.status, 404);
        const queryKey = await fetch(`http://127.0.0.1:${port}/api/ws/v1/check?key=secret&number=919999999999`);
        assert.strictEqual(queryKey.status, 400);
        const logout = await fetch(`http://127.0.0.1:${port}/api/logout`, { method: "POST", headers: { Cookie: `${first.auth}; ${first.csrf}`, "X-CSRF-Token": first.csrf.slice(first.csrf.indexOf("=") + 1) } });
        assert.strictEqual(logout.status, 200);
        const revoked = await fetch(`http://127.0.0.1:${port}/api/me`, { headers: { Cookie: `${first.auth}; ${first.csrf}` } });
        assert.strictEqual(revoked.status, 401);
        await stopApp(instance);

        instance = startApp(dir, port);
        await waitReady(instance, port);
        const afterRestart = await fetch(`http://127.0.0.1:${port}/api/me`, { headers: { Cookie: `${first.auth}; ${first.csrf}` } });
        assert.strictEqual(afterRestart.status, 401, "revoked session must stay revoked after restart");
        console.log("PASS HTTP integration: challenge login, safe admin projection, malformed JSON, no URL API keys, restart-persistent revocation");
    } finally {
        await stopApp(instance);
    }
}

async function main() {
    await unitTests();
    await integrationTests();
    console.log("ALL REMEDIATION TESTS PASSED");
}

main().catch((err) => {
    console.error(err);
    process.exitCode = 1;
});
