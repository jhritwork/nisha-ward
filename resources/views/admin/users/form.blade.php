@extends('layouts.admin')
@section('title', __($staff->exists ? 'Edit staff account' : 'Create staff account'))
@section('content')
<a href="{{ route('admin.users.index') }}">← {{ __('Staff accounts') }}</a><h1 class="admin-title my-4">{{ __($staff->exists ? 'Edit staff account' : 'Create staff account') }}</h1>
<form class="form-section" method="POST" action="{{ $staff->exists ? route('admin.users.update', $staff) : route('admin.users.store') }}">@csrf @if($staff->exists) @method('PUT') @endif
    <x-field name="name" :label="__('Staff name')" :value="$staff->name" required />
    <x-field name="email" :label="__('Staff email')" type="email" :value="$staff->email" required autocomplete="off" />
    <label class="form-label" for="role">{{ __('Role') }}</label><select class="form-select mb-3" id="role" name="role"><option value="assistant" @selected(old('role', $staff->role)==='assistant')>{{ __('Assistant') }}</option><option value="admin" @selected(old('role', $staff->role)==='admin')>{{ __('Admin') }}</option></select>
    <input type="hidden" name="is_active" value="0"><div class="form-check mb-3"><input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $staff->is_active))><label class="form-check-label" for="is_active">{{ __('Active account') }}</label></div>
    <x-field name="password" :label="__($staff->exists ? 'New password (optional)' : 'Password')" type="password" :required="!$staff->exists" autocomplete="new-password" :help="__('At least 12 characters with uppercase and lowercase letters, a number and a symbol.')" />
    <x-field name="password_confirmation" :label="__('Confirm new password')" type="password" autocomplete="new-password" />
    <hr><x-field name="current_password" :label="__('Your current admin password')" type="password" required autocomplete="current-password" />
    <p class="small text-muted">{{ __('You cannot deactivate or demote yourself. Assistants cannot manage staff or privileged settings.') }}</p>
    <button class="btn btn-primary">{{ __('Save staff account') }}</button>
</form>
@endsection
