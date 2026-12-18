<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>@yield('title', __('Office')) · {{ __('Ward Office') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js']) @include('components.brand-style')</head>
<body class="admin-shell"><a class="skip-link" href="#main">{{ __('ui.skip') }}</a>
<header class="admin-bar"><div class="container d-flex justify-content-between align-items-center gap-3"><a class="text-decoration-none fw-bold" href="{{ route('admin.dashboard') }}">{{ __('WARD / OFFICE') }}</a><div class="d-flex align-items-center gap-3 small"><a href="{{ route('home') }}">{{ __('View website') }} ↗</a>@auth<span>{{ auth()->user()->name }}</span><form action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-sm btn-outline-light py-1 px-2">{{ __('Sign out') }}</button></form>@endauth</div></div></header>
<div class="container py-4"><div class="row g-4">@auth<aside class="col-lg-3"><nav class="admin-sidebar" aria-label="{{ __('Office navigation') }}">
    @foreach(['dashboard' => 'Dashboard', 'profile.edit' => 'Member Profile', 'activities.index' => 'My Work', 'events.index' => 'Events', 'announcements.index' => 'Announcements', 'gallery.index' => 'Gallery', 'requests.index' => 'Citizen Requests'] as $name => $label)
        <a class="{{ request()->routeIs('admin.'.$name) || (str_contains($name, '.index') && request()->routeIs('admin.'.str_replace('.index', '.*', $name))) ? 'active' : '' }}" href="{{ route('admin.'.$name) }}">{{ __($label) }}</a>
    @endforeach
    @can('manage-branding')<a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">{{ __('Website Settings') }}</a>@endcan
    <a class="{{ request()->routeIs('admin.account.*') ? 'active' : '' }}" href="{{ route('admin.account.edit') }}">{{ __('My account') }}</a>
    @can('manage-users')<a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">{{ __('Staff accounts') }}</a>@endcan
</nav></aside>@endauth
<main id="main" class="@auth col-lg-9 @else col-lg-6 mx-auto @endauth">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>@endif
    @include('components.errors')
    @yield('content')
</main></div></div></body></html>
