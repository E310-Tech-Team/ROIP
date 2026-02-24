@php
    $appName = config('app.name', 'Reach4Christ Hub');
    $seoTitle = isset($seoTitle) && filled($seoTitle) ? $seoTitle.' | '.$appName : $appName;
    $seoDescription = $seoDescription ?? 'Reach4Christ Hub helps ministries track outreach efforts and measure gospel impact.';
    $seoCanonical = $seoCanonical ?? request()->url();
    $seoImage = $seoImage ?? asset('images/logo.png');
    $seoType = $seoType ?? 'website';
    $seoNoIndex = $seoNoIndex ?? false;
    $seoRobots = $seoRobots ?? ($seoNoIndex ? 'noindex, nofollow' : 'index, follow');
    $seoKeywords = $seoKeywords ?? null;
    $seoJsonLd = $seoJsonLd ?? null;
@endphp

<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoCanonical }}">

<meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">
<meta property="og:type" content="{{ $seoType }}">
<meta property="og:site_name" content="{{ $appName }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seoImage }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">

@if (filled($seoKeywords))
    <meta name="keywords" content="{{ $seoKeywords }}">
@endif

@if (filled($seoJsonLd))
    <script type="application/ld+json">{!! json_encode($seoJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
