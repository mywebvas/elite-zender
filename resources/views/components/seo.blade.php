@props([
    'title' => null,
    'description' => null,
    'keywords' => null,
    'image' => null,
    'type' => 'website',
    'noindex' => false,
    'schema' => null,
])

@php
    $platformName = (string) \App\Platform\Settings::value('platform.name', config('platform.name', 'EliteSender'));
    $adminTitle = (string) \App\Platform\Settings::value('seo.meta_title', '');
    $finalTitle = $title ?? (filled($adminTitle) ? $adminTitle : "{$platformName} — Multi-Tenant Email Infrastructure & BYO-SMTP");

    $adminDesc = (string) \App\Platform\Settings::value('seo.meta_description', '');
    $finalDescription = $description ?? (filled($adminDesc) ? $adminDesc : 'Send high-volume marketing campaigns with dedicated relay pool rotation, automated warmup curves, and AI spam protection with zero contact tax.');

    $adminImage = (string) \App\Platform\Settings::value('seo.og_image', '');
    $finalImage = $image ?? (filled($adminImage) ? $adminImage : '/icons/icon-512.png');

    $adminKeywords = (string) \App\Platform\Settings::value('seo.keywords', '');
    $finalKeywords = $keywords ?? (filled($adminKeywords) ? $adminKeywords : 'BYO-SMTP, Amazon SES newsletter, email marketing, Mailchimp alternative, Klaviyo alternative, email deliverability, relay rotation, email warm-up');

    $globalIndexing = (bool) \App\Platform\Settings::value('seo.indexing_enabled', true);
    $isNoIndex = $noindex || (! $globalIndexing);

    $twitterHandle = (string) \App\Platform\Settings::value('seo.twitter_handle', '@EliteSenderApp');
    $canonicalDomain = (string) \App\Platform\Settings::value('seo.canonical_domain', '');
    $canonicalUrl = filled($canonicalDomain)
        ? rtrim($canonicalDomain, '/') . request()->getRequestUri()
        : url()->current();
@endphp

{{-- Canonical Search & Social Meta --}}
<title>{{ $finalTitle }}</title>
<meta name="description" content="{{ $finalDescription }}">
<meta name="keywords" content="{{ $finalKeywords }}">
<link rel="canonical" href="{{ $canonicalUrl }}">

@if ($isNoIndex)
    <meta name="robots" content="noindex, nofollow">
@else
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
@endif

{{-- Open Graph / Facebook / LinkedIn / Slack --}}
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $platformName }}">
<meta property="og:title" content="{{ $finalTitle }}">
<meta property="og:description" content="{{ $finalDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ str_starts_with($finalImage, 'http') ? $finalImage : url($finalImage) }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">

{{-- Twitter / X Cards --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="{{ $twitterHandle }}">
<meta name="twitter:creator" content="{{ $twitterHandle }}">
<meta name="twitter:title" content="{{ $finalTitle }}">
<meta name="twitter:description" content="{{ $finalDescription }}">
<meta name="twitter:image" content="{{ str_starts_with($finalImage, 'http') ? $finalImage : url($finalImage) }}">

{{-- Icons + PWA --}}
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="/icons/icon-192.png" sizes="192x192">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#4f46e5">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

@if ($schema)
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">@json($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
@endif
