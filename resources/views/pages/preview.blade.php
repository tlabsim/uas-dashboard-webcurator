<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ html_entity_decode($page['page_title'] ?? 'Page Preview') }}</title>
    <!-- Import DM Sans and DM Serif Display font from Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=DM+Serif+Display:wght@400;500;700&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
    @moduleVite('web_curator', 'rendered-content')
</head>
@php
    $layout = $page['page_layout'] ?? 'default';
    $canvas = $layout === 'canvas';
    $custom = in_array($page['editor_mode'] ?? '', ['html', 'visual'], true)
        || filled($page['custom_css'] ?? null) || filled($page['custom_js'] ?? null);
@endphp
@php(ob_start())
<!doctype html>
<meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline' https: {{ request()->isSecure() ? '' : 'http:' }}; img-src https: data: {{ request()->isSecure() ? '' : 'http:' }}; font-src https: data:; media-src https:; base-uri 'none'; form-action 'none'">
<meta name="referrer" content="no-referrer">
<style>body{margin:0;display:flow-root}img,video{max-width:100%}</style>
<script>
    addEventListener('DOMContentLoaded', () => {
        new ResizeObserver(() => parent.postMessage({
            type: 'preview-height', height: Math.ceil(document.documentElement.getBoundingClientRect().height)
        }, '*')).observe(document.documentElement);
    });
</script>
@if ($custom)
    {!! $page['page_content'] ?? '' !!}
    <style>{!! $page['custom_css'] ?? '' !!}</style>
    <script>{!! $page['custom_js'] ?? '' !!}</script>
@else
    @php($assets = app(\App\Support\ModuleAssets::class)->urls('web_curator', 'rendered-content'))
    @foreach ($assets['css'] as $css)
        <link rel="stylesheet" href="{{ $css }}">
    @endforeach
    <div class="wc-rendered-content">{!! $page['page_content'] ?? '' !!}</div>
@endif
@php($source = ob_get_clean())
<body class="min-h-screen bg-white text-slate-900 antialiased">
    <article class="{{ $layout === 'default' ? 'mx-auto max-w-[1024px] px-6 py-8' : '' }}">
        @unless ($canvas)
            @if ($layout === 'default' && !empty($page['featured_image_uri']))
                <img src="{{ $page['featured_image_uri'] }}" alt="" class="mb-6 max-h-[28rem] w-full object-cover">
            @endif
            <header class="{{ $layout === 'full' ? 'mx-auto max-w-7xl px-6 py-10' : 'mb-8' }}">
                <h1 class="text-3xl font-bold sm:text-4xl">{{ html_entity_decode($page['page_title']) }}</h1>
                @if (filled($page['page_excerpt'] ?? null))
                    <p class="mt-[1.35rem] max-w-3xl border-l-[3px] border-emerald-600 pl-[1.15rem] text-lg leading-[1.75] text-slate-600">{{ html_entity_decode($page['page_excerpt']) }}</p>
                @endif
            </header>
        @endunless
        <script>
            window.addEventListener('message', ({source, data}) => {
                const frame = document.getElementById('page-preview');
                if (!frame || source !== frame.contentWindow || data?.type !== 'preview-height') return;
                if (Number.isSafeInteger(data.height) && data.height > 0) frame.height = Math.min(data.height, 30000);
            });
        </script>
        <iframe id="page-preview" title="{{ $page['page_title'] }}" height="640" class="block w-full border-0"
                referrerpolicy="no-referrer" sandbox="allow-scripts" srcdoc="{{ $source }}"></iframe>
    </article>
</body>
</html>
