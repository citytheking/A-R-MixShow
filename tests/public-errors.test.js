const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const hasPhp = spawnSync('php', ['-v'], { stdio: 'ignore' }).status === 0;
const loaders = ['radio-loadepisodes', 'radio-loadmixtapes', 'radio-loadinterviews',
    'radio-loadtimestamps', 'radio-loadplaylist', 'radio-loadlivestream'];
const endpoints = ['radio-loadvideos', 'home-loadlivestream', 'profile-picture-change',
    'profile-load', 'profile-edit', 'profile-password-reset', 'favorites-add',
    'favorites-delete', 'favorites-load', 'user-login', 'user-logout',
    'user-registration', 'submission-submit', 'subscription-submit'];

test('public shell and AJAX entry points configure errors before doing work', () => {
    const policy = read('php/functions/public-errors.php');
    assert.match(policy, /ini_set\('display_errors',\s*'0'\)/);
    assert.match(policy, /ini_set\('display_startup_errors',\s*'0'\)/);
    assert.match(policy, /ini_set\('log_errors',\s*'1'\)/);
    assert.match(policy, /error_reporting\(E_ALL\)/);
    assert.match(read('new-new-one-page.php'), /^<\?php\s+require_once\s+__DIR__\s*\.\s*'\/php\/functions\/public-errors\.php';/);
    for (const endpoint of endpoints) {
        const source = read(`php/functions/${endpoint}.php`);
        assert.match(source, /^<\?php\s+require_once\s+__DIR__\s*\.\s*'\/public-errors\.php';/, endpoint);
    }
});

test('nested loaders do not enable display and protect their direct requests', () => {
    for (const loader of loaders) {
        const source = read(`php/functions/${loader}.php`);
        assert.match(source, /realpath\(\$_SERVER\['SCRIPT_FILENAME'\]\)\s*===\s*__FILE__/);
        assert.match(source, /require_once\s+__DIR__\s*\.\s*'\/public-errors\.php'/);
        assert.doesNotMatch(source, /ini_set\s*\(\s*['"]display_(?:startup_)?errors['"]\s*,\s*(?:1|['"](?:1|on)['"])/i);
    }
});

test('alternate entry points do not turn error display back on', () => {
    for (const file of ['one-page.php', 'new-one-page.php', 'admin.php', 'new-admin.php',
        'old-site/radio.php', 'old-site/playlist.php', 'old-site/userprofile.php']) {
        const source = read(file);
        assert.match(source, /public-errors\.php/, file);
        assert.doesNotMatch(source, /ini_set\s*\(\s*['"]display_(?:startup_)?errors['"]\s*,\s*(?:1|['"](?:1|on)['"])/i, file);
    }
});

test('active public error responses do not include exception details', () => {
    for (const file of [...loaders, ...endpoints].map(name => `php/functions/${name}.php`)) {
        const source = read(file);
        assert.doesNotMatch(source, /(?:echo|die|exit|json_encode|\['error'\]\s*=)[^;\n]*(?:getMessage\s*\(|errorInfo\s*\()/, file);
    }
    const schema = read('php/structure/databasetables.php');
    assert.doesNotMatch(schema, /die\([^;\n]*connect_error/);
    assert.match(schema, /\$javascriptalert\s*=\s*'Database setup failed\.'/);
    assert.doesNotMatch(read('php/functions/sendemail.php'), /echo[^;\n]*\$result/);
});

test('runtime warnings and uncaught exceptions are logged, not displayed', { skip: !hasPhp }, () => {
    const policy = path.join(root, 'php/functions/public-errors.php');
    const code = `require ${JSON.stringify(policy)}; trigger_error('public-warning-marker', E_USER_WARNING); throw new Exception('public-exception-marker');`;
    const result = spawnSync('php', ['-d', 'display_errors=1', '-d', 'log_errors=0', '-r', code], { encoding: 'utf8' });
    assert.notEqual(result.status, 0);
    assert.doesNotMatch(result.stdout, /public-warning-marker|public-exception-marker/);
    assert.match(result.stderr, /public-warning-marker/);
    assert.match(result.stderr, /public-exception-marker/);
});