<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $profile->name ?: $branding['site_title']) · {{ $branding['site_title'] }}</title>
    <meta name="description" content="@yield('description', $profile->short_intro ?: __('An independent ward member website. Explore published work, public updates and connect with the ward office.'))">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', $profile->name ?: $branding['site_title'])">
    <meta property="og:description" content="@yield('description', $profile->short_intro ?: __('Published work, public updates and a direct connection to the ward office.'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $branding['site_title'] }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">
    @elseif($branding['site_logo'] || $profile->profile_photo)<meta property="og:image" content="{{ Storage::disk('public')->url($branding['site_logo'] ?: $profile->profile_photo) }}">@endif
    @if($branding['favicon'])<link rel="icon" type="image/png" href="{{ Storage::disk('public')->url($branding['favicon']) }}">@endif
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('components.brand-style')
</head>
<body class="{{ $profile->phone || $profile->whatsapp ? 'has-mobile-contact' : '' }}">
<a href="#main" class="skip-link">{{ __('ui.skip') }}</a>
<div class="topline"><div class="container d-flex justify-content-between gap-2"><span>{{ __('ui.independent') }}</span><div class="d-flex gap-3"><a href="{{ route('locale', 'en') }}" lang="en">English</a><a href="{{ route('locale', 'hi') }}" lang="hi">हिन्दी</a></div></div></div>
<header class="site-header {{ request()->routeIs('home') ? 'home-header' : '' }}">
    <nav class="navbar navbar-expand-lg container" aria-label="{{ __('Main navigation') }}">
        <a class="identity" href="{{ route('home') }}">
            @if($branding['site_logo'])<img class="brand-logo" src="{{ Storage::disk('public')->url($branding['site_logo']) }}" alt="">
            @else<span class="identity-mark" aria-hidden="true">W</span>@endif
            <span><strong>{{ $profile->name ?: $branding['site_title'] }}</strong><small>{{ $profile->designation ?: __('ui.digital_office') }}</small></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-nav" aria-controls="main-nav" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="main-nav"><ul class="navbar-nav ms-auto align-items-lg-center">
            @foreach(['home' => 'home', 'about' => 'about', 'activities.index' => 'work', 'events.index' => 'events', 'gallery.index' => 'gallery', 'contact' => 'contact'] as $name => $label)
                <li class="nav-item"><a class="nav-link {{ request()->routeIs($name) ? 'active' : '' }}" @if(request()->routeIs($name)) aria-current="page" @endif href="{{ route($name) }}">{{ __('ui.'.$label) }}</a></li>
            @endforeach
            <li class="nav-item ms-lg-2"><a class="btn btn-primary btn-sm" href="{{ route('citizen.create') }}">{{ __('ui.get_in_touch') }} ↗</a></li>
        </ul></div>
    </nav>
</header>
<main id="main">
    @if(session('success'))<div class="container mt-3"><div class="alert alert-success" role="status">{{ session('success') }}</div></div>@endif
    @yield('content')
</main>
<footer class="footer"><div class="container">
    <div class="row g-4"><div class="col-lg-5"><p class="badge-note mb-3">{{ __('ui.digital_office') }}</p><h2 class="h3">{{ $profile->name ?: $branding['site_title'] }}</h2><p class="muted small">{{ $profile->short_intro ?: __('A space for published work, neighbourhood updates and a closer connection with your ward office.') }}</p>
        @if($branding['show_party'])<p class="small">{{ $branding['party_name'] }} @if($branding['party_abbreviation'])({{ $branding['party_abbreviation'] }})@endif</p>@endif
    </div><div class="col-6 col-lg-3"><h3>{{ __('Explore') }}</h3><div class="d-flex flex-column align-items-start gap-2 small"><a href="{{ route('about') }}">{{ __('ui.about') }}</a><a href="{{ route('activities.index') }}">{{ __('ui.work') }}</a><a href="{{ route('announcements.index') }}">{{ __('ui.announcements') }}</a><a href="{{ route('citizen.create') }}">{{ __('ui.submit') }}</a></div></div>
    <div class="col-6 col-lg-4"><h3>{{ __('ui.contact') }}</h3><div class="d-flex flex-column align-items-start gap-2 small">
        @if($profile->phone)<a href="tel:{{ preg_replace('/[^+0-9]/', '', $profile->phone) }}">{{ $profile->phone }}</a>@endif
        @if($profile->whatsapp)<a href="{{ $profile->whatsappUrl() }}" rel="noopener noreferrer" target="_blank">WhatsApp ↗</a>@endif
        @if($profile->email)<a href="mailto:{{ $profile->email }}">{{ $profile->email }}</a>@endif
        @foreach($profile->social_links ?? [] as $social)<a href="{{ $social }}" rel="noopener noreferrer" target="_blank">{{ parse_url($social, PHP_URL_HOST) }} ↗</a>@endforeach
        <span class="muted">{{ $profile->office_address ?: __('Verified office details will be added after approval.') }}</span>
    </div></div></div>
    <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2"><span>© {{ date('Y') }} {{ $branding['site_title'] }}. {{ __('ui.independent') }}.</span><div class="d-flex gap-3"><a href="{{ route('privacy') }}">{{ __('ui.privacy') }}</a><a href="{{ route('contact') }}">{{ __('ui.contact') }}</a><a href="{{ route('login') }}">{{ __('Staff sign in') }}</a></div></div>
</div></footer>
@if($profile->phone || $profile->whatsapp)<div class="mobile-contact" aria-label="{{ __('Contact the ward office') }}">
    @if($profile->phone)<a class="btn btn-outline-dark" href="tel:{{ preg_replace('/[^+0-9]/', '', $profile->phone) }}">{{ __('ui.call') }}</a>@endif
    @if($profile->whatsapp)<a class="btn btn-secondary" href="{{ $profile->whatsappUrl() }}">WhatsApp ↗</a>@endif
</div>@endif
</body>
</html>
