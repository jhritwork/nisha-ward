@extends('layouts.admin')
@section('title', __('Citizen Connect & email'))
@section('content')
<p class="eyebrow">{{ __('Website operations') }}</p>
<h1 class="admin-title mb-3">{{ __('Citizen Connect & email') }}</h1>
<p><a href="{{ route('admin.settings.edit') }}">{{ __('Branding settings') }} →</a></p>
<div class="alert {{ $missing ? 'alert-warning' : 'alert-success' }}" role="status">
    <strong>{{ $missing ? __('Citizen intake is closed') : __('Citizen intake is open') }}</strong>
    @if($missing)<ul class="mb-0 mt-2">@foreach($missing as $requirement)<li>{{ $requirement }}</li>@endforeach</ul>@endif
</div>
<form class="form-section" method="POST" action="{{ route('admin.settings.citizen') }}">
    @csrf @method('PUT')
    <h2>{{ __('Citizen intake and privacy policy') }}</h2>
    <p class="small text-muted">{{ __('Review the privacy notice and choose the operational policy before enabling submissions. The website does not select legal retention periods for you.') }}</p>
    <p><a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('Review public privacy notice') }} ↗</a></p>
    <x-field name="privacy_contact" :label="__('Public privacy contact email')" type="email" :value="$policy['privacy_contact']" />
    <x-field name="privacy_version" :label="__('Approved notice version')" :value="$policy['privacy_version']" :help="__('Use a version identifier approved by the owner. Change it when the notice changes; do not use a draft version for live intake.')" />
    <div class="row"><div class="col-md-6"><x-field name="retention_days" :label="__('Citizen data retention (days)')" type="number" min="1" max="36500" :value="$policy['retention_days']" /></div>
    <div class="col-md-6"><x-field name="backup_retention_days" :label="__('Backup retention (days)')" type="number" min="1" max="36500" :value="$policy['backup_retention_days']" /></div></div>
    <x-field name="deletion_responsible" :label="__('Role responsible for deletion')" :value="$policy['deletion_responsible']" :help="__('Assign a responsible office role. Deletion remains deliberate and staff-operated.')" />
    <x-field name="notification_email" :label="__('Office notification recipient (optional)')" type="email" :value="$policy['notification_email']" :help="__('Configure email delivery below and send a test before relying on office notifications. Submissions are retained even if email fails.')" />
    <input type="hidden" name="privacy_approved" value="0">
    <div class="form-check mb-3"><input class="form-check-input" id="privacy_approved" name="privacy_approved" type="checkbox" value="1" @checked(old('privacy_approved', $policy['privacy_approved']))><label class="form-check-label" for="privacy_approved">{{ __('I approve the displayed privacy notice, contact, retention periods and deletion responsibility for this version.') }}</label></div>
    <input type="hidden" name="intake_enabled" value="0">
    <div class="form-check mb-4"><input class="form-check-input" id="intake_enabled" name="intake_enabled" type="checkbox" value="1" @checked(old('intake_enabled', $policy['intake_enabled']))><label class="form-check-label fw-semibold" for="intake_enabled">{{ __('Enable citizen intake') }}</label></div>
    <button class="btn btn-primary">{{ __('Save Citizen Connect settings') }}</button>
    <a class="btn btn-outline-dark" href="{{ route('citizen.create') }}" target="_blank" rel="noopener">{{ __('View citizen page') }} ↗</a>
</form>

<form class="form-section" method="POST" action="{{ route('admin.settings.mail') }}">
    @csrf @method('PUT')
    <h2>{{ __('Email delivery') }}</h2>
    <p class="small text-muted">{{ __('Use credentials from your mail provider. Passwords are encrypted in storage, never displayed, and omitted from validation flash data. TLS certificate verification cannot be disabled.') }}</p>
    <p class="small"><strong>{{ __('Current delivery mode') }}:</strong> {{ $mailSettings['smtp_enabled'] ? __('Configured SMTP') : $mailTransport }}
    @if(!$mailSettings['smtp_enabled'] && in_array($mailTransport, ['log', 'array'], true))<br><span class="text-danger">{{ __('Email is not currently delivered to an inbox.') }}</span>@endif</p>
    <input type="hidden" name="smtp_enabled" value="0">
    <div class="form-check mb-3"><input class="form-check-input" id="smtp_enabled" name="smtp_enabled" type="checkbox" value="1" @checked(old('smtp_enabled', $mailSettings['smtp_enabled']))><label for="smtp_enabled" class="form-check-label">{{ __('Use the SMTP settings below') }}</label></div>
    <div class="row"><div class="col-md-8"><x-field name="smtp_host" :label="__('SMTP host')" :value="$mailSettings['smtp_host']" autocomplete="off" /></div><div class="col-md-4"><x-field name="smtp_port" :label="__('SMTP port')" type="number" min="1" max="65535" :value="$mailSettings['smtp_port']" /></div></div>
    <label class="form-label" for="smtp_security">{{ __('Transport security') }}</label>
    <select class="form-select mb-3" name="smtp_security" id="smtp_security"><option value="starttls" @selected(old('smtp_security', $mailSettings['smtp_security']) === 'starttls')>STARTTLS (587)</option><option value="smtps" @selected(old('smtp_security', $mailSettings['smtp_security']) === 'smtps')>TLS (465)</option></select>
    <x-field name="smtp_username" :label="__('SMTP username')" :value="$mailSettings['smtp_username']" autocomplete="off" />
    <x-field name="smtp_password" :label="__('SMTP password')" type="password" autocomplete="new-password" :help="$mailSettings['has_password'] ? __('A password is stored. Leave blank to keep it.') : __('No password is stored.')" />
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="smtp_clear_password" id="smtp_clear_password" value="1"><label class="form-check-label" for="smtp_clear_password">{{ __('Clear the stored SMTP password') }}</label></div>
    <div class="row"><div class="col-md-6"><x-field name="smtp_from_address" :label="__('Sender email')" type="email" :value="$mailSettings['smtp_from_address']" /></div><div class="col-md-6"><x-field name="smtp_from_name" :label="__('Sender name')" :value="$mailSettings['smtp_from_name']" /></div></div>
    <x-field name="current_password" :label="__('Your current admin password')" type="password" required autocomplete="current-password" />
    <button class="btn btn-primary">{{ __('Save email settings') }}</button>
</form>
<form class="form-section" method="POST" action="{{ route('admin.settings.mail.test') }}">@csrf
    <h2>{{ __('Verify delivery') }}</h2><p class="small">{{ __('Send a non-personal test message to your signed-in admin email. Provider acceptance does not guarantee inbox delivery; check spam and provider logs too.') }}</p>
    <button class="btn btn-outline-dark">{{ __('Send test email') }}</button>
</form>
@endsection
