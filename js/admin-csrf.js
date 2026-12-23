(function () {
    'use strict';

    var meta = document.querySelector('meta[name="admin-csrf-token"]');
    if (!meta || !meta.content) return;
    var token = meta.content;
    var root = new URL('.', document.baseURI);
    var allowed = [
        'gas.php', 'admin.php', 'new-admin.php',
        'php/structure/adminservices.php', 'php/structure/new-adminservices.php',
        'php/structure/catalog.php', 'php/functions/radio-reorder.php',
        'php/functions/delete.php', 'php/functions/catalog-uncatalog.php',
        'php/functions/submission-edit.php', 'php/functions/submission-delete.php',
        'php/functions/sendemail.php'
    ].map(function (path) { return new URL(path, root).pathname; });
    var gasPath = new URL('php/gas/', root).pathname;

    function isAdminTarget(url) {
        try {
            var target = new URL(url || document.URL, document.baseURI);
            return target.origin === root.origin &&
                (allowed.indexOf(target.pathname) !== -1 ||
                 (target.pathname.indexOf(gasPath) === 0 && /\.php$/.test(target.pathname)));
        } catch (error) {
            return false;
        }
    }

    // Runs before bubbling jQuery handlers, including dynamically added forms.
    // Never add the admin token to forms targeting public or external services.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;
        var submitter = event.submitter;
        var method = (submitter && submitter.getAttribute('formmethod')) || form.method || 'get';
        var action = (submitter && submitter.getAttribute('formaction')) || form.action;
        var field = form.querySelector('input[name="admin_csrf_token"]');
        if (/^(get|head|options)$/i.test(method) || !isAdminTarget(action)) {
            if (field) field.remove();
            return;
        }
        if (!field) {
            field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'admin_csrf_token';
            form.appendChild(field);
        }
        field.value = token;
    }, true);

    // Covers JSON, serialized forms and multipart FormData without changing
    // their payload or overwriting the independent mail_csrf_token.
    if (window.jQuery) {
        window.jQuery.ajaxPrefilter(function (options) {
            if (!/^(get|head|options)$/i.test(options.type || 'GET') && isAdminTarget(options.url)) {
                options.headers = Object.assign({}, options.headers, { 'X-Admin-CSRF-Token': token });
            }
        });
    }
}());