/**
 * Shared storefront motion: custom cursor, magnetic elements, scroll reveals,
 * the big-letter footer and the full-screen menu (Blade pages).
 * Used by home.js, site.js (Blade layout) and the Vue UserLayout.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
export const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

/*
 * Custom cursor. Created once, directly on <body>, so it survives Inertia page changes
 * (an element inside the page layout gets replaced on every navigation and the cursor vanishes).
 */
export function initCursor() {
    if (!finePointer || document.body.dataset.cursorReady) return;
    document.body.dataset.cursorReady = 'true';

    const cursor = document.createElement('div');
    cursor.className = 'cursor';
    cursor.setAttribute('aria-hidden', 'true');
    cursor.innerHTML = '<div class="cursor-dot"></div><div class="cursor-ring"><span class="cursor-label"></span></div>';
    document.body.append(cursor);
    document.body.classList.add('has-cursor');

    const label = cursor.querySelector('.cursor-label');
    const dot = cursor.querySelector('.cursor-dot');
    const ring = cursor.querySelector('.cursor-ring');
    const dotX = gsap.quickTo(dot, 'x', { duration: 0.15, ease: 'power3' });
    const dotY = gsap.quickTo(dot, 'y', { duration: 0.15, ease: 'power3' });
    const ringX = gsap.quickTo(ring, 'x', { duration: 0.5, ease: 'power3' });
    const ringY = gsap.quickTo(ring, 'y', { duration: 0.5, ease: 'power3' });

    window.addEventListener('pointermove', (event) => {
        dotX(event.clientX);
        dotY(event.clientY);
        ringX(event.clientX);
        ringY(event.clientY);
    }, { passive: true });
    window.addEventListener('pointermove', () => gsap.to(cursor, { opacity: 1, duration: 0.3 }), { once: true });

    document.addEventListener('pointerover', (event) => {
        const target = event.target.closest('[data-cursor], a, button, [role="button"]');
        cursor.classList.remove('is-hover', 'is-label');
        if (!target) return;
        const text = target.dataset.cursor ?? '';
        label.textContent = text;
        cursor.classList.add(text ? 'is-label' : 'is-hover');
    });

    document.addEventListener('pointerleave', () => gsap.to(cursor, { opacity: 0, duration: 0.2 }));
    document.addEventListener('pointerenter', () => gsap.to(cursor, { opacity: 1, duration: 0.2 }));
}

/* Elements marked data-magnetic drift toward the cursor */
export function initMagnetic(scope = document) {
    if (!finePointer || reduceMotion) return;
    scope.querySelectorAll('[data-magnetic]').forEach((element) => {
        if (element.dataset.magneticReady) return;
        element.dataset.magneticReady = 'true';
        const xTo = gsap.quickTo(element, 'x', { duration: 0.6, ease: 'elastic.out(1, 0.4)' });
        const yTo = gsap.quickTo(element, 'y', { duration: 0.6, ease: 'elastic.out(1, 0.4)' });
        element.addEventListener('pointermove', (event) => {
            const rect = element.getBoundingClientRect();
            xTo((event.clientX - (rect.left + rect.width / 2)) * 0.35);
            yTo((event.clientY - (rect.top + rect.height / 2)) * 0.35);
        });
        element.addEventListener('pointerleave', () => {
            xTo(0);
            yTo(0);
        });
    });
}

/* Split [data-letters] lines into per-character spans and let them rise in on scroll */
export function initLetters(scope = document) {
    return gsap.context(() => {
        const lines = scope.querySelectorAll('[data-letters] .outro-line');
        lines.forEach((line) => {
            if (line.querySelector('.ch')) return;
            const letters = [...line.textContent.trim()].map((character) => {
                const span = document.createElement('span');
                span.className = 'ch';
                span.textContent = character;
                return span;
            });
            line.replaceChildren(...letters);
        });

        if (reduceMotion) return;
        scope.querySelectorAll('[data-letters]').forEach((word) => {
            gsap.from(word.querySelectorAll('.ch'), {
                yPercent: 110,
                rotate: 8,
                duration: 1.1,
                ease: 'expo.out',
                stagger: 0.035,
                scrollTrigger: { trigger: word, start: 'top 85%' },
            });
        });
    }, scope);
}

/* [data-reveal] blocks fade up as they enter; [data-reveal-group] staggers its children */
export function initReveals(scope = document) {
    return gsap.context(() => {
        if (reduceMotion) return;
        scope.querySelectorAll('[data-reveal]').forEach((element) => {
            gsap.from(element, {
                y: 40,
                opacity: 0,
                duration: 1.1,
                ease: 'expo.out',
                scrollTrigger: { trigger: element, start: 'top 90%', toggleActions: 'play none none none' },
            });
        });
        scope.querySelectorAll('[data-reveal-group]').forEach((group) => {
            gsap.from(group.children, {
                y: 50,
                opacity: 0,
                duration: 1.1,
                ease: 'expo.out',
                stagger: 0.08,
                scrollTrigger: { trigger: group, start: 'top 88%', toggleActions: 'play none none none' },
            });
        });
    }, scope);
}

/* Full-screen menu for Blade pages (the Vue header manages its own state) */
export function initMenu() {
    const menu = document.getElementById('site-menu');
    const toggles = document.querySelectorAll('[data-menu-toggle]');
    if (!menu || !toggles.length) return;

    const setOpen = (open) => {
        menu.classList.toggle('is-open', open);
        document.documentElement.classList.toggle('menu-open', open);
        menu.setAttribute('aria-hidden', String(!open));
        toggles.forEach((toggle) => {
            toggle.setAttribute('aria-expanded', String(open));
            const label = toggle.querySelector('[data-menu-label]');
            if (label) label.textContent = open ? 'Close' : 'Menu';
        });
    };

    toggles.forEach((toggle) => toggle.addEventListener('click', () => setOpen(!menu.classList.contains('is-open'))));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setOpen(false);
    });
}

/* Header hides while scrolling down, returns when scrolling up; marks the page as scrolled */
export function initHeaderScroll() {
    const html = document.documentElement;
    if (html.dataset.headerScrollReady) return;
    html.dataset.headerScrollReady = 'true';

    let lastY = window.scrollY;
    window.addEventListener('scroll', () => {
        const y = window.scrollY;
        html.classList.toggle('is-scrolled', y > 40);
        const scrollingDown = y > lastY + 4;
        const scrollingUp = y < lastY - 4;
        if (scrollingDown && y > 160 && !html.classList.contains('menu-open')) html.classList.add('header-hidden');
        if (scrollingUp || y < 160) html.classList.remove('header-hidden');
        if (scrollingDown || scrollingUp) lastY = y;
    }, { passive: true });
}

/* Everything a storefront page needs, in one call */
export function initSite(scope = document) {
    initCursor();
    initHeaderScroll();
    initMagnetic(scope);
    const contexts = [initLetters(scope), initReveals(scope)];
    return () => contexts.forEach((context) => context.revert());
}
