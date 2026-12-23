const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const { spawn, spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const hasPhp = spawnSync('php', ['-v'], { stdio: 'ignore' }).status === 0;

test('anonymous and forged-profile requests cannot access admin services', { skip: !hasPhp }, async () => {
    const sessions = fs.mkdtempSync(path.join(os.tmpdir(), 'admin-auth-test-'));
    const port = await new Promise((resolve, reject) => {
        const listener = net.createServer();
        listener.once('error', reject);
        listener.listen(0, '127.0.0.1', () => {
            const port = listener.address().port;
            listener.close(() => resolve(port));
        });
    });
    const forgedId = 'adminauthforgedprofile';
    const created = spawnSync('php', ['-d', `session.save_path=${sessions}`, '-r',
        `session_id('${forgedId}'); session_start(); $_SESSION['profile'] = ['username' => 'fake', 'itpaa' => 5]; session_write_close();`]);
    assert.equal(created.status, 0);
    const server = spawn('php', ['-d', `session.save_path=${sessions}`, '-S', `127.0.0.1:${port}`, '-t', root], { stdio: 'ignore' });
    const base = `http://127.0.0.1:${port}`;
    try {
        let ready = false;
        for (let attempt = 0; attempt < 50; attempt++) {
            try { await fetch(`${base}/gas.php`); ready = true; break; }
            catch { await new Promise(resolve => setTimeout(resolve, 50)); }
        }
        assert.ok(ready, 'PHP server did not start');
        for (const cookie of ['', `PHPSESSID=${forgedId}`]) {
            const headers = cookie ? { cookie } : {};
            const page = await fetch(`${base}/gas.php`, { headers });
            assert.equal(page.status, 200);
            const html = await page.text();
            assert.match(html, /id="admin-login-form"/);
            assert.doesNotMatch(html, /users-management-page|submissions-management-page|mailing-management-page/);

            const post = await fetch(`${base}/gas.php`, { method: 'POST', headers, body: 'edit_user_submit=1' });
            assert.equal(post.status, 401);
            const protectedPaths = [
                '/admin.php', '/new-admin.php', '/php/structure/adminservices.php',
                '/php/structure/new-adminservices.php', '/php/structure/catalog.php',
                '/php/functions/delete.php', '/php/functions/catalog-uncatalog.php',
                '/php/functions/radio-reorder.php', '/php/functions/submission-edit.php',
                '/php/functions/submission-delete.php', '/php/functions/sendemail.php',
                '/php/functions/profile-picture-change.php',
                ...fs.readdirSync(path.join(root, 'php/gas')).filter(name => name.endsWith('.php')).map(name => `/php/gas/${name}`)
            ];
            for (const target of protectedPaths) {
                const response = await fetch(base + target, { method: 'POST', headers, body: 'admin_mailing=1' });
                assert.equal(response.status, 401, `${target} should reject missing user_id`);
            }
        }
        const directLegacy = await fetch(`${base}/old-site/php/userservices-edit.php`, { method: 'POST' });
        assert.equal(directLegacy.status, 403);
    } finally {
        server.kill();
        fs.rmSync(sessions, { recursive: true, force: true });
    }
});