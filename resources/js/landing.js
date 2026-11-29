/**
 * Entry JS landing (Section 11.7). Tanpa framework: konten inti tetap
 * berfungsi tanpa JS (FAQ memakai <details>). Skrip ini hanya menambah
 * bayangan header saat digulir, panel navigasi mobile, dan reveal halus.
 */

const header = document.querySelector('[data-site-header]');
const drawer = document.querySelector('[data-site-drawer]');
const toggle = document.querySelector('[data-site-toggle]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (header) {
    const updateHeader = () => {
        header.dataset.scrolled = window.scrollY > 8 ? 'true' : 'false';
    };

    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
}

const toggleLabel = toggle?.querySelector('[data-site-toggle-label]') ?? null;
const toggleLabelOpen = toggle?.dataset.labelOpen ?? '';
const toggleLabelClose = toggle?.dataset.labelClose ?? '';

function closeDrawer() {
    if (drawer) {
        drawer.dataset.open = 'false';
        drawer.setAttribute('aria-hidden', 'true');
    }

    if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
    }

    if (toggleLabel) {
        toggleLabel.textContent = toggleLabelOpen;
    }
}

if (toggle && drawer) {
    toggle.addEventListener('click', () => {
        const open = drawer.dataset.open === 'true';

        drawer.dataset.open = open ? 'false' : 'true';
        drawer.setAttribute('aria-hidden', open ? 'true' : 'false');
        toggle.setAttribute('aria-expanded', open ? 'false' : 'true');

        if (toggleLabel) {
            toggleLabel.textContent = open ? toggleLabelOpen : toggleLabelClose;
        }
    });

    drawer.addEventListener('click', (event) => {
        if (event.target.closest('a')) {
            closeDrawer();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeDrawer();
            toggle.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            closeDrawer();
        }
    });
}

const revealables = document.querySelectorAll('[data-reveal]');

if (revealables.length > 0) {
    if (reducedMotion || !('IntersectionObserver' in window)) {
        revealables.forEach((element) => {
            element.dataset.revealed = 'true';
        });
    } else {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) {
                        return;
                    }

                    entry.target.dataset.revealed = 'true';
                    observer.unobserve(entry.target);
                });
            },
            { threshold: 0.15, rootMargin: '0px 0px -40px 0px' },
        );

        revealables.forEach((element) => observer.observe(element));
    }
}
