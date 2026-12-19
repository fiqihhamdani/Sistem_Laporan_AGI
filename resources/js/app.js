import '@fontsource-variable/dm-sans';
import '@fontsource-variable/newsreader';

const mobileMenu = document.querySelector('[data-menu]');
if (mobileMenu) {
    const sidebar = document.getElementById(mobileMenu.getAttribute('aria-controls'));
    const backdrop = document.querySelector('[data-close-menu]');
    const content = document.getElementById('konten');
    const mobile = window.matchMedia('(max-width: 850px)');

    function toggleMenu(open, restoreFocus = false) {
        sidebar.toggleAttribute('data-open', open);
        mobileMenu.setAttribute('aria-expanded', String(open));
        mobileMenu.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
        backdrop.hidden = !open;
        content.inert = open;
        if (open) sidebar.querySelector('nav a').focus({preventScroll: true});
        if (restoreFocus) mobileMenu.focus();
    }

    mobileMenu.addEventListener('click', () => toggleMenu(!sidebar.hasAttribute('data-open')));
    backdrop.addEventListener('click', () => toggleMenu(false, true));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.hasAttribute('data-open')) toggleMenu(false, true);
    });
    mobile.addEventListener('change', () => toggleMenu(false));
}

function openLinkedDocument() {
    const id = window.location.hash.slice(1);
    const panel = document.getElementById(id);
    if (!(panel instanceof HTMLDetailsElement)) return;
    panel.open = true;
    requestAnimationFrame(() => {
        if (window.location.hash.slice(1) !== id) return;
        panel.scrollIntoView({block: 'start'});
        panel.querySelector('summary')?.focus({preventScroll: true});
    });
}

window.addEventListener('hashchange', openLinkedDocument);
window.addEventListener('load', openLinkedDocument, {once: true});

const trackedProgress = document.querySelector('[data-activity-progress] [data-progress-stage]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const progressKey = 'agi-submitted-progress';
let previousProgress;
try {
    previousProgress = JSON.parse(sessionStorage.getItem(progressKey));
    sessionStorage.removeItem(progressKey);
} catch {
    // The server-rendered progress remains available when storage is blocked.
}

if (trackedProgress) {
    const current = Number(trackedProgress.getAttribute('aria-valuenow'));
    const stage = trackedProgress.dataset.progressStage;

    // Carry the displayed value across Laravel's redirect for this submission only.
    if (previousProgress?.stage === stage && Number.isFinite(previousProgress.value)
        && previousProgress.value !== current && !reducedMotion.matches) {
        trackedProgress.firstElementChild.animate(
            [{width: previousProgress.value + '%'}, {width: current + '%'}],
            {duration: 190, easing: 'ease-out'},
        );
    }

    document.querySelector('[data-activity-progress]').addEventListener('submit', () => {
        if (reducedMotion.matches) return;
        try {
            sessionStorage.setItem(progressKey, JSON.stringify({stage, value: current}));
        } catch {
            // The document submission does not depend on animation.
        }
    });
}

document.addEventListener('submit', (event) => {
    const button = event.submitter;
    if (button instanceof HTMLButtonElement) {
        button.classList.add('submitting');
        button.setAttribute('aria-busy', 'true');
    }
});

window.addEventListener('pageshow', () => {
    for (const button of document.querySelectorAll('.submitting')) {
        button.classList.remove('submitting');
        button.removeAttribute('aria-busy');
    }
});
