const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const net = require('node:net');
const { spawn, spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const trees = [
    'php/uploads', 'submissions_files', 'images/profilepictures',
    'php/functions/images/profilepictures', 'old-site/images/profilepictures',
    'old-site/php/images/profilepictures', 'episodes', 'songs/weeklyplaylist',
];

test('deployment examples cover all inventoried trees and PHP startup settings', () => {
    for (const file of ['.htaccess', 'deployment/apache-upload-directories.conf.example', 'deployment/nginx-upload-locations.conf.example']) {
        const source = read(file);
        for (const tree of trees) assert.ok(source.includes(tree), `${file}: missing ${tree}`);
    }
    const apache = read('deployment/apache-upload-directories.conf.example');
    assert.match(apache, /AllowOverride None/);
    assert.match(apache, /SetHandler default-handler/);
    const nginx = read('deployment/nginx-upload-locations.conf.example');
    assert.ok(nginx.indexOf('try_files $uri =404;') < nginx.indexOf('return 403;'));
    assert.doesNotMatch(nginx, /^\s*(?:fastcgi_pass|proxy_pass|alias)\b/m);
    const ini = read('deployment/php-production.ini.example');
    for (const key of ['display_errors', 'display_startup_errors']) {
        assert.match(ini, new RegExp(`^${key}\\s*=\\s*Off`, 'mi'));
    }
    assert.match(ini, /^log_errors\s*=\s*On/mi);
});

const httpd = '/usr/sbin/httpd';
const modules = '/usr/libexec/apache2';
const requiredModules = ['mpm_event', 'unixd', 'authz_core', 'authz_host', 'mime', 'rewrite'];
const canRunApache = fs.existsSync(httpd) && requiredModules.every(name => fs.existsSync(`${modules}/mod_${name}.so`));

test('Apache fallback denies dangerous upload paths and preserves static media', { skip: !canRunApache, timeout: 15000 }, async t => {
    const tmp = fs.realpathSync(fs.mkdtempSync(path.join(os.tmpdir(), 'upload-apache-')));
    t.after(() => fs.rmSync(tmp, { recursive: true, force: true }));
    const site = path.join(tmp, 'site');
    fs.mkdirSync(site);
    fs.copyFileSync(path.join(root, '.htaccess'), path.join(site, '.htaccess'));
    // Let an Apache worker with reduced privileges traverse the test directory.
    fs.chmodSync(tmp, 0o755);
    for (const tree of trees) {
        const dir = path.join(site, tree, 'nested');
        fs.mkdirSync(dir, { recursive: true });
        for (const name of ['ok.mp3', 'ok.JPG', 'payload.php', 'payload.pHp', 'payload.phtml', 'payload.php.jpg', 'payload.jpg.php', '.hidden']) {
            fs.writeFileSync(path.join(dir, name), '0123456789');
        }
        // Would deny the valid media if Apache were allowed to read it.
        fs.writeFileSync(path.join(dir, '.htaccess'), 'Require all denied\n');
    }
    fs.writeFileSync(path.join(site, 'outside.txt'), 'outside');
    const listener = net.createServer();
    await new Promise(resolve => listener.listen(0, '127.0.0.1', resolve));
    const port = listener.address().port;
    await new Promise(resolve => listener.close(resolve));
    const config = path.join(tmp, 'httpd.conf');
    const directoryConfig = read('deployment/apache-upload-directories.conf.example')
        .replaceAll('/srv/example/site', site);
    const lines = [
        `ServerRoot "${tmp}"`, `PidFile "${tmp}/httpd.pid"`, `Listen 127.0.0.1:${port}`,
        'ServerName localhost', `ErrorLog "${tmp}/error.log"`, 'LogLevel warn',
        ...requiredModules.map(name => `LoadModule ${name}_module "${modules}/mod_${name}.so"`),
        `TypesConfig "${tmp}/mime.types"`, `DocumentRoot "${site}"`,
        `<Directory "${site}">`, 'Require all granted', 'AllowOverride FileInfo', 'Options -Indexes', '</Directory>',
        directoryConfig,
    ];
    fs.writeFileSync(path.join(tmp, 'mime.types'), 'audio/mpeg mp3\nimage/jpeg jpg\n');
    fs.writeFileSync(config, lines.join('\n'));
    const check = spawnSync(httpd, ['-t', '-f', config], { encoding: 'utf8' });
    assert.equal(check.status, 0, check.stderr);
    const server = spawn(httpd, ['-X', '-f', config], { stdio: 'ignore' });
    t.after(() => server.kill('SIGTERM'));
    const base = `http://127.0.0.1:${port}`;
    let ready = false;
    for (let i = 0; i < 80; i++) {
        try { await fetch(`${base}/outside.txt`); ready = true; break; } catch { await new Promise(r => setTimeout(r, 50)); }
    }
    assert.ok(ready, 'Apache failed to start');
    for (const tree of trees) {
        const basePath = `${base}/${tree}/nested`;
        const media = await fetch(`${basePath}/ok.mp3`, { headers: { Range: 'bytes=0-3' } });
        assert.equal(media.status, 206, `${tree}: ${fs.readFileSync(path.join(tmp, 'error.log'), 'utf8')}`);
        assert.equal(await media.text(), '0123');
        assert.match(media.headers.get('content-type'), /audio\/mpeg/);
        assert.equal((await fetch(`${basePath}/ok.JPG`)).status, 200, tree);
        for (const name of ['payload.php', 'payload.pHp', 'payload.phtml', 'payload.php.jpg', 'payload.jpg.php', '.hidden', '.htaccess', 'payload.php/extra']) {
            assert.equal((await fetch(`${basePath}/${name}`)).status, 403, `${tree}/${name}`);
        }
        assert.equal((await fetch(`${basePath}/`)).status, 403, tree);
    }
    assert.equal(await (await fetch(`${base}/outside.txt`)).text(), 'outside');
});