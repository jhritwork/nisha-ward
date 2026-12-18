@extends('layouts.admin')
@section('title', __('Staff sign in'))
@section('content')
<div class="form-section mt-4"><p class="eyebrow">{{ __('Private digital office') }}</p><h1 class="admin-title my-3">{{ __('Welcome back.') }}</h1><p class="text-muted">{{ __('Sign in to manage your public website and citizen requests.') }}</p>
<form method="POST" action="{{ route('login') }}">@csrf
    <x-field name="email" label="Email address" type="email" required autocomplete="username" autofocus />
    <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
    <div class="form-check mb-4"><input class="form-check-input" id="remember" name="remember" type="checkbox" value="1"><label for="remember" class="form-check-label">{{ __('Remember me on this private device') }}</label></div>
    <button class="btn btn-primary w-100">{{ __('Sign in securely') }} →</button>
</form><p class="small text-muted mt-4 mb-0">{{ __('Accounts are provisioned by the site operator. Contact them if you need access or a password change.') }}</p></div>
@endsection
