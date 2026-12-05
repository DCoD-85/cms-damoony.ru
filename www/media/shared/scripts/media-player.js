(function () {
    'use strict';

    var POPUP_NAME = 'damoony_media';

    function playerOrigin(url) {
        try {
            return new URL(url).origin;
        } catch (e) {
            return location.origin;
        }
    }

    function openPlayer(url) {
        var existing = null;
        try {
            existing = window.open('', POPUP_NAME);
        } catch (e) {
            existing = null;
        }

        if (existing && !existing.closed) {
            try {
                if (existing.location.href !== 'about:blank') {
                    existing.focus();
                    existing.postMessage({ type: 'media:play' }, playerOrigin(url));
                    return;
                }
            } catch (e) {
                existing.focus();
                existing.postMessage({ type: 'media:play' }, playerOrigin(url));
                return;
            }
        }

        var target = url + (url.indexOf('?') === -1 ? '?' : '&') + 'autoplay=1';
        window.open(target, POPUP_NAME, 'popup=yes,width=460,height=280');
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-media-player]');
        if (!button) {
            return;
        }
        event.preventDefault();
        openPlayer(button.getAttribute('data-media-player') || '');
    });

    var audio = document.getElementById('media-audio');
    if (!audio) {
        return;
    }

    function allowed(origin) {
        var host = location.hostname.replace(/^media\./, '');
        if (origin === location.origin) {
            return true;
        }
        try {
            var parsed = new URL(origin);
            return parsed.hostname === host || parsed.hostname.endsWith('.' + host);
        } catch (e) {
            return false;
        }
    }

    window.addEventListener('message', function (event) {
        if (!allowed(event.origin) || !event.data || typeof event.data !== 'object') {
            return;
        }
        if (event.data.type === 'media:play') {
            audio.play().catch(function () {});
        } else if (event.data.type === 'media:pause') {
            audio.pause();
        }
    });

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-media-src]');
        if (!button) {
            return;
        }
        audio.src = button.getAttribute('data-media-src') || '';
        audio.play().catch(function () {});
    });

    if (audio.getAttribute('data-autoplay') === '1') {
        audio.play().catch(function () {});
    }
})();
