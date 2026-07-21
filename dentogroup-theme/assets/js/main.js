/**
 * DentoGroup Main JS
 * @package DentoGroup
 */
(function () {
    'use strict';

    // =============================================
    // DOM Ready
    // =============================================
    document.addEventListener('DOMContentLoaded', function () {
    initLangDropdown();
        initHeader();
        initMobileMenu();
        initBookingForm();
        initBackToTop();
        initSmoothScroll();
        initScrollAnimations();
    });

    // =============================================
    // HEADER: Sticky + scroll effects
    // =============================================
    function initHeader() {
        var header = document.getElementById('site-header');
        if (!header) return;

        function onScroll() {
            if (window.scrollY > 60) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // =============================================
    // MOBILE MENU
    // =============================================
    function initMobileMenu() {
        var btn = document.getElementById('hamburger-btn');
        var menu = document.getElementById('mobile-menu');
        if (!btn || !menu) return;

        var isOpen = false;

        function toggleMenu() {
            isOpen = !isOpen;
            btn.classList.toggle('is-active', isOpen);
            menu.classList.toggle('is-open', isOpen);
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            menu.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            document.body.style.overflow = isOpen ? 'hidden' : '';
        }

        btn.addEventListener('click', toggleMenu);

        // Close on link click
        var links = menu.querySelectorAll('a');
        links.forEach(function (link) {
            link.addEventListener('click', function () {
                if (isOpen) toggleMenu();
            });
        });

        // Close on outside click
        document.addEventListener('click', function (e) {
            if (isOpen && !menu.contains(e.target) && !btn.contains(e.target)) {
                toggleMenu();
            }
        });

        // Close on Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isOpen) toggleMenu();
        });

        // Close on resize to desktop
        var mq = window.matchMedia('(min-width: 1025px)');
        mq.addEventListener('change', function (e) {
            if (e.matches && isOpen) toggleMenu();
        });
    }

    // =============================================
    // BOOKING FORM (AJAX)
    // =============================================
    function initBookingForm() {
        var form = document.getElementById('dentogroup-booking-form');
        if (!form) return;

        var submitBtn = document.getElementById('booking-submit');
        var statusEl  = document.getElementById('booking-status');
        var btnText   = submitBtn ? submitBtn.querySelector('.btn-text') : null;
        var btnLoad   = submitBtn ? submitBtn.querySelector('.btn-loading') : null;

        function setLoading(loading) {
            if (!submitBtn) return;
            submitBtn.disabled = loading;
            if (btnText) btnText.hidden = loading;
            if (btnLoad) btnLoad.hidden = !loading;
        }

        function showStatus(message, type) {
            if (!statusEl) return;
            statusEl.textContent = message;
            statusEl.className = 'booking-status ' + type;
            statusEl.hidden = false;
            statusEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

            if (type === 'success') {
                setTimeout(function () {
                    statusEl.hidden = true;
                }, 5000);
            }
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            // Basic validation
            var fname = form.querySelector('[name="fname"]');
            var phone = form.querySelector('[name="phone"]');
            var consent = form.querySelector('[name="consent"]');

            if (!fname || !fname.value.trim()) {
                fname && fname.focus();
                showStatus(window.dentacareData && window.dentacareData.strings.bookingError || 'Please fill required fields', 'error');
                return;
            }

            if (!phone || !phone.value.trim()) {
                phone && phone.focus();
                showStatus(window.dentacareData && window.dentacareData.strings.bookingError || 'Please fill required fields', 'error');
                return;
            }

            if (consent && !consent.checked) {
                showStatus('Please accept the privacy policy', 'error');
                return;
            }

            // Collect form data
            var data = new FormData(form);
            data.append('action', 'dentogroup_booking');
            data.append('nonce', document.querySelector('[name="_booking_nonce"]') ? document.querySelector('[name="_booking_nonce"]').value : '');
            data.append('name', (fname.value.trim() + ' ' + (form.querySelector('[name="lname"]') ? form.querySelector('[name="lname"]').value.trim() : '')).trim());

            var ajaxUrl = window.dentacareData ? window.dentacareData.ajaxUrl : '/wp-admin/admin-ajax.php';

            setLoading(true);
            if (statusEl) statusEl.hidden = true;

            fetch(ajaxUrl, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (response) {
                    if (response.success) {
                        showStatus(response.data.message, 'success');
                        form.reset();
                    } else {
                        showStatus(response.data.message || 'An error occurred. Please try again.', 'error');
                    }
                })
                .catch(function () {
                    showStatus('Network error. Please try again.', 'error');
                })
                .finally(function () {
                    setLoading(false);
                });
        });
    }

    // =============================================
    // BACK TO TOP
    // =============================================
    function initBackToTop() {
        var btn = document.getElementById('back-to-top');
        if (!btn) return;

        window.addEventListener('scroll', function () {
            btn.hidden = window.scrollY < 400;
        }, { passive: true });

        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // =============================================
    // SMOOTH SCROLL (for anchor links)
    // =============================================
    function initSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
            anchor.addEventListener('click', function (e) {
                var target = this.getAttribute('href');
                if (!target || target === '#') return;

                var el = document.querySelector(target);
                if (!el) return;

                e.preventDefault();
                var headerH = document.getElementById('site-header') ? document.getElementById('site-header').offsetHeight : 70;
                var offset = el.getBoundingClientRect().top + window.scrollY - headerH - 16;
                window.scrollTo({ top: offset, behavior: 'smooth' });
            });
        });
    }

    // =============================================
    // SCROLL ANIMATIONS (Intersection Observer)
    // =============================================
    function initScrollAnimations() {
        if (!('IntersectionObserver' in window)) return;

        var targets = document.querySelectorAll('.service-card, .doctor-card, .testimonial-card, .about-feature-item, .stat-item');

        targets.forEach(function (el, i) {
            el.style.opacity = '0';
            el.style.transform = 'translateY(24px)';
            el.style.transition = 'opacity 0.5s ease ' + (i * 0.07) + 's, transform 0.5s ease ' + (i * 0.07) + 's';
        });

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

        targets.forEach(function (el) {
            observer.observe(el);
        });
    }

    // ── Language Dropdown ──────────────────────────────────────────────────
    function initLangDropdown() {
        var switcher = document.querySelector('.lang-switcher');
        var btn      = switcher ? switcher.querySelector('.lang-current') : null;
        if(!switcher || !btn) return;

        btn.addEventListener('click', function(e){
            e.stopPropagation();
            switcher.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', switcher.classList.contains('is-open'));
        });

        // Close on outside click
        document.addEventListener('click', function(){
            switcher.classList.remove('is-open');
            btn.setAttribute('aria-expanded','false');
        });

        // Close on Escape
        document.addEventListener('keydown', function(e){
            if(e.key==='Escape') {
                switcher.classList.remove('is-open');
                btn.setAttribute('aria-expanded','false');
            }
        });
    }

})();
