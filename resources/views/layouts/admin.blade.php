<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>@yield('title', __('Office')) · {{ __('Ward Office') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js']) @include('components.brand-style')</head>
<body class="admin-shell"><a class="skip-link" href="#main">{{ __('ui.skip') }}</a>
<header class="admin-bar">
    <div class="container admin-bar-inner">
        <a class="admin-brand text-decoration-none fw-bold" href="{{ route('admin.dashboard') }}">{{ __('WARD / OFFICE') }}</a>
        <div class="admin-bar-actions small">
            <a class="admin-website-link" href="{{ route('home') }}">{{ __('View website') }} <span aria-hidden="true">↗</span></a>
            @auth
                <span class="d-none d-lg-inline">{{ auth()->user()->name }}</span>
                <form class="d-none d-lg-block" action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-sm btn-outline-light py-1 px-2">{{ __('Sign out') }}</button></form>
            @endauth
        </div>
    </div>
</header>
<div class="container admin-layout"><div class="row g-4">@auth<aside class="col-lg-3">
    <nav class="admin-sidebar" aria-label="{{ __('Office navigation') }}">
        <button class="admin-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#admin-navigation" aria-controls="admin-navigation" aria-expanded="false">
            <svg class="admin-menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span class="fw-bold">{{ __('Menu') }}</span>
            <span class="admin-menu-current">@yield('title', __('Office'))</span>
            <svg class="admin-menu-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="collapse d-lg-block" id="admin-navigation">
            <div class="admin-navigation-content">
                @foreach([
                    'Overview' => ['dashboard' => 'Dashboard'],
                    'Content' => ['profile.edit' => 'Member Profile', 'activities.index' => 'My Work', 'events.index' => 'Events', 'announcements.index' => 'Announcements', 'gallery.index' => 'Gallery'],
                    'Office' => ['requests.index' => 'Citizen Requests', 'settings.edit' => 'Website Settings'],
                    'Account' => ['account.edit' => 'My account', 'users.index' => 'Staff accounts'],
                ] as $group => $links)
                    <div class="admin-nav-group">
                        <p class="admin-nav-heading">{{ __($group) }}</p>
                        <ul class="list-unstyled mb-0">
                            @foreach($links as $name => $label)
                                @continue($name === 'settings.edit' && ! auth()->user()->can('manage-branding'))
                                @continue($name === 'users.index' && ! auth()->user()->can('manage-users'))
                                @php($active = $name === 'dashboard' ? request()->routeIs('admin.dashboard') : request()->routeIs('admin.'.strstr($name, '.', true).'.*'))
                                <li><a class="{{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif href="{{ route('admin.'.$name) }}">{{ __($label) }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
                <div class="admin-menu-account d-lg-none">
                    <div class="admin-menu-user"><span class="small text-muted">{{ __('Signed in as') }}</span><strong>{{ auth()->user()->name }}</strong></div>
                    <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-sm btn-outline-dark">{{ __('Sign out') }}</button></form>
                </div>
            </div>
        </div>
    </nav>
</aside>@endauth
<main id="main" class="@auth col-lg-9 @else col-lg-6 mx-auto @endauth">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>@endif
    @include('components.errors')
    @yield('content')
</main></div></div></body></html>
