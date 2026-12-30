@extends('web_curator::layouts.default')

@section('title', 'Website Appearance')

@php
    $entityWebBaseUrl = rtrim((string) config('web_curator.entity_web_base_url', ''), '/');
    if ($entityWebBaseUrl !== '' && !preg_match('#^https?://#i', $entityWebBaseUrl)) {
        $entityWebBaseUrl = '//' . ltrim($entityWebBaseUrl, '/');
    }
    $entitySlug = data_get($entity, 'entity_slug', data_get($entity, 'slug'));
    $entityWebsiteUrl = $entitySlug
        ? ($entityWebBaseUrl !== '' ? $entityWebBaseUrl . '/' . ltrim($entitySlug, '/') : '/' . ltrim($entitySlug, '/'))
        : null;
    $university = (int) data_get($entity, 'entity_id') === config('web_curator.university_id');
    $facultyOptions = json_decode($appearanceValues['site_features'] ?? '{}', true) ?: [];
    $bannerEditor = $faculty || $community;
    $unit = $associationUnit ?? $community ?? 'faculty';
    $bannerImage = match ($unit) {
        'hall' => 'nature-nstu.jpeg', 'club', 'association' => 'culture.webp', default => 'nstu-campus.jpg',
    };
    if ($university) {
        $entityWebsiteUrl = config('web_curator.university_url');
    }
    $previewFontFamilies = collect($fontOptions)
        ->flatten(1)
        ->pluck('bunny_family')
        ->filter()
        ->unique()
        ->implode('|');
@endphp

@push('styles')
    @include('web_curator::website_appearance.styles')
    @if ($previewFontFamilies !== '')
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family={{ urlencode($previewFontFamilies) }}" rel="stylesheet">
    @endif
@endpush

@section('dashboard-content')
<div
    class="space-y-6"
    x-data="websiteAppearanceForm({
        sessionCheck: @js(config('sso.enabled') ? route('sso.status') : null),
        userId: @js(session('ims_user.sub')),
        assignmentId: @js(session('ims_user.current_db_role_id')),
        scopeId: @js(request()->attributes->get('current_role_scope')),
        initialTab: @js(old('appearance_tab', session('appearance_tab'))),
        firstError: @js($errors->keys()[0] ?? null),
        initial: @js($appearanceValues),
        bannerEditor: @js($bannerEditor),
        club: @js($community === 'club'),
        motto: @js(old('club_motto', $facultyOptions['club_motto'] ?? '')),
        mottoMode: @js(old('club_motto_mode', $facultyOptions['club_motto_mode'] ?? 'replace')),
        facultyHero: @js(old('faculty_hero', $heroMode)),
        defaults: @js($appearanceDefaults),
        siteImages: @js(asset('site-images')),
        entity: @js($entity),
        imsLogo: @js(data_get($entity, 'cachedData.logo_url', data_get($entity, 'cached_data.logo_url'))),
        templates: @js($templates),
        fontOptions: @js($fontOptions),
        galleries: @js($galleries),
        gallerySections: @js((object) $gallerySections),
        members: @js($clubHome['members'] ?? []),
        leadershipLayout: @js($clubHome['layout'] ?? 'cards'),
        leadershipTitle: @js($clubHome['heading'] ?? ''),
        customBlocks: @js((object) ($clubHome['custom'] ?? [])),
        sectionOptions: @js($sectionOptions),
        sectionOrder: @js($sectionOrder),
        disabledSections: @js($disabledSections),
    })"
>
    <div class="page-header">
        <x-dashboard.breadcrumbs :items="[
            ['label' => 'Home', 'url' => route('dashboard.home'), 'home' => true],
            ['label' => 'Website Appearance'],
        ]" />
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <h2 class="page-title">Website Appearance</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Save all tabs with Ctrl+S or Cmd+S.
                </p>
            </div>
            @if ($entityWebsiteUrl)
                <a
                    href="{{ $entityWebsiteUrl }}"
                    target="_blank"
                    rel="noreferrer"
                    class="btn-base btn-outline inline-flex items-center gap-2 self-start md:self-auto"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 3h-6m6 0l-9 9m9-9v6" />
                        <path stroke-linecap="round" d="M21 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h6" />
                    </svg>
                    Visit Site
                </a>
            @endif
        </div>
    </div>

    @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif

    @php
        $tabs = ['layouts' => 'Layout', 'brand' => 'Branding', 'hero' => 'Hero', 'sections' => 'Homepage', 'updates' => 'Announcement and Links'];
    @endphp
    <form method="POST" data-enable-quick-save="true" action="{{ route('dashboard.web_curator.website_appearance.update') }}" class="appearance-editor space-y-5" @pageshow.window="saving = false"
          x-ref="editor" @submit.prevent="save($event)">
        @csrf
        @method('PUT')
        <input type="hidden" name="appearance_tab" :value="tab">
        @if (!empty($entity['is_new']))
            <div class="card">
                <label class="label-base" for="setup_slug">Website address</label>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm text-[var(--text-soft)]">{{ $entityWebBaseUrl }}/</span>
                    <input class="input-base" id="setup_slug" name="setup_slug" value="{{ old('setup_slug', $entitySlug) }}"
                           pattern="[a-z0-9_\-]+" maxlength="50" required>
                </div>
                <p class="help-text">This site currently uses IMS defaults. Saving will create a Web Curator profile. Keep the suggested address to preserve existing links.</p>
            </div>
        @endif
        <div x-cloak x-show="sessionError" role="alert" class="alert-error" x-ref="sessionError" tabindex="-1">
            <span x-text="sessionError"></span>
            <a href="{{ route('dashboard.home') }}" target="_blank" rel="noopener" class="font-semibold underline">Open dashboard in a new tab</a>
        </div>
        <div class="appearance-toolbar" x-ref="toolbar">
            <div role="tablist" aria-label="Appearance settings" @keydown="navigateTabs($event)">
                @foreach($tabs as $key => $label)
                    <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                        :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1"
                        @click="activate('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>
            <div class="appearance-actions">
                <a href="{{ route('dashboard.web_curator.index') }}" class="btn-base btn-outline btn-sm">Cancel</a>
                <button type="submit" aria-keyshortcuts="Control+S Meta+S" title="Save (Ctrl+S or Cmd+S)" class="btn-base btn-primary" :disabled="saving" x-text="saving ? 'Saving...' : 'Save changes'">Save changes</button>
            </div>
        </div>
        <section id="panel-brand" role="tabpanel" aria-labelledby="tab-brand" data-panel="brand" x-show="tab === 'brand'" x-cloak class="space-y-5">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Theme</h3>
            </div>

            <div class="space-y-6">
                <div class="grid gap-5 md:grid-cols-3">
                    <div>
                        <label for="accent" class="label-base">Accent</label>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-11 w-11 overflow-hidden rounded-lg border border-[var(--border-soft)] bg-[var(--surface)] shadow-sm" style="padding: 2px;">
                                <input type="color" name="accent" id="accent" x-model="form.accent" class="h-full w-full cursor-pointer border-0 bg-transparent p-0" style="appearance: none; -webkit-appearance: none; border-radius: 8px;">
                            </div>
                            <input type="text" x-model="form.accent" class="input-base flex-1 font-mono text-sm" maxlength="7">
                        </div>
                    </div>

                    <div>
                        <label for="accent_soft" class="label-base">Accent Soft</label>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-11 w-11 overflow-hidden rounded-lg border border-[var(--border-soft)] bg-[var(--surface)] shadow-sm" style="padding: 2px;">
                                <input type="color" name="accent_soft" id="accent_soft" x-model="form.accent_soft" class="h-full w-full cursor-pointer border-0 bg-transparent p-0" style="appearance: none; -webkit-appearance: none; border-radius: 8px;">
                            </div>
                            <input type="text" x-model="form.accent_soft" class="input-base flex-1 font-mono text-sm" maxlength="7">
                        </div>
                    </div>

                    <div>
                        <label for="surface_tint" class="label-base">Surface Tint</label>
                        <div class="mt-2 flex items-center gap-3">
                            <div class="h-11 w-11 overflow-hidden rounded-lg border border-[var(--border-soft)] bg-[var(--surface)] shadow-sm" style="padding: 2px;">
                                <input type="color" name="surface_tint" id="surface_tint" x-model="form.surface_tint" class="h-full w-full cursor-pointer border-0 bg-transparent p-0" style="appearance: none; -webkit-appearance: none; border-radius: 8px;">
                            </div>
                            <input type="text" x-model="form.surface_tint" class="input-base flex-1 font-mono text-sm" maxlength="7">
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    @foreach (['serif' => 'Display Font', 'sans' => 'Default Sans-Serif Font'] as $group => $label)
                        @php
                            $field = "default_{$group}_font";
                        @endphp
                        <div>
                            <label for="{{ $field }}" class="label-base">{{ $label }}</label>
                            <input type="hidden" name="original_fonts[{{ $field }}]" value="{{ $originalFonts[$field] ?? $appearanceValues[$field] }}">
                            <select name="{{ $field }}" id="{{ $field }}" x-model="form.{{ $field }}" class="select-base w-full">
                                @foreach ($fontOptions[$group] as $font)
                                    <option value="{{ $font['key'] }}" @selected($appearanceValues[$field] === $font['key'])>{{ $font['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>

                <div class="overflow-hidden rounded-2xl border border-[var(--border-soft)] bg-[var(--surface)]">
                    <div class="px-5 py-6" :style="themePreviewStyle">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em]" style="color: rgba(15, 23, 42, 0.72);">Preview</p>
                        <h4 class="mt-2 text-xl font-semibold text-slate-900" :style="{ fontFamily: selectedSerifFamily }" x-text="form.hero_title || defaults.hero_title"></h4>
                        <p class="mt-1 text-sm text-slate-700" :style="{ fontFamily: selectedSansFamily }" x-text="form.hero_subheading || defaults.hero_subheading"></p>
                        <div class="mt-4 inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold" :style="{ backgroundColor: form.accent_soft, color: form.accent }">
                            Accent
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Entity Logos</h3>
            </div>

            <input type="hidden" name="website_logo_on_light" x-model="form.website_logo_on_light">
            <input type="hidden" name="website_logo_on_dark" x-model="form.website_logo_on_dark">

            <div class="grid gap-5 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-[var(--border-soft)]">
                    <div class="flex min-h-40 items-center justify-center bg-slate-50 p-6">
                        <template x-if="logoPreview('website_logo_on_light')">
                            <img :src="logoPreview('website_logo_on_light')" alt="Logo preview for light backgrounds" class="max-h-24 max-w-full object-contain">
                        </template>
                        <template x-if="!logoPreview('website_logo_on_light')">
                            <p class="text-sm text-slate-500">No logo available</p>
                        </template>
                    </div>
                    <div class="border-t border-[var(--border-soft)] bg-[var(--surface)] p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h4 class="font-semibold text-[var(--text-strong)]">For light backgrounds</h4>
                                <p class="mt-1 text-xs text-[var(--text-soft)]" x-text="logoSourceLabel('website_logo_on_light')"></p>
                            </div>
                            <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline" x-show="hasLogoOverride('website_logo_on_light')" @click="clearLogo('website_logo_on_light')">Clear</button>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" class="btn-base btn-primary" @click="openLogoMediaPicker('website_logo_on_light', false)">Choose Image</button>
                            <button type="button" class="btn-base btn-secondary" @click="openLogoMediaPicker('website_logo_on_light', true)">Upload Image</button>
                        </div>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-[var(--border-soft)]">
                    <div class="flex min-h-40 items-center justify-center bg-slate-900 p-6">
                        <template x-if="logoPreview('website_logo_on_dark')">
                            <img :src="logoPreview('website_logo_on_dark')" alt="Logo preview for dark backgrounds" class="max-h-24 max-w-full object-contain">
                        </template>
                        <template x-if="!logoPreview('website_logo_on_dark')">
                            <p class="text-sm text-slate-400">No logo available</p>
                        </template>
                    </div>
                    <div class="border-t border-[var(--border-soft)] bg-[var(--surface)] p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h4 class="font-semibold text-[var(--text-strong)]">For dark backgrounds</h4>
                                @if ($faculty)
                                    <p class="help-text">A custom logo appears above the faculty name in the hero and in the footer.</p>
                                @endif
                                <p class="mt-1 text-xs text-[var(--text-soft)]" x-text="logoSourceLabel('website_logo_on_dark')"></p>
                            </div>
                            <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline" x-show="hasLogoOverride('website_logo_on_dark')" @click="clearLogo('website_logo_on_dark')">Clear</button>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <button type="button" class="btn-base btn-primary" @click="openLogoMediaPicker('website_logo_on_dark', false)">Choose Image</button>
                            <button type="button" class="btn-base btn-secondary" @click="openLogoMediaPicker('website_logo_on_dark', true)">Upload Image</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </section>
        <section id="panel-layouts" role="tabpanel" aria-labelledby="tab-layouts" data-panel="layouts" x-show="tab === 'layouts'" x-cloak class="space-y-5">
        @if($university)
            <div class="card">
                <div class="card-header"><h3 class="card-title">University homepage</h3></div>
                <p class="text-sm text-[var(--text-soft)]">The main site uses the NSTU layout. Edit the university name and campus image under Hero. Manage the navigation under Categories &amp; Menus.</p>
                <button type="button" class="btn-base btn-secondary mt-4" @click="activate('sections')">Arrange homepage sections</button>
            </div>
        @elseif ($bannerEditor)
            @include('web_curator::website_appearance.faculty')
        @else
        <div class="card">
            <div class="card-header"><h3 class="card-title">Website template</h3></div>
            <label for="template_key" class="label-base">Template</label>
            <select name="template_key" id="template_key" x-model="form.template_key" class="select-base w-full">
                <option value="">Use the default for this entity</option>
                @foreach ($templates as $template)
                    <option value="{{ $template['key'] }}">{{ $template['label'] }}</option>
                @endforeach
            </select>
            <p class="mt-1.5 text-xs text-[var(--text-soft)]" x-text="selectedTemplateDescription"></p>
        </div>
        @include('web_curator::website_appearance.layouts')
        @endif
        </section>
        <section id="panel-hero" role="tabpanel" aria-labelledby="tab-hero" data-panel="hero" x-show="tab === 'hero'" x-cloak class="space-y-5">
        <div class="card">
            <div class="card-header flex flex-wrap items-center justify-between gap-3">
                <h3 class="card-title">{{ $bannerEditor ? ucfirst($unit).' hero' : 'Hero' }}</h3>
                @if ($bannerEditor)
                    <input type="hidden" name="original_hero" value="{{ $heroMode }}">
                    <input type="hidden" name="faculty_hero" :value="facultyHero">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" class="toggle-switch" :checked="customHero"
                               @change="facultyHero = $event.target.checked ? 'custom' : 'default'" aria-controls="hero-fields">
                        Customize hero
                    </label>
                @endif
            </div>
            @if ($bannerEditor)
                @include('web_curator::website_appearance.faculty-hero')
                <p class="help-text" x-show="!customHero">
                    The banner uses the default image and the {{ $unit }} name from IMS.
                    @if ($heroMode === 'custom') Saving now will remove your custom hero settings. @endif
                </p>
                <p class="help-text" x-show="customHero">Leave the image empty to use the default banner. Turn off Customize hero and save to restore all defaults.</p>
            @endif
            @if ($community === 'club')
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="label-base" for="club_motto">Motto (optional)</label>
                        <input id="club_motto" name="club_motto" class="input-base w-full" maxlength="160"
                               x-model="motto" placeholder="Enter a motto in Bengali or English">
                        <p class="help-text">Leave blank to show the usual subtitle.</p>
                        @error('club_motto')<p role="alert" class="text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label-base" for="club_motto_mode">Motto display</label>
                        <select class="select-base w-full" id="club_motto_mode" name="club_motto_mode" x-model="mottoMode">
                            <option value="replace">Motto only</option>
                            <option value="both">Subtitle and motto</option>
                        </select>
                        <p class="help-text">The subtitle defaults to the Bengali name from IMS.</p>
                    </div>
                </div>
            @endif
            <fieldset id="hero-fields" class="min-w-0" @if($bannerEditor) x-show="customHero" :disabled="!customHero" @endif>
            <input type="hidden" name="hero_overlay_color" :value="heroOverlayRgba">
            <input type="hidden" name="website_hero_image" x-model="form.website_hero_image">

            <div class="grid gap-6 xl:grid-cols-2">
                <div class="space-y-5">
                    <div class="grid gap-4 grid-cols-1">
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="hero_title" class="label-base mb-0">Title</label>
                                <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline" @click="form.hero_title = defaults.hero_title">Reset</button>
                            </div>
                            <input type="text" name="hero_title" id="hero_title" x-model="form.hero_title" class="input-base w-full" maxlength="255">
                        </div>
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="hero_subheading" class="label-base mb-0">Subtitle</label>
                                <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline" @click="form.hero_subheading = defaults.hero_subheading">Reset</button>
                            </div>
                            <input type="text" name="hero_subheading" id="hero_subheading" x-model="form.hero_subheading" class="input-base w-full" maxlength="255">
                        </div>
                        <div>
                            <label for="hero_subheading_position" class="label-base">Subtitle Position</label>
                            <select name="hero_subheading_position" id="hero_subheading_position" x-model="form.hero_subheading_position" class="select-base w-full">
                                <option value="auto">Automatic</option>
                                <option value="above">Above title</option>
                                <option value="below">Below title</option>
                            </select>
                            <p class="help-text">{{ $bannerEditor ? 'Automatic places the subtitle below the name.' : 'Automatic places it below when a logo is available.' }}</p>
                        </div>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="hero_summary" class="label-base mb-0">Summary</label>
                            <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline" @click="form.hero_summary = defaults.hero_summary">Reset</button>
                        </div>
                        <textarea name="hero_summary" id="hero_summary" x-model="form.hero_summary" rows="4" class="textarea-base w-full" maxlength="1200"></textarea>
                    </div>

                </div>

                <div class="space-y-5 self-start">
                    <div class="grid gap-4 grid-cols-1">
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="website_hero_bg_type" class="label-base mb-0">Background</label>
                                <span class="text-sm font-medium opacity-0 select-none">Reset</span>
                            </div>
                            <select name="website_hero_bg_type" id="website_hero_bg_type" x-model="form.website_hero_bg_type" class="select-base w-full">
                                <option value="image">Image</option>
                                <option value="video">Video</option>
                            </select>
                        </div>

                        <div x-show="form.website_hero_bg_type === 'video'" x-cloak>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="website_hero_video" class="label-base mb-0">Video URL</label>
                                <span class="text-sm font-medium opacity-0 select-none">Reset</span>
                            </div>
                            <input
                                type="text"
                                name="website_hero_video"
                                id="website_hero_video"
                                @if($bannerEditor) :disabled="form.website_hero_bg_type !== 'video'" :required="customHero && form.website_hero_bg_type === 'video'" @endif
                                x-model="form.website_hero_video"
                                class="input-base w-full"
                                placeholder="https://example.com/hero-video.mp4"
                            >
                        </div>
                    </div>

                    <div class="grid gap-3 md:grid-cols-[minmax(0,1fr)_7rem]">
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="hero_overlay_hex" class="label-base mb-0">Overlay</label>
                                <span class="text-sm font-medium opacity-0 select-none">Reset</span>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="h-11 w-11 overflow-hidden rounded-lg border border-[var(--border-soft)] bg-[var(--surface)] shadow-sm" style="padding: 2px;">
                                    <input type="color" id="hero_overlay_hex" x-model="form.hero_overlay_hex" class="h-full w-full cursor-pointer border-0 bg-transparent p-0" style="appearance: none; -webkit-appearance: none; border-radius: 8px;">
                                </div>
                                <input type="text" x-model="form.hero_overlay_hex" class="input-base flex-1 font-mono text-sm" maxlength="7">
                            </div>
                        </div>
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="hero_overlay_alpha" class="label-base mb-0">Opacity</label>
                                <span class="text-sm font-medium opacity-0 select-none">Reset</span>
                            </div>
                            <input id="hero_overlay_alpha" type="number" min="0" max="100" step="1" x-model="form.hero_overlay_alpha" class="input-base w-full">
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="hero_title_color" class="label-base mb-0">Title Color</label>
                                <span class="text-sm font-medium opacity-0 select-none">Reset</span>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="h-11 w-11 overflow-hidden rounded-lg border border-[var(--border-soft)] bg-[var(--surface)] shadow-sm" style="padding: 2px;">
                                    <input type="color" name="hero_title_color" id="hero_title_color" x-model="form.hero_title_color" class="h-full w-full cursor-pointer border-0 bg-transparent p-0" style="appearance: none; -webkit-appearance: none; border-radius: 8px;">
                                </div>
                                <input type="text" x-model="form.hero_title_color" class="input-base flex-1 font-mono text-sm" maxlength="7">
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <label for="hero_subtitle_color" class="label-base mb-0">Subtitle Color</label>
                                <span class="text-sm font-medium opacity-0 select-none">Reset</span>
                            </div>
                            <div class="mt-2 flex items-center gap-3">
                                <div class="h-11 w-11 overflow-hidden rounded-lg border border-[var(--border-soft)] bg-[var(--surface)] shadow-sm" style="padding: 2px;">
                                    <input type="color" name="hero_subtitle_color" id="hero_subtitle_color" x-model="form.hero_subtitle_color" class="h-full w-full cursor-pointer border-0 bg-transparent p-0" style="appearance: none; -webkit-appearance: none; border-radius: 8px;">
                                </div>
                                <input type="text" x-model="form.hero_subtitle_color" class="input-base flex-1 font-mono text-sm" maxlength="7">
                            </div>
                        </div>
                    </div>

                    <div x-show="form.website_hero_bg_type === 'image'" x-cloak class="space-y-3">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn-base btn-primary" @click="openHeroMediaPicker(false)">Choose Image</button>
                            <button type="button" class="btn-base btn-secondary" @click="openHeroMediaPicker(true)">Upload Image</button>
                            <button type="button" class="btn-base btn-secondary" @click="clearHeroImage()" x-show="hasHeroImage">Clear</button>
                        </div>
                    </div>

                </div>
            </div>

            </fieldset>
            @unless ($bannerEditor)
            <div class="mt-6 overflow-hidden rounded-2xl border border-[var(--border-soft)] bg-[var(--surface)]">
                <div class="aspect-[16/6] bg-[var(--surface-muted)]">
                    <div class="relative h-full w-full">
                        <template x-if="form.website_hero_bg_type === 'image' && hasHeroImage">
                            <img :src="form.website_hero_image" alt="Hero preview" class="h-full w-full object-cover">
                        </template>
                        <template x-if="form.website_hero_bg_type === 'image' && !hasHeroImage">
                            <div class="flex h-full min-h-[100px] items-center justify-center px-6 text-center text-sm text-[var(--text-soft)]">
                                No hero image selected
                            </div>
                        </template>
                        <template x-if="form.website_hero_bg_type === 'video'">
                            <div class="flex h-full flex-col items-center justify-center gap-2 px-6 text-center text-sm text-white">
                                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m10 8 6 4-6 4V8Z" />
                                    <rect x="3" y="5" width="18" height="14" rx="2" />
                                </svg>
                                <span x-text="form.website_hero_video || 'No video URL provided'"></span>
                            </div>
                        </template>

                        <div class="absolute inset-0" :style="{ backgroundColor: heroOverlayRgba }"></div>

                        <div class="absolute inset-0 flex flex-col items-center justify-center px-6 text-center">
                            <template x-if="logoPreview('website_logo_on_dark')">
                                <img :src="logoPreview('website_logo_on_dark')" alt="" class="mb-4 max-h-14 max-w-24 object-contain">
                            </template>
                            <template x-if="hasSubtitle && effectiveSubtitlePosition === 'above'">
                                <p
                                    class="text-sm font-semibold uppercase tracking-[0.22em]"
                                    :style="{ color: form.hero_subtitle_color, fontFamily: selectedSansFamily }"
                                    x-text="form.hero_subheading"
                                ></p>
                            </template>
                            <h4
                                class="text-3xl font-semibold md:text-4xl"
                                :class="hasSubtitle && effectiveSubtitlePosition === 'above' ? 'mt-3' : ''"
                                :style="{ color: form.hero_title_color, fontFamily: selectedSerifFamily }"
                                x-text="form.hero_title || defaults.hero_title"
                            ></h4>
                            <template x-if="hasSubtitle && effectiveSubtitlePosition === 'below'">
                                <p
                                    class="mt-3 text-base italic"
                                    :style="{ color: form.hero_subtitle_color, fontFamily: selectedSerifFamily }"
                                    x-text="form.hero_subheading"
                                ></p>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            @endunless
        </div>
        </section>
        <section id="panel-sections" role="tabpanel" aria-labelledby="tab-sections" data-panel="sections" x-show="tab === 'sections'" x-cloak class="space-y-5">
        @unless ($university)
            <input type="hidden" name="gallery_editor" value="1">
            <template x-for="(block, key) in gallerySections" :key="key">
                <div hidden>
                    <input type="hidden" :name="'homepage_galleries[' + key + '][id]'" :value="block.id">
                    <input type="hidden" :name="'homepage_galleries[' + key + '][heading]'" :value="block.heading">
                    <input type="hidden" :name="'homepage_galleries[' + key + '][description]'" :value="block.description">
                    <input type="hidden" :name="'homepage_galleries[' + key + '][view]'" :value="block.view">
                </div>
            </template>
        @endunless
        <div class="card">
            <div class="card-header flex items-center justify-between gap-3">
                <h3 class="card-title">Homepage sections</h3>
                <button type="button" class="btn-base btn-secondary btn-sm" @click="resetSections()">Reset order</button>
            </div>

            <div class="space-y-2">
                <template x-for="(sectionKey, index) in sectionOrder" :key="sectionKey">
                    <div class="{{ $bannerEditor ? 'faculty-order' : '' }} flex min-h-[3.5rem] items-center gap-3 rounded-2xl border border-[var(--border-soft)] bg-[var(--surface)] px-4 py-2">
                        <input type="hidden" name="section_order[]" :value="sectionKey">
                        <template x-if="isSectionDisabled(sectionKey)">
                            <input type="hidden" name="disabled_sections[]" :value="sectionKey">
                        </template>

                        <div class="flex w-10 shrink-0 flex-col items-center gap-1">
                            <button type="button" class="btn-icon h-6 w-6 disabled:cursor-not-allowed disabled:opacity-100" :class="index === 0 ? 'text-gray-300 border-gray-200 bg-gray-50' : ''" @click="moveSection(index, -1)" :disabled="index === 0" aria-label="Move up">
                                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 14 6-6 6 6" />
                                </svg>
                            </button>
                            <button type="button" class="btn-icon h-6 w-6 disabled:cursor-not-allowed disabled:opacity-100" :class="index === sectionOrder.length - 1 ? 'text-gray-300 border-gray-200 bg-gray-50' : ''" @click="moveSection(index, 1)" :disabled="index === sectionOrder.length - 1" aria-label="Move down">
                                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m6 10 6 6 6-6" />
                                </svg>
                            </button>
                        </div>

                        <div class="order-position flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--surface-muted)] text-sm font-semibold text-[var(--text-soft)]" x-text="index + 1"></div>

                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-[var(--text-strong)] break-words" x-text="sectionLabel(sectionKey)"></p>
                            <template x-if="gallerySections[sectionKey]">
                                <p class="help-text" x-text="gallerySummary(gallerySections[sectionKey])"></p>
                            </template>
                            @if ($faculty)
                                <p class="help-text" x-show="['research','events'].includes(sectionKey)">Includes research and events from departments automatically</p>
                                <p class="help-text" x-show="['news','notices'].includes(sectionKey)">Only faculty posts and posts with an approved faculty tag</p>
                            @endif
                            @if ($bannerEditor)
                                @if ($community === 'club')
                                    <p class="help-text" x-show="sectionKey === 'committee'" x-text="(leadershipTitle.trim() || 'Executive Committee') + ' · ' + members.length + ' listed'"></p>
                                    <p class="help-text" x-show="sectionKey === 'events'">Uses the start and end dates on published Event posts.</p>
                                    <p class="help-text" x-show="sectionKey === 'recent_events'">The latest completed event leads with its image and excerpt.</p>
                                @endif
                                <p class="help-text" x-show="sectionKey === 'spotlight'">Manage under Announcement and Links</p>
                                <p class="help-text" x-show="sectionKey === 'head_message'">Edit content in Entity Profile</p>
                            @endif
                        </div>

                        <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline"
                                x-show="gallerySections[sectionKey]" @click="configureGallery(sectionKey)">Configure</button>
                        @if ($community === 'club')
                            <button type="button" class="text-sm font-medium text-[var(--accent)] hover:underline"
                                    x-show="sectionKey === 'committee' || customBlocks[sectionKey]" @click="focusBlock(sectionKey)">Edit</button>
                        @endif
                        <label class="shrink-0">
                            <input
                                type="checkbox"
                                class="toggle-switch"
                                :aria-label="sectionLabel(sectionKey)"
                                :checked="!isSectionDisabled(sectionKey)"
                                @change="toggleSection(sectionKey)"
                            >
                        </label>
                    </div>
                </template>
            </div>
            @unless ($university)
                <button type="button" class="btn-base btn-secondary btn-sm mt-4" @click="addGallery()">+ Add gallery section</button>
                @if ($community === 'club')
                    <button type="button" class="btn-base btn-secondary btn-sm mt-4" :disabled="Object.keys(customBlocks).length >= 12" @click="addBlock()">+ Add custom section</button>
                @endif
            @endunless
        </div>
        @if ($community === 'club')
            @include('web_curator::website_appearance.club')
        @endif
        <div class="card min-w-0" x-ref="galleryEditor" x-show="activeGalleryKey" x-cloak>
            <div class="card-header flex flex-wrap items-center justify-between gap-3">
                <h3 class="card-title">Gallery section <span x-text="sectionOrder.indexOf(activeGalleryKey) + 1"></span></h3>
                @unless ($university)
                    <button type="button" class="text-sm font-medium text-red-700 hover:underline" @click="removeGallery()">Remove section</button>
                @endunless
            </div>

            <div class="space-y-3">
                <div>
                    <label for="featured_gallery_id" class="label-base">Gallery</label>
                    <select @if($university) name="featured_gallery_id" @endif id="featured_gallery_id" x-model="activeGallery.id" class="select-base w-full">
                        <option value="">Use auto-selected featured gallery</option>
                        @foreach ($galleries as $gallery)
                            <option value="{{ $gallery['id'] }}">{{ $gallery['title'] }} ({{ $gallery['status'] }})</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-sm text-[var(--text-soft)]" x-show="!activeGallery.id">
                    Automatically uses the most recently published gallery marked as featured.
                </p>
                <p x-show="selectedGallery && !selectedGallery.live" role="status"
                   class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <strong>Unpublished gallery.</strong> This preview is not visible on the homepage until the gallery is published.
                </p>
                <div class="min-w-0 space-y-2 text-sm text-[var(--text-soft)]" aria-live="polite">
                    <p x-show="!selectedGallery" x-text="activeGallery.id ? 'The selected gallery is unavailable.' : 'No published gallery is marked as featured.'"></p>
                    <p x-show="previewState === 'loading'">Loading photos…</p>
                    <p x-show="previewState === 'error'">
                        Could not load the preview.
                        <button type="button" class="underline" @click="loadGalleryPreview(galleryPreviewUrl)">Try again</button>
                    </p>
                    <p x-show="previewState === 'ready' && !galleryPhotos.length">No photos to show. Add images in the gallery editor.</p>
                    <div x-show="galleryPhotos.length" class="space-y-2" style="container-type:inline-size">
                        <p><strong x-text="selectedGallery?.title"></strong> &middot; <span x-text="galleryPhotos.length + (galleryPhotos.length === 1 ? ' photo' : ' photos')"></span></p>
                        <div class="flex gap-2 overflow-x-auto pb-2" tabindex="0" role="group" aria-label="Gallery photos">
                            <template x-for="(photo, index) in galleryPhotos" :key="index + photo.url">
                                <img :src="photo.thumbnail" :alt="photo.alt || 'Photo ' + (index + 1)" :title="photo.alt"
                                     x-on:error.once="$el.src = photo.url" loading="lazy" class="h-20 w-28 shrink-0 rounded-lg object-cover">
                            </template>
                        </div>
                    </div>
                </div>
                <a x-show="selectedGallery" :href="selectedGallery?.editUrl" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1 text-sm font-medium text-[var(--accent)] hover:underline">
                    Edit gallery
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18 18 6M6 6h12v12"/></svg>
                </a>
            </div>
            @unless ($university)
            <div class="mt-5 space-y-5 border-t border-[var(--border-soft)] pt-5">
                <div>
                    <label for="featured_gallery_heading" class="label-base">Gallery heading</label>
                    <input id="featured_gallery_heading" x-model="activeGallery.heading" class="input-base w-full" maxlength="120"
                           placeholder="Featured gallery" aria-describedby="gallery-heading-help">
                    <p id="gallery-heading-help" class="mt-2 text-sm text-[var(--text-soft)]">
                        Visitors see this heading, not the gallery name. Leave blank to use “Featured gallery”.
                    </p>
                </div>
                <div>
                    <div class="flex items-baseline justify-between gap-2">
                        <label for="featured_gallery_description" class="label-base">Description (optional)</label>
                        <span id="gallery-description-count" class="text-sm text-[var(--text-soft)]"
                              x-text="(activeGallery.description || '').length + ' / 300'"></span>
                    </div>
                    <textarea id="featured_gallery_description" class="textarea-base w-full" rows="3" maxlength="300"
                              x-model="activeGallery.description" aria-describedby="gallery-description-count"
                              placeholder="Add a short introduction below the gallery heading."></textarea>
                </div>
                <fieldset>
                    <legend class="label-base">View mode</legend>
                    @php
                        $galleryModes = [
                            'slider' => ['Slider', 'One photo at a time with playback controls.'],
                            'grid-row' => ['Grid (single row)', 'Advances one photo every 4 seconds when the row overflows.'],
                            'grid' => ['Grid (multi row)', 'Evenly sized photos in rows.'],
                            'masonry' => ['Masonry', 'Stacked photos with their original proportions.'],
                        ];
                    @endphp
                    <div class="design-picker gallery-picker">
                        @foreach ($galleryModes as $mode => [$label, $description])
                            <label>
                                <span class="design-sketch sketch-gallery-{{ $mode }}" aria-hidden="true"><i></i><i></i><i></i></span>
                                <input type="radio" name="gallery_layout_picker" value="{{ $mode }}" x-model="activeGallery.view">
                                {{ $label }}
                                <small>{{ $description }}</small>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </div>
            @endunless
        </div>
        </section>
        <section id="panel-updates" role="tabpanel" aria-labelledby="tab-updates" data-panel="updates" x-show="tab === 'updates'" x-cloak class="space-y-5">
        @include('web_curator::website_appearance.features')
        </section>
    </form>
</div>

@include('web_curator::partials.media-picker', [
    'mediaType' => 'image',
    'libraryUrl' => route('dashboard.web_curator.media.library-items'),
    'uploadUrl' => route('dashboard.web_curator.media.upload'),
    'uploadContext' => 'website-appearance',
])

@push('scripts')
<script>
    function websiteAppearanceForm(config) {
        const defaults = config.defaults;
        const tabKey = `web-curator:appearance:${config.userId}:${config.entity?.entity_id ?? config.scopeId}`;
        let initialTab = config.initialTab;
        try {
            initialTab ??= sessionStorage.getItem(tabKey);
        } catch {
            // Storage may be disabled in this browser.
        }

        return {
            tab: initialTab || 'layouts',
            facultyHero: config.facultyHero,
            get customHero() { return this.facultyHero === 'custom'; },
            get bannerTitle() { return (this.customHero && this.form.hero_title) || this.defaults.hero_title || ''; },
            saving: false,
            sessionError: '',
            selectTab(key) {
                this.tab = key;
                try {
                    sessionStorage.setItem(tabKey, key);
                } catch {
                    // Tab navigation still works without storage.
                }
            },
            activate(key) {
                this.selectTab(key);
                this.$nextTick(() => {
                    const button = document.getElementById('tab-' + key);
                    button?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                    const top = this.$refs.toolbar.getBoundingClientRect().top;
                    if (this.$refs.editor.getBoundingClientRect().top < top) {
                        this.$refs.editor.scrollIntoView({block:'start'});
                    }
                });
            },
            navigateTabs(event) {
                const buttons = [...event.currentTarget.querySelectorAll('button')];
                const i = buttons.indexOf(event.target);
                const index = {ArrowRight:i+1, ArrowLeft:i-1, Home:0, End:buttons.length-1}[event.key];
                if (index === undefined) return;
                event.preventDefault();
                const next = buttons[(index+buttons.length)%buttons.length];
                next.click();
                next.focus({preventScroll:true});
            },
            async save(event) {
                const form = event.target;
                const field = form.querySelector(':invalid');
                if (field) {
                    const panel = field.closest('[data-panel]');
                    if (panel) this.activate(panel.dataset.panel);
                    this.$nextTick(() => {
                        field.scrollIntoView({block:'center'});
                        field.reportValidity();
                    });
                    return;
                }
                if (this.saving) return;
                this.saving = true;
                this.sessionError = '';
                if (config.sessionCheck) {
                    try {
                        const response = await fetch(config.sessionCheck, {
                            headers: { Accept: 'application/json' }, cache: 'no-store', redirect: 'error',
                            signal: AbortSignal.timeout(15000),
                        });
                        if (!response.ok) throw new Error();
                        const { authenticated, user, csrf } = await response.json();
                        const role = user?.db_roles?.find(r => r.assignment_id === config.assignmentId);
                        if (!authenticated || !role || user.sub !== config.userId ||
                            user.current_db_role_id !== config.assignmentId || role.scope_entity_id !== config.scopeId) {
                            this.sessionError = 'Your session expired or your role changed. Sign in with the same account and select the original role, then return here and save again.';
                        } else if (csrf) {
                            form.elements.namedItem('_token').value = csrf;
                        } else {
                            throw new Error();
                        }
                    } catch {
                        this.sessionError = 'Could not verify your session. Your changes are still here. Try saving again.';
                    }
                    if (this.sessionError) {
                        this.saving = false;
                        this.$nextTick(() => this.$refs.sessionError.focus());
                        return;
                    }
                }
                form.submit();
            },
            entity: config.entity || {},
            imsLogo: String(config.imsLogo || '').trim(),
            templates: Array.isArray(config.templates) ? config.templates : [],
            fontOptions: config.fontOptions || {},
            galleries: Array.isArray(config.galleries) ? config.galleries : [],
            gallerySections: config.gallerySections,
            leadershipLayout: config.leadershipLayout,
            leadershipTitle: config.leadershipTitle,
            members: config.members.map((member, i) => ({
                ...member, id: member.id || 'legacy_' + i, reports_to: member.reports_to || '',
            })),
            get memberGroups() {
                return [...new Set(this.members.map(m => m.group?.trim()).filter(Boolean))];
            },
            addMember() {
                this.members.push({id:'m_' + Date.now(), name:'', role:'', group:'', reports_to:'', detail:'', photo:''});
            },
            removeMember(index) {
                const [removed] = this.members.splice(index, 1);
                for (const member of this.members) {
                    if (member.reports_to === removed.id) member.reports_to = '';
                }
            },
            reportingOptions(member) {
                const children = new Map();
                for (const person of this.members) {
                    if (!children.has(person.reports_to)) children.set(person.reports_to, []);
                    children.get(person.reports_to).push(person.id);
                }
                // Set iteration also visits newly added descendants.
                const excluded = new Set([member.id]);
                for (const id of excluded) {
                    for (const child of children.get(id) || []) excluded.add(child);
                }
                return this.members.filter(person => !excluded.has(person.id));
            },
            customBlocks: config.customBlocks,
            focusBlock(key) {
                this.$nextTick(() => document.getElementById('block-' + key)?.focus());
            },
            addBlock() {
                const key = 'custom_' + Date.now();
                this.customBlocks[key] = { heading: '', body: '', label: '', url: '' };
                this.sectionOrder.push(key);
                this.focusBlock(key);
            },
            removeBlock(key) {
                if (!confirm('Remove this section and its content?')) return;
                this.sectionOrder = this.sectionOrder.filter(k => k !== key);
                this.disabledSections = this.disabledSections.filter(k => k !== key);
                delete this.customBlocks[key];
            },
            async pickPortrait(member) {
                const item = await window.WebCuratorMediaPicker.open({
                    title: 'Choose a portrait', mediaType: 'image', uploadContext: 'website-appearance',
                });
                if (item) member.photo = item.full_url || item.public_url || '';
            },
            activeGalleryKey: config.sectionOrder.find(key => config.gallerySections[key]) || '',
            galleryPhotos: [],
            previewState: '',
            sectionOptions: config.sectionOptions || {},
            defaults,
            form: {
                template_key: config.initial.template_key || '',
                hero_title: config.initial.hero_title || '',
                hero_subheading: config.initial.hero_subheading || '',
                hero_subheading_position: config.initial.hero_subheading_position || 'auto',
                hero_summary: config.initial.hero_summary || '',
                hero_overlay_hex: '#0f172a',
                hero_overlay_alpha: 28,
                hero_title_color: config.initial.hero_title_color || '#ffffff',
                hero_subtitle_color: config.initial.hero_subtitle_color || '#e2e8f0',
                default_serif_font: config.initial.default_serif_font || 'source-serif-4',
                default_sans_font: config.initial.default_sans_font || 'source-sans-3',
                website_logo_on_light: config.initial['website-logo-on-light'] || '',
                website_logo_on_dark: config.initial['website-logo-on-dark'] || '',
                website_hero_bg_type: config.initial['website-hero-bg-type'] || 'image',
                website_hero_image: config.initial['website-hero-image'] || '',
                website_hero_video: config.initial['website-hero-video'] || '',
                accent: config.initial.accent || '#0e7490',
                accent_soft: config.initial.accent_soft || '#dbeafe',
                surface_tint: config.initial.surface_tint || '#f8fafc',
            },
            sectionOrder: Array.isArray(config.sectionOrder) ? [...config.sectionOrder] : Object.keys(config.sectionOptions || {}),
            disabledSections: Array.isArray(config.disabledSections) ? [...config.disabledSections] : [],

            get hasHeroImage() {
                return String(this.form.website_hero_image || '').trim() !== '';
            },

            motto: typeof config.motto === 'string' ? config.motto : '',
            mottoMode: config.mottoMode,
            get bannerSubtitle() {
                const subtitle = this.customHero && this.hasSubtitle ? this.form.hero_subheading : this.defaults.hero_subheading;
                if (config.club && this.motto.trim() && (this.mottoMode !== 'both' || this.motto.trim() === subtitle)) return '';
                return subtitle;
            },

            get hasSubtitle() {
                return String(this.form.hero_subheading || '').trim() !== '';
            },

            get effectiveSubtitlePosition() {
                if (this.form.hero_subheading_position === 'above' || this.form.hero_subheading_position === 'below') {
                    return this.form.hero_subheading_position;
                }

                return config.bannerEditor || this.logoPreview('website_logo_on_dark') ? 'below' : 'above';
            },

            hasLogoOverride(field) {
                return String(this.form[field] || '').trim() !== '';
            },

            logoPreview(field) {
                if (config.club) return String(this.form[field] || '').trim() || this.imsLogo;
                if (config.bannerEditor && !this.hasLogoOverride(field)) {
                    return config.siteImages + (field === 'website_logo_on_dark' ? '/NSTU_Logo_White.png' : '/NSTU_Logo.png');
                }
                return String(this.form[field] || '').trim() || this.imsLogo;
            },

            logoSourceLabel(field) {
                if (this.hasLogoOverride(field)) return 'Using website override';
                if (config.club) return this.imsLogo ? 'Using IMS logo' : 'No logo configured';
                if (config.bannerEditor) return field === 'website_logo_on_dark' ? 'Default footer crest' : 'Default homepage crest';
                if (this.imsLogo) return 'Using IMS logo';
                return 'No logo configured';
            },

            get selectedTemplate() {
                return this.templates.find((template) => template.key === this.form.template_key) || null;
            },

            get selectedTemplateLabel() {
                return this.selectedTemplate?.label || 'Entity-type default template';
            },

            get selectedTemplateDescription() {
                return this.selectedTemplate?.description || 'Uses the default template resolved for this entity type.';
            },

            get heroOverlayRgba() {
                const alpha = Math.max(0, Math.min(100, Number(this.form.hero_overlay_alpha || 0))) / 100;
                const hex = String(this.form.hero_overlay_hex || '#0f172a').replace('#', '');
                const normalized = hex.length === 3 ? hex.split('').map((char) => char + char).join('') : hex.padEnd(6, '0').slice(0, 6);
                const r = Number.parseInt(normalized.slice(0, 2), 16);
                const g = Number.parseInt(normalized.slice(2, 4), 16);
                const b = Number.parseInt(normalized.slice(4, 6), 16);
                return `rgba(${r}, ${g}, ${b}, ${alpha.toFixed(2)})`;
            },

            get selectedSerifFamily() {
                return this.findFontFamily('serif', this.form.default_serif_font);
            },

            get selectedSansFamily() {
                return this.findFontFamily('sans', this.form.default_sans_font);
            },

            get themePreviewStyle() {
                return {
                    backgroundColor: this.form.surface_tint,
                    borderTop: `4px solid ${this.form.accent}`,
                };
            },

            destroy() {
                this.headerObserver?.disconnect();
            },
            init() {
                this.$watch('galleryPreviewUrl', url => this.loadGalleryPreview(url));
                this.loadGalleryPreview(this.galleryPreviewUrl);
                const header = document.querySelector('.dashboard-topbar');
                if (header) {
                    this.headerObserver = new ResizeObserver(() => {
                        this.$refs.editor.style.setProperty('--header-height', header.offsetHeight + 'px');
                    });
                    this.headerObserver.observe(header);
                }
                this.$nextTick(() => {
                    const form = this.$refs.editor;
                    form.noValidate = true;
                    const name = config.firstError?.replace(/\.([^.]+)/g, '[$1]');
                    const field = name && form.elements.namedItem(name);
                    const section = field?.closest?.('[data-panel]');
                    const key = section?.dataset.panel ?? this.tab;
                    const valid = [...form.querySelectorAll('[data-panel]')].some(el => el.dataset.panel === key);
                    if (valid && key !== 'layouts' && !config.firstError) this.activate(key);
                    else this.selectTab(valid ? key : 'layouts');
                });
                const parsed = this.parseOverlayColor(config.initial.hero_overlay_color || 'rgba(15, 23, 42, 0.28)');
                this.form.hero_overlay_hex = parsed.hex;
                this.form.hero_overlay_alpha = parsed.alpha;
            },

            parseOverlayColor(value) {
                const input = String(value || '').trim();

                if (/^#[0-9a-fA-F]{8}$/.test(input)) {
                    const hex = `#${input.slice(1, 7)}`;
                    const alpha = Math.round((Number.parseInt(input.slice(7, 9), 16) / 255) * 100);
                    return { hex, alpha };
                }

                const rgbaMatch = input.match(/^rgba?\(([^)]+)\)$/i);
                if (rgbaMatch) {
                    const parts = rgbaMatch[1].split(',').map((part) => part.trim());
                    if (parts.length >= 3) {
                        const toHex = (value) => Number.parseInt(value, 10).toString(16).padStart(2, '0');
                        const hex = `#${toHex(parts[0])}${toHex(parts[1])}${toHex(parts[2])}`;
                        const alpha = parts[3] !== undefined ? Math.round(Number.parseFloat(parts[3]) * 100) : 100;
                        return { hex, alpha: Number.isFinite(alpha) ? alpha : 100 };
                    }
                }

                if (/^#[0-9a-fA-F]{6}$/.test(input)) {
                    return { hex: input, alpha: 100 };
                }

                return { hex: '#0f172a', alpha: 28 };
            },

            findFontFamily(group, key) {
                const options = Array.isArray(this.fontOptions[group]) ? this.fontOptions[group] : [];
                return options.find((font) => font.key === key)?.family || '';
            },

            sectionLabel(key) {
                if (this.customBlocks[key]) return this.customBlocks[key].heading?.trim() || 'Custom section';
                return this.sectionOptions[key] || this.gallerySections[key]?.heading?.trim() || 'Featured gallery';
            },

            gallerySummary(block) {
                const gallery = this.galleryFor(block);
                const layout = { slider: 'Slider', 'grid-row': 'Single row', grid: 'Multi row', masonry: 'Masonry' };
                return [gallery?.title || (block.id ? 'Unavailable' : 'Automatic'), layout[block.view],
                    gallery && !gallery.live ? 'Unpublished' : ''].filter(Boolean).join(' · ');
            },

            addGallery() {
                const key = 'gallery_' + Date.now();
                const unused = this.galleries.find(g => !Object.values(this.gallerySections).some(block => this.galleryFor(block)?.id === g.id));
                this.gallerySections[key] = { id: String(unused?.id ?? ''), heading: '', description: '', view: 'slider' };
                this.sectionOrder.push(key);
                this.configureGallery(key);
            },

            configureGallery(key) {
                this.activeGalleryKey = key;
                this.$nextTick(() => {
                    this.$refs.galleryEditor.scrollIntoView({ block: 'center' });
                    document.getElementById('featured_gallery_id').focus({ preventScroll: true });
                });
            },

            removeGallery() {
                if (!confirm('Remove this section from the homepage? The gallery stays in the Media Library.')) return;
                const key = this.activeGalleryKey;
                this.sectionOrder = this.sectionOrder.filter(k => k !== key);
                this.disabledSections = this.disabledSections.filter(k => k !== key);
                delete this.gallerySections[key];
                this.activeGalleryKey = this.sectionOrder.find(k => this.gallerySections[k]) || '';
            },

            get activeGallery() {
                return this.gallerySections[this.activeGalleryKey] || {};
            },

            galleryFor(block) {
                if (block.id) return this.galleries.find(g => String(g.id) === block.id);
                return this.galleries.filter(g => g.featuredAt).sort((a, b) => b.featuredAt - a.featuredAt)[0];
            },

            get selectedGallery() {
                return this.activeGalleryKey ? this.galleryFor(this.activeGallery) : null;
            },

            get galleryPreviewUrl() {
                return this.tab === 'sections' ? this.selectedGallery?.previewUrl : null;
            },

            async loadGalleryPreview(url) {
                this.galleryPhotos = [];
                this.previewState = url ? 'loading' : '';
                if (!url) return;

                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error('Preview unavailable');
                    const { photos } = await response.json();
                    if (url !== this.galleryPreviewUrl) return;
                    this.galleryPhotos = photos;
                    this.previewState = 'ready';
                } catch {
                    if (url === this.galleryPreviewUrl) this.previewState = 'error';
                }
            },

            moveSection(index, delta) {
                const targetIndex = index + delta;
                if (targetIndex < 0 || targetIndex >= this.sectionOrder.length) {
                    return;
                }

                const next = [...this.sectionOrder];
                const [moved] = next.splice(index, 1);
                next.splice(targetIndex, 0, moved);
                this.sectionOrder = next;
            },

            resetSections() {
                this.sectionOrder = [...Object.keys(this.sectionOptions), ...Object.keys(this.gallerySections), ...Object.keys(this.customBlocks)];
                this.disabledSections = [];
            },

            isSectionDisabled(sectionKey) {
                return this.disabledSections.includes(sectionKey);
            },

            toggleSection(sectionKey) {
                if (this.isSectionDisabled(sectionKey)) {
                    this.disabledSections = this.disabledSections.filter((value) => value !== sectionKey);
                    return;
                }

                this.disabledSections = [...this.disabledSections, sectionKey];
            },

            clearHeroImage() {
                this.form.website_hero_image = '';
            },

            clearLogo(field) {
                this.form[field] = '';
            },

            async openLogoMediaPicker(field, preferUpload = false) {
                const picker = window.WebCuratorMediaPicker;
                if (!picker?.open) {
                    return;
                }

                const item = await picker.open({
                    title: field === 'website_logo_on_dark' ? 'Choose logo for dark backgrounds' : 'Choose logo for light backgrounds',
                    mediaType: 'image',
                    uploadContext: 'website-appearance',
                    preferUpload,
                });

                if (item) {
                    this.form[field] = item.full_url || item.public_url || '';
                }
            },

            async openHeroMediaPicker(preferUpload = false) {
                const picker = window.WebCuratorMediaPicker;
                if (!picker?.open) {
                    return;
                }

                const item = await picker.open({
                    title: 'Choose hero image',
                    mediaType: 'image',
                    uploadContext: 'website-appearance',
                    preferUpload,
                });

                if (!item) {
                    return;
                }

                this.form.website_hero_image = item.full_url || item.public_url || '';
            },
        };
    }
</script>
@endpush
@endsection
