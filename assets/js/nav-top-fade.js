/**
 * Viewport Top-Edge Mask Fade under Floating Menu Bar
 * Applies CSS mask-image transparency directly to scrolling UI elements
 * (cards, headings, filters, content blocks) as they pass beneath .premium-nav,
 * without painting any white/colored bar over the background.
 */
(function () {
    const TARGET_SELECTOR = [
        '.hero-blue-container',
        '#what-we-do .bento-card',
        '#what-we-do .bento-center',
        '#our-works .section-header',
        '#our-works .timeline-wrapper',
        '#rlabzStatsSection .rlabz-stats-container',
        '#aboutUsSection .rlabz-intro-header',
        '#aboutUsSection .rlabz-branches-viewport-wrap',
        '#client_form_section .client_form_left',
        '#client_form_section .client_form_phone_mockup',
        '#client_form_section .client_form_marquee_outer',
        '#rlabzGallerySection .rlabz-gallery-header',
        '#rlabzGallerySection .rlabz-gallery-static-grid',
        '#contactSection .contact-header-center',
        '#contactSection .contact-wrapper',
        'footer .footer-cta',
        'footer .footer-grid',
        'footer .footer-bottom',
        '.projects-back-bar',
        '.projects-hero',
        '.projects-filter-bar',
        '.project-card',
        '.projects-pagination',
        '.internships-back-bar',
        '.internships-hero',
        '.internships-filter-bar',
        '.internships-section-header',
        '.internship-card',
        '.internships-current-empty-banner',
        '.pd-hero-banner',
        '.pd-nav-bar',
        '.pd-card',
        '.pd-footer-nav',
        '.id-header-card',
        '.id-card'
    ].join(', ');

    let rafId = 0;

    function clearMask(el) {
        if (el.dataset.navFadeActive) {
            el.style.webkitMaskImage = '';
            el.style.maskImage = '';
            delete el.dataset.navFadeActive;
        }
    }

    function getNavBounds() {
        const pill = document.querySelector('.premium-nav .nav-links-container');
        const pillStyle = pill ? window.getComputedStyle(pill) : null;
        if (pill && pillStyle && pillStyle.display !== 'none') {
            const r = pill.getBoundingClientRect();
            if (r.height > 0) {
                return { top: Math.max(0, r.top), bottom: r.bottom + 2 };
            }
        }
        const content = document.querySelector('.premium-nav .nav-content') || document.querySelector('.premium-nav');
        if (content) {
            const r = content.getBoundingClientRect();
            if (r.height > 0) {
                return { top: Math.max(0, r.top), bottom: Math.min(r.bottom, 64) };
            }
        }
        const isMobile = window.innerWidth <= 768;
        return { top: 8, bottom: isMobile ? 54 : 62 };
    }

    function updateMasks() {
        rafId = 0;

        const bounds = getNavBounds();
        const maxZoneEnd = Math.round(bounds.bottom); // Start fading right at navbar bottom edge
        const fadeZero = Math.round(bounds.top);      // Reach 0% opacity behind top edge of navbar
        const scrollFactor = Math.min(1, Math.max(0, window.scrollY / 24));
        const zoneEnd = fadeZero + (maxZoneEnd - fadeZero) * scrollFactor;

        const elements = document.querySelectorAll(TARGET_SELECTOR);
        for (let i = 0; i < elements.length; i++) {
            const el = elements[i];
            if (scrollFactor === 0) {
                clearMask(el);
                delete el.dataset.navFadeVal;
                continue;
            }

            const rect = el.getBoundingClientRect();

            if (rect.width === 0 || rect.height === 0) {
                clearMask(el);
                delete el.dataset.navFadeVal;
                continue;
            }

            if (rect.top < zoneEnd && rect.bottom > 0) {
                const startPx = Math.max(0, Math.round(fadeZero - rect.top));
                const endPx = Math.max(startPx + 1, Math.round(zoneEnd - rect.top));
                const maskVal = `linear-gradient(to bottom, transparent ${startPx}px, #000 ${endPx}px)`;

                if (el.dataset.navFadeVal !== maskVal) {
                    el.style.webkitMaskImage = maskVal;
                    el.style.maskImage = maskVal;
                    el.dataset.navFadeActive = '1';
                    el.dataset.navFadeVal = maskVal;
                }
            } else if (el.dataset.navFadeActive) {
                clearMask(el);
                delete el.dataset.navFadeVal;
            }
        }
    }

    function scheduleUpdate() {
        if (!rafId) {
            rafId = requestAnimationFrame(updateMasks);
        }
    }

    function init() {
        updateMasks();
        window.addEventListener('scroll', scheduleUpdate, { passive: true });
        window.addEventListener('resize', scheduleUpdate, { passive: true });

        // Also re-sync shortly after dynamic cards/images render
        if (typeof MutationObserver !== 'undefined') {
            let mutTimer = null;
            const observer = new MutationObserver(() => {
                clearTimeout(mutTimer);
                mutTimer = setTimeout(scheduleUpdate, 60);
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
