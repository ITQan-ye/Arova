/**
 * AROVA — Luxury Brand Entrance & Scroll Reveal Animations
 * Smooth, hardware-accelerated animations using IntersectionObserver.
 */

(function () {
    'use strict';

    // Respect reduced-motion preferences
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) return;

    function initPageAnimations() {
        // 1. Hero Entrance Animations on Load
        const heroSection = document.querySelector('.hero-section');
        if (heroSection) {
            const heroElements = heroSection.querySelectorAll('.hero-badge, .hero-title, .hero-subtitle, .hero-buttons, .hero-slider-dots');
            heroElements.forEach((el, idx) => {
                el.classList.add('animate-reveal');
                el.style.animationDelay = (idx * 0.12 + 0.1) + 's';
            });
        }

        // 2. Target Selectors for Scroll Reveal
        const revealSelectors = [
            '.section-header',
            '.category-block',
            '.catalog-card',
            '.step-card',
            '.about-card',
            '.stat-box',
            '.empty-state',
            '.filter-toolbar',
            '.category-nav-pills'
        ];

        const elementsToReveal = document.querySelectorAll(revealSelectors.join(', '));

        if (!('IntersectionObserver' in window)) {
            // Fallback for browsers without IntersectionObserver
            elementsToReveal.forEach(el => el.classList.add('is-revealed'));
            return;
        }

        const observerOptions = {
            root: null,
            rootMargin: '0px 0px -40px 0px',
            threshold: 0.12
        };

        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;

                    // Staggering within same parent grid
                    const parentGrid = el.closest('.card-grid, .design-cards-track, .stats-grid');
                    if (parentGrid) {
                        const siblings = Array.from(parentGrid.children);
                        const index = siblings.indexOf(el);
                        const stagger = Math.min((index % 4) * 0.08, 0.32);
                        el.style.transitionDelay = stagger + 's';
                    }

                    el.classList.add('is-revealed');
                    observer.unobserve(el);
                }
            });
        }, observerOptions);

        elementsToReveal.forEach(el => {
            el.classList.add('scroll-reveal-item');
            revealObserver.observe(el);
        });
    }

    // Run on load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPageAnimations);
    } else {
        initPageAnimations();
    }
})();

