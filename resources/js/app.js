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
        document.body.classList.toggle('navigation-open', open);
        if (open) sidebar.querySelector('nav a').focus({preventScroll: true});
        if (restoreFocus) mobileMenu.focus();
    }

    mobileMenu.addEventListener('click', () => toggleMenu(!sidebar.hasAttribute('data-open')));
    backdrop.addEventListener('click', () => toggleMenu(false, true));
    document.addEventListener('keydown', (event) => {
        if (!sidebar.hasAttribute('data-open')) return;
        if (event.key === 'Escape') {
            toggleMenu(false, true);
        } else if (event.key === 'Tab') {
            const links = [...sidebar.querySelectorAll('a[href], button:not([disabled])')];
            const stops = [mobileMenu, ...links];
            const position = stops.indexOf(document.activeElement);
            if (position === -1 || (!event.shiftKey && position === stops.length - 1) || (event.shiftKey && position === 0)) {
                event.preventDefault();
                (event.shiftKey ? stops.at(-1) : stops[0]).focus();
            }
        }
    });
    mobile.addEventListener('change', () => toggleMenu(false));
}

const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
if (sidebarToggle) {
    const shell = sidebarToggle.closest('.shell');

    function setSidebarCompact(compact) {
        shell.toggleAttribute('data-sidebar-compact', compact);
        sidebarToggle.setAttribute('aria-expanded', String(!compact));
        const label = compact ? 'Bentangkan navigasi' : 'Ciutkan navigasi';
        sidebarToggle.setAttribute('aria-label', label);
        sidebarToggle.title = label;
    }

    try {
        setSidebarCompact(localStorage.getItem('agi-sidebar-compact') === 'true');
    } catch {
        setSidebarCompact(false);
    }
    sidebarToggle.hidden = false;
    sidebarToggle.addEventListener('click', () => {
        const compact = !shell.hasAttribute('data-sidebar-compact');
        setSidebarCompact(compact);
        try {
            localStorage.setItem('agi-sidebar-compact', String(compact));
        } catch {
            // The navigation also works without preferences storage.
        }
    });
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

for (const group of document.querySelectorAll('[data-report-group]')) {
    const rows = group.querySelector('[data-report-rows]');
    const template = group.querySelector('template');
    const add = group.querySelector('[data-report-add]');
    let nextIndex = Number(group.dataset.nextRow);

    const updateActions = () => {
        add.hidden = false;
        add.disabled = rows.children.length >= 30;
        for (const remove of rows.querySelectorAll('[data-report-remove]')) {
            remove.hidden = rows.children.length === 1;
        }
    };

    add.addEventListener('click', () => {
        const row = template.content.firstElementChild.cloneNode(true);
        for (const field of row.querySelectorAll('[name]')) {
            field.name = field.name.replace('__index__', String(nextIndex));
        }
        nextIndex++;
        rows.append(row);
        updateActions();
        row.querySelector('input, select, textarea').focus();
    });
    rows.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-report-remove]');
        if (!remove || rows.children.length === 1) return;
        remove.closest('[data-report-row]').remove();
        updateActions();
        add.focus();
    });
    updateActions();
}

window.addEventListener('pageshow', () => {
    for (const button of document.querySelectorAll('.submitting')) {
        button.classList.remove('submitting');
        button.removeAttribute('aria-busy');
    }
});

const landscape = document.querySelector('[data-forest]');
const landscapeControl = document.querySelector('[data-forest-control]');
if (landscape && landscapeControl) {
    const landscapeScreen = window.matchMedia('(min-width: 900px) and (pointer: fine)');
    const connection = navigator.connection;
    if (landscapeScreen.matches && !reducedMotion.matches && !connection?.saveData
        && (navigator.hardwareConcurrency ?? 4) >= 4 && (navigator.deviceMemory ?? 4) >= 4
        && 'WebGL2RenderingContext' in window) {
        const loadForest = () => {
            import('./living/forest').then(({ mountForest }) => mountForest(landscape, landscapeControl)).catch(() => {
                // The local landscape image remains visible if WebGL cannot be initialized.
            });
        };
        if ('requestIdleCallback' in window) requestIdleCallback(loadForest, { timeout: 1400 });
        else window.setTimeout(loadForest, 180);
    }
}

const agendaPanel = document.querySelector('[data-living-agenda]');
if (agendaPanel) import('./living/agenda').then(({ attachAgenda }) => attachAgenda(agendaPanel)).catch(() => {});

const executiveFlow = document.querySelector('[data-atlas-flow]');
if (executiveFlow) {
    const tabList = executiveFlow.querySelector('[data-flow-tabs]');
    const tabs = [...tabList.querySelectorAll('[role="tab"]')];
    const panels = tabs.map(tab => document.getElementById(tab.getAttribute('aria-controls')));
    let current = tabs.findIndex(tab => tab.getAttribute('aria-selected') === 'true');

    tabs.forEach((tab, index) => {
        panels[index].setAttribute('role', 'tabpanel');
        panels[index].setAttribute('aria-labelledby', tab.id);
    });

    function selectStatus(index) {
        if (index === current) return;
        executiveFlow.dataset.flowChanged = '';
        tabs[current].setAttribute('aria-selected', 'false');
        tabs[current].tabIndex = -1;
        panels[current].hidden = true;
        current = index;
        tabs[current].setAttribute('aria-selected', 'true');
        tabs[current].tabIndex = 0;
        panels[current].hidden = false;
    }

    tabs.forEach((tab, index) => tab.addEventListener('click', () => selectStatus(index)));
    tabList.addEventListener('keydown', event => {
        const targets = {
            ArrowLeft: (current - 1 + tabs.length) % tabs.length,
            ArrowRight: (current + 1) % tabs.length,
            ArrowUp: (current - 1 + tabs.length) % tabs.length,
            ArrowDown: (current + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        };
        if (!Object.hasOwn(targets, event.key)) return;
        event.preventDefault();
        const index = targets[event.key];
        selectStatus(index);
        tabs[index].focus({ preventScroll: true });
    });

    executiveFlow.querySelector('[data-flow-links]').hidden = true;
    tabList.hidden = false;
}

const chartPanels = document.querySelectorAll('[data-monitor-chart]');
if (chartPanels.length) {
    const chartLoader = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            chartLoader.unobserve(entry.target);
            const panel = entry.target.querySelector('[data-monitor-chart]');
            import('./living/monitor-chart').then(({ attachMonitor }) => attachMonitor(panel)).catch(() => {});
        }
    }, { rootMargin: '220px' });
    for (const chart of chartPanels) chartLoader.observe(chart.parentElement);
}

for (const tree of document.querySelectorAll('[data-tree]')) {
    tree.addEventListener('toggle', async () => {
        if (!tree.open || tree.dataset.loadingTree) return;
        tree.dataset.loadingTree = 'true';
        try {
            const { attachTree } = await import('./living/tree');
            if (tree.open) attachTree(tree);
            else delete tree.dataset.loadingTree;
        } catch {
            tree.querySelector('[data-tree-graphic]').hidden = true;
            delete tree.dataset.loadingTree;
        }
    });
}

if (!reducedMotion.matches) {
    for (const value of document.querySelectorAll('[data-kpi]')) {
        value.animate(
            [{ opacity: .68, transform: 'translateY(3px)' }, { opacity: 1, transform: 'translateY(0)' }],
            { duration: 205, easing: 'ease-out' },
        );
    }
}

const reviewQueue = document.querySelector('.mel-queue:has([data-review-link])');
if (reviewQueue) {
    import('./living/review-sheet').then(({ mountReviewSheet }) => mountReviewSheet(reviewQueue)).catch(() => {});
}

const programDraft = document.querySelector('[data-program-draft]');
const programPreview = document.querySelector('[data-program-preview]');
if (programDraft && programPreview) {
    const count = programDraft.querySelector('[data-description-count]');
    const namePreview = programPreview.querySelector('[data-program-name]');
    const descriptionPreview = programPreview.querySelector('[data-program-description]');

    function updatePreview() {
        const name = programDraft.elements.name.value.trim();
        const description = programDraft.elements.description.value;
        count.hidden = false;
        count.textContent = description.length + ' / 5000';
        programPreview.hidden = !name && !description.trim();
        namePreview.textContent = name || 'Nama program';
        descriptionPreview.hidden = !description.trim();
        descriptionPreview.textContent = description.trim();
    }

    programDraft.addEventListener('input', updatePreview);
    updatePreview();
}
