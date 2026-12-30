<?php

namespace UasDashboard\WebCurator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use UasDashboard\WebCurator\Concerns\InteractsWithWebApi;
use UasDashboard\WebCurator\Services\AssociationTemplate;

class WebsiteAppearanceController extends Controller
{
    use InteractsWithWebApi;

    private const SETTINGS_GROUP = 'Website appearance';

    private const HERO_KEYS = [
        'hero_title', 'hero_subheading', 'hero_summary', 'hero_subheading_position',
        'hero_overlay_color', 'hero_title_color', 'hero_subtitle_color',
        'website-hero-bg-type', 'website-hero-image', 'website-hero-video',
    ];

    private const REQUIRED_KEYS = [
        'accent' => 'string',
        'accent_soft' => 'string',
        'surface_tint' => 'string',
        'website-hero-bg-type' => 'string',
        'hero_subheading' => 'string',
        'hero_subheading_position' => 'string',
        'homepage_sections_order' => 'string',
        'homepage_sections_disabled' => 'string',
    ];

    private const OPTIONAL_KEYS = [
        'site_features' => 'string',
        'template_key' => 'string',
        'hero_title' => 'string',
        'hero_summary' => 'string',
        'hero_overlay_color' => 'string',
        'hero_title_color' => 'string',
        'hero_subtitle_color' => 'string',
        'default_serif_font' => 'string',
        'default_sans_font' => 'string',
        'featured_gallery_id' => 'string',
        'homepage_galleries' => 'json',
        'club_home' => 'json',
        'website-logo-on-light' => 'string',
        'website-logo-on-dark' => 'string',
        'website-hero-image' => 'string',
        'website-hero-video' => 'string',
    ];

    private const SECTION_ORDER = [
        'spotlight' => 'Featured links',
        'head_message' => 'About & head message',
        'academic_programs' => 'Academic Programs',
        'research' => 'Research',
        'news' => 'News',
        'notices' => 'Notices',
        'events' => 'Events & Activities',
        'scholarships' => 'Scholarships',
        'other_updates' => 'Other Updates',
        'featured_gallery' => 'Featured Gallery',
    ];

    public function edit(Request $request)
    {
        $context = $this->entityContext($request);
        $entityId = $context['entity_id'];

        if (!$entityId) {
            return redirect()->route('dashboard.home')->with('error', 'No entity scope set for this role.');
        }

        try {
            $settingsResponse = $this->webApiClient($request)->get($this->webApiUrl('editor/entity/settings'), [
                'entity_id' => $entityId,
            ]);

            $entityResponse = $this->webApiClient($request)->get($this->webApiUrl('entity/profile'), [
                'entity_id' => $entityId,
            ]);

            $galleriesResponse = $this->webApiClient($request)->get($this->webApiUrl('editor/galleries'), [
                'fetch_all' => true,
            ]);

            if (!$settingsResponse->successful() || !$entityResponse->successful() || !$galleriesResponse->successful()) {
                return redirect()
                    ->route('dashboard.web_curator.index')
                    ->with('error', 'Failed to load website appearance settings.');
            }

            $entity = $this->normalizeEntity((array) $this->responseData($entityResponse, []), $context);
            $appearanceSettings = $this->settingsCollection($settingsResponse)
                ->where('key_group', self::SETTINGS_GROUP)
                ->keyBy('setting_key');

            $associationUnit = AssociationTemplate::unit($entity);
            $templates = $this->templateOptionsForEntity($entity, $associationUnit !== null);
            $community = match ($templates[0]['key'] ?? '') {
                'hall-residence' => 'hall',
                'club-studio' => 'club',
                default => null,
            };
            $defaults = $this->defaultAppearance($entity, $community);
            $faculty = ($templates[0]['key'] ?? '') === 'faculty-collection';
            $values = $defaults;

            foreach ($appearanceSettings as $settingKey => $setting) {
                $values[$settingKey] = data_get($setting, 'value');
            }

            $fontOptions = config('web_curator.website_font_options', []);
            $sectionOrder = $this->normalizeSectionOrder((string) ($values['homepage_sections_order'] ?? ''));
            $sectionOptions = self::SECTION_ORDER;
            if ($faculty) {
                $sectionOptions = [
                    'head_message' => 'About & dean’s message',
                    'spotlight' => 'Department directory',
                ] + self::SECTION_ORDER;
            }
            if ((int) $entityId === config('web_curator.university_id')) {
                $sectionOptions = array_replace($sectionOptions, [
                    'head_message' => 'About NSTU & Vice-Chancellor',
                    'academic_programs' => 'Study at NSTU',
                    'news' => 'News & press releases',
                    'events' => 'Events',
                    'other_updates' => 'Campus life & activities',
                    'featured_gallery' => 'Campus in pictures',
                ]);
            }
            $type = Str::lower(trim((string) data_get($entity, 'cachedData.entity_type', '')));
            $introSnippets = null;
            if (!$community && in_array($type, ['department', 'academic department', 'institute', 'school'], true)) {
                try {
                    $response = $this->webApiClient($request)->get($this->webApiUrl('editor/snippets'), ['summary' => 1]);
                    if ($response->successful()) {
                        $introSnippets = collect($response->json('data', []))->keyBy('id');
                    }
                } catch (\Illuminate\Http\Client\HttpClientException $exception) {
                    report($exception);
                }
            }
            $clubHome = [];
            if ($community === 'club') {
                $stored = $values['club_home'] ?? [];
                $clubHome = is_string($stored) ? json_decode($stored, true) : $stored;
                $clubHome = $request->old('club_home', is_array($clubHome) ? $clubHome : []);
                $clubHome = is_array($clubHome) ? $clubHome : [];
                $clubHome['members'] = array_values(array_filter((array) ($clubHome['members'] ?? []), 'is_array'));
                $clubHome['custom'] = collect($clubHome['custom'] ?? [])
                    ->filter(fn ($block, $key) => is_array($block) && preg_match('/^custom_[0-9]+$/D', $key))->all();
            }
            $priority = match ($type) {
                'hall', 'student hall', 'residential hall', 'residence hall' => ['spotlight', 'notices', 'head_message'],
                'faculty' => ['head_message', 'spotlight'],
                'department', 'academic department', 'institute', 'school' => $values['template_key'] === 'institute-focus'
                    ? ['spotlight', 'research'] : [],
                default => [],
            };
            if ($community === 'club') {
                $priority = ['events', 'notices', 'recent_events', 'committee', 'head_message', 'spotlight', 'news', 'featured_gallery'];
                $sectionOrder = array_unique(array_merge($sectionOrder, $priority, array_keys($clubHome['custom'])));
            }
            if (!$appearanceSettings->has('homepage_sections_order')) {
                $sectionOrder = array_unique(array_merge($priority, $sectionOrder));
            }
            if ($community) {
                $sectionOptions = ($community === 'club' ? [
                    'events' => 'Upcoming & ongoing events', 'notices' => 'Notices',
                    'recent_events' => 'Recently held events', 'committee' => 'Leadership & Organization',
                    'head_message' => 'About & president’s message',
                    'spotlight' => 'Get involved', 'featured_gallery' => 'Featured gallery',
                ] : [
                    'spotlight' => 'Resident services', 'notices' => 'Resident notices',
                    'head_message' => 'About & provost’s message',
                ]) + $sectionOptions;
                unset($sectionOptions['academic_programs'], $sectionOptions['research']);
            }
            $gallerySections = $values['homepage_galleries'] ?? null;
            if (is_string($gallerySections)) {
                $gallerySections = json_decode($gallerySections, true);
            }
            if (!is_array($gallerySections) || (int) $entityId === config('web_curator.university_id')) {
                $gallerySections = ['featured_gallery' => [
                    'id' => $values['featured_gallery_id'], 'heading' => '', 'view' => 'slider',
                ]];
            }
            if ($request->old('gallery_editor')) {
                $gallerySections = $request->old('homepage_galleries', []);
            }
            $gallerySections = collect($gallerySections)
                ->filter(fn ($entry, $key) => is_array($entry) && preg_match('/^(featured_gallery|gallery_[0-9]+)$/D', $key))
                ->map(fn ($entry) => [
                    'id' => (string) ($entry['id'] ?? ''),
                    'heading' => (string) ($entry['heading'] ?? ''),
                    'description' => (string) ($entry['description'] ?? ''),
                    'view' => in_array($entry['view'] ?? '', ['slider', 'grid-row', 'grid', 'masonry'], true) ? $entry['view'] : 'slider',
                ])->all();
            unset($sectionOptions['featured_gallery']);
            $sectionOrder = array_values(array_intersect(array_unique(array_merge($sectionOrder, array_keys($gallerySections))),
                array_keys($sectionOptions + $gallerySections + ($clubHome['custom'] ?? []))));
            $disabledSections = $this->normalizeSectionState((string) ($values['homepage_sections_disabled'] ?? ''));
            $galleries = collect(data_get($this->responseData($galleriesResponse, []), 'data', $this->responseData($galleriesResponse, [])))
                ->filter(fn ($gallery) => data_get($gallery, 'id'))
                ->map(function ($gallery) {
                    $id = data_get($gallery, 'id');
                    $status = data_get($gallery, 'gallery_status');
                    $publishedAt = strtotime(data_get($gallery, 'published_at') ?? '');
                    $live = $status === 'Published' && $publishedAt && $publishedAt <= now()->timestamp;

                    return [
                        'id' => $id,
                        'title' => data_get($gallery, 'title') ?: 'Untitled gallery',
                        'status' => $status === 'Published' && !$live ? 'Scheduled' : $status,
                        'live' => $live,
                        'featuredAt' => $live && data_get($gallery, 'is_featured') ? $publishedAt : null,
                        'editUrl' => route('dashboard.web_curator.galleries.edit', $id),
                        'previewUrl' => route('dashboard.web_curator.galleries.preview', $id),
                    ];
                })
                ->values()
                ->all();

            $heroMode = 'default';
            if ($faculty || $community) {
                $options = json_decode($values['site_features'] ?? '{}', true);
                if (($options[$community ? 'community_hero' : 'faculty_hero'] ?? null) === 'custom') {
                    $heroMode = 'custom';
                }
                foreach (self::HERO_KEYS as $key) {
                    if (filled($values[$key]) && $values[$key] !== $defaults[$key]) {
                        $heroMode = 'custom';
                        break;
                    }
                }
                foreach (['website-hero-bg-type', 'website-hero-image', 'website-hero-video', 'website-logo-on-dark', 'website-logo-on-light'] as $key) {
                    $values[$key] = $request->old(str_replace('-', '_', $key), $values[$key]);
                }
            }

            return view('web_curator::website_appearance.edit', [
                'entity' => $entity,
                'faculty' => $faculty,
                'community' => $community,
                'associationUnit' => $associationUnit,
                'clubHome' => $clubHome,
                'heroMode' => $heroMode,
                'appearanceDefaults' => $defaults,
                'appearanceValues' => array_replace($values, $request->old()),
                'templates' => $templates,
                'fontOptions' => $fontOptions,
                'originalFonts' => $request->old('original_fonts', \Illuminate\Support\Arr::only($values, ['default_serif_font', 'default_sans_font'])),
                'galleries' => $galleries,
                'gallerySections' => $gallerySections,
                'introSnippets' => $introSnippets,
                'sectionOptions' => $sectionOptions,
                'sectionOrder' => $request->old('section_order', $sectionOrder),
                'disabledSections' => $request->hasSession() && $request->session()->hasOldInput('section_order') ? $request->old('disabled_sections', []) : $disabledSections,
            ]);
        } catch (\Throwable $exception) {
            \Log::error('Failed to load website appearance screen.', [
                'entity_id' => $entityId,
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('dashboard.web_curator.index')
                ->with('error', 'Failed to load website appearance settings.');
        }
    }

    public function update(Request $request)
    {
        $context = $this->entityContext($request);
        $entityId = $context['entity_id'];

        if (!$entityId) {
            return redirect()->route('dashboard.home')->with('error', 'No entity scope set for this role.');
        }

        $validated = $request->validate([
            'setup_slug' => 'sometimes|required|string|max:50|regex:/^[a-z0-9_-]+$/D',
            'faculty_hero' => 'sometimes|required|in:default,custom',
            'original_hero' => 'required_with:faculty_hero|in:default,custom',
            'faculty_about' => 'sometimes|boolean',
            'faculty_message' => 'sometimes|boolean',
            'faculty_departments' => 'sometimes|boolean',
            'department_layout' => 'sometimes|in:list,cards',
            'faculty_feed_limit' => 'sometimes|integer|min:1|max:6',
            'community_about' => 'sometimes|boolean',
            'community_message' => 'sometimes|boolean',
            'community_feed_limit' => 'sometimes|integer|min:1|max:6',
            'community_url' => 'nullable|url:http,https|max:2048',
            'community_label' => 'nullable|string|max:60',
            'club_motto' => 'nullable|string|max:160',
            'club_motto_mode' => 'sometimes|required|in:replace,both',
            'club_home' => 'sometimes|array:heading,nav_label,layout,term,until,members,custom',
            'club_home.heading' => 'nullable|string|max:120',
            'club_home.nav_label' => 'nullable|string|max:32',
            'club_home.layout' => 'sometimes|required|in:cards,directory,organogram',
            'club_home.term' => 'nullable|string|max:60',
            'club_home.until' => 'nullable|date_format:Y-m-d',
            'club_home.members' => 'sometimes|array|max:100',
            'club_home.members.*' => 'array:id,name,role,detail,photo,group,reports_to',
            'club_home.members.*.id' => 'sometimes|required|string|alpha_dash:ascii|max:40|distinct:strict',
            'club_home.members.*.group' => 'nullable|string|max:80',
            'club_home.members.*.reports_to' => 'nullable|string|alpha_dash:ascii|max:40',
            'club_home.members.*.name' => 'required|string|max:120',
            'club_home.members.*.role' => 'required|string|max:100',
            'club_home.members.*.detail' => 'nullable|string|max:150',
            'club_home.members.*.photo' => 'nullable|url:http,https|max:2048',
            'club_home.custom' => 'sometimes|array|max:12',
            'club_home.custom.*' => 'array:heading,body,label,url',
            'club_home.custom.*.heading' => 'required|string|max:120',
            'club_home.custom.*.body' => 'required|string|max:2500',
            'club_home.custom.*.label' => 'nullable|required_with:club_home.custom.*.url|string|max:60',
            'club_home.custom.*.url' => 'nullable|required_with:club_home.custom.*.label|url:http,https|max:2048',
            'template_key' => ['nullable', \Illuminate\Validation\Rule::in(array_column(config('web_curator.website_templates', []), 'key'))],
            'directory' => 'nullable|in:classic,folio,roster',
            'introduction_layout' => 'nullable|in:classic,editorial',
            'introduction_snippet_id' => 'nullable|integer|min:1',
            'notice_enabled' => 'nullable|boolean',
            'notice_text' => 'nullable|required_if:notice_enabled,1|string|max:240',
            'notice_url' => 'nullable|url:http,https|max:1024',
            'notice_from' => 'nullable|date_format:Y-m-d',
            'notice_until' => ['nullable', 'date_format:Y-m-d', ...($request->filled('notice_from') ? ['after_or_equal:notice_from'] : [])],
            'feature_title' => 'nullable|string|max:80',
            'links' => 'nullable|array|max:8',
            'links.*.label' => 'nullable|required_with:links.*.url|string|max:80',
            'links.*.url' => 'nullable|required_with:links.*.label|url:http,https|max:1024',
            'links.*.detail' => 'nullable|string|max:150',
            'hero_title' => 'nullable|string|max:255',
            'hero_subheading' => 'nullable|string|max:255',
            'hero_subheading_position' => 'required_unless:faculty_hero,default|in:auto,above,below',
            'hero_summary' => 'nullable|string|max:1200',
            'hero_overlay_color' => ['nullable', 'regex:/^(rgba?\([^)]+\)|#[0-9A-Fa-f]{8}|#[0-9A-Fa-f]{6})$/'],
            'hero_title_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'hero_subtitle_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'original_fonts' => 'sometimes|array:default_serif_font,default_sans_font',
            'original_fonts.*' => 'nullable|string|max:100',
            'default_serif_font' => ['sometimes', 'required', \Illuminate\Validation\Rule::in(array_column(config('web_curator.website_font_options.serif'), 'key'))],
            'default_sans_font' => ['sometimes', 'required', \Illuminate\Validation\Rule::in(array_column(config('web_curator.website_font_options.sans'), 'key'))],
            'featured_gallery_id' => 'nullable|integer|min:1',
            'gallery_editor' => 'sometimes|accepted',
            'homepage_galleries' => 'sometimes|array',
            'homepage_galleries.*' => 'array:id,heading,description,view',
            'homepage_galleries.*.id' => 'present|nullable|integer|min:1',
            'homepage_galleries.*.heading' => 'nullable|string|max:120',
            'homepage_galleries.*.description' => 'nullable|string|max:300',
            'homepage_galleries.*.view' => 'required|in:slider,grid-row,grid,masonry',
            'website_logo_on_light' => 'nullable|string|max:2048',
            'website_logo_on_dark' => 'nullable|string|max:2048',
            'website_hero_bg_type' => 'required_unless:faculty_hero,default|in:image,video',
            'website_hero_image' => 'nullable|string|max:2048',
            'website_hero_video' => $request->input('faculty_hero') === 'custom'
                ? 'exclude_unless:website_hero_bg_type,video|required|url:http,https|max:2048'
                : 'nullable|string|max:2048',
            'accent' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_soft' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'surface_tint' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'section_order' => 'required|array|min:1',
            'section_order.*' => ['required', 'string', 'distinct', 'regex:/^('.implode('|', array_keys(self::SECTION_ORDER)).'|committee|recent_events|custom_[0-9]+|gallery_[0-9]+)$/D'],
            'disabled_sections' => 'nullable|array',
            'disabled_sections.*' => 'required|string|in_array:section_order.*',
        ]);

        $clubHome = $validated['club_home'] ?? null;
        $clubJson = json_encode($clubHome, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($clubHome !== null) {
            if (strlen($clubJson) > 65535) {
                return back()->withInput()->withErrors(['club_home' => 'The leadership roster and custom sections are too large. Shorten the text or link to a static page.']);
            }
            $this->validateReportingLines($clubHome['members'] ?? []);
            $keys = array_filter($validated['section_order'], fn ($key) => str_starts_with($key, 'custom_'));
            $blocks = array_keys($clubHome['custom'] ?? []);
            if (($validated['template_key'] ?? '') !== 'club-studio' || array_diff($keys, $blocks) || array_diff($blocks, $keys)) {
                return back()->withInput()->withErrors(['section_order' => 'Check the custom sections and try again.']);
            }
        }
        $gallerySections = $validated['homepage_galleries'] ?? [];
        if (isset($validated['gallery_editor'])) {
            $galleryKeys = array_filter($validated['section_order'], fn ($key) => $key === 'featured_gallery' || str_starts_with($key, 'gallery_'));
            if (array_diff($galleryKeys, array_keys($gallerySections)) || array_diff(array_keys($gallerySections), $galleryKeys)) {
                return back()->withInput()->withErrors(['section_order' => 'Check the gallery sections and try again.']);
            }
        }

        try {
            $settingsResponse = $this->webApiClient($request)->get($this->webApiUrl('editor/entity/settings'), [
                'entity_id' => $entityId,
            ]);

            if (!$settingsResponse->successful()) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', 'Failed to load existing website appearance settings.');
            }

            if (isset($validated['setup_slug'])) {
                $created = $this->webApiClient($request)->retry(1, 0, null, false)
                    ->put($this->webApiUrl('entity/profile'), [
                        'entity_id' => $entityId, 'slug' => $validated['setup_slug'], 'create_only' => true,
                    ]);
                if (!$created->successful()) {
                    return back()->withInput()->with('error', $this->responseMessage($created, 'Could not create the website profile.'));
                }
            }

            $existingSettings = $this->settingsCollection($settingsResponse)
                ->where('key_group', self::SETTINGS_GROUP)
                ->keyBy('setting_key');

            $features = \Illuminate\Support\Arr::only($validated, [
                'directory', 'introduction_layout', 'introduction_snippet_id', 'notice_text', 'notice_url', 'notice_from', 'notice_until', 'feature_title',
            ]);
            $features['notice_enabled'] = $request->boolean('notice_enabled');
            if (isset($validated['community_feed_limit'])) {
                $features['community_hero'] = $validated['faculty_hero'] ?? 'default';
                $features['community_feed_limit'] = (int) $validated['community_feed_limit'];
                $features['community_about'] = $request->boolean('community_about', true);
                $features['community_message'] = $request->boolean('community_message', true);
                $features['community_url'] = $validated['community_url'] ?? null;
                $features['community_label'] = $validated['community_label'] ?? null;
                if (isset($validated['club_motto'])) {
                    $features['club_motto'] = trim($validated['club_motto']);
                    $features['club_motto_mode'] = $validated['club_motto_mode'] ?? 'replace';
                }
            } elseif (isset($validated['faculty_hero'])) {
                $features['faculty_hero'] = $validated['faculty_hero'];
                $features['department_layout'] = $validated['department_layout'] ?? 'list';
                foreach (['faculty_about', 'faculty_message', 'faculty_departments'] as $key) {
                    $features[$key] = $request->boolean($key, true);
                }
                $features['faculty_feed_limit'] = (int) ($validated['faculty_feed_limit'] ?? 4);
            }
            $features['links'] = collect($validated['links'] ?? [])->filter(fn ($item) => filled($item['label'] ?? null))
                ->map(fn ($item) => \Illuminate\Support\Arr::only($item, ['label', 'url', 'detail']))->values();

            $payload = [
                'club_home' => $clubJson,
                'site_features' => json_encode($features, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'template_key' => trim((string) ($validated['template_key'] ?? '')),
                'hero_title' => trim((string) ($validated['hero_title'] ?? '')),
                'hero_subheading' => trim((string) ($validated['hero_subheading'] ?? '')),
                'hero_subheading_position' => $validated['hero_subheading_position'] ?? 'auto',
                'hero_summary' => trim((string) ($validated['hero_summary'] ?? '')),
                'hero_overlay_color' => trim((string) ($validated['hero_overlay_color'] ?? '')),
                'hero_title_color' => trim((string) ($validated['hero_title_color'] ?? '')),
                'hero_subtitle_color' => trim((string) ($validated['hero_subtitle_color'] ?? '')),
                'default_serif_font' => trim((string) ($validated['default_serif_font'] ?? '')),
                'default_sans_font' => trim((string) ($validated['default_sans_font'] ?? '')),
                'featured_gallery_id' => isset($validated['featured_gallery_id']) ? (string) $validated['featured_gallery_id'] : '',
                'homepage_galleries' => json_encode($gallerySections, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'website-logo-on-light' => trim((string) ($validated['website_logo_on_light'] ?? '')),
                'website-logo-on-dark' => trim((string) ($validated['website_logo_on_dark'] ?? '')),
                'website-hero-bg-type' => $validated['website_hero_bg_type'] ?? 'image',
                'website-hero-image' => trim((string) ($validated['website_hero_image'] ?? '')),
                'website-hero-video' => trim((string) ($validated['website_hero_video'] ?? '')),
                'accent' => $validated['accent'],
                'accent_soft' => $validated['accent_soft'],
                'surface_tint' => $validated['surface_tint'],
                'homepage_sections_order' => json_encode(array_values(array_unique($validated['section_order']))),
                'homepage_sections_disabled' => json_encode(array_values(array_unique($validated['disabled_sections'] ?? []))),
            ];

            foreach (self::REQUIRED_KEYS + self::OPTIONAL_KEYS as $settingKey => $valueType) {
                if (($settingKey === 'club_home' && $clubHome === null)
                    || ($settingKey === 'homepage_galleries' && !isset($validated['gallery_editor']))
                    || ($settingKey === 'featured_gallery_id' && !array_key_exists($settingKey, $validated))) {
                    continue;
                }
                if (($validated['faculty_hero'] ?? null) === 'default' && in_array($settingKey, self::HERO_KEYS, true)) {
                    // A save from another tab must not pin defaults or clear another editor's hero.
                    if ($validated['original_hero'] === 'custom') {
                        $this->deleteSettingIfPresent($request, $existingSettings->get($settingKey), $entityId);
                    }
                    continue;
                }
                $value = $payload[$settingKey] ?? '';
                // A stale tab or an older editor must not reset typography on an unrelated save.
                if (in_array($settingKey, ['default_serif_font', 'default_sans_font'], true)
                    && ($value === '' || !isset($validated['original_fonts'][$settingKey]) || $validated['original_fonts'][$settingKey] === $value)) {
                    continue;
                }
                if ($value === '' && (isset(self::OPTIONAL_KEYS[$settingKey]) || isset($validated['faculty_hero']))) {
                    $this->deleteSettingIfPresent($request, $existingSettings->get($settingKey), $entityId);
                    continue;
                }

                $this->upsertSetting($request, $existingSettings->get($settingKey), $entityId, $settingKey, $value, $valueType);
            }

            return redirect()
                ->route('dashboard.web_curator.website_appearance.edit')
                ->with('appearance_tab', $request->input('appearance_tab'))
                ->with('success', 'Website appearance updated successfully.');
        } catch (\Throwable $exception) {
            \Log::error('Failed to update website appearance settings.', [
                'entity_id' => $entityId,
                'exception' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Failed to update website appearance settings.');
        }
    }

    private function validateReportingLines(array $members): void
    {
        $parents = [];
        foreach ($members as $member) {
            if (isset($member['id'])) {
                $parents[$member['id']] = $member['reports_to'] ?? null;
            }
        }
        $errors = [];
        foreach ($members as $i => $member) {
            $parent = $member['reports_to'] ?? null;
            if ($parent === null) continue;
            $key = "club_home.members.$i.reports_to";
            if (!isset($member['id']) || !array_key_exists($parent, $parents)) {
                $errors[$key] = 'Select a listed supervisor for '.$member['name'].'.';
                continue;
            }
            $seen = [];
            while ($parent !== null && !isset($seen[$parent])) {
                if ($parent === $member['id']) {
                    $errors[$key] = 'The reporting line for '.$member['name'].' creates a loop.';
                    break;
                }
                $seen[$parent] = true;
                $parent = $parents[$parent] ?? null;
            }
        }
        if ($errors) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }
    }

    protected function upsertSetting(
        Request $request,
        ?array $existingSetting,
        int $entityId,
        string $settingKey,
        string $value,
        string $valueType
    ): void {
        if ($existingSetting && (string) data_get($existingSetting, 'value') === $value) return;

        if ($existingSetting) {
            $response = $this->webApiClient($request)->put(
                $this->webApiUrl('editor/entity/settings/' . data_get($existingSetting, 'id')),
                [
                    'entity_id' => $entityId,
                    'key_group' => self::SETTINGS_GROUP,
                    'value' => $value,
                    'value_type' => $valueType,
                ]
            );

            if (!$response->successful()) {
                throw new \RuntimeException($this->responseMessage($response, "Failed to update {$settingKey}."));
            }

            return;
        }

        $response = $this->webApiClient($request)->post($this->webApiUrl('editor/entity/settings/create'), [
            'entity_id' => $entityId,
            'key_group' => self::SETTINGS_GROUP,
            'setting_key' => $settingKey,
            'value' => $value,
            'value_type' => $valueType,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException($this->responseMessage($response, "Failed to save {$settingKey}."));
        }
    }

    protected function deleteSettingIfPresent(Request $request, ?array $existingSetting, int $entityId): void
    {
        if (!$existingSetting) {
            return;
        }

        $response = $this->webApiClient($request)->delete(
            $this->webApiUrl('editor/entity/settings/' . data_get($existingSetting, 'id')),
            ['entity_id' => $entityId]
        );

        if (!$response->successful()) {
            throw new \RuntimeException($this->responseMessage($response, 'Failed to clear a website appearance setting.'));
        }
    }

    protected function settingsCollection($response): Collection
    {
        return collect($this->responseData($response, []))
            ->filter(fn ($setting) => is_array($setting) || is_object($setting))
            ->map(fn ($setting) => (array) $setting)
            ->values();
    }

    protected function defaultAppearance(array $entity, ?string $community = null): array
    {
        $faculty = Str::lower(trim((string) data_get($entity, 'cachedData.entity_type'))) === 'faculty';
        $defaults = [
            'template_key' => '',
            'hero_title' => (string) data_get($entity, 'cachedData.full_name', data_get($entity, 'cachedData.name', data_get($entity, 'entity_name', ''))),
            'hero_subheading' => (string) data_get($entity, 'cachedData.short_name', data_get($entity, 'entity_short_name', '')),
            'hero_subheading_position' => 'auto',
            'hero_summary' => (string) data_get($entity, 'cachedData.description', ''),
            'hero_overlay_color' => 'rgba(15, 23, 42, 0.28)',
            'hero_title_color' => '#ffffff',
            'hero_subtitle_color' => '#e2e8f0',
            'default_serif_font' => 'source-serif-4',
            'default_sans_font' => 'source-sans-3',
            'featured_gallery_id' => '',
            'website-logo-on-light' => '',
            'website-logo-on-dark' => '',
            'website-hero-bg-type' => 'image',
            'website-hero-image' => '',
            'website-hero-video' => '',
            'accent' => '#0e7490',
            'accent_soft' => '#dbeafe',
            'surface_tint' => '#f8fafc',
            'homepage_sections_order' => json_encode(array_keys(self::SECTION_ORDER)),
            'homepage_sections_disabled' => json_encode([]),
        ];
        if ($community) {
            $defaults['accent'] = $community === 'club' ? '#a63726' : '#096756';
        }
        if ($faculty || $community) {
            $defaults['hero_subheading'] = data_get($entity, 'cachedData.full_name_bn') ?: data_get($entity, 'cachedData.display_name_bn', '');
            $defaults['hero_summary'] = '';
            $defaults['hero_overlay_color'] = 'rgba(11, 33, 59, 0.00)';
            $defaults['hero_subtitle_color'] = $community === 'club' ? '#ffce96' : '#aeebdf';
            $defaults['default_serif_font'] = 'plus-jakarta-sans';
            $defaults['default_sans_font'] = 'public-sans';
        }
        return $defaults;
    }

    protected function normalizeSectionOrder(string $raw): array
    {
        if ($raw === '') {
            return array_keys(self::SECTION_ORDER);
        }

        $decoded = json_decode($raw, true);
        $values = is_array($decoded) ? $decoded : array_map('trim', explode(',', $raw));

        $order = collect($values)
            ->filter(fn ($value) => is_string($value) && (isset(self::SECTION_ORDER[$value]) || preg_match('/^(committee|recent_events|(?:gallery|custom)_[0-9]+)$/D', $value)))
            ->unique()
            ->values();

        // Existing saved orders predate these sections; insert them at their defaults.
        if (!$order->contains('spotlight')) {
            $order->prepend('spotlight');
        }
        if (!$order->contains('research')) {
            $newsIndex = $order->search('news');
            $newsIndex === false
                ? $order->push('research')
                : $order->splice($newsIndex, 0, ['research']);
        }

        if (!$order->contains('academic_programs')) {
            $researchIndex = $order->search('research');
            $researchIndex === false
                ? $order->push('academic_programs')
                : $order->splice($researchIndex, 0, ['academic_programs']);
        }

        return $order->merge(array_keys(self::SECTION_ORDER))->unique()->values()->all();
    }

    protected function normalizeSectionState(string $raw): array
    {
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        $values = is_array($decoded) ? $decoded : array_map('trim', explode(',', $raw));

        return collect($values)
            ->filter(fn ($value) => is_string($value) && (isset(self::SECTION_ORDER[$value]) || preg_match('/^(committee|recent_events|(?:gallery|custom)_[0-9]+)$/D', $value)))
            ->unique()
            ->values()
            ->all();
    }

    protected function templateOptionsForEntity(array $entity, bool $association): array
    {
        $entityType = Str::lower(trim((string) data_get($entity, 'cachedData.entity_type', data_get($entity, 'entity_type', ''))));
        $templates = collect(config('web_curator.website_templates', []));
        if ($association) {
            return $templates->where('key', 'club-studio')->values()->all();
        }

        return $templates->where('key', '!=', 'club-studio')
            ->filter(function ($template) use ($entityType) {
                $allowedTypes = collect(data_get($template, 'entity_types', []))
                    ->map(fn ($value) => Str::lower(trim((string) $value)))
                    ->filter()
                    ->values();

                return $allowedTypes->isEmpty() || $allowedTypes->contains($entityType);
            })
            ->values()
            ->all();
    }

    protected function normalizeEntity(array $entity, array $context): array
    {
        if (!isset($entity['cachedData']) && isset($entity['cached_data']) && is_array($entity['cached_data'])) {
            $entity['cachedData'] = $entity['cached_data'];
        }

        if (!isset($entity['cached_data']) && isset($entity['cachedData']) && is_array($entity['cachedData'])) {
            $entity['cached_data'] = $entity['cachedData'];
        }

        $cached = data_get($entity, 'cachedData', []);

        if (!is_array($cached)) {
            $cached = [];
        }

        $cached['name'] = $cached['name'] ?? data_get($entity, 'entity_name', $context['entity_name']);
        $cached['short_name'] = $cached['short_name'] ?? data_get($entity, 'entity_short_name');
        $cached['entity_type'] = trim((string) ($cached['entity_type'] ?? $entity['entity_type'] ?? ''));
        foreach (['full_name_bn', 'description', 'logo_url'] as $field) {
            $cached[$field] ??= $entity[$field] ?? null;
        }
        $entity['cachedData'] = $cached;
        $entity['entity_name'] = data_get($entity, 'entity_name', $context['entity_name']);
        $entity['entity_slug'] = data_get($entity, 'slug', $context['entity_slug']);

        return $entity;
    }
}
