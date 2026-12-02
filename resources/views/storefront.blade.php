<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @php
            // Server-rendered SEO tags so crawlers and link previews that do not run JavaScript still get
            // title/description/Open Graph/JSON-LD. The `inertia` attribute lets <SeoHead> replace them client-side.
            $pageProps = $page['props'] ?? [];
            $seo = is_array($pageProps['seo'] ?? null) ? $pageProps['seo'] : [];
            $siteSeo = $pageProps['settings']['seo'] ?? [];
            $siteName = $pageProps['settings']['site_name'] ?? config('app.name', 'NIX eCommerce');
            $seoTitle = $seo['title'] ?? null;
            $fullTitle = $seoTitle && $seoTitle !== $siteName ? $seoTitle.' | '.$siteName : $siteName;
            $seoDescription = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($seo['description'] ?? $siteSeo['description'] ?? '')))), 160);
            $seoCanonical = $seo['canonical'] ?? url()->current();
            $seoImage = $seo['og_image'] ?? ($pageProps['settings']['logos']['light_url'] ?? null);
            // Media URLs are root-relative (/storage/...); social crawlers need an absolute URL.
            $seoImage = $seoImage ? url($seoImage) : null;
            $jsonLd = array_values(array_filter([$seo['json_ld'] ?? null, $seo['breadcrumb_json_ld'] ?? null]));
        @endphp
        <title inertia>{{ $fullTitle }}</title>
        <link rel="canonical" href="{{ $seoCanonical }}" inertia="canonical">
        @if ($seoDescription !== '')
            <meta name="description" content="{{ $seoDescription }}" inertia="description">
            <meta property="og:description" content="{{ $seoDescription }}" inertia="og:description">
        @endif
        <meta property="og:type" content="{{ isset($seo['json_ld']['@type']) && $seo['json_ld']['@type'] === 'Product' ? 'product' : 'website' }}" inertia="og:type">
        <meta property="og:title" content="{{ $seoTitle ?: $siteName }}" inertia="og:title">
        <meta property="og:site_name" content="{{ $siteName }}" inertia="og:site_name">
        <meta property="og:url" content="{{ $seoCanonical }}" inertia="og:url">
        @if ($seoImage)
            <meta property="og:image" content="{{ $seoImage }}" inertia="og:image">
        @endif
        <meta name="twitter:card" content="{{ $seoImage ? 'summary_large_image' : 'summary' }}" inertia="twitter:card">
        @foreach ($jsonLd as $index => $block)
            <script type="application/ld+json" inertia="ld-{{ $index }}">{!! json_encode($block, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach

        <link rel="stylesheet" href="{{ asset('themes/storefront/datta-able/fonts/fontawesome/css/fontawesome-all.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/assets/css/google-font-roboto.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/css/app.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/css/tailwind-custom.min.css') }}">
        <link rel="stylesheet" href="{{ asset('themes/storefront/dist/css/site_custom.min.css') }}">
        <style>:root { --color-primary: {{ setting('theme.primary_color', '#fcca19') }}; }</style>

        @routes('storefront')
        @vite('resources/js/storefront/app.js')
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
