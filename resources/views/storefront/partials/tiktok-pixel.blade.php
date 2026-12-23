@php
    $tiktokStore = $store ?? null;
    $tiktokPixelId = $tiktokStore?->allowsTikTokPixel() ? trim((string) $tiktokStore->tiktok_pixel_id) : '';
@endphp

@if($tiktokPixelId !== '')
    <script>
        !function (w, d, t) {
            w.TiktokAnalyticsObject = t;
            var ttq = w[t] = w[t] || [];
            ttq.methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie'];
            ttq.setAndDefer = function (target, method) {
                target[method] = function () {
                    target.push([method].concat(Array.prototype.slice.call(arguments, 0)));
                };
            };
            for (var i = 0; i < ttq.methods.length; i++) ttq.setAndDefer(ttq, ttq.methods[i]);
            ttq.instance = function (id) {
                var instance = ttq._i[id] || [];
                for (var j = 0; j < ttq.methods.length; j++) ttq.setAndDefer(instance, ttq.methods[j]);
                return instance;
            };
            ttq.load = function (id, options) {
                var script = d.createElement('script');
                script.async = true;
                script.src = 'https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + encodeURIComponent(id) + '&lib=' + t;
                var first = d.getElementsByTagName('script')[0];
                first.parentNode.insertBefore(script, first);
                ttq._i = ttq._i || {};
                ttq._i[id] = [];
                ttq._i[id]._i = id;
                ttq._i[id]._o = options || {};
            };
            ttq.load(@js($tiktokPixelId));
            ttq.page();
        }(window, document, 'ttq');

        window.vendlyTikTokTrack = function (eventName, payload) {
            if (! eventName || ! window.ttq || typeof window.ttq.track !== 'function') {
                return;
            }

            try {
                window.ttq.track(eventName, payload || {});
            } catch (error) {
                if (window.console && typeof window.console.warn === 'function') {
                    window.console.warn('TikTok Pixel event failed', error);
                }
            }
        };
    </script>
@endif
