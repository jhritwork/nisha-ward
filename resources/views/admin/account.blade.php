@extends('layouts.admin')
@section('title', __('My account'))
@section('content')
<p class="eyebrow">{{ __('Private account') }}</p><h1 class="admin-title mb-4">{{ __('My account') }}</h1>
<form class="form-section" method="POST" action="{{ route('admin.account.update') }}">@csrf @method('PUT')
    <x-field name="name" :label="__('Staff name')" :value="$staff->name" required autocomplete="name" />
    <x-field name="email" :label="__('Staff email')" type="email" :value="$staff->email" required autocomplete="email" />
    <x-field name="current_password" :label="__('Current password')" type="password" required autocomplete="current-password" />
    <x-field name="password" :label="__('New password (optional)')" type="password" autocomplete="new-password" :help="__('At least 12 characters with uppercase and lowercase letters, a number and a symbol. Other sessions are revoked when the password changes.')" />
    <x-field name="password_confirmation" :label="__('Confirm new password')" type="password" autocomplete="new-password" />
    <button class="btn btn-primary">{{ __('Save account') }}</button>
</form>
@endsection
