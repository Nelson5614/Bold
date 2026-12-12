import '../css/home.css';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { initCursor, initHeaderScroll, initMagnetic, initLetters, initMenu } from './couture';

gsap.registerPlugin(ScrollTrigger);

const looks = JSON.parse(document.getElementById('looks-data').textContent);
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const body = document.body;
const $ = (selector, scope = document) => scope.querySelector(selector);
const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];

if (reduceMotion) {
    body.classList.add('reduced-motion');
}

/* ------------------------------------------------------------------ */
/* Theme: every colourway re-tints the page through CSS variables      */
/* ------------------------------------------------------------------ */
function applyTheme(look) {
    for (const key of ['bg', 'word', 'ink']) {
        body.style.setProperty(`--${key}`, look[key]);
    }
}

/* ------------------------------------------------------------------ */
/* Hero: tilt, echoes, sheen and the colour-flood transition            */
/* ------------------------------------------------------------------ */
const hero = $('#hero');
const heroBg = $('#heroBg');
const heroReveal = $('#heroReveal');
const stage = $('#stage');
const tilt = $('#tilt');
const floatLayer = $('#float');
const garment = $('#garment');
const garmentImg = $('#garmentImg');
const sheen = $('#sheen');
const echoes = $$('[data-echo]');
const words = $$('[data-word]');
const swatches = $$('[data-swatch]');
const lookName = $('[data-look-name]');
const lookDetail = $('[data-look-detail]');
const shopLink = $('[data-shop-link]');
const shopLabel = $('[data-shop-label]');

let current = 0;
let busy = false;

function updateHeroUi(index) {
    const look = looks[index];
    lookName.textContent = look.name;
    lookDetail.textContent = look.detail ?? '';
    // The hero button always shops the colour on screen
    shopLink.href = look.product_url;
    shopLabel.textContent = look.price ? `Shop this set · ${look.price}` : 'Shop the collection';
    garmentImg.alt = `Bold Couture satin pyjama set in ${[look.name, look.detail].filter(Boolean).join(' ')}`;
    swatches.forEach((swatch, i) => swatch.setAttribute('aria-pressed', String(i === index)));
}

function swapImages(look) {
    garmentImg.src = look.image;
    sheen.style.setProperty('--mask', `url('${look.image}')`);
    echoes.forEach((echo) => { echo.src = look.image; });
}

function setWord(look) {
    words.forEach((word) => {
        word.textContent = look.name;
        word.style.setProperty('--chars', look.name.length);
    });
}

function goTo(next, originX = window.innerWidth / 2, originY = window.innerHeight / 2) {
    if (busy || next === current) return;
    const look = looks[(next + looks.length) % looks.length];
    current = looks.indexOf(look);
    updateHeroUi(current);

    if (reduceMotion) {
        heroBg.style.background = look.bg;
        applyTheme(look);
        swapImages(look);
        setWord(look);
        return;
    }

    busy = true;
    const rect = hero.getBoundingClientRect();
    const cx = originX - rect.left;
    const cy = originY - rect.top;
    const radius = Math.hypot(Math.max(cx, rect.width - cx), Math.max(cy, rect.height - cy));
    heroReveal.style.background = look.bg;

    gsap.timeline({
        defaults: { overwrite: 'auto' },
        onComplete: () => {
            heroBg.style.background = look.bg;
            gsap.set(heroReveal, { clipPath: `circle(0px at ${cx}px ${cy}px)` });
            busy = false;
        },
    })
        .fromTo(heroReveal,
            { clipPath: `circle(0px at ${cx}px ${cy}px)` },
            { clipPath: `circle(${radius}px at ${cx}px ${cy}px)`, duration: 1.1, ease: 'expo.inOut' }, 0)
        .call(() => applyTheme(look), null, 0.35)
        .to(garment, { scale: 0.86, yPercent: -4, opacity: 0, filter: 'blur(14px)', duration: 0.45, ease: 'power3.in' }, 0)
        .to(words, { yPercent: -110, duration: 0.45, ease: 'power3.in' }, 0)
        .call(() => { swapImages(look); setWord(look); }, null, 0.5)
        .fromTo(garment,
            { scale: 1.12, yPercent: 5, opacity: 0, filter: 'blur(14px)' },
            { scale: 1, yPercent: 0, opacity: 1, filter: 'blur(0px)', duration: 0.9, ease: 'expo.out' }, 0.5)
        .fromTo(words, { yPercent: 110 }, { yPercent: 0, duration: 0.9, ease: 'expo.out', stagger: 0.06 }, 0.52);
}

function initHero() {
    // Preload every colourway so switching never flashes
    looks.forEach((look) => { new Image().src = look.image; });

    hero.addEventListener('click', (event) => {
        if (event.target.closest('a, button')) return;
        goTo(current + 1, event.clientX, event.clientY);
    });

    swatches.forEach((swatch) => {
        swatch.addEventListener('click', () => {
            const rect = swatch.getBoundingClientRect();
            goTo(Number(swatch.dataset.swatch), rect.left + rect.width / 2, rect.top + rect.height / 2);
        });
    });

    window.addEventListener('keydown', (event) => {
        if (hero.getBoundingClientRect().bottom < window.innerHeight / 2) return;
        if (event.key === 'ArrowRight') goTo(current + 1);
        if (event.key === 'ArrowLeft') goTo(current - 1);
    });

    // Swipe on touch screens
    let startX = null;
    hero.addEventListener('pointerdown', (event) => { if (event.pointerType !== 'mouse') startX = event.clientX; });
    hero.addEventListener('pointerup', (event) => {
        if (startX === null) return;
        const deltaX = event.clientX - startX;
        startX = null;
        if (Math.abs(deltaX) > 50) goTo(current + (deltaX < 0 ? 1 : -1), event.clientX, event.clientY);
    });

    if (reduceMotion) return;

    // Idle breathing
    gsap.to(floatLayer, { y: -14, duration: 3.2, ease: 'sine.inOut', yoyo: true, repeat: -1 });

    // Scroll away: the stage sinks, the word drifts
    gsap.timeline({ scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } })
        .to(stage, { yPercent: 14, scale: 0.9, ease: 'none' }, 0)
        .to('.hero-word', { yPercent: 35, ease: 'none' }, 0);

    if (!finePointer) return;

    gsap.set(tilt, { transformPerspective: 1300 });
    const rotateX = gsap.quickTo(tilt, 'rotationX', { duration: 0.9, ease: 'power3' });
    const rotateY = gsap.quickTo(tilt, 'rotationY', { duration: 0.9, ease: 'power3' });
    const wordX = gsap.quickTo('.hero-word', 'x', { duration: 1.4, ease: 'power3' });
    const echoMovers = echoes.map((echo, i) => ({
        x: gsap.quickTo(echo, 'x', { duration: 1.2 + i * 0.6, ease: 'power3' }),
        y: gsap.quickTo(echo, 'y', { duration: 1.2 + i * 0.6, ease: 'power3' }),
        r: gsap.quickTo(echo, 'rotation', { duration: 1.2 + i * 0.6, ease: 'power3' }),
    }));

    hero.addEventListener('pointermove', (event) => {
        const rect = hero.getBoundingClientRect();
        const nx = (event.clientX - rect.left) / rect.width - 0.5;
        const ny = (event.clientY - rect.top) / rect.height - 0.5;
        rotateX(-ny * 14);
        rotateY(nx * 22);
        wordX(-nx * 80);
        echoMovers.forEach((mover, i) => {
            mover.x(-nx * (70 + i * 60));
            mover.y(-ny * (30 + i * 20));
            mover.r(-nx * (4 + i * 3));
        });

        const g = garment.getBoundingClientRect();
        sheen.style.setProperty('--mx', `${((event.clientX - g.left) / g.width) * 100}%`);
        sheen.style.setProperty('--my', `${((event.clientY - g.top) / g.height) * 100}%`);
    });

    hero.addEventListener('pointerleave', () => {
        rotateX(0);
        rotateY(0);
        wordX(0);
        echoMovers.forEach((mover) => { mover.x(0); mover.y(0); mover.r(0); });
    });
}

/* ------------------------------------------------------------------ */
/* Statement: the window grows to full screen as you scroll             */
/* ------------------------------------------------------------------ */
function initStatement() {
    if (reduceMotion) return;
    const section = $('#statement');

    gsap.timeline({
        defaults: { ease: 'none' },
        scrollTrigger: { trigger: section, start: 'top top', end: 'bottom bottom', scrub: 1 },
    })
        .to('[data-st-frame]', { width: () => window.innerWidth, height: () => window.innerHeight, borderRadius: 0, duration: 1 }, 0)
        .to('[data-st-image]', { scale: 1, duration: 1 }, 0)
        .to('[data-st-top]', { yPercent: -160, opacity: 0, duration: 0.6 }, 0)
        .to('[data-st-bottom]', { yPercent: 160, opacity: 0, duration: 0.6 }, 0)
        .to('[data-st-shade]', { opacity: 1, duration: 0.3 }, 0.7)
        .fromTo('[data-st-copy]', { autoAlpha: 0, y: 40 }, { autoAlpha: 1, y: 0, duration: 0.3 }, 0.75);
}

/* ------------------------------------------------------------------ */
/* Collections: tiles wipe in from the bottom as they enter             */
/* ------------------------------------------------------------------ */
function initCollections() {
    if (reduceMotion) return;
    $$('.cat-tile').forEach((tile, i) => {
        // toggleActions, not once: a self-killing trigger breaks the pinned line-up's refresh
        const timeline = gsap.timeline({ scrollTrigger: { trigger: tile, start: 'top 88%', toggleActions: 'play none none none' } })
            .from(tile, { clipPath: 'inset(100% 0% 0% 0% round 28px)', duration: 1.2, ease: 'expo.out', delay: (i % 2) * 0.1 })
            .from($('.cat-meta', tile), { y: 30, opacity: 0, duration: 1, ease: 'expo.out' }, 0.3);
        // Tiles without an uploaded photo have no <img>
        const image = $('img', tile);
        if (image) timeline.from(image, { scale: 1.3, duration: 1.6, ease: 'expo.out' }, 0);
    });
}

/* ------------------------------------------------------------------ */
/* Line-up: pinned horizontal scroll that leans with scroll speed       */
/* ------------------------------------------------------------------ */
function initLineup() {
    const section = $('#lineup');
    const track = $('[data-track]', section);
    const cards = $$('.look-card', section);

    cards.forEach((card) => {
        card.addEventListener('click', () => {
            const index = Number(card.dataset.try);
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
            setTimeout(() => goTo(index), reduceMotion ? 0 : 650);
        });
    });

    if (reduceMotion) return;

    const distance = () => Math.max(track.scrollWidth - window.innerWidth, 0);
    const skewTo = gsap.quickTo([...cards, $('.look-end', section)], 'skewX', { duration: 0.5, ease: 'power3' });
    let settle;

    gsap.to(track, {
        x: () => -distance(),
        ease: 'none',
        scrollTrigger: {
            trigger: section,
            start: 'top top',
            end: () => `+=${distance()}`,
            pin: true,
            scrub: 1,
            invalidateOnRefresh: true,
            onUpdate: (self) => {
                skewTo(gsap.utils.clamp(-10, 10, self.getVelocity() / -250));
                clearTimeout(settle);
                settle = setTimeout(() => skewTo(0), 120);
            },
        },
    });
}

/* ------------------------------------------------------------------ */
/* Marquee: speeds up with scroll velocity and follows scroll direction */
/* ------------------------------------------------------------------ */
function initMarquee() {
    if (reduceMotion) return;
    const rows = $$('[data-marquee]').map((row, i) => ({ inner: $('.marquee-inner', row), x: i ? -50 : 0, sign: i ? -1 : 1 }));
    let direction = 1;
    let boost = 0;

    ScrollTrigger.create({
        onUpdate: (self) => {
            direction = self.direction;
            boost = Math.min(Math.abs(self.getVelocity()) / 300, 8);
        },
    });

    const wrap = gsap.utils.wrap(-50, 0);
    gsap.ticker.add((time, deltaTime) => {
        const step = 0.035 * (1 + boost) * (deltaTime / 16.67);
        rows.forEach((row) => {
            row.x = wrap(row.x - step * direction * row.sign);
            gsap.set(row.inner, { xPercent: row.x });
        });
        boost *= 0.94;
    });
}

/* ------------------------------------------------------------------ */
/* Every piece: the stage photo and caption follow the active row       */
/* ------------------------------------------------------------------ */
function initIndex() {
    const rows = $$('.index-row');
    const image = $('[data-stage-image]');
    if (!rows.length || !image) return;
    const title = $('[data-stage-title]');
    const collection = $('[data-stage-collection]');
    const price = $('[data-stage-price]');

    rows.forEach((row) => { new Image().src = row.dataset.image; });

    let active = rows.find((row) => row.classList.contains('is-active')) ?? rows[0];
    const activate = (row) => {
        if (row === active) return;
        active.classList.remove('is-active');
        row.classList.add('is-active');
        active = row;
        title.textContent = row.dataset.title;
        collection.textContent = row.dataset.collection;
        price.textContent = row.dataset.price;

        if (reduceMotion) {
            image.src = row.dataset.image;
            return;
        }
        gsap.timeline({ defaults: { overwrite: 'auto' } })
            .to(image, { opacity: 0, scale: 1.04, duration: 0.2, ease: 'power2.in' })
            .call(() => { image.src = row.dataset.image; })
            .to(image, { opacity: 1, scale: 1, duration: 0.6, ease: 'expo.out' });
    };

    rows.forEach((row) => {
        row.addEventListener('pointerenter', () => activate(row));
        row.addEventListener('focus', () => activate(row));
    });
}

/* ------------------------------------------------------------------ */
/* Loader → intro                                                       */
/* ------------------------------------------------------------------ */
function preload(src) {
    return new Promise((resolve) => {
        const image = new Image();
        image.onload = image.onerror = resolve;
        image.src = src;
    });
}

function playIntro() {
    gsap.timeline()
        .from(garment, { yPercent: 30, opacity: 0, scale: 0.9, duration: 1.6, ease: 'expo.out' }, 0)
        .from(words, { yPercent: 110, duration: 1.4, ease: 'expo.out', stagger: 0.08 }, 0.1)
        // fromTo, not from: the swatches have a CSS transition on transform, so by the time a staggered from()
        // reads their resting position they've already slid to y:24 and would stay there.
        // clearProps hands transform back to CSS afterwards (the active swatch's scale).
        .fromTo(['.hero-meta > *', '.swatch', '.site-logo-link', '.site-header'],
            { y: 24, opacity: 0 },
            { y: 0, opacity: 1, duration: 1, ease: 'expo.out', stagger: 0.04, clearProps: 'transform' }, 0.4)
        .from(echoes, { opacity: 0, duration: 1.2 }, 0.8);
}

async function runLoader() {
    const loader = $('#loader');
    if (reduceMotion) {
        loader.remove();
        body.classList.remove('is-loading');
        return;
    }

    const counter = $('[data-counter]', loader);
    const progress = { value: 0 };
    const count = gsap.to(progress, {
        value: 100,
        duration: 1.6,
        ease: 'power2.inOut',
        onUpdate: () => { counter.textContent = String(Math.round(progress.value)).padStart(3, '0'); },
    });

    await Promise.all([preload(looks[0].image), document.fonts.ready, count.then()]);

    body.classList.remove('is-loading');
    gsap.timeline({ onComplete: () => { loader.remove(); ScrollTrigger.refresh(); } })
        .to('.loader-inner', { yPercent: -30, opacity: 0, duration: 0.6, ease: 'power3.in' })
        .to(loader, { yPercent: -100, duration: 1.1, ease: 'expo.inOut' }, 0.35)
        .add(playIntro, 0.75);
}

/* ------------------------------------------------------------------ */
applyTheme(looks[0]);
initCursor();
initHeaderScroll();
initMagnetic();
initMenu();
initHero();
initStatement();
initCollections();
initLineup();
initMarquee();
initIndex();
initLetters();
runLoader();
