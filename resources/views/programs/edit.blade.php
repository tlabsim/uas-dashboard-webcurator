@extends('web_curator::layouts.default')

@php
    $programTitle = data_get($program, 'full_program_title', data_get($program, 'program_title', 'Academic program'));
    $heroUrl = data_get($profile, 'hero_media_item.full_url', '');
    $presentation = json_decode(old('presentation_json', 'null'), true) ?? data_get($profile, 'presentation') ?? [];
    $faqs = json_decode(old('faqs_json', 'null'), true) ?? data_get($profile, 'faqs') ?? [];
    $editorTabs = ['presentation' => 'Presentation', 'content' => 'Content', 'layout' => 'Layout', 'additional' => 'Additional sections', 'faqs' => 'FAQs', 'contact' => 'Actions & contact', 'seo' => 'SEO'];
    $firstError = $errors->keys()[0] ?? '';
    $tabStorageKey = 'web-curator:program-editor-tabs:v1:' . session('ims_user.id', 'guest')
        . ':' . (data_get($profile, 'entity_id') ?: request()->attributes->get('current_role_scope', 0))
        . ':' . data_get($program, 'id');
    $errorTab = match (true) {
        str_starts_with($firstError, 'custom_') => 'additional',
        str_starts_with($firstError, 'faqs') => 'faqs',
        str_starts_with($firstError, 'presentation') => 'layout',
        str_starts_with($firstError, 'seo_') => 'seo',
        str_starts_with($firstError, 'contact_'), str_starts_with($firstError, 'application_'), $firstError === 'brochure_url' => 'contact',
        in_array($firstError, ['overview', 'learning_outcomes', 'admission_requirements', 'curriculum', 'career_opportunities', 'fees_and_funding', 'accreditation']) => 'content',
        default => 'presentation',
    };
    $customSections = old('custom_section_titles')
        ? collect(old('custom_section_titles'))->map(fn ($title, $index) => ['title' => $title, 'content' => old('custom_section_contents.' . $index, '')])->values()->all()
        : collect(data_get($profile, 'custom_sections', []))->values()->all();
@endphp

@section('dashboard-content')
<div class="space-y-6" x-data="programProfileForm(@js(['heroId' => old('hero_media_item_id', data_get($profile, 'hero_media_item_id')), 'heroUrl' => $heroUrl, 'sections' => $customSections, 'presentation' => $presentation, 'faqs' => $faqs, 'activeTab' => $errorTab, 'contentTab' => $errorTab === 'content' && $firstError !== 'accreditation' ? $firstError : 'overview', 'storageKey' => $tabStorageKey, 'hasErrors' => $errors->any()]))">
    <div class="page-header">
        <x-dashboard.breadcrumbs :items="[
            ['label' => 'Home', 'url' => route('dashboard.home'), 'home' => true],
            ['label' => 'Academic Programs', 'url' => route('dashboard.web_curator.programs.index')],
            ['label' => 'Manage'],
        ]" />
        <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <h2 class="page-title">{{ $programTitle }}</h2>
                <p class="mt-2 text-sm text-gray-500">Program code: {{ data_get($program, 'program_code') }} &middot; {{ data_get($program, 'level.name') }}</p>
            </div>
            @if(data_get($profile, 'id'))
                <a href="{{ route('dashboard.web_curator.programs.preview', data_get($program, 'id')) }}" target="_blank" rel="noopener" class="btn-base btn-primary h-9 gap-2 px-3 text-sm">Preview saved content</a>
            @endif
            @if($previewUrl)
                <a href="{{ $previewUrl }}" target="_blank" rel="noopener" class="btn-base btn-outline h-9 gap-2 px-3 text-sm">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 3h-6m6 0-9 9m9-9v6"/><path d="M21 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h6"/></svg>
                    Visit page
                </a>
            @endif
        </div>
    </div>

    @if(data_get($profile, 'id') && data_get($profile, 'status') === 'Draft')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
            Your content is saved as a draft. Use <strong>Preview saved content</strong> to view it. To show it on the public website, set <strong>Status</strong> to <strong>Published</strong> under Presentation and save.
        </div>
    @endif

    <div class="flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900" role="note">
        <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v6m0-10v.01"/></svg>
        <span>Program title, code, level, duration and study mode come from IMS. Fields below affect website presentation only.</span>
    </div>

    <form method="POST" action="{{ route('dashboard.web_curator.programs.update', data_get($program, 'id')) }}" class="space-y-6" data-web-curator-form data-enable-quick-save="true" @submit.prevent="save($el)" @invalid.capture="revealInvalid($event.target)">
        @csrf
        @method('PUT')
        <input type="hidden" name="presentation_json" :value="JSON.stringify(presentation)">
        <input type="hidden" name="faqs_json" :value="JSON.stringify(faqs.map(({ question, answer }) => ({ question, answer })).filter(item => item.question.trim() || item.answer.trim()))">

        <div class="flex overflow-x-auto border-b border-[var(--border-soft)]" role="tablist" aria-label="Program editor" @keydown="navigateTabs($event)">
            @foreach($editorTabs as $key => $label)
                <button type="button" role="tab" id="program-tab-{{ $key }}" aria-controls="program-panel-{{ $key }}" :aria-selected="activeTab === '{{ $key }}'" :tabindex="activeTab === '{{ $key }}' ? 0 : -1" @click="activeTab = '{{ $key }}'" class="shrink-0 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition-colors" :class="activeTab === '{{ $key }}' ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-gray-500 hover:text-gray-900'">{{ $label }}</button>
            @endforeach
        </div>

        <div id="program-panel-presentation" role="tabpanel" aria-labelledby="program-tab-presentation" data-program-tab="presentation" x-show="activeTab === 'presentation'" class="space-y-6">

        <div class="card">
            <div class="card-header"><h3 class="card-title">Publishing</h3></div>
            <p class="mb-4 text-sm text-gray-500">Publish to apply customization. Draft content is private; visitors see the default IMS program page.</p>
            <div class="grid gap-5 md:grid-cols-4">
                <div>
                    <label class="label-base">Status</label>
                    <select name="status" class="select-base w-full">
                        @foreach(['Draft', 'Published'] as $status)
                            <option value="{{ $status }}" @selected(old('status', data_get($profile, 'status')) === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label-base">Display order</label>
                    <input type="number" min="0" max="10000" name="sort_order" value="{{ old('sort_order', data_get($profile, 'sort_order', 0)) }}" class="input-base w-full">
                </div>
                <label class="flex items-center gap-3 pt-7">
                    <input type="hidden" name="is_visible" value="0">
                    <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', data_get($profile, 'is_visible', true))) class="h-4 w-4 rounded border-gray-300 text-emerald-600">
                    <span class="text-sm font-medium text-gray-700">Show on website</span>
                </label>
                <label class="flex items-center gap-3 pt-7">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', data_get($profile, 'is_featured', false))) class="h-4 w-4 rounded border-gray-300 text-emerald-600">
                    <span class="text-sm font-medium text-gray-700">Feature program</span>
                </label>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Presentation</h3></div>
            <div class="grid gap-5 lg:grid-cols-2">
                <div>
                    <label class="label-base">Display title</label>
                    <input type="text" name="display_title" value="{{ old('display_title', data_get($profile, 'display_title')) }}" placeholder="{{ $programTitle }}" class="input-base w-full">
                    <p class="mt-1 text-xs text-gray-500">Leave empty to use the IMS title.</p>
                </div>
                <div>
                    <label class="label-base">URL slug</label>
                    <input type="text" name="slug" value="{{ old('slug', data_get($profile, 'slug')) }}" class="input-base w-full font-mono text-sm">
                </div>
                <div class="lg:col-span-2">
                    <label class="label-base">Subtitle</label>
                    <input type="text" name="subtitle" value="{{ old('subtitle', data_get($profile, 'subtitle')) }}" class="input-base w-full" maxlength="255">
                </div>
                <div class="lg:col-span-2">
                    <label class="label-base">Summary</label>
                    <textarea name="summary" rows="4" maxlength="2000" class="textarea-base w-full" style="padding-block: 12px;">{{ old('summary', data_get($profile, 'summary')) }}</textarea>
                </div>
                <div class="lg:col-span-2">
                    <div class="mb-2 flex items-center justify-between"><label class="label-base mb-0">Hero image</label><button type="button" x-show="heroUrl" @click="clearHero()" class="text-xs font-semibold text-red-600">Clear</button></div>
                    <input type="hidden" name="hero_media_item_id" :value="heroId">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="flex h-28 w-full items-center justify-center overflow-hidden rounded-lg border border-dashed border-gray-300 bg-gray-50 sm:w-52">
                            <img x-show="heroUrl" :src="heroUrl" alt="" class="h-full w-full object-cover">
                            <span x-show="!heroUrl" class="text-xs text-gray-500">No image selected</span>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="btn-base btn-primary" @click="chooseHero(false)">Choose image</button>
                            <button type="button" class="btn-base btn-secondary" @click="chooseHero(true)">Upload</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        </div>

        <div id="program-panel-content" role="tabpanel" aria-labelledby="program-tab-content" data-program-tab="content" x-show="activeTab === 'content'" x-cloak class="space-y-5">
            <div class="flex flex-wrap gap-2" role="tablist" aria-label="Program content sections" @keydown="navigateTabs($event)">
                <template x-for="(label, key) in sectionLabels" :key="key">
                    <button type="button" role="tab" :id="'program-content-tab-' + key" :aria-controls="'program-content-panel-' + key" :aria-selected="contentTab === key" :tabindex="contentTab === key ? 0 : -1" @click="contentTab = key" class="rounded-lg px-3 py-2 text-sm font-medium transition-colors" :class="contentTab === key ? 'bg-emerald-50 text-emerald-700' : 'text-gray-500 hover:bg-gray-100'" x-text="label"></button>
                </template>
            </div>

        <div id="program-content-panel-overview" role="tabpanel" aria-labelledby="program-content-tab-overview" data-content-tab="overview" x-show="contentTab === 'overview'" class="card !p-0 overflow-hidden">
            @include('web_curator::partials.editor-shell', [
                'shellId' => 'program-overview',
                'fieldName' => 'overview',
                'initialContent' => old('overview', data_get($profile, 'overview')),
                'label' => 'Program Overview',
                'showHeader' => true,
                'primaryPlaceholder' => 'Introduce the program, its purpose and distinctive strengths...',
                'primaryHeight' => 360,
                'allowFullscreen' => true,
                'mediaUploadContext' => 'program',
            ])
        </div>

        <div class="space-y-5">
                @foreach([
                    'learning_outcomes' => ['Learning outcomes', 'What graduates should know or be able to do.'],
                    'admission_requirements' => ['Admission requirements', 'Eligibility, prerequisites and selection notes.'],
                    'curriculum' => ['Curriculum', 'Curriculum structure, concentrations or links to detailed syllabi.'],
                    'career_opportunities' => ['Career opportunities', 'Typical careers, sectors and further-study pathways.'],
                    'fees_and_funding' => ['Fees and funding', 'Tuition guidance, scholarships and funding notes.'],
                ] as $field => [$label, $hint])
                    <div id="program-content-panel-{{ $field }}" role="tabpanel" aria-labelledby="program-content-tab-{{ $field }}" data-content-tab="{{ $field }}" x-show="contentTab === '{{ $field }}'" x-cloak class="card !p-0 overflow-hidden">
                        @include('web_curator::partials.editor-shell', [
                            'shellId' => 'program-' . $field,
                            'fieldName' => $field,
                            'initialContent' => old($field, data_get($profile, $field)),
                            'label' => $label,
                            'showHeader' => true,
                            'primaryPlaceholder' => $hint,
                            'primaryHeight' => 240,
                            'allowFullscreen' => true,
                            'mediaUploadContext' => 'program',
                        ])
                    </div>
                @endforeach
                <div class="card">
                    <label class="label-base">Accreditation</label>
                    <input type="text" name="accreditation" value="{{ old('accreditation', data_get($profile, 'accreditation')) }}" class="input-base w-full" maxlength="500">
                </div>
        </div>

        </div>

        <div id="program-panel-layout" role="tabpanel" aria-labelledby="program-tab-layout" data-program-tab="layout" x-show="activeTab === 'layout'" x-cloak class="card">
            <div class="card-header"><h3 class="card-title">Page Layout</h3></div>
            <div class="grid gap-5 md:grid-cols-2">
                <div><label class="label-base">Hero layout</label><select x-model="presentation.hero_layout" class="select-base w-full"><option value="split">Image beside title</option><option value="wide">Full-width image below title</option></select></div>
                <div><label class="label-base">Content layout</label><select x-model="presentation.content_layout" class="select-base w-full"><option value="tabs">Tabbed sections</option><option value="sections">Open sections</option><option value="accordion">Expandable sections</option></select></div>
            </div>
            <label class="mt-5 flex items-center gap-3 text-sm"><input type="checkbox" x-model="presentation.show_navigation" class="h-4 w-4">Show section navigation</label>
            <div class="mt-5 space-y-2">
                <template x-for="(key, index) in presentation.section_order" :key="key">
                    <div class="flex items-center gap-3 rounded-lg border border-[var(--border-soft)] px-3 py-2">
                        <div class="flex gap-1">
                            <button type="button" @click="moveContent(index, -1)" :disabled="index === 0" class="rounded p-1 disabled:opacity-25" aria-label="Move section up">&uarr;</button>
                            <button type="button" @click="moveContent(index, 1)" :disabled="index === presentation.section_order.length - 1" class="rounded p-1 disabled:opacity-25" aria-label="Move section down">&darr;</button>
                        </div>
                        <span class="text-sm font-medium" x-text="sectionLabels[key]"></span>
                    </div>
                </template>
            </div>
            <p class="mt-3 text-xs text-gray-500">Empty sections are omitted automatically.</p>
        </div>

        <div id="program-panel-additional" role="tabpanel" aria-labelledby="program-tab-additional" data-program-tab="additional" x-show="activeTab === 'additional'" x-cloak class="card">
            <div class="card-header flex items-center justify-between gap-4">
                <h3 class="card-title">Additional Sections</h3>
                <button type="button" class="btn-base btn-outline h-8 px-3 text-xs" @click="addSection()">Add section</button>
            </div>
            <div class="space-y-4">
                <template x-for="(section, index) in sections" :key="section.key">
                    <div class="rounded-lg border border-[var(--border-soft)] bg-gray-50 p-4" x-init="initCustomEditor($el, section)">
                        <div class="flex gap-3">
                            <div class="flex items-center gap-1"><button type="button" @click="moveSection(index, -1)" :disabled="index === 0" class="p-1 disabled:opacity-25" aria-label="Move up">&uarr;</button><button type="button" @click="moveSection(index, 1)" :disabled="index === sections.length - 1" class="p-1 disabled:opacity-25" aria-label="Move down">&darr;</button></div>
                            <input type="text" name="custom_section_titles[]" x-model="section.title" placeholder="Section title" class="input-base flex-1 font-semibold">
                            <button type="button" class="btn-base btn-outline h-10 px-3 text-xs text-red-600" @click="removeSection(index)">Remove</button>
                        </div>
                        <div class="mt-3 overflow-hidden rounded-lg">
                            @include('web_curator::partials.editor-shell', [
                                'shellId' => 'program-custom',
                                'fieldName' => 'custom_section_contents[]',
                                'initialContent' => '',
                                'primaryHeight' => 240,
                                'mediaUploadContext' => 'program',
                            ])
                        </div>
                    </div>
                </template>
                <p x-show="sections.length === 0" class="py-4 text-center text-sm text-gray-500">No additional sections.</p>
            </div>
        </div>

        <div id="program-panel-faqs" role="tabpanel" aria-labelledby="program-tab-faqs" data-program-tab="faqs" x-show="activeTab === 'faqs'" x-cloak class="card">
            <div class="card-header flex items-center justify-between"><h3 class="card-title">Frequently Asked Questions</h3><button type="button" @click="addFaq()" :disabled="faqs.length >= 20" class="btn-base btn-outline h-8 px-3 text-xs">Add question</button></div>
            <div class="space-y-4">
                <template x-for="(faq, index) in faqs" :key="faq.key">
                    <div class="rounded-lg border border-[var(--border-soft)] p-4">
                        <div class="flex gap-3"><input x-model="faq.question" class="input-base flex-1" placeholder="Question" maxlength="255" :aria-label="'Question ' + (index + 1)"><button type="button" @click="faqs.splice(index, 1)" class="text-sm text-red-600">Remove</button></div>
                        <textarea x-model="faq.answer" rows="4" maxlength="5000" class="textarea-base mt-3 w-full" style="padding-block: 12px;" placeholder="Answer" :aria-label="'Answer ' + (index + 1)"></textarea>
                    </div>
                </template>
                <p x-show="!faqs.length" class="text-sm text-gray-500">Add answers to common applicant questions.</p>
            </div>
        </div>

            <div id="program-panel-contact" role="tabpanel" aria-labelledby="program-tab-contact" data-program-tab="contact" x-show="activeTab === 'contact'" x-cloak class="card">
                <div class="card-header"><h3 class="card-title">Actions and Contact</h3></div>
                <div class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="label-base">Application button label</label><input type="text" name="application_label" value="{{ old('application_label', data_get($profile, 'application_label')) }}" class="input-base w-full"></div>
                        <div><label class="label-base">Application URL</label><input type="url" name="application_url" value="{{ old('application_url', data_get($profile, 'application_url')) }}" class="input-base w-full"></div>
                    </div>
                    <div><label class="label-base">Brochure URL</label><input type="url" name="brochure_url" value="{{ old('brochure_url', data_get($profile, 'brochure_url')) }}" class="input-base w-full"></div>
                    <div><label class="label-base">Contact name or office</label><input type="text" name="contact_name" value="{{ old('contact_name', data_get($profile, 'contact_name')) }}" class="input-base w-full"></div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="label-base">Contact email</label><input type="email" name="contact_email" value="{{ old('contact_email', data_get($profile, 'contact_email')) }}" class="input-base w-full"></div>
                        <div><label class="label-base">Contact phone</label><input type="text" name="contact_phone" value="{{ old('contact_phone', data_get($profile, 'contact_phone')) }}" class="input-base w-full"></div>
                    </div>
                </div>
            </div>
            <div id="program-panel-seo" role="tabpanel" aria-labelledby="program-tab-seo" data-program-tab="seo" x-show="activeTab === 'seo'" x-cloak class="card">
                <div class="card-header"><h3 class="card-title">Search Appearance</h3></div>
                <div class="space-y-4">
                    <div><label class="label-base">SEO title</label><input type="text" name="seo_title" value="{{ old('seo_title', data_get($profile, 'seo_title')) }}" maxlength="255" class="input-base w-full"></div>
                    <div><label class="label-base">SEO description</label><textarea name="seo_description" rows="5" maxlength="500" class="textarea-base w-full" style="padding-block: 12px;">{{ old('seo_description', data_get($profile, 'seo_description')) }}</textarea></div>
                </div>
            </div>

        <div class="sticky bottom-0 z-10 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--border-soft)] bg-[var(--surface-raised)] p-4">
            @if(data_get($profile, 'id'))
                <button type="submit" form="reset-program-profile" class="text-sm font-semibold text-red-600 hover:text-red-700">Reset website customization</button>
            @else
                <span></span>
            @endif
            <div class="flex gap-3">
                <a href="{{ route('dashboard.web_curator.programs.index') }}" class="btn-base btn-secondary">Cancel</a>
                <button type="submit" class="btn-base btn-primary min-w-32 gap-2" :disabled="saving"><svg x-show="saving" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" opacity=".3"/><path d="M12 3a9 9 0 0 1 9 9" stroke="currentColor" stroke-width="2"/></svg><span x-text="saving ? 'Saving...' : 'Save program'"></span></button>
            </div>
        </div>
    </form>

    @if(data_get($profile, 'id'))
        <form id="reset-program-profile" method="POST" action="{{ route('dashboard.web_curator.programs.destroy', data_get($program, 'id')) }}" onsubmit="return confirm('Reset all website customization for this program?')">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>

@include('web_curator::partials.media-picker', [
    'mediaType' => 'image',
    'libraryUrl' => route('dashboard.web_curator.media.library-items'),
    'uploadUrl' => route('dashboard.web_curator.media.upload'),
    'uploadContext' => 'program',
])

@push('scripts')
<script>
    function programProfileForm(config) {
        return {
            saving: false,
            activeTab: config.activeTab || 'presentation',
            contentTab: config.contentTab || 'overview',
            init() {
                if (!config.hasErrors) {
                    try {
                        const saved = JSON.parse(localStorage.getItem(config.storageKey) || 'null');
                        if (['presentation', 'content', 'layout', 'additional', 'faqs', 'contact', 'seo'].includes(saved?.activeTab)) this.activeTab = saved.activeTab;
                        if (Object.hasOwn(this.sectionLabels, saved?.contentTab)) this.contentTab = saved.contentTab;
                    } catch { /* Storage may be disabled or contain an outdated value. */ }
                }
                this.$watch('activeTab', () => this.rememberTabs());
                this.$watch('contentTab', () => this.rememberTabs());
                this.rememberTabs();
            },
            rememberTabs() {
                try {
                    localStorage.setItem(config.storageKey, JSON.stringify({ activeTab: this.activeTab, contentTab: this.contentTab }));
                } catch { /* Tab persistence is optional when browser storage is unavailable. */ }
            },
            navigateTabs(event) {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                const buttons = [...event.currentTarget.querySelectorAll('[role="tab"]')];
                const current = buttons.indexOf(event.target);
                if (current < 0) return;
                event.preventDefault();
                const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : (current + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length;
                buttons[next].click();
                this.$nextTick(() => buttons[next].focus());
            },
            revealInvalid(field) {
                const panel = field.closest('[data-program-tab]');
                if (panel) this.activeTab = panel.dataset.programTab;
                const contentPanel = field.closest('[data-content-tab]');
                if (contentPanel) this.contentTab = contentPanel.dataset.contentTab;
                this.$nextTick(() => field.focus());
            },
            async save(form) {
                if (this.saving) return;
                if (!window.WebCuratorEditors) { window.alert('The content editor is still loading. Please try again.'); return; }
                this.saving = true;
                try { await window.WebCuratorEditors.prepareFormSubmission(form); HTMLFormElement.prototype.submit.call(form); }
                catch (error) { this.saving = false; window.alert('Unable to prepare content for saving. Please try again.'); console.error(error); }
            },
            initCustomEditor(element, section) {
                const shell = element.querySelector('[data-editor-shell]');
                shell.dataset.shellId = section.key;
                shell.querySelector('[data-editor-output]').value = section.content;
                // Seed every cloned section before the shared initializer scans the form.
                setTimeout(() => window.WebCuratorEditors?.initAll(), 0);
            },
            heroId: config.heroId || '',
            heroUrl: config.heroUrl || '',
            sectionLabels: { overview: 'Overview', learning_outcomes: 'Learning outcomes', admission_requirements: 'Admission requirements', curriculum: 'Curriculum', career_opportunities: 'Career opportunities', fees_and_funding: 'Fees and funding' },
            presentation: {
                hero_layout: config.presentation?.hero_layout || 'split',
                content_layout: config.presentation?.content_layout || 'tabs',
                show_navigation: config.presentation?.show_navigation ?? true,
                section_order: [...new Set([...(config.presentation?.section_order || []), 'overview', 'learning_outcomes', 'admission_requirements', 'curriculum', 'career_opportunities', 'fees_and_funding'])],
            },
            faqs: (config.faqs || []).map((faq, index) => ({ ...faq, key: `faq-${index}` })),
            addFaq() { if (this.faqs.length < 20) this.faqs.push({ key: `faq-${Date.now()}-${Math.random()}`, question: '', answer: '' }); },
            moveContent(index, delta) { this.move(this.presentation.section_order, index, delta); },
            moveSection(index, delta) { this.move(this.sections, index, delta); },
            move(items, index, delta) { const target = index + delta; if (target >= 0 && target < items.length) { const [item] = items.splice(index, 1); items.splice(target, 0, item); } },
            sections: (config.sections || []).map((section, index) => ({ key: `${Date.now()}-${index}`, title: section.title || '', content: section.content || '' })),
            addSection() { if (this.sections.length < 12) this.sections.push({ key: `${Date.now()}-${Math.random()}`, title: '', content: '' }); },
            removeSection(index) { this.sections.splice(index, 1); },
            clearHero() { this.heroId = ''; this.heroUrl = ''; },
            async chooseHero(preferUpload) {
                const item = await window.WebCuratorMediaPicker?.open({ title: 'Choose program hero image', mediaType: 'image', uploadContext: 'program', preferUpload });
                if (item) { this.heroId = item.id; this.heroUrl = item.full_url || item.public_url || ''; }
            },
        };
    }
</script>
@endpush
@endsection
