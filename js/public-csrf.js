(function () {
    'use strict';
    var meta = document.querySelector('meta[name="public-csrf-token"]');
    if (!meta || !meta.content) throw new Error('Public security token missing. Reload the page.');
    var root = new URL('.', document.baseURI);
    var allowed = [
        'user-login.php', 'user-login-g.php', 'user-registration.php', 'user-logout.php',
        'favorites-add.php', 'favorites-delete.php', 'profile-edit.php',
        'profile-picture-change.php', 'profile-password-reset.php',
        'subscription-submit.php', 'submission-submit.php', 'radio-countplays.php'
    ].map(function (name) { return new URL('php/functions/' + name, root).pathname; });
    function target(url, method) {
        try {
            var parsed = new URL(url || document.URL, document.baseURI);
            return !/^(GET|HEAD|OPTIONS)$/i.test(method || 'GET') &&
                parsed.origin === root.origin && allowed.indexOf(parsed.pathname) !== -1;
        } catch (error) { return false; }
    }
    window.PublicCsrf = {
        setToken: function (token) {
            if (!/^[0-9a-f]{64}$/.test(token)) throw new Error('Invalid public security token. Reload the page.');
            meta.content = token;
        }
    };
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;
        var submitter = event.submitter;
        var method = (submitter && submitter.getAttribute('formmethod')) || form.method || 'get';
        var action = (submitter && submitter.getAttribute('formaction')) || form.action;
        var field = form.querySelector('input[name="csrf_token"]');
        if (!target(action, method)) {
            if (field) field.remove();
            return;
        }
        if (!field) {
            field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'csrf_token';
            field.setAttribute('data-public-csrf', 'true');
            form.appendChild(field);
        }
        field.value = meta.content;
    }, true);
    if (window.jQuery) {
        window.jQuery.ajaxPrefilter(function (options) {
            if (target(options.url, options.type)) {
                options.headers = Object.assign({}, options.headers, { 'X-CSRF-Token': meta.content });
            }
        });
    }
    if (window.fetch) {
        var originalFetch = window.fetch;
        window.fetch = function (input, init) {
            var url = typeof input === 'string' || input instanceof URL ? input : input.url;
            var method = (init && init.method) || (input && input.method) || 'GET';
            if (!target(url, method)) return originalFetch.apply(this, arguments);
            var options = Object.assign({}, init);
            var headers = new Headers((init && init.headers) || (input && input.headers) || undefined);
            headers.set('X-CSRF-Token', meta.content);
            options.headers = headers;
            return originalFetch.call(this, input, options);
        };
    }
}());