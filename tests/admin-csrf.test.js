const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { spawnSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');

function client() {
    let submit, prefilter;
    const document = {
        URL: 'https://example.test/site/gas.php',
        baseURI: 'https://example.test/site/gas.php',
        querySelector() { return { content: 'admin-token' }; },
        addEventListener(type, fn, capture) { assert.equal(type, 'submit'); assert.equal(capture, true); submit = fn; },
        createElement() { return {}; }
    };
    const window = { jQuery: { ajaxPrefilter(fn) { prefilter = fn; } } };
    vm.runInNewContext(read('js/admin-csrf.js'), { document, window, URL });
    return { submit, prefilter };
}

function form(action, method = 'post') {
    return {
        tagName: 'FORM', action, method, field: null,
        querySelector() { return this.field; },
        appendChild(field) { this.field = field; field.remove = () => { this.field = null; }; }
    };
}

test('admin forms, including multipart and dynamically created forms, receive a hidden token only for admin targets', () => {
    const { submit } = client();
    const item = form('https://example.test/site/gas.php?a=upload');
    submit({ target: item });
    assert.equal(item.field.name, 'admin_csrf_token');
    assert.equal(item.field.value, 'admin-token');
    submit({ target: item });
    assert.equal(item.field.value, 'admin-token');
    item.action = 'https://other.test/site/gas.php';
    submit({ target: item });
    assert.equal(item.field, null);
    item.action = 'https://example.test/site/php/functions/user-login.php';
    submit({ target: item });
    assert.equal(item.field, null);
    item.action = 'https://example.test/site/gas.php';
    submit({ target: item, submitter: { getAttribute(name) { return name === 'formaction' ? 'https://other.test/' : null; } } });
    assert.equal(item.field, null);
    item.method = 'get';
    submit({ target: item });
    assert.equal(item.field, null);
});

test('jQuery JSON, serialized and multipart admin requests get a header; public, cross-origin and GET do not', () => {
    const { prefilter } = client();
    for (const [url, type, expected] of [
        ['php/functions/radio-reorder.php', 'POST', true],
        ['php/gas/gas-episodes-functions.php', 'POST', true],
        ['php/functions/sendemail.php', 'POST', true],
        ['gas.php?a=save', 'POST', true],
        ['php/functions/submission-edit.php', 'POST', true],
        ['php/functions/user-login.php', 'POST', false],
        ['https://other.test/site/gas.php', 'POST', false],
        ['php/gas/gas-episodes-functions.php', 'GET', false],
        ['php/gas/../functions/user-login.php', 'POST', false]
    ]) {
        const options = { url, type, headers: { Existing: 'value' } };
        prefilter(options);
        assert.equal(options.headers['X-Admin-CSRF-Token'] === 'admin-token', expected, url);
        assert.equal(options.headers.Existing, 'value');
    }
});

test('admin authorization, shells, and mail keep their separate CSRF contracts', () => {
    assert.match(read('php/structure/admin-auth.php'), /requireAdminCsrf\(\$json\)/);
    for (const shell of ['gas.php', 'admin.php', 'new-admin.php']) {
        assert.match(read(shell), /adminCsrfToken\(\)/);
        assert.match(read(shell), /js\/admin-csrf\.js/);
    }
    assert.match(read('gas.php'), /requireAdminCsrf\(\)/);
    assert.match(read('gas.php'), /mail_csrf_token/);
    assert.match(read('php/functions/sendemail.php'), /hash_equals\(\$_SESSION\['mail_csrf_token'\]/);
    assert.match(read('php/functions/radio-reorder.php'), /requireAdmin\(true\)/);
});

const php = process.env.PHP_BINARY || 'php';
const hasPhp = spawnSync(php, ['-v'], { stdio: 'ignore' }).status === 0;
test('server guard validates form/header tokens against the same session and user', { skip: !hasPhp }, () => {
    const helper = JSON.stringify(path.join(root, 'php/structure/admin-auth.php'));
    const cases = [
        ["$_SERVER['REQUEST_METHOD']='GET';", true],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['admin_csrf_token']=$token;", true],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SERVER['HTTP_X_ADMIN_CSRF_TOKEN']=$token;", true],
        ["$_SERVER['REQUEST_METHOD']='POST';", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['admin_csrf_token']='wrong';", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['admin_csrf_token']=[$token];", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['admin_csrf_token']=$token; $_SESSION['admin_csrf_session']='other';", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['admin_csrf_token']=$token; $_SESSION['user_id']=2;", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_POST['admin_csrf_token']=$token; session_regenerate_id(true);", false],
        ["$_SERVER['REQUEST_METHOD']='POST'; $_SERVER['HTTP_ACCEPT']='application/json';", false, true]
    ];
    for (const [setup, accepted, json] of cases) {
        // An in-memory handler isolates each case and works with native PHP and WASM.
        const script = `require ${helper}; session_set_save_handler(function($p,$n){return true;},function(){return true;},function($id){return '';},function($id,$data){return true;},function($id){return true;},function($age){return 0;}); session_id('csrfcase'); session_start(); $_SESSION=[]; $_SESSION['user_id']=1; $token=adminCsrfToken(); http_response_code(200); register_shutdown_function(function(){echo '|HTTP:',http_response_code();}); ${setup} requireAdminCsrf(); echo 'ACCEPTED';`;
        const result = spawnSync(php, ['-r', script], { encoding: 'utf8' });
        assert.equal(result.status, 0, result.stderr);
        const [body, status] = result.stdout.split('|HTTP:');
        assert.equal(status, accepted ? '200' : '403');
        if (accepted) assert.equal(body, 'ACCEPTED');
        else if (json) assert.equal(JSON.parse(body).status, 'error');
        else assert.match(body, /Invalid or expired admin security token/);
    }
});