@php
    $tabs = $kind === 'pages'
        ? ['content' => 'Content', 'navigation' => 'Navigation & Layout', 'publishing' => 'Publishing', 'advanced' => 'Advanced']
        : ['content' => 'Content', 'classification' => 'Classification', 'publishing' => 'Media & Publishing'];
@endphp
<div class="wc-workbar" data-editor-layout data-user="{{ session('ims_user.id') }}"
     data-errors="{{ json_encode($errors->keys()) }}">
    <strong class="wc-workbar-title" hidden>
        {{ $recordId ? 'Edit' : 'New' }} {{ $kind === 'pages' ? 'Page' : 'Post' }}
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <!-- Icon from ProIcons by ProCode - https://github.com/ProCode-Software/proicons/blob/main/LICENSE -->
            <path d="m9.75 4.75l6.19 6.19a1.5 1.5 0 0 1 0 2.12l-6.19 6.19"/>
        </svg>
    </strong>
    @include('web_curator::partials.editor-layout-choice')
    <span class="wc-workbar-hint">Fields marked <span class="text-red-500">*</span> are required.</span>
    <div role="tablist" aria-label="Editor sections" hidden>
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" id="wc-tab-{{ $key }}" data-tab="{{ $key }}">
                {{ $label }}<span class="sr-only" hidden> (has errors)</span>
            </button>
        @endforeach
    </div>
    <div class="wc-workbar-actions">
        <span class="wc-unsaved" role="status" title="Unsaved changes" hidden><span>Unsaved changes</span></span>
        @if ($recordId)
            <a class="btn-base btn-outline" href="{{ route('dashboard.web_curator.'.$kind.'.preview', $recordId) }}"
               target="_blank" rel="noopener" title="Preview last saved version">Preview</a>
        @endif
        <button type="submit" class="btn-base btn-primary gap-1.5" :disabled="isSubmitting"
                aria-keyshortcuts="Control+S Meta+S" title="Save (Ctrl+S or Cmd+S)">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 3h11l5 5v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/>
                <path d="M7 3v6h9V3M7 21v-8h10v8"/>
            </svg>
            <span x-show="!isSubmitting">
                @if ($recordId)
                    Save<span class="hidden sm:inline"> changes</span>
                @else
                    {{ $kind === 'pages' ? 'Save Page' : 'Create Post' }}
                @endif
            </span>
            <span x-show="isSubmitting" x-cloak>Saving...</span>
        </button>
    </div>
</div>
