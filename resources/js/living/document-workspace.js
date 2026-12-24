export function attachDocumentWorkspace(workspace) {
    const documents = [...workspace.querySelectorAll('[data-document-detail]')];
    if (!documents.length) return;

    const index = workspace.querySelector('[data-document-index]');
    const links = [...index.querySelectorAll('[data-document-link]')];
    const filter = index.querySelector('[data-document-filter]');
    const empty = index.querySelector('[data-document-empty]');
    const fromHash = () => documents.find(document => '#' + document.id === window.location.hash);

    function activate(selected) {
        selected.hidden = false;
        selected.open = true;
        for (const document of documents) document.hidden = document !== selected;
        for (const link of links) {
            if (link.hash === '#' + selected.id) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        }
    }

    activate(fromHash() ?? documents.find(document => document.open) ?? documents[0]);
    window.addEventListener('hashchange', () => {
        const selected = fromHash();
        if (selected) activate(selected);
    });
    index.addEventListener('click', event => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('[data-document-link]');
        if (!link) return;
        const selected = documents.find(document => '#' + document.id === link.hash);
        if (!selected) return;
        activate(selected);
        // The native fragment change handles focus and scrolling for direct links too.
        if (window.location.hash === link.hash) selected.querySelector('summary').focus();
    });
    filter.closest('label').hidden = false;
    filter.addEventListener('change', () => {
        for (const link of links) link.hidden = filter.value !== '' && filter.value !== link.dataset.documentLink;
        empty.hidden = links.some(link => !link.hidden);
    });
}
