@php
    $currentLayout = old('page_layout', $page['page_layout'] ?? 'default');
    $layouts = [
        'default' => ['Template default', 'Site heading, reader tools and quick links.'],
        'full' => ['Full width', 'Heading and excerpt above the content. No sidebar.'],
        'canvas' => ['Full width, content only', 'No heading, excerpt or sidebar. Ideal for imported designs.'],
    ];
@endphp
<div class="card" data-editor-group="navigation">
    <fieldset class="min-w-0">
        <legend class="card-title">Page Layout</legend>
        <p class="mt-1 text-sm text-[var(--text-soft)]">All layouts keep the site navigation and footer.</p>
        <div class="mt-4 grid gap-3 lg:grid-cols-3">
            @foreach ($layouts as $value => [$title, $description])
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[var(--border-soft)] p-4 hover:border-[var(--accent)] has-[:checked]:border-[var(--accent)] has-[:checked]:ring-1 has-[:checked]:ring-[var(--accent)]">
                    <input type="radio" name="page_layout" value="{{ $value }}" @checked($currentLayout === $value)
                           class="mt-1 shrink-0 accent-[var(--accent)]">
                    <span class="flex-1">
                        <span class="block font-medium">{{ $title }}</span>
                        <span class="mt-1 block text-sm text-[var(--text-soft)]">{{ $description }}</span>
                    </span>
                    <svg class="shrink-0 text-[var(--text-soft)]" aria-hidden="true" width="52" height="42" viewBox="0 0 52 42" fill="currentColor">
                        <rect width="52" height="42" rx="5" opacity=".1"/>
                        <rect x="5" y="5" width="42" height="3" rx="1.5" opacity=".45"/>
                        @if ($value === 'canvas')
                            <rect x="5" y="12" width="42" height="25" rx="2" fill="var(--accent)" opacity=".7"/>
                        @else
                            <rect x="5" y="12" width="20" height="4" rx="1"/>
                            <rect x="5" y="20" width="{{ $value === 'default' ? 27 : 42 }}" height="17" rx="2" fill="var(--accent)" opacity=".7"/>
                            @if ($value === 'default')
                                <rect x="35" y="12" width="12" height="25" rx="2" opacity=".4"/>
                            @endif
                        @endif
                    </svg>
                </label>
            @endforeach
        </div>
    </fieldset>
</div>
