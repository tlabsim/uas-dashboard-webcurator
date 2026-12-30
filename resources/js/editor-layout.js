function bindEditorLayout(bar) {
    const form = bar.closest('form');
    const key = bar.dataset.user && 'web-curator:editor-layout:' + bar.dataset.user;
    const heading = form.previousElementSibling;
    const choices = [...heading.querySelectorAll('[data-layout]'), ...bar.querySelectorAll('[data-layout]')];
    const tablist = bar.querySelector('[role="tablist"]');
    const tabs = [...tablist.querySelectorAll('[data-tab]')];
    const groups = [...form.querySelectorAll('[data-editor-group]')];
    const unsaved = bar.querySelector('.wc-unsaved');
    const stickyTitle = bar.querySelector('.wc-workbar-title');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(([entry]) => {
            stickyTitle.hidden = entry.boundingClientRect.bottom > (entry.rootBounds?.top ?? 0);
        }, { rootMargin: '-' + getComputedStyle(bar).top + ' 0px 0px' });
        observer.observe(heading);
    }
    let active = 'content';
    let tabbed = false;
    let revision = 0;
    let submitted = 0;
    try { tabbed = key && localStorage.getItem(key) === 'tabbed'; } catch {}

    groups.forEach((group, index) => { group.id ||= 'wc-section-' + index; });
    for (const tab of tabs) {
        const panels = groups.filter(group => group.dataset.editorGroup === tab.dataset.tab);
        tab.setAttribute('aria-controls', panels.map(group => group.id).join(' '));
    }

    function display(scroll = false) {
        const pinned = form.getBoundingClientRect().top < bar.getBoundingClientRect().top;
        for (const choice of choices) {
            choice.setAttribute('aria-pressed', String((choice.dataset.layout === 'tabbed') === tabbed));
        }
        tablist.hidden = !tabbed;
        for (const group of groups) {
            const name = group.dataset.editorGroup;
            group.hidden = tabbed && name !== active;
            if (tabbed) {
                group.setAttribute('role', 'tabpanel');
                group.setAttribute('aria-labelledby', 'wc-tab-' + name);
            } else {
                group.removeAttribute('role');
                group.removeAttribute('aria-labelledby');
            }
            if (name === 'advanced' && active === name) group.dispatchEvent(new Event('editor-advanced'));
        }
        for (const tab of tabs) {
            const selected = tab.dataset.tab === active;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            if (tabbed && selected && tablist.scrollWidth > tablist.clientWidth) {
                const bounds = tablist.getBoundingClientRect();
                const item = tab.getBoundingClientRect();
                tablist.scrollLeft += Math.min(0, item.left - bounds.left) + Math.max(0, item.right - bounds.right);
            }
        }
        if (scroll && pinned) form.scrollIntoView({ block: 'start' });
        if (!tabbed || active === 'content') {
            const shell = form.querySelector('[data-editor-shell]')?.__wcEditorShellInstance;
            if (shell?.activeMode === 'visual') requestAnimationFrame(() => shell.visualEditor.editor?.refresh());
        }
    }

    choices.forEach(choice => choice.addEventListener('click', () => {
        tabbed = choice.dataset.layout === 'tabbed';
        try { if (key) localStorage.setItem(key, choice.dataset.layout); } catch {}
        display(true);
    }));
    tabs.forEach(tab => tab.addEventListener('click', () => {
        active = tab.dataset.tab;
        display(true);
    }));
    tablist.addEventListener('keydown', event => {
        const i = tabs.indexOf(event.target);
        const next = { ArrowLeft: i - 1, ArrowRight: i + 1, Home: 0, End: tabs.length - 1 }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        const tab = tabs[(next + tabs.length) % tabs.length];
        tab.click();
        tab.focus({ preventScroll: true });
    });

    function mark(name, invalid) {
        const tab = tabs.find(item => item.dataset.tab === name);
        if (!tab) return;
        tab.toggleAttribute('data-error', invalid);
        tab.querySelector('span').hidden = !invalid;
    }

    function clearErrors() {
        for (const tab of tabs) mark(tab.dataset.tab, false);
    }

    function reveal(fields) {
        const first = fields[0];
        if (!first) return;
        for (const field of fields) mark(field.closest('[data-editor-group]')?.dataset.editorGroup, true);
        active = first.closest('[data-editor-group]')?.dataset.editorGroup || 'content';
        display();
        requestAnimationFrame(() => {
            const target = first.getClientRects().length ? first :
                first.closest('[data-editor-shell]')?.querySelector('[data-editor-pane]:not(.hidden) :is([contenteditable],textarea)') ||
                first.closest('[x-data]')?.querySelector('button:not([disabled])') ||
                first.closest('[data-editor-group]');
            target?.scrollIntoView({ block: 'center' });
            target?.focus({ preventScroll: true });
        });
    }

    // Native validation fires one invalid event per control, before the submit handler.
    let validating = false;
    form.addEventListener('invalid', event => {
        if (!validating) {
            validating = true;
            clearErrors();
            reveal([event.target]);
            setTimeout(() => { validating = false; }, 0);
        } else {
            mark(event.target.closest('[data-editor-group]')?.dataset.editorGroup, true);
            event.preventDefault();
        }
    }, true);
    form.addEventListener('submit', clearErrors, true);
    form.addEventListener('curator:invalid', event => reveal(event.detail));

    function serverErrors(keys) {
        const fields = keys.map(path => {
            const [name, sub] = path.split('.');
            const inputName = sub ? name + '[' + sub + ']' : name;
            const control = form.elements.namedItem(inputName);
            if (control) return control instanceof RadioNodeList ? control[0] : control;
            const group = {
                attachments: 'publishing', delete_attachments: 'publishing', metadata: 'classification',
                meta: 'classification', tagged_entities: 'classification',
            }[name];
            return groups.find(el => el.dataset.editorGroup === group);
        }).filter(Boolean);
        reveal(fields);
    }
    form.addEventListener('curator:errors', event => serverErrors(Object.keys(event.detail || {})));

    function warnBeforeLeaving(event) {
        event.preventDefault();
        event.returnValue = true;
    }

    function changed(event) {
        if (event.target.closest('[data-independent-tags]')) return;
        revision++;
        window.addEventListener('beforeunload', warnBeforeLeaving);
        unsaved.hidden = false;
        const group = event.target.closest('[data-editor-group]');
        if (group && !group.querySelector(':invalid')) mark(group.dataset.editorGroup, false);
    }
    for (const type of ['input', 'change', 'select-change', 'curator:changed']) form.addEventListener(type, changed);
    form.addEventListener('curator:prepared', () => { submitted = revision; });
    // Create submits the document; edits stay on the page until the server confirms.
    form.addEventListener('curator:submitting', () => window.removeEventListener('beforeunload', warnBeforeLeaving));
    form.addEventListener('curator:saved', () => {
        if (submitted === revision) {
            unsaved.hidden = true;
            window.removeEventListener('beforeunload', warnBeforeLeaving);
        }
        clearErrors();
    });

    display();
    serverErrors(JSON.parse(bar.dataset.errors));
}

document.querySelectorAll('[data-editor-layout]').forEach(bindEditorLayout);
