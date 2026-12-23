const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const endpoints = ['user-login', 'user-login-g', 'user-registration', 'user-logout', 'favorites-add', 'favorites-delete',
    'profile-edit', 'profile-picture-change', 'profile-password-reset', 'subscription-submit', 'submission-submit', 'radio-countplays'];

function client() {
    let prefilter, submit;
    const meta = { content: 'a'.repeat(64) };
    const document = {
        URL: 'https://example.test/site/new-new-one-page.php',
        baseURI: 'https://example.test/site/new-new-one-page.php',
        querySelector() { return meta; },
        addEventListener(type, fn, capture) { assert.equal(type, 'submit'); assert.equal(capture, true); submit = fn; },
        createElement() { return { setAttribute(key, value) { this[key] = value; }, getAttribute(key) { return this[key]; } }; }
    };
    const calls = [];
    const window = {
        jQuery: { ajaxPrefilter(fn) { prefilter = fn; } },
        fetch(...args) { calls.push(args); return Promise.resolve(); }
    };
    vm.runInNewContext(read('js/public-csrf.js'), { document, window, URL, Headers });
    return { window, meta, prefilter, submit, calls };
}

test('jQuery protects all public endpoints without leaking to other targets', () => {
    const { prefilter, window } = client();
    for (const endpoint of endpoints) {
        const options = { url: 'php/functions/' + endpoint + '.php', type: 'POST', headers: { Existing: 'ok' }, data: '{}' };
        prefilter(options);
        assert.equal(options.headers['X-CSRF-Token'], 'a'.repeat(64));
        assert.equal(options.headers.Existing, 'ok');
        assert.equal(options.data, '{}');
    }
    for (const [url, type] of [
        ['https://elsewhere.test/site/php/functions/user-login.php', 'POST'],
        ['php/functions/user-login.php', 'GET'], ['php/functions/delete.php', 'POST'],
        ['php/functions/../gas/gas-youtube-functions.php', 'POST']
    ]) {
        const options = { url, type };
        prefilter(options);
        assert.equal(options.headers, undefined);
    }
    window.PublicCsrf.setToken('b'.repeat(64));
    const options = { url: 'php/functions/user-login.php', type: 'POST' };
    prefilter(options);
    assert.equal(options.headers['X-CSRF-Token'], 'b'.repeat(64));
    assert.throws(() => window.PublicCsrf.setToken('invalid'));
});

test('fetch and native forms include tokens only for same-origin protected targets', async () => {
    const { window, submit, calls } = client();
    await window.fetch('php/functions/profile-edit.php', { method: 'POST', headers: { Existing: 'yes' }, body: '{}' });
    assert.equal(calls[0][1].headers.get('X-CSRF-Token'), 'a'.repeat(64));
    assert.equal(calls[0][1].headers.get('Existing'), 'yes');
    await window.fetch('https://elsewhere.test/php/functions/user-login.php', { method: 'POST' });
    assert.equal(calls[1][1].headers, undefined);
    const form = {
        tagName: 'FORM', method: 'post', action: 'https://example.test/site/php/functions/user-registration.php',
        querySelector() { return this.field || null; },
        appendChild(field) { this.field = field; field.remove = () => { this.field = null; }; }
    };
    submit({ target: form });
    assert.equal(form.field.name, 'csrf_token');
    assert.equal(form.field.value, 'a'.repeat(64));
    form.action = 'https://elsewhere.test/';
    submit({ target: form });
    assert.equal(form.field, null);
});

test('all scoped endpoints enforce the guard before application logic', () => {
    for (const endpoint of endpoints) {
        const source = read('php/functions/' + endpoint + '.php');
        assert.match(source, /requirePublicCsrf\(/, endpoint);
        assert.match(source, /public-errors\.php';\s*require_once __DIR__ \. '\/public-csrf\.php';\s*requirePublicCsrf\(/, endpoint);
    }
    assert.match(read('new-new-one-page.php'), /publicCsrfToken\(\)/);
    assert.match(read('new-new-one-page.php'), /js\/public-csrf\.js/);
});

test('alternate public shells and legacy form handlers use the existing token', () => {
    for (const shell of ['one-page.php', 'new-one-page.php']) {
        const source = read(shell);
        assert.match(source, /publicCsrfToken\(\)/, shell);
        assert.match(source, /js\/public-csrf\.js/, shell);
        assert.match(source, /Cache-Control: no-store/, shell);
    }
    for (const handler of ['old-site/php/userservices.php', 'old-site/php/userservices-edit.php', 'old-site/logout.php']) {
        assert.match(read(handler), /requirePublicCsrf\(\)/, handler);
    }
    for (const template of ['old-site/radio.php', 'old-site/userprofile.php', 'old-site/php/user-modals.php']) {
        const source = read(template);
        const forms = source.match(/<form\b[^>]*\bmethod="post"[^>]*>/gi) || [];
        assert.ok(forms.length > 0, template);
        assert.equal((source.match(/name="csrf_token"/g) || []).length, forms.length, template);
    }
});

test('public home include is intact and admin login token responses are not cacheable', () => {
    const page = read('new-new-one-page.php');
    assert.match(page, /include 'php\/pages\/home\.php';/);
    assert.doesNotMatch(page, /function\s+(?:csrfInput|requireCsrf)\s*\(/);
    const gas = read('gas.php');
    assert.ok(gas.indexOf("header('Cache-Control: no-store')") < gas.indexOf('if ($adminStatus !== 200)'));
});

const php = process.env.PHP_BINARY || 'php';
const hasPhp = spawnSync(php, ['-v'], { stdio: 'ignore' }).status === 0;
test('server rejects missing, malformed and stale tokens, and accepts only correctly bound admin logout tokens', { skip: !hasPhp }, () => {
    const helper = JSON.stringify(path.join(root, 'php/functions/public-csrf.php'));
    const cases = [
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['csrf_token']=$token;", true],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SERVER['HTTP_X_CSRF_TOKEN']=$token;", true],
        ["$_SERVER['REQUEST_METHOD']='POST';", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['csrf_token']=[$token];", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['csrf_token']='wrong';", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['csrf_token']=$token; unset($_SESSION['public_csrf_token']);", false],
        ["$_SERVER['REQUEST_METHOD']='GET'; $_POST['csrf_token']=$token;", false, 405],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SESSION['user_id']=1; $_SESSION['admin_csrf_token']=str_repeat('b',64); $_SESSION['admin_csrf_session']=session_id(); $_SESSION['admin_csrf_user']='1'; $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN']=$_SESSION['admin_csrf_token'];", true, 200, true],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SESSION['user_id']=1; $_SESSION['admin_csrf_token']=str_repeat('b',64); $_SESSION['admin_csrf_session']='stale'; $_SESSION['admin_csrf_user']='1'; $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN']=$_SESSION['admin_csrf_token'];", false, 403, true],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SESSION['user_id']=1; $_SESSION['admin_csrf_token']=str_repeat('b',64); $_SESSION['admin_csrf_session']=session_id(); $_SESSION['admin_csrf_user']='2'; $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN']=$_SESSION['admin_csrf_token'];", false, 403, true],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SESSION['user_id']=1; $_SESSION['admin_csrf_token']=str_repeat('b',64); $_SESSION['admin_csrf_session']=session_id(); $_SESSION['admin_csrf_user']='1'; $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN']=$_SESSION['admin_csrf_token'];", false, 403, false]
    ];
    for (const [setup, accepted, status = accepted ? 200 : 403, admin = false] of cases) {
        const script = `error_reporting(E_ALL & ~E_DEPRECATED); require ${helper}; session_set_save_handler(function($p,$n){return true;},function(){return true;},function($id){return '';},function($id,$data){return true;},function($id){return true;},function($age){return 0;}); session_id('csrfcase'); session_start(); $_SESSION=[]; $token=publicCsrfToken(); http_response_code(200); register_shutdown_function(function(){echo '|HTTP:',http_response_code();}); ${setup} requirePublicCsrf(${admin ? 'true' : 'false'}); echo 'ACCEPTED';`;
        const result = spawnSync(php, ['-r', script], { encoding: 'utf8' });
        assert.equal(result.status, 0, result.stderr);
        const [body, http] = result.stdout.split('|HTTP:');
        assert.equal(http, String(status), result.stdout);
        if (accepted) assert.equal(body, 'ACCEPTED');
        else assert.equal(JSON.parse(body).status, 'error');
    }
});

test('real endpoints reject tokenless POSTs before database or upload work', { skip: !hasPhp }, () => {
    for (const endpoint of endpoints) {
        const file = JSON.stringify(path.join(root, 'php/functions/' + endpoint + '.php'));
        const script = `error_reporting(E_ALL & ~E_DEPRECATED); session_set_save_handler(function($p,$n){return true;},function(){return true;},function($id){return '';},function($id,$data){return true;},function($id){return true;},function($age){return 0;}); session_id('csrfcase'); $_SERVER['REQUEST_METHOD']='POST'; register_shutdown_function(function(){echo '|HTTP:',http_response_code();}); require ${file};`;
        const result = spawnSync(php, ['-r', script], { encoding: 'utf8' });
        assert.equal(result.status, 0, endpoint + ': ' + result.stderr);
        const [body, http] = result.stdout.split('|HTTP:');
        assert.equal(http, '403', endpoint);
        assert.equal(JSON.parse(body).status, 'error', endpoint);
    }
});

test('logout invalidates the old session and returns a fresh anonymous token', { skip: !hasPhp }, () => {
    const helper = JSON.stringify(path.join(root, 'php/functions/public-csrf.php'));
    const logout = JSON.stringify(path.join(root, 'php/functions/user-logout.php'));
    const script = `error_reporting(E_ALL & ~E_DEPRECATED); require ${helper}; session_set_save_handler(function($p,$n){return true;},function(){return true;},function($id){return '';},function($id,$data){return true;},function($id){return true;},function($age){return 0;}); session_id('csrfcase'); session_start(); $_SESSION['user_id']=1; $old=publicCsrfToken(); $_SERVER['REQUEST_METHOD']='POST'; $_SERVER['HTTP_X_CSRF_TOKEN']=$old; $id=session_id(); ob_start(); require ${logout}; $body=ob_get_clean(); echo json_encode(['body'=>json_decode($body,true), 'changed'=>session_id()!==$id, 'cleared'=>!isset($_SESSION['user_id']), 'old'=>$old, 'stored'=>$_SESSION['public_csrf_token']]);`;
    const result = spawnSync(php, ['-r', script], { encoding: 'utf8' });
    assert.equal(result.status, 0, result.stderr);
    const output = JSON.parse(result.stdout);
    assert.equal(output.body.status, 'success');
    assert.equal(output.changed, true);
    assert.equal(output.cleared, true);
    assert.notEqual(output.body.csrfToken, output.old);
    assert.equal(output.body.csrfToken, output.stored);
});