/*
 | Cookie consent for the Meta Pixel on the landing page. Built by Vite into
 | public/build (committed, like the stylesheet). The page includes this file,
 | and the banner it drives, only when META_PIXEL_ID is set.
 |
 | Nothing from Meta loads until the visitor accepts: fbevents.js is injected
 | here, after the click, never written into the HTML. The decision lives in
 | localStorage; where storage is unavailable (private mode, blocked), it holds
 | for this page view only and the banner returns on the next visit.
 */

const STORAGE_KEY = 'jaity.consent.meta';
const GRANTED = 'granted';
const DENIED = 'denied';

const banner = document.getElementById('consent-banner');
const pixelId = banner?.dataset.pixelId ?? '';

let decisionInMemory = null;
let pixelLoaded = false;

function readDecision() {
    try {
        return window.localStorage.getItem(STORAGE_KEY) ?? decisionInMemory;
    } catch {
        return decisionInMemory;
    }
}

function storeDecision(value) {
    decisionInMemory = value;
    try {
        window.localStorage.setItem(STORAGE_KEY, value);
    } catch {
        // Storage blocked: the in-memory decision covers this page view.
    }
}

// Meta's base snippet, unrolled: the fbq queue stub, then the library.
function loadPixel() {
    if (pixelLoaded || pixelId === '') {
        return;
    }
    pixelLoaded = true;

    if (!window.fbq) {
        const fbq = function (...args) {
            fbq.callMethod ? fbq.callMethod(...args) : fbq.queue.push(args);
        };
        window.fbq = fbq;
        window._fbq = fbq;
        fbq.push = fbq;
        fbq.loaded = true;
        fbq.version = '2.0';
        fbq.queue = [];

        const script = document.createElement('script');
        script.async = true;
        script.src = 'https://connect.facebook.net/en_US/fbevents.js';
        document.head.appendChild(script);
    }

    window.fbq('consent', 'grant');
    window.fbq('init', pixelId);
    window.fbq('track', 'PageView');
}

// Withdrawal after an earlier yes: stop the pixel already on this page and
// drop the first-party cookies it set (_fbp, _fbc) on this host and its parent.
function revokePixel() {
    if (window.fbq) {
        window.fbq('consent', 'revoke');
    }
    const host = window.location.hostname;
    const domains = ['', host, '.' + host.split('.').slice(-2).join('.')];
    for (const name of ['_fbp', '_fbc']) {
        for (const domain of domains) {
            document.cookie = name + '=; Max-Age=0; path=/' + (domain ? '; domain=' + domain : '');
        }
    }
}

// While the banner is open, the page gets bottom padding as tall as the banner,
// so its end (store badges, footer) can always be scrolled clear of it.
const reserveSpace = () => {
    document.body.style.paddingBottom = banner.hidden ? '' : banner.offsetHeight + 'px';
};

function showBanner() {
    banner.hidden = false;
    reserveSpace();
}

function hideBanner() {
    banner.hidden = true;
    reserveSpace();
}

function decide(value) {
    const previous = readDecision();
    storeDecision(value);
    hideBanner();
    if (value === GRANTED) {
        loadPixel();
    } else if (previous === GRANTED || pixelLoaded) {
        revokePixel();
    }
}

if (banner && pixelId !== '') {
    if ('ResizeObserver' in window) {
        new ResizeObserver(reserveSpace).observe(banner);
    }

    banner.querySelector('[data-consent="accept"]')?.addEventListener('click', () => decide(GRANTED));
    banner.querySelector('[data-consent="reject"]')?.addEventListener('click', () => decide(DENIED));

    document.querySelectorAll('[data-consent-settings]').forEach((el) => {
        el.addEventListener('click', (event) => {
            event.preventDefault();
            showBanner();
        });
    });

    // Store badges: report the click and let the browser follow the link at
    // once. No preventDefault, no waiting on the request; fbq sends it in the
    // background and a navigation away may cut it short, which is accepted.
    document.querySelectorAll('a[data-store]').forEach((link) => {
        link.addEventListener('click', () => {
            if (readDecision() !== GRANTED || !window.fbq) {
                return;
            }
            window.fbq('track', 'Lead');
            window.fbq('trackCustom', 'StoreClick', { store: link.dataset.store });
        });
    });

    const decision = readDecision();
    if (decision === GRANTED) {
        loadPixel();
    } else if (decision !== DENIED) {
        showBanner();
    }
}
