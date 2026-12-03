<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f7f8fd;
            }
        </style>

        <meta name="application-name" content="{{ $page['props']['name'] ?? config('app.name') }}">

        @if ($page['props']['site']['favicon_url'] ?? null)
            <link rel="icon" href="{{ $page['props']['site']['favicon_url'] }}">
            <link rel="apple-touch-icon" href="{{ $page['props']['site']['favicon_url'] }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="any">
            <link rel="icon" href="/favicon.svg" type="image/svg+xml">
            <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        @endif

        @php($seo = $page['props']['seo'] ?? null)
        @if (is_array($seo))
            {{-- Public pages: printed on the server so link previews and crawlers read them without JavaScript. --}}
            @if ($seo['description'])
                <meta name="description" content="{{ $seo['description'] }}">
            @endif
            @if ($seo['keywords'])
                <meta name="keywords" content="{{ $seo['keywords'] }}">
            @endif
            <meta name="robots" content="{{ $seo['robots'] }}">
            @if ($seo['verification'])
                <meta name="google-site-verification" content="{{ $seo['verification'] }}">
            @endif
            <link rel="canonical" href="{{ $seo['url'] }}">
            @foreach ($seo['alternates'] ?? [] as $alternate)
                <link rel="alternate" hreflang="{{ $alternate['hreflang'] }}" href="{{ $alternate['url'] }}">
            @endforeach
            <meta property="og:site_name" content="{{ $seo['site_name'] }}">
            <meta property="og:type" content="{{ $seo['type'] }}">
            <meta property="og:title" content="{{ $seo['title'] }}">
            @if ($seo['description'])
                <meta property="og:description" content="{{ $seo['description'] }}">
            @endif
            <meta property="og:url" content="{{ $seo['url'] }}">
            <meta property="og:locale" content="{{ $seo['locale'] }}">
            @if ($seo['image'])
                <meta property="og:image" content="{{ $seo['image'] }}">
            @endif
            <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
            @foreach ($seo['json_ld'] as $schema)
                <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
            @endforeach
        @endif

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ $seo['title'] ?? $page['props']['name'] ?? config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
