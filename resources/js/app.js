import './bootstrap';
import Alpine from 'alpinejs';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

window.Alpine = Alpine;
window.gsap = gsap;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isTouchDevice = window.matchMedia('(pointer: coarse)').matches || 'ontouchstart' in window;

    // Lenis smooth scroll on non-editor marketing/wizard pages
    if (!prefersReducedMotion && !document.body.dataset.noLenis) {
        const lenis = new Lenis({
            duration: 1.1,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smoothWheel: true,
        });

        lenis.on('scroll', ScrollTrigger.update);

        gsap.ticker.add((time) => {
            lenis.raf(time * 1000);
        });
        gsap.ticker.lagSmoothing(0);
    }

    // GSAP animations
    if (!prefersReducedMotion) {
        // Hero entrance
        const heroEls = document.querySelectorAll('[data-hero-reveal]');
        if (heroEls.length) {
            gsap.from(heroEls, {
                y: 28,
                opacity: 0,
                duration: 0.8,
                stagger: 0.1,
                ease: 'power3.out',
                clearProps: 'transform',
            });
        }

        // Scroll-triggered reveals
        document.querySelectorAll('[data-reveal]').forEach((el) => {
            gsap.from(el, {
                y: 26,
                opacity: 0,
                duration: 0.7,
                ease: 'power2.out',
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: el,
                    start: 'top 86%',
                    once: true,
                },
            });
        });

        // Stagger groups
        document.querySelectorAll('[data-stagger-group]').forEach((group) => {
            const items = group.querySelectorAll('[data-stagger-item]');
            if (!items.length) return;
            gsap.from(items, {
                y: 24,
                opacity: 0,
                duration: 0.65,
                stagger: 0.1,
                ease: 'power2.out',
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: group,
                    start: 'top 84%',
                    once: true,
                },
            });
        });

        // Magnetic buttons on desktop
        if (!isTouchDevice) {
            document.querySelectorAll('[data-magnetic]').forEach((btn) => {
                btn.addEventListener('mousemove', (e) => {
                    const rect = btn.getBoundingClientRect();
                    const x = (e.clientX - rect.left - rect.width / 2) * 0.18;
                    const y = (e.clientY - rect.top - rect.height / 2) * 0.18;
                    gsap.to(btn, { x, y, duration: 0.25, ease: 'power2.out' });
                });
                btn.addEventListener('mouseleave', () => {
                    gsap.to(btn, { x: 0, y: 0, duration: 0.35, ease: 'elastic.out(1, 0.5)' });
                });
            });

            // Subtle card tilt on feature cards
            document.querySelectorAll('[data-tilt-card]').forEach((card) => {
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const rx = ((e.clientY - rect.top) / rect.height - 0.5) * -6;
                    const ry = ((e.clientX - rect.left) / rect.width - 0.5) * 6;
                    gsap.to(card, {
                        rotateX: rx,
                        rotateY: ry,
                        transformPerspective: 800,
                        duration: 0.3,
                        ease: 'power2.out',
                    });
                });
                card.addEventListener('mouseleave', () => {
                    gsap.to(card, { rotateX: 0, rotateY: 0, duration: 0.4, ease: 'power2.out' });
                });
            });
        }
    }

    // Desktop-only custom cursor follower
    const cursorEl = document.getElementById('custom-cursor');
    if (cursorEl && !isTouchDevice && !prefersReducedMotion) {
        cursorEl.classList.remove('hidden');
        window.addEventListener('mousemove', (e) => {
            gsap.to(cursorEl, {
                x: e.clientX - 12,
                y: e.clientY - 12,
                duration: 0.18,
                ease: 'power2.out',
            });
        });
    }
});

// Simple global toast helper
window.showToast = function (message, type = 'success') {
    window.dispatchEvent(new CustomEvent('app-toast', { detail: { message, type } }));
};
