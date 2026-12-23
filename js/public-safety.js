/* Shared output handling for public media and profile views. */
var PublicSafety = (function() {
    function safeUrl(value) {
        if (typeof value !== 'string' || !value.trim() || /[\u0000-\u001f\u007f]/.test(value)) return '';
        try {
            var url = new URL(value.trim(), window.location.href);
            return url.protocol === 'http:' || url.protocol === 'https:' ? url.href : '';
        } catch (e) {
            return '';
        }
    }

    function image(value, alt, className) {
        var img = document.createElement('img');
        var src = safeUrl(value);
        if (src) img.src = src;
        img.alt = alt == null ? '' : String(alt);
        if (className) img.className = className;
        return img;
    }

    function livestreamFrame(markup) {
        if (typeof markup !== 'string') return null;
        var template = document.createElement('template');
        template.innerHTML = markup;
        var source = template.content.querySelector('iframe[src]');
        if (!source) return null;
        var src = safeUrl(source.getAttribute('src'));
        if (!src) return null;
        var url = new URL(src);
        if (url.protocol !== 'https:') return null;
        var host = url.hostname.toLowerCase();
        var allowed = ((host === 'www.youtube.com' || host === 'www.youtube-nocookie.com' || host === 'youtube.com' || host === 'youtube-nocookie.com') && url.pathname.indexOf('/embed/') === 0) ||
            (host === 'player.vimeo.com' && url.pathname.indexOf('/video/') === 0) ||
            (host === 'player.twitch.tv' && url.pathname === '/') ||
            (host === 'www.facebook.com' && url.pathname === '/plugins/video.php');
        if (!allowed) return null;
        var frame = document.createElement('iframe');
        frame.src = url.href;
        frame.width = /^\d{1,4}$/.test(source.getAttribute('width') || '') ? source.getAttribute('width') : '560';
        frame.height = /^\d{1,4}$/.test(source.getAttribute('height') || '') ? source.getAttribute('height') : '315';
        frame.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups allow-forms');
        frame.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen');
        frame.setAttribute('allowfullscreen', '');
        frame.title = 'Live stream';
        return frame;
    }

    return { safeUrl: safeUrl, image: image, livestreamFrame: livestreamFrame };
}());