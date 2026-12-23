const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const handlers = ['episodes', 'interviews', 'mixtapes', 'playlist'];

test('active media upload and edit branches derive extensions from validated MIME types', () => {
    const mapSource = read('php/functions/media-upload-types.php');
    const mappings = Object.fromEntries([...mapSource.matchAll(/'([^']+)'\s*=>\s*'([^']+)'/g)].map(m => [m[1], m[2]]));
    assert.deepEqual(mappings, {
        'image/jpeg': 'jpg', 'image/png': 'png', 'image/gif': 'gif', 'image/webp': 'webp',
        'audio/mpeg': 'mp3', 'audio/mp3': 'mp3', 'audio/wav': 'wav', 'audio/x-wav': 'wav',
        'audio/x-m4a': 'm4a', 'audio/mp4': 'm4a', 'video/mp4': 'mp4',
        'video/quicktime': 'mov', 'audio/ogg': 'ogg', 'video/ogg': 'ogv'
    });
    for (const handler of handlers) {
        const source = read(`php/gas/gas-${handler}-functions.php`);
        assert.match(source, /require_once __DIR__ . '\/\.\.\/functions\/media-upload-types\.php'/);
        assert.doesNotMatch(source, /pathinfo\s*\(/);
        assert.equal((source.match(/move_uploaded_file\(/g) || []).length, 4);
        const calls = [...source.matchAll(/\$(aext|ext) = gasUploadExtension\(\$(m2?)\)/g)].map(m => [m[1], m[2]]);
        assert.deepEqual(calls, [['aext', 'm'], ['ext', 'm2'], ['ext', 'm'], ['aext', 'm2']]);
        const checks = [...source.matchAll(/\$allowed(?:Art|[A-Za-z]+Mimes) = \[([^\]]+)\]/g)];
        assert.equal(checks.length, 4);
        for (const check of checks) {
            for (const [, mime] of check[1].matchAll(/'([^']+)'/g)) assert.ok(mappings[mime], `${handler}: unmapped MIME ${mime}`);
        }
    }
});

test('legacy unsafe upload branches and helpers are disabled', () => {
    for (const name of ['adminservices', 'new-adminservices']) {
        const source = read(`php/structure/${name}.php`);
        const guard = source.slice(source.indexOf('requireAdmin();'), source.indexOf('$playlistDir'));
        assert.match(guard, /\$_POST\['playlist_upload'\]/);
        assert.match(guard, /\$_FILES\['episodes_upload'\]/);
        assert.match(guard, /\$_FILES\['new_art'\]/);
        assert.match(guard, /UPLOAD_ERR_NO_FILE/);
        assert.match(guard, /exit\('Legacy media uploads are disabled/);
    }
    for (const name of ['playlist', 'youtube']) {
        const source = read(`php/gas/gas-${name}-functions-old.php`);
        assert.doesNotMatch(source, /move_uploaded_file\(/);
        assert.match(source, /Legacy uploads are disabled/);
    }
});

test('profile pictures use generated filenames and detected supported image types', () => {
    for (const file of ['php/functions/user-registration.php', 'php/functions/profile-picture-change.php',
        'old-site/php/userservices.php', 'old-site/php/userservices-edit.php']) {
        const source = read(file);
        assert.match(source, /getimagesize\(/);
        assert.match(source, /IMAGETYPE_JPEG/);
        assert.match(source, /IMAGETYPE_PNG/);
        assert.match(source, /bin2hex\(random_bytes\(16\)\)/);
        assert.doesNotMatch(source, /basename\(\$_FILES\[/);
    }
});

test('public submissions require a current signed-in user and validate audio before saving', () => {
    const source = read('php/functions/submission-submit.php');
    assert.match(source, /\$_SESSION\['user_id'\]/);
    assert.match(source, /SELECT id FROM users WHERE id = \?/);
    assert.ok(source.indexOf('fetchColumn()') < source.indexOf('move_uploaded_file('));
    assert.match(source, /new finfo\(FILEINFO_MIME_TYPE\)/);
    assert.match(source, /in_array\(\$mime, \$allowed\[\$ext\], true\)/);
    assert.match(source, /bin2hex\(random_bytes\(16\)\)/);
    assert.doesNotMatch(source, /basename\(\$file\['name'\]\)/);
});

const hasPhp = spawnSync('php', ['-v'], { stdio: 'ignore' }).status === 0;
test('MIME extension mapping executes and rejects unknown types', { skip: !hasPhp }, () => {
    const helper = path.join(root, 'php/functions/media-upload-types.php');
    const result = spawnSync('php', ['-r', 'require $argv[1]; echo json_encode([gasUploadExtension("image/png"), gasUploadExtension("video/mp4"), gasUploadExtension("application/x-httpd-php")]);', helper], { encoding: 'utf8' });
    assert.equal(result.status, 0, result.stderr);
    assert.deepEqual(JSON.parse(result.stdout), ['png', 'mp4', null]);
});