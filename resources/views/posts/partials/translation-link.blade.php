<a href="{{ route('dashboard.web_curator.posts.translation', $post['id']) }}"
   class="mt-2 inline-flex items-center gap-2 text-xs font-semibold text-[var(--accent)] hover:underline">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M3 5h12M9 2v3m3 0c-1 6-4 9-9 11M6 8c1 3 3 5 5 6m1 7 5-12 5 12m-8-4h6"/>
    </svg>
    Translation
    @if ($count = $post['translation_suggestions_count'] ?? 0)
        <span class="rounded-full bg-[var(--surface)] px-2 py-1">{{ $count }} {{ Str::plural('suggestion', $count) }}</span>
    @endif
</a>
