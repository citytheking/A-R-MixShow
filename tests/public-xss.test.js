const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const root = path.resolve(__dirname, '..');
function read(file) { return fs.readFileSync(path.join(root, file), 'utf8'); }
function dependencyPath(name) {
    try { return require.resolve(name); } catch (_) {
        const bin = (process.env.PATH || '').split(path.delimiter).find(p => p.includes('_npx') && p.endsWith('/.bin'));
        if (!bin) return null;
        try { return require.resolve(path.join(path.dirname(bin), name)); } catch (_) { return null; }
    }
}
const jsdomPath = dependencyPath('jsdom');
const jqueryPath = dependencyPath('jquery');
const jsdom = jsdomPath && require(jsdomPath);

function functionSource(file, name) {
    const match = read(file).match(new RegExp('^function ' + name + '\\([^]*?^}', 'm'));
    assert.ok(match, 'missing ' + name);
    return match[0];
}

test('modified inline scripts parse as JavaScript', () => {
    const files = ['php/pages/home.php', 'php/pages/radio-new.php', 'php/pages/profile.php',
        'php/pages/single-post.php', 'php/pages/subscribe.php', 'php/pages/submissions.php',
        'php/pages/submissions-brand-partnerships.php', 'php/pages/submissions-content-creators.php',
        'php/pages/submissions-short-films.php', 'php/structure/user-modals.php',
        'php/structure/radio-banner.php', 'php/structure/radio-favorites.php',
        'php/structure/youtube-player-new.php'];
    for (const file of files) {
        const source = read(file).replace(/<\?php[\s\S]*?\?>/g, '');
        for (const match of source.matchAll(/<script(?:\s[^>]*)?>([\s\S]*?)<\/script>/gi)) {
            if (match[1].trim()) assert.doesNotThrow(() => new vm.Script(match[1], {filename: file}));
        }
    }
});

test('inline PHP media and profile JSON uses HTML-safe encoding', () => {
    const files = ['php/functions/radio-loadepisodes.php', 'php/functions/radio-loadmixtapes.php',
        'php/functions/radio-loadinterviews.php', 'php/functions/radio-loadplaylist.php',
        'php/functions/radio-loadtimestamps.php', 'php/functions/radio-loadlivestream.php',
        'php/structure/radio-favorites.php', 'php/structure/user-modals.php'];
    for (const file of files) {
        const lines = read(file).split('\n').filter(line => line.includes('json_encode('));
        assert.ok(lines.length, file);
        for (const line of lines) for (const flag of ['JSON_HEX_TAG', 'JSON_HEX_AMP', 'JSON_HEX_APOS', 'JSON_HEX_QUOT']) assert.ok(line.includes(flag), file + ': ' + flag);
    }
});

test('untrusted URLs, embeds, playlist text, and timestamp attributes are inert', {skip: !jsdom || !jqueryPath}, () => {
    const dom = new jsdom.JSDOM('<div id="list"></div><div id="timestamp-markers"></div><div id="episode-timestamps-list"></div><div id="episode-timestamps-modal"></div>', {
        url: 'https://example.test/page', runScripts: 'outside-only'
    });
    const w = dom.window;
    w.eval(fs.readFileSync(jqueryPath, 'utf8'));
    w.eval(read('js/public-safety.js'));
    const safety = w.PublicSafety;
    assert.equal(safety.safeUrl('javascript:alert(1)'), '');
    assert.equal(safety.safeUrl('java\nscript:alert(1)'), '');
    assert.equal(safety.safeUrl('data:image/svg+xml,<svg/>'), '');
    assert.equal(safety.safeUrl('/images/art.jpg'), 'https://example.test/images/art.jpg');
    const image = safety.image('" onerror="alert(1)', '"><img src=x onerror=alert(1)>', 'art');
    assert.equal(image.getAttribute('onerror'), null);
    assert.equal(image.alt, '"><img src=x onerror=alert(1)>');
    const frame = safety.livestreamFrame('<iframe src="https://www.youtube.com/embed/abc" onload="alert(1)"></iframe><script>alert(1)</script>');
    assert.ok(frame);
    assert.equal(frame.getAttribute('onload'), null);
    assert.ok(frame.hasAttribute('sandbox'));
    assert.equal(safety.livestreamFrame('<iframe src="https://www.youtube.com.evil.test/embed/abc"></iframe>'), null);
    assert.equal(safety.livestreamFrame('<iframe src="javascript:alert(1)"></iframe>'), null);
    assert.equal(safety.livestreamFrame('<iframe src="https://example.test/page"></iframe>'), null);

    const file = 'php/pages/radio-new.php';
    w.eval(functionSource(file, 'appendMediaItem'));
    w.appendMediaItem('#list', {id:'1" onmouseover="alert(1)', postid:'p', name:'<img src=x onerror=alert(1)>'}, 'javascript:alert(1)', '<svg onload=alert(1)>');
    assert.equal(w.document.querySelectorAll('#list img').length, 1);
    assert.equal(w.document.querySelector('#list .song-item').getAttribute('onmouseover'), null);
    assert.equal(w.document.querySelector('#list img').hasAttribute('src'), false);
    assert.equal(w.document.querySelector('#list .song-item-title').textContent, '<svg onload=alert(1)>');
    assert.equal(w.document.querySelector('#list svg'), null);

    w.currentSong = {postid: 'p'};
    w.audio = {duration: 100};
    w.isEpisodeTimestampMode = () => true;
    w.getTimestampsForPost = () => [{seconds: 10, timestamp: '0:10', note: '" onmouseover="alert(1)<img src=x>'}];
    w.eval(functionSource(file, 'renderTimestampMarkers'));
    w.eval(functionSource(file, 'openEpisodeTimestampsModal'));
    w.renderTimestampMarkers();
    w.openEpisodeTimestampsModal();
    assert.equal(w.document.querySelector('.timestamp-marker').getAttribute('onmouseover'), null);
    assert.match(w.document.querySelector('.timestamp-marker').title, /onmouseover/);
    assert.equal(w.document.querySelector('#episode-timestamps-list img'), null);
    assert.match(w.document.querySelector('.episode-timestamp-link').textContent, /<img/);
    dom.window.close();
});

test('favorite AJAX messages and media labels remain text', {skip: !jsdom || !jqueryPath}, () => {
    const dom = new jsdom.JSDOM('<div id="favorites-list"></div>', {url: 'https://example.test/', runScripts: 'outside-only'});
    const w = dom.window;
    w.eval(fs.readFileSync(jqueryPath, 'utf8'));
    w.eval(functionSource('php/pages/profile.php', 'loadFavorites'));
    w.currentSong = null;
    w.findPostById = () => ({list: 'playlist', artist: '<svg onload=alert(1)>', name: '"<img src=x>', postid: 'p'});
    w.$.ajax = options => options.success({status: 'success', favorites: [{postid: 'p" onmouseover="alert(1)'}]});
    w.loadFavorites('user');
    const item = w.document.querySelector('.favorite-item');
    assert.ok(item);
    assert.equal(item.getAttribute('onmouseover'), null);
    assert.match(item.textContent, /<svg/);
    assert.equal(item.querySelector('svg'), null);
    w.$.ajax = options => options.success({status: 'error', message: '<img src=x onerror=alert(1)>'});
    w.loadFavorites('user');
    assert.equal(w.document.querySelector('#favorites-list img'), null);
    assert.match(w.document.querySelector('#favorites-list').textContent, /<img/);
    dom.window.close();
});