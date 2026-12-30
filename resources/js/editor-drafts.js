// Tab-local recovery only. Never serialize an entire form (CSRF, files, publishing controls).
function bindDraft(form, prefix) {
    const shell = form.querySelector('[data-editor-shell]')?.__wcEditorShellInstance;
    if (!shell || !['post_content', 'page_content', 'content'].includes(shell.output?.name)) return;
    const fields = [...form.querySelectorAll('input[name], textarea[name]')].filter(field =>
        /^(post_|page_)?(title|excerpt)$|^(author|page_slug)$/.test(field.name));
    const key = prefix + new URL(form.action).pathname;
    const snapshot = () => JSON.stringify({
        fields: Object.fromEntries(fields.map(field => [field.name, field.value])),
        body: shell.getActiveEditor()?.getContent() ?? shell.output.value,
        mode: shell.activeMode,
    });
    let dirty = false;
    let timer;
    let submitted;
    let restoring = false;

    function flush() {
        clearTimeout(timer);
        if (!dirty || restoring) return;
        try {
            sessionStorage.setItem(key, snapshot());
            dirty = false;
        } catch {
            window.showToast?.('Local draft unavailable. Save your work before leaving.', 'error');
        }
    }
    function changed() {
        if (restoring) return;
        dirty = true;
        clearTimeout(timer);
        timer = setTimeout(flush, 500);
    }
    function discard() {
        clearTimeout(timer);
        dirty = false;
        try { sessionStorage.removeItem(key); } catch {}
    }
    form.addEventListener('input', event => { if (fields.includes(event.target)) changed(); });
    form.addEventListener('curator:changed', changed);
    form.addEventListener('curator:prepared', () => {
        flush();
        submitted = snapshot();
    });
    form.addEventListener('curator:saved', () => {
        if (submitted === snapshot()) discard();
        else flush();
    });
    window.addEventListener('pagehide', flush);
    window.addEventListener('dashboard:expired', flush);
    document.addEventListener('visibilitychange', () => { if (document.hidden) flush(); });

    let draft;
    try { draft = JSON.parse(sessionStorage.getItem(key)); } catch { return; }
    if (!draft?.fields || typeof draft.body !== 'string') return;
    const prompt = document.createElement('dialog');
    prompt.className = 'm-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-[var(--surface)] p-6 text-[var(--text-strong)] shadow-xl backdrop:bg-slate-950/40';
    prompt.innerHTML = `
        <h2 class="text-xl font-semibold" id="draft-title">Restore unsaved changes?</h2>
        <p class="my-4 text-sm">This tab has a draft. Restoring replaces the text in this editor, not the published version. Files are not included.</p>
        <div class="flex flex-wrap justify-end gap-3">
            <button type="button" class="btn-base btn-outline" data-discard>Discard draft</button>
            <button type="button" class="btn-base btn-primary" data-restore>Restore draft</button>
        </div>`;
    prompt.setAttribute('aria-labelledby', 'draft-title');
    document.body.append(prompt);
    prompt.querySelector('[data-discard]').onclick = () => { discard(); prompt.remove(); };
    prompt.querySelector('[data-restore]').onclick = async event => {
        event.target.disabled = true;
        restoring = true;
        try {
            await shell.ready;
            await shell.setMode(draft.mode);
            if (shell.activeMode !== draft.mode) {
                event.target.disabled = false;
                return;
            }
            await shell.getActiveEditor().setContent(draft.body);
            shell.syncOutputFromActive(true);
            for (const field of fields) {
                if (typeof draft.fields[field.name] !== 'string') continue;
                field.value = draft.fields[field.name];
                field.dispatchEvent(new Event('input', { bubbles: true }));
            }
            form.dispatchEvent(new Event('curator:changed'));
            prompt.remove();
        } catch {
            event.target.disabled = false;
            prompt.querySelector('p').textContent = 'The editor could not restore this draft. Reload to try again.';
        } finally {
            restoring = false;
        }
    };
    prompt.showModal();
}

function initDrafts() {
    const meta = document.querySelector('meta[name="curator-drafts"]');
    if (!meta) return;
    const prefix = 'curator-draft:' + meta.content + ':';
    if (meta.dataset.saved) {
        try { sessionStorage.removeItem(prefix + meta.dataset.saved); } catch {}
    }
    document.querySelectorAll('form[data-web-curator-form]').forEach(form => bindDraft(form, prefix));
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initDrafts);
else initDrafts();
