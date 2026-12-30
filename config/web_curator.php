<?php

return [
    'university_id' => (int) env('UNIVERSITY_ENTITY_ID', 1),
    'university_url' => env('UNIVERSITY_WEB_URL', env('APP_ENV') === 'local' ? 'http://web.nstu.local' : 'https://nstu.edu.bd'),

    /*
    |--------------------------------------------------------------------------

    | Asset Mode
    |--------------------------------------------------------------------------
    |
    | 'vite' — Use Vite dev server (development, auto-recompile)
    | 'published' — Use pre-built assets published to host's public/ dir
    |
    | In production, run `php artisan vendor:publish --tag=webcurator-assets`
    | then set this to 'published'.
    |
    */
    'asset_mode' => env('WEB_CURATOR_ASSET_MODE', 'vite'),

    'entity_web_base_url' => env('WEB_CURATOR_ENTITY_WEB_BASE_URL', env('APP_ENV') === 'local' ? 'http://entities.nstu.local' : 'https://entities.nstu.edu.bd'),

    'content_preview' => [
        'secret' => env('UAS_CONTENT_PREVIEW_SECRET'),
        'ttl_minutes' => (int) env('UAS_CONTENT_PREVIEW_TTL_MINUTES', 15),
    ],

    'website_templates' => [
        [
            'key' => 'department-classic', 'label' => 'Department Classic',
            'description' => 'Laboratories, academic resources and student services.',
            'entity_types' => ['department', 'academic department', 'institute'],
        ],
        [
            'key' => 'institute-focus', 'label' => 'Institute Focus',
            'description' => 'Research groups, professional courses and facilities.',
            'entity_types' => ['institute', 'department', 'academic department'],
        ],
        [
            'key' => 'faculty-collection', 'label' => 'Faculty Collection',
            'description' => 'Departments, academic offices and faculty resources.',
            'entity_types' => ['faculty'],
        ],
        [
            'key' => 'hall-residence', 'label' => 'Residence Life',
            'description' => 'Room allocation, dining, maintenance and resident guidance.',
            'entity_types' => ['hall', 'residential hall', 'student hall', 'residence hall'],
        ],
        [
            'key' => 'club-studio', 'label' => 'Club Studio',
            'description' => 'Membership, notices, events and leadership.',
            'entity_category' => 'association',
            'entity_types' => ['student club', 'club', 'teacher association', 'officer association', 'alumni association', 'association'],
        ],
    ],

    'website_font_options' => [
        'sans' => [
            ['key' => 'public-sans', 'label' => 'Public Sans', 'family' => "'Public Sans', ui-sans-serif, system-ui, sans-serif", 'bunny_family' => 'public-sans:400,500,600,700'],
            ['key' => 'source-sans-3', 'label' => 'Source Sans 3', 'family' => "'Source Sans 3', ui-sans-serif, system-ui, sans-serif", 'bunny_family' => 'source-sans-3:400,500,600,700'],
            ['key' => 'inter', 'label' => 'Inter', 'family' => "'Inter', ui-sans-serif, system-ui, sans-serif", 'bunny_family' => 'inter:400,500,600,700'],
            ['key' => 'instrument-sans', 'label' => 'Instrument Sans', 'family' => "'Instrument Sans', ui-sans-serif, system-ui, sans-serif", 'bunny_family' => 'instrument-sans:400,500,600,700'],
            ['key' => 'nunito-sans', 'label' => 'Nunito Sans', 'family' => "'Nunito Sans', ui-sans-serif, system-ui, sans-serif", 'bunny_family' => 'nunito-sans:400,500,600,700'],
        ],
        'serif' => [
            ['key' => 'source-serif-4', 'label' => 'Source Serif 4', 'family' => "'Source Serif 4', ui-serif, Georgia, serif", 'bunny_family' => 'source-serif-4:400,500,600,700'],
            ['key' => 'plus-jakarta-sans', 'label' => 'Plus Jakarta Sans', 'family' => "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif", 'bunny_family' => 'plus-jakarta-sans:400,500,600,700'],
            ['key' => 'merriweather', 'label' => 'Merriweather', 'family' => "'Merriweather', ui-serif, Georgia, serif", 'bunny_family' => 'merriweather:400,700'],
            ['key' => 'libre-baskerville', 'label' => 'Libre Baskerville', 'family' => "'Libre Baskerville', ui-serif, Georgia, serif", 'bunny_family' => 'libre-baskerville:400,700'],
            ['key' => 'bitter', 'label' => 'Bitter', 'family' => "'Bitter', ui-serif, Georgia, serif", 'bunny_family' => 'bitter:400,500,600,700'],
        ],
    ],

    'editors' => [
        /*
        |--------------------------------------------------------------------------
        | Primary Content Editor
        |--------------------------------------------------------------------------
        |
        | Supported values: "tinymce", "tiptap"
        |
        */
        'primary' => env('WEB_CURATOR_PRIMARY_EDITOR', 'tiptap'),

        /*
        |--------------------------------------------------------------------------
        | Visual Content Editor
        |--------------------------------------------------------------------------
        |
        | Supported values: "grapesjs", "none"
        |
        */
        'visual' => env('WEB_CURATOR_VISUAL_EDITOR', 'grapesjs'),
    ],
];
