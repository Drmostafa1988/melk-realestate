(function () {
    'use strict';

    var cfg = window.__MELK_TRACKER__ || {};
    if (!cfg.enabled || !cfg.endpoint) {
        return;
    }

    var csrfToken = function () {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    };

    var randomId = function (prefix) {
        return prefix + '_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
    };

    var getVisitorId = function () {
        try {
            var v = localStorage.getItem('melk_vid');
            if (!v) {
                v = randomId('v');
                localStorage.setItem('melk_vid', v);
            }
            return v;
        } catch (e) {
            return randomId('v');
        }
    };

    var getSessionId = function () {
        try {
            var s = sessionStorage.getItem('melk_sid');
            if (!s) {
                s = randomId('s');
                sessionStorage.setItem('melk_sid', s);
            }
            return s;
        } catch (e) {
            return randomId('s');
        }
    };

    var detectDevice = function () {
        var w = window.innerWidth || 1280;
        if (w < 640) return 'mobile';
        if (w < 1024) return 'tablet';
        return 'desktop';
    };

    var getReferrerHost = function () {
        try {
            if (!document.referrer) return '';
            var u = new URL(document.referrer);
            return u.hostname === window.location.hostname ? '' : u.hostname;
        } catch (e) {
            return '';
        }
    };

    var getUtm = function (k) {
        try {
            var p = new URLSearchParams(window.location.search).get(k);
            if (p) return p;
            return sessionStorage.getItem('melk_' + k) || '';
        } catch (e) {
            return '';
        }
    };

    var visitorId = getVisitorId();
    var sessionId = getSessionId();
    var deviceType = detectDevice();
    var refHost = getReferrerHost();
    var locale = cfg.locale || 'ar';
    var currentPath = window.location.pathname || '/';

    var sendEvent = function (eventName, extra) {
        extra = extra || {};
        var payload = {
            visitor_id: visitorId,
            session_id: sessionId,
            event_name: eventName,
            page_path: currentPath,
            locale: locale,
            device_type: deviceType,
            referrer_host: refHost,
            target_label: extra.target_label || null,
            scroll_depth: typeof extra.scroll_depth === 'number' ? extra.scroll_depth : null,
            utm_source: getUtm('utm_source'),
            utm_medium: getUtm('utm_medium'),
            utm_campaign: getUtm('utm_campaign'),
            utm_content: getUtm('utm_content'),
            utm_term: getUtm('utm_term')
        };

        try {
            fetch(cfg.endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            }).catch(function () {});
        } catch (e) {}
    };

    window.melkTrack = sendEvent;

    // 1. Page View on Load
    sendEvent('page_view');

    // 2. Scroll Depth Milestones (25%, 50%, 75%, 90%)
    var reachedDepths = {};
    var scrollTick = false;
    var checkScroll = function () {
        var scrollTop = window.pageYOffset || document.documentElement.scrollTop || 0;
        var docH = document.documentElement.scrollHeight - window.innerHeight;
        if (docH <= 120) return;
        var pct = Math.min(100, Math.round((scrollTop / docH) * 100));
        [25, 50, 75, 90].forEach(function (m) {
            if (pct >= m && !reachedDepths[m]) {
                reachedDepths[m] = true;
                sendEvent('scroll_milestone', { target_label: m + '%', scroll_depth: m });
            }
        });
    };

    window.addEventListener('scroll', function () {
        if (!scrollTick) {
            window.requestAnimationFrame(function () {
                checkScroll();
                scrollTick = false;
            });
            scrollTick = true;
        }
    }, { passive: true });

    // 3. Homepage Section Visibility Tracking (Exact Section Reach Heatmap!)
    if ('IntersectionObserver' in window) {
        var seenSections = {};
        var sections = document.querySelectorAll('section[id], section[data-melk-section]');
        if (sections.length) {
            var secObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    var el = entry.target;
                    var secKey = el.getAttribute('data-melk-section') || el.getAttribute('id') || '';
                    if (secKey && !seenSections[secKey]) {
                        seenSections[secKey] = true;
                        sendEvent('section_view', { target_label: secKey });
                        if (secKey === 'register-interest') {
                            sendEvent('form_view', { target_label: 'register-interest' });
                        }
                        secObserver.unobserve(el);
                    }
                });
            }, { threshold: 0.25 });

            sections.forEach(function (s) { secObserver.observe(s); });
        }
    }

    // 4. Interaction Tracking (WhatsApp, Phone, CTAs, Video Plays, Calculator, Form Start)
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a, button');
        if (!link) return;

        var href = link.getAttribute('href') || '';
        if (href.indexOf('wa.me') !== -1 || link.hasAttribute('data-melk-track-wa')) {
            sendEvent('whatsapp_click', { target_label: link.getAttribute('data-melk-track-wa') || 'whatsapp' });
            return;
        }
        if (href.indexOf('tel:') === 0) {
            sendEvent('phone_click', { target_label: 'phone_link' });
            return;
        }
        if (href.indexOf('/brochure') !== -1) {
            sendEvent('brochure_download', { target_label: href });
            return;
        }
        if (link.hasAttribute('data-melk-track-cta')) {
            sendEvent('cta_click', { target_label: link.getAttribute('data-melk-track-cta') });
        }
    }, true);

    window.addEventListener('open-lead-modal', function (ev) {
        var src = (ev.detail && ev.detail.source) ? ev.detail.source : 'popup';
        sendEvent('form_view', { target_label: src });
    });

    window.addEventListener('open-video-modal', function (ev) {
        var title = (ev.detail && ev.detail.title) ? ev.detail.title : 'video';
        sendEvent('video_play', { target_label: String(title).slice(0, 100) });
    });

    var calcTracked = false;
    document.addEventListener('input', function (e) {
        if (!calcTracked && e.target && e.target.classList && e.target.classList.contains('melk-range')) {
            calcTracked = true;
            sendEvent('calculator_used', { target_label: 'savings_slider' });
        }
    }, true);

    var formStartTracked = false;
    document.addEventListener('focusin', function (e) {
        if (formStartTracked) return;
        var el = e.target;
        if (el && (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') && el.closest('form')) {
            if (el.getAttribute('name') !== 'website_url') {
                formStartTracked = true;
                sendEvent('form_start', { target_label: currentPath });
            }
        }
    }, true);
})();
