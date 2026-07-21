/**
 * DentoGroup Language Switcher
 * PHP handles cookie + redirect after ?lang= — JS only manages UI state.
 */
(function () {
    'use strict';

    var COOKIE_NAME = 'dentogroup_lang';
    var COOKIE_DAYS = 30;
    var SUPPORTED   = ['ka', 'en', 'ru'];

    // ── Cookie helpers ────────────────────────────────────────────────────────
    function setCookie(name, value, days) {
        var expires = new Date(Date.now() + days * 864e5).toUTCString();
        document.cookie = name + '=' + encodeURIComponent(value) +
            '; expires=' + expires + '; path=/; SameSite=Lax';
    }

    function getCookie(name) {
        return document.cookie.split('; ').reduce(function (r, c) {
            var p = c.split('=');
            return p[0] === name ? decodeURIComponent(p[1]) : r;
        }, null);
    }

    // ── Current lang: cookie only (URL cleaned by PHP redirect) ──────────────
    function getCurrentLang() {
        var c = getCookie(COOKIE_NAME);
        if (c && SUPPORTED.indexOf(c) !== -1) return c;
        return 'ka';
    }

    // ── Update active UI state ────────────────────────────────────────────────
    function updateUI(lang) {
        // Both class names — lang-option (PHP) and lang-btn (legacy)
        document.querySelectorAll('[data-lang]').forEach(function (el) {
            var active = el.getAttribute('data-lang') === lang;
            el.classList.toggle('lang-active', active);
            el.classList.toggle('active', active);
            el.setAttribute('aria-current', active ? 'true' : 'false');
        });
        document.documentElement.lang = lang;
    }

    // ── Click: set cookie immediately, let href do the navigation ────────────
    // PHP will: read ?lang=, set cookie, redirect to clean URL
    // JS sets cookie too so back-button doesn't revert
    function init() {
        updateUI(getCurrentLang());

        document.querySelectorAll('[data-lang]').forEach(function (el) {
            el.addEventListener('click', function () {
                var lang = this.getAttribute('data-lang');
                if (lang && SUPPORTED.indexOf(lang) !== -1) {
                    setCookie(COOKIE_NAME, lang, COOKIE_DAYS);
                    updateUI(lang);
                }
                // NO preventDefault — let the <a href="/?lang=.."> navigate normally
                // PHP will then redirect to clean URL
            });
        });

        // Dropdown toggle
        var toggleBtn = document.querySelector('.lang-current');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                var expanded = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', String(!expanded));
                var sw = this.closest('.lang-switcher');
                if (sw) sw.classList.toggle('open', !expanded);
            });
            document.addEventListener('click', function () {
                toggleBtn.setAttribute('aria-expanded', 'false');
                var sw = toggleBtn.closest('.lang-switcher');
                if (sw) sw.classList.remove('open');
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
