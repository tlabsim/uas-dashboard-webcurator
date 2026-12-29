@extends('web_curator::layouts.default')

@section('dashboard-content')
@php
    $names = ['en' => 'English', 'bn' => 'Bengali'];
    $reviewUrl = route('dashboard.web_curator.posts.translation', $postId);
@endphp
<div id="translation-review">
    <x-dashboard.breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('dashboard.home'), 'home' => true],
        ['label' => 'Posts', 'url' => route('dashboard.web_curator.posts.index')],
        ['label' => 'Translation'],
    ]" />

    <form id="translation-form" method="post" data-web-curator-form data-enable-quick-save="true"
          action="{{ route('dashboard.web_curator.posts.translation.update', [$postId, $language]) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="source_hash" value="{{ $source['hash'] }}">
        <input type="hidden" name="revision" value="{{ $edition['revision'] ?? 0 }}">

        <header class="review-bar">
            <div>
                <h2 class="page-title">Review {{ $names[$language] }} translation</h2>
                <p class="text-sm text-[var(--text-soft)]" role="status" id="translation-result">
                    {{ $original['post_status'] === 'Published' ? 'Only the translation goes live when you save.' : 'Saving changes only the translation. The post is unpublished.' }}
                </p>
            </div>
            <div class="review-actions">
                <button type="button" class="btn-base btn-outline" id="feedback-toggle" aria-controls="reader-feedback"
                        aria-expanded="{{ request()->has('page') ? 'true' : 'false' }}">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M8 9h8m-8 4h5M7 18l-4 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v7a4 4 0 0 1-4 4Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Suggestions</span>
                    <span id="feedback-total" @if($suggestions['total']) data-pending @endif>{{ $suggestions['total'] }}</span>
                </button>
                <button type="submit" id="translation-save" class="btn-base btn-primary" aria-keyshortcuts="Control+S Meta+S">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m5 12 5 5L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Save<span class="review-wide"> translation</span></span>
                </button>
            </div>
        </header>

        <section id="reader-feedback" class="card" aria-label="Reader suggestions" @unless(request()->has('page')) hidden @endunless>
            <h3 class="font-semibold mb-2">Reader suggestions</h3>
            <p id="feedback-empty" class="text-sm text-[var(--text-soft)]" @if(count($suggestions['data'])) hidden @endif>
                {{ $suggestions['last_page'] > 1 ? 'No more suggestions on this page.' : 'No pending suggestions.' }}
            </p>
            @foreach($suggestions['data'] as $note)
                <article class="review-note">
                    <p dir="auto">{{ $note['suggestion'] }}</p>
                    <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                        <time datetime="{{ $note['created_at'] }}">{{ \Illuminate\Support\Carbon::parse($note['created_at'])->format('j M Y') }}</time>
                        <button type="button" class="font-semibold text-[var(--accent)] hover:underline"
                                data-dismiss="{{ route('dashboard.web_curator.posts.translation.dismiss', [$postId, $note['id']]) }}">Dismiss</button>
                    </div>
                    <small role="alert"></small>
                </article>
            @endforeach
            @if ($suggestions['last_page'] > 1)
                <nav class="flex flex-wrap gap-3 text-sm text-[var(--accent)]" aria-label="Suggestion pages">
                    @if ($suggestions['current_page'] > 1)
                        <a href="{{ $reviewUrl }}?page={{ $suggestions['current_page'] - 1 }}">Newer</a>
                    @endif
                    @if ($suggestions['current_page'] < $suggestions['last_page'])
                        <a href="{{ $reviewUrl }}?page={{ $suggestions['current_page'] + 1 }}">Older</a>
                    @endif
                </nav>
            @endif
        </section>

        @unless($edition)
            <p class="mb-4 text-sm text-[var(--text-soft)]" id="translation-info">No translation saved yet. Write one here or wait for a reader to request an automatic translation.</p>
        @endunless

        <div class="review-grid">
            <div class="review-heading review-source">
                <h3>{{ $names[$source['language']] }} original</h3>
                <a class="text-sm font-medium text-[var(--accent)] hover:underline" href="{{ route('dashboard.web_curator.posts.edit', $postId) }}">Edit original</a>
            </div>
            <div class="review-heading">
                <h3>{{ $names[$language] }} translation</h3>
                <span id="translation-status" @if(($edition['origin'] ?? null) === 'reviewed') data-reviewed @endif>
                    {{ !$edition ? 'Not translated' : ($edition['origin'] === 'machine' ? 'Machine translated' : 'Reviewed') }}
                </span>
            </div>

            <div class="review-source review-field">
                <h4 class="review-label">Original title</h4>
                <p class="font-semibold" lang="{{ $source['language'] }}">{{ $original['post_title'] }}</p>
            </div>
            <label class="review-field">
                <span class="review-label">Translated title</span>
                <textarea class="input-base" rows="2" name="title" lang="{{ $language }}" required maxlength="4000">{{ $edition['title'] ?? '' }}</textarea>
            </label>

            <div class="review-source review-field">
                <h4 class="review-label">Original excerpt</h4>
                @if(filled($original['post_excerpt']))
                    <p lang="{{ $source['language'] }}">{{ $original['post_excerpt'] }}</p>
                @else
                    <p class="text-sm text-[var(--text-soft)]">No excerpt provided.</p>
                @endif
            </div>
            <label class="review-field">
                <span class="review-label">Translated excerpt{{ filled($original['post_excerpt']) ? '' : ' (optional)' }}</span>
                <textarea class="input-base" name="excerpt" lang="{{ $language }}" rows="{{ filled($original['post_excerpt']) ? 3 : 2 }}"
                          maxlength="12000" @required(filled($original['post_excerpt']))>{{ $edition['excerpt'] ?? '' }}</textarea>
            </label>

            <section class="review-source review-field">
                <h3 class="review-label">Original body</h3>
                <p class="review-original" lang="{{ $source['language'] }}">{{ trim($original['body']) }}</p>
            </section>
            <div class="review-editor">
                @include('web_curator::partials.editor-shell', [
                    'shellId' => 'post-translation', 'fieldName' => 'content', 'initialContent' => $edition['content'] ?? '',
                    'label' => 'Translated body', 'showHeader' => true, 'allowFullscreen' => true, 'primaryHeight' => 360,
                    'primaryPlaceholder' => 'Write the translation here...',
                    'toolbarBasicTools' => ['heading', 'undo', 'redo', 'bold', 'italic', 'underline', 'bulletList', 'orderedList', 'blockquote', 'link', 'clearFormatting'],
                    'toolbarAdvancedTools' => [],
                ])
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
    /* The document scrolls, not the dashboard's inner page wrapper. */
    .dashboard-page:has(#translation-review) { overflow:clip visible }
    #translation-review { container-type:inline-size; overflow-wrap:anywhere }
    #translation-form {
        --review-offset:calc(var(--review-top, var(--header-height)) + var(--review-height, 6rem) + .5rem);
    }
    .review-bar, .review-actions, .review-heading {
        display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem;
    }
    .review-bar {
        position:sticky; top:var(--review-top, var(--header-height)); z-index:10; background:var(--surface-page);
        padding-block:.875rem; margin-bottom:.25rem;
    }
    .review-bar > div:first-child { flex:1 1 23rem }
    .review-actions { gap:.5rem }
    .review-actions .btn-base { gap:.5rem }
    #feedback-total, #translation-status {
        font-size:.78rem; line-height:1.5; font-weight:600; border-radius:1rem;
        padding:.12rem .625rem; color:var(--text-soft); background:var(--surface-muted);
    }
    #feedback-total { padding-inline:.45rem }
    #translation-status[data-reviewed], #feedback-toggle[aria-expanded="true"], #feedback-total[data-pending] {
        color:var(--accent); background:color-mix(in srgb,var(--accent) 9%,var(--surface));
    }
    #reader-feedback { margin-bottom:1rem; max-height:40vh; overflow:auto; padding-block:1rem }
    .review-note { font-size:.925rem }
    .review-note + .review-note { padding-top:.8rem; margin-top:.8rem; border-top:1px solid var(--border-soft) }
    .review-note p { white-space:pre-wrap }
    .review-note small, #translation-result[data-error] { color:var(--danger,#c23b36) }

    .review-grid {
        --gutter:clamp(1rem,2cqi,1.5rem);
        display:grid; grid-template-columns:minmax(0, 9fr) minmax(0, 11fr);
        border:1px solid var(--border-soft); border-radius:1rem; background:var(--surface);
    }
    .review-grid > * { min-width:0 }
    .review-source {
        background:color-mix(in srgb,var(--surface-muted) 52%,var(--surface));
        border-right:1px solid var(--border-soft);
    }
    .review-heading { padding:1rem var(--gutter); border-bottom:1px solid var(--border-soft) }
    .review-heading h3 { font-size:1.05rem; font-weight:600 }
    .review-heading:first-child { border-top-left-radius:1rem }
    .review-field { display:block; padding:1rem var(--gutter) }
    .review-field p { line-height:1.7 }
    .review-grid > :nth-child(n+5) { border-top:1px solid var(--border-soft) }
    .review-label, .review-editor .editor-shell-header .card-title {
        display:block; font-size:.875rem; line-height:1.25rem; font-weight:500; color:var(--text-soft);
    }
    .review-label { margin-bottom:.5rem }
    .review-field textarea.input-base {
        display:block; height:auto; line-height:1.6; padding:.55rem .8rem;
        font-size:1rem; resize:vertical; field-sizing:content; min-height:3rem; max-height:16rem;
    }
    .review-field textarea[name="excerpt"] { min-height:5rem }
    .review-editor .editor-shell-header { padding:.75rem var(--gutter) }
    .review-editor .wc-editor-frame { border-bottom-right-radius:1rem }
    .review-grid > section { border-bottom-left-radius:1rem }
    .review-original { max-height:55vh; overflow:auto; white-space:pre-line }
    #reader-feedback, .review-grid :is(textarea,button,[contenteditable],a) { scroll-margin-top:var(--review-offset) }

    @container (max-width:48rem) {
        .review-grid { grid-template-columns:minmax(0,1fr) }
        .review-source, .review-grid > section { border-right:none; border-radius:0 }
        .review-heading:first-child { border-radius:1rem 1rem 0 0 }
        .review-heading { padding-block:.75rem }
        .review-field { padding-block:.875rem }
        .review-actions { width:100% }
        .review-bar { gap:.5rem }
        .review-original { max-height:32vh }
    }
    @container (max-width:29rem) {
        .review-wide, .review-actions svg { display:none }
        .review-actions .btn-base { padding-inline:.75rem }
        .review-bar .page-title { font-size:1rem }
        .review-bar #translation-result { font-size:.8rem }
    }
    @media(max-height:480px) {
        .review-bar { position:static }
    }
    @media(max-width:639.98px) {
        .review-editor [data-editor-fullscreen-toggle] { display:none }
    }
</style>
@endpush

@push('scripts')
<script>
(() => {
    const form = document.getElementById('translation-form');
    const save = document.getElementById('translation-save');
    const result = document.getElementById('translation-result');
    const total = document.getElementById('feedback-total');
    const toggle = document.getElementById('feedback-toggle');
    const feedback = document.getElementById('reader-feedback');
    const topbar = document.querySelector('.dashboard-topbar');
    const bar = form.querySelector('.review-bar');
    const offsets = new ResizeObserver(() => {
        if (topbar) form.style.setProperty('--review-top', topbar.offsetHeight + 'px');
        form.style.setProperty('--review-height', bar.offsetHeight + 'px');
    });
    if (topbar) offsets.observe(topbar);
    offsets.observe(bar);
    toggle.addEventListener('click', () => {
        feedback.hidden = !feedback.hidden;
        toggle.setAttribute('aria-expanded', String(!feedback.hidden));
        if (!feedback.hidden && feedback.getBoundingClientRect().top < bar.getBoundingClientRect().bottom) {
            feedback.scrollIntoView({ block: 'start' });
        }
    });

    let dirty = false;
    form.addEventListener('input', () => {
        if (!dirty && !save.disabled) result.textContent = 'Unsaved changes';
        dirty = true;
    });
    window.addEventListener('beforeunload', event => {
        if (dirty || save.disabled) { event.preventDefault(); event.returnValue = true; }
    });

    async function submit(url, options) {
        const response = await fetch(url, { ...options, headers: {
            'Accept': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value,
        }});
        if (response.redirected || [401, 419].includes(response.status)) throw new Error('Sign in again before continuing.');
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) throw new Error(data?.message || 'Request failed. Please try again.');
        return data;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (save.disabled) return;
        save.disabled = true;
        result.removeAttribute('data-error');
        result.textContent = 'Saving…';
        try {
            await window.WebCuratorEditors.prepareFormSubmission(form);
            const body = new FormData(form);
            dirty = false;
            const data = await submit(form.action, { method: 'POST', body });
            if (!data.revision) throw new Error('Save not confirmed. Please reload.');
            form.elements.revision.value = data.revision;
            form.dispatchEvent(new Event('curator:saved'));
            document.getElementById('translation-info')?.remove();
            const status = document.getElementById('translation-status');
            status.textContent = 'Reviewed';
            status.setAttribute('data-reviewed', '');
            result.textContent = dirty ? 'Saved. Newer edits are still unsaved.' : 'Reviewed translation saved.';
        } catch (error) {
            dirty = true;
            result.setAttribute('data-error', '');
            result.textContent = error.message;
        } finally {
            save.disabled = false;
        }
    });
    document.querySelectorAll('#translation-review [data-dismiss]').forEach(button => {
        button.addEventListener('click', async () => {
            if (!confirm('Remove this suggestion? This does not save or change the translation.')) return;
            button.disabled = true;
            const note = button.closest('article');
            try {
                const data = await submit(button.dataset.dismiss, { method: 'DELETE' });
                if (!data.dismissed) throw new Error('Dismissal not confirmed.');
                note.remove();
                total.textContent = Number(total.textContent) - 1;
                total.toggleAttribute('data-pending', Number(total.textContent) > 0);
                document.getElementById('feedback-empty').hidden = !!document.querySelector('.review-note');
            } catch (error) {
                note.querySelector('small').textContent = error.message;
                button.disabled = false;
            }
        });
    });
})();
</script>
@endpush
