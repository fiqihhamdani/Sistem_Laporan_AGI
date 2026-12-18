import '@fontsource-variable/dm-sans';
import '@fontsource-variable/newsreader';

const menu = document.querySelector('[data-menu]');
if (menu) {
    menu.addEventListener('click', () => {
        const open = document.body.classList.toggle('nav-open');
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('nav-open')) menu.click();
    });
}

function openLinkedDocument() {
    const id = window.location.hash.slice(1);
    const documentPanel = document.getElementById(id);
    if (documentPanel instanceof HTMLDetailsElement) {
        documentPanel.open = true;
        documentPanel.scrollIntoView({block: 'start'});
    }
}

window.addEventListener('hashchange', openLinkedDocument);
openLinkedDocument();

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
