const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const net = require('node:net');
const vm = require('node:vm');
const { spawn, spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const hasPhp = spawnSync('php', ['-v'], { stdio: 'ignore' }).status === 0;
const endpoints = ['submit', 'edit', 'delete', 'load'];

test('player banners omit comment controls but retain playback, favorites and share', () => {
    for (const file of ['php/structure/radio-banner.php', 'php/pages/radio.php']) {
        const html = read(file).replace(/<!--[\s\S]*?-->/g, '');
        assert.doesNotMatch(html, /id=["']main-comment-button["']/);
        for (const id of ['playBtn', 'pauseBtn', 'prevBtn', 'nextBtn', 'stopBtn',
            'add-to-favorites-button', 'remove-from-favorites-button', 'share-button']) {
            assert.match(html, new RegExp(`id=["']${id}["']`), `${file}: ${id}`);
        }
    }
    assert.doesNotMatch(read('php/pages/radio-new.php'), /\$\(['"]#main-comment-button['"]\)\.show\s*\(/);
    assert.doesNotMatch(read('php/structure/radio-modals.php'), /comment-button|comments-container/i);
});

test('shared comment include emits only inert compatibility functions', () => {
    const source = read('php/structure/comments.php');
    const guard = source.match(/^<\?php[^]*?\?>\s*<script>([^]*?)<\/script>\s*<\?php\s+return;/);
    assert.ok(guard, 'comment implementation must be skipped by PHP return');
    const context = vm.createContext({});
    vm.runInContext(guard[1], context);
    for (const name of ['loadComments', 'resetComments', 'commentFooter']) {
        assert.equal(typeof context[name], 'function');
        assert.doesNotThrow(() => context[name]('post-id'));
    }
    const login = read('php/structure/user-modals.php');
    assert.doesNotMatch(login, /loadComments\(currentSong\.postid\)/);
});

test('all comment endpoints reject before reading input or accessing a database', () => {
    for (const endpoint of endpoints) {
        const source = read(`php/functions/comments-${endpoint}.php`);
        const guard = source.slice(0, source.indexOf('$json_raw'));
        assert.match(guard, /http_response_code\(503\)/);
        assert.match(guard, /json_encode\(\['status'\s*=>\s*'error'/);
        assert.match(guard, /\bexit\s*;/);
        assert.doesNotMatch(guard, /new\s+PDO|file_get_contents/);
    }
});

test('comment HTTP endpoints return JSON 503 for direct requests', { skip: !hasPhp }, async () => {
    const port = await new Promise((resolve, reject) => {
        const listener = net.createServer();
        listener.once('error', reject);
        listener.listen(0, '127.0.0.1', () => {
            const port = listener.address().port;
            listener.close(() => resolve(port));
        });
    });
    const server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', root], { stdio: 'ignore' });
    const base = `http://127.0.0.1:${port}`;
    try {
        let ready = false;
        for (let attempt = 0; attempt < 50; attempt++) {
            try { await fetch(`${base}/php/functions/comments-load.php`); ready = true; break; }
            catch { await new Promise(resolve => setTimeout(resolve, 50)); }
        }
        assert.ok(ready, 'PHP server did not start');
        for (const endpoint of endpoints) {
            for (const method of ['GET', 'POST']) {
                const options = { method, headers: { 'Content-Type': 'application/json', cookie: 'PHPSESSID=forged' } };
                if (method === 'POST') options.body = '{invalid json';
                const response = await fetch(`${base}/php/functions/comments-${endpoint}.php`, options);
                assert.equal(response.status, 503, `${endpoint} ${method}`);
                assert.match(response.headers.get('content-type'), /application\/json/);
                assert.deepEqual(await response.json(), { status: 'error', message: 'Comments are temporarily unavailable.' });
            }
        }
        const rendered = spawnSync('php', [path.join(root, 'php/structure/comments.php')], { encoding: 'utf8' });
        assert.equal(rendered.status, 0);
        assert.doesNotMatch(rendered.stdout, /comments-container|comments-load\.php|Leave a Comment/);
    } finally {
        server.kill();
    }
});