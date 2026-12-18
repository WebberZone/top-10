(function () {
    if ('undefined' === typeof ajax_tptn_tracker) {
        return;
    }

    var tracker = ajax_tptn_tracker;
    var tracked = false;
    var dwellElapsed = 0;
    var dwellStartedAt = null;
    var dwellTimer = null;
    var interactionEvents = ['pointerdown', 'touchstart', 'keydown', 'wheel'];
    var interactionsListening = false;
    var visibilityListening = false;
    var pagehideListening = false;
    var prerenderListening = false;

    function getReadDepthContent() {
        var selector = 'string' === typeof tracker.read_depth_selector && tracker.read_depth_selector.trim() ? tracker.read_depth_selector : '.wp-block-post-content, .entry-content';
        try {
            var matches = document.querySelectorAll(selector);
            if (1 === matches.length) {
                return matches[0];
            }
            if (0 === matches.length && selector !== '.wp-block-post-content, .entry-content') {
                matches = document.querySelectorAll('.wp-block-post-content, .entry-content');
                return 1 === matches.length ? matches[0] : null;
            }
        } catch (error) {
            try {
                var fallback = document.querySelectorAll('.wp-block-post-content, .entry-content');
                return 1 === fallback.length ? fallback[0] : null;
            } catch (ignored) {
                return null;
            }
        }
        return null;
    }

    function createReadDepthEventId() {
        if (!window.crypto || !window.crypto.getRandomValues) {
            return '';
        }
        var bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        return Array.prototype.map.call(bytes, function (byte) {
            return byte.toString(16).padStart(2, '0');
        }).join('');
    }

    function getReferrerHost() {
        if (!tracker.track_referrers || !document.referrer) {
            return '';
        }

        try {
            var referrer = new URL(document.referrer);
            var scheme = referrer.protocol.toLowerCase().replace(/:$/, '');
            var host = referrer.hostname.toLowerCase().replace(/\.$/, '').replace(/^www\./, '');
            if (!host || !/^(https?|android-app|ios-app)$/.test(scheme)) {
                return '';
            }

            return scheme + '://' + host;
        } catch (error) {
            return '';
        }
    }

    function send(id, context, readDepth) {
        var params = new URLSearchParams({
            action: 'tptn_tracker',
            top_ten_id: id,
            top_ten_blog_id: tracker.top_ten_blog_id,
            activate_counter: tracker.activate_counter,
            top_ten_debug: tracker.top_ten_debug
        });

        if (context) {
            params.append('top_ten_sitewide_context', context);
        }

        if (tracker.top_ten_site_token) {
            params.append('top_ten_site_token', tracker.top_ten_site_token);
        }

        if (readDepth) {
            if (readDepth.eventId) {
                params.append('event_id', readDepth.eventId);
            }
            params.append('read_depth_measurable', readDepth.measurable ? '1' : '0');
        }

        var referrerHost = getReferrerHost();
        if (referrerHost) {
            params.append('top_ten_referrer_host', referrerHost);
        }

        var url = tracker.ajax_url;
        if ('query_based' === tracker.tracker_type) {
            url += (url.includes('?') ? '&' : '?') + params;
        }

        // Keep URLSearchParams as the beacon body so WordPress parses the payload as form data.
        var dispatched = false;
        if ('1' === tracker.top_ten_debug || !navigator.sendBeacon || !navigator.sendBeacon(url, params)) {
            fetch(url, { method: 'POST', body: params, keepalive: true }).catch(function () {});
            dispatched = true;
        } else {
            dispatched = true;
        }

        if (readDepth && readDepth.measurable && dispatched) {
            window.setTimeout(function () {
                document.dispatchEvent(new CustomEvent('tptn:view-accepted', {
                    detail: {
                        eventId: readDepth.eventId,
                        postId: id,
                        blogId: tracker.top_ten_blog_id,
                        endpoint: tracker.read_depth_endpoint
                    }
                }));
            }, 0);
        }
    }

    function removeInteractionListeners() {
        if (!interactionsListening) {
            return;
        }

        interactionEvents.forEach(function (eventName) {
            document.removeEventListener(eventName, onInteraction);
        });
        interactionsListening = false;
    }

    function clearDwellTimer() {
        if (null !== dwellTimer) {
            clearTimeout(dwellTimer);
            dwellTimer = null;
        }
    }

    function removePendingListeners() {
        removeInteractionListeners();
        clearDwellTimer();

        if (visibilityListening) {
            document.removeEventListener('visibilitychange', onVisibilityChange);
            visibilityListening = false;
        }
        if (pagehideListening) {
            window.removeEventListener('pagehide', onPageHide);
            pagehideListening = false;
        }
        if (prerenderListening) {
            document.removeEventListener('prerenderingchange', onPrerenderingChange);
            prerenderListening = false;
        }
    }

    function track() {
        if (tracked) {
            return;
        }

        tracked = true;
        removePendingListeners();

        var readDepth = null;
        if (true === tracker.read_depth_enabled || '1' === tracker.read_depth_enabled) {
            var eventId = createReadDepthEventId();
            var measurable = tracker.top_ten_id > 0 && tracker.read_depth_endpoint && getReadDepthContent();
            readDepth = { eventId: eventId, measurable: !!(measurable && eventId) };
        }

        if (tracker.top_ten_id > 0) {
            send(tracker.top_ten_id, '', readDepth);
        }
        if (tracker.top_ten_sitewide_context) {
            send(0, tracker.top_ten_sitewide_context);
        }
    }

    function scheduleDwell() {
        clearDwellTimer();
        dwellStartedAt = Date.now();

        var dwellTime = Math.min(60, Math.max(0, Number(tracker.engagement_dwell_time) || 0)) * 1000;
        var remaining = dwellTime - dwellElapsed;
        if (remaining <= 0) {
            track();
            return;
        }

        dwellTimer = setTimeout(function () {
            dwellElapsed += Date.now() - dwellStartedAt;
            dwellStartedAt = null;
            dwellTimer = null;
            if (dwellElapsed >= dwellTime) {
                track();
            } else {
                scheduleDwell();
            }
        }, remaining);
    }

    function onInteraction(event) {
        if (event && true === event.isTrusted && 'visible' === document.visibilityState) {
            track();
        }
    }

    function addInteractionListeners() {
        if (interactionsListening) {
            return;
        }

        interactionEvents.forEach(function (eventName) {
            document.addEventListener(eventName, onInteraction, { passive: true });
        });
        interactionsListening = true;
    }

    function onVisibilityChange() {
        if ('hidden' === document.visibilityState) {
            if (null !== dwellStartedAt) {
                dwellElapsed += Date.now() - dwellStartedAt;
                dwellStartedAt = null;
            }
            clearDwellTimer();
            removeInteractionListeners();
        } else if (!tracked && !document.prerendering) {
            addInteractionListeners();
            scheduleDwell();
        }
    }

    function onPageHide() {
        if (null !== dwellStartedAt) {
            dwellElapsed += Date.now() - dwellStartedAt;
            dwellStartedAt = null;
        }
        removePendingListeners();
    }

    function onPrerenderingChange() {
        if (prerenderListening) {
            document.removeEventListener('prerenderingchange', onPrerenderingChange);
            prerenderListening = false;
        }
        start();
    }

    function startEngagementTracking() {
        if (true === navigator.webdriver) {
            return;
        }
        if (document.prerendering) {
            if (!prerenderListening) {
                document.addEventListener('prerenderingchange', onPrerenderingChange);
                prerenderListening = true;
            }
            return;
        }
        if ('hidden' === document.visibilityState) {
            if (!visibilityListening) {
                document.addEventListener('visibilitychange', onVisibilityChange);
                visibilityListening = true;
            }
            if (!pagehideListening) {
                window.addEventListener('pagehide', onPageHide);
                pagehideListening = true;
            }
            return;
        }

        if (visibilityListening) {
            document.removeEventListener('visibilitychange', onVisibilityChange);
            visibilityListening = false;
        }
        addInteractionListeners();
        if (!visibilityListening) {
            document.addEventListener('visibilitychange', onVisibilityChange);
            visibilityListening = true;
        }
        if (!pagehideListening) {
            window.addEventListener('pagehide', onPageHide);
            pagehideListening = true;
        }
        scheduleDwell();
    }

    function start() {
        if (tracked) {
            return;
        }
        if (tracker.track_engagement) {
            startEngagementTracking();
            return;
        }
        if (document.prerendering) {
            if (!prerenderListening) {
                document.addEventListener('prerenderingchange', onPrerenderingChange, { once: true });
                prerenderListening = true;
            }
            return;
        }
        if ('hidden' === document.visibilityState) {
            document.addEventListener('visibilitychange', start, { once: true });
            return;
        }

        track();
    }

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            tracked = false;
            dwellElapsed = 0;
            dwellStartedAt = null;
            removePendingListeners();
            start();
        }
    });

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
