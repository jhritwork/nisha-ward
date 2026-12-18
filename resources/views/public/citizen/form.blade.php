@extends('layouts.public')
@section('title', __('Citizen Connect'))
@section('content')
<header class="page-hero"><div class="container reading"><p class="eyebrow">{{ __('Citizen connect') }}</p><h1>{{ __('Your neighbourhood.') }}<br>{{ __('Your voice.') }}</h1><p class="text-muted mb-0">{{ __('Send a request, report a concern or share an idea. No account needed.') }}</p></div></header>
<section class="section"><div class="container reading">
<p class="small text-muted mb-4">{{ __('Submissions are received by the independently operated ward office, not officially registered with a municipal department. For an emergency, contact the appropriate emergency service.') }}</p>
@unless($intakeReady)<div class="privacy-warning"><strong>{{ __('Citizen intake is not open yet.') }}</strong> {{ __('The owner must approve the privacy notice, contact and retention/deletion arrangements before personal information can be accepted.') }} <a href="{{ route('privacy') }}">{{ __('Read the draft privacy notice') }}</a>. <a href="{{ route('contact') }}">{{ __('View available contact options') }}</a>.</div>@else
@include('components.errors')
<form method="POST" action="{{ route('citizen.store') }}" enctype="multipart/form-data">@csrf
<input type="hidden" name="privacy_notice_version" value="{{ $policy['privacy_version'] }}">
<div class="form-section"><h2>{{ __('Tell us about your concern') }}</h2><div class="row"><div class="col-md-6"><x-field name="citizen_name" label="Your name" required autocomplete="name" maxlength="150" /></div><div class="col-md-6"><x-field name="mobile" label="Mobile number" type="tel" required autocomplete="tel" maxlength="20" help="The office may use this number to follow up." /></div></div>
<div class="row"><div class="col-md-6 mb-3"><label for="submission_type" class="form-label">{{ __('What would you like to share?') }} *</label><select class="form-select" name="submission_type" id="submission_type" required>@foreach(['request'=>'Request','complaint'=>'Complaint','suggestion'=>'Suggestion'] as $value=>$label)<option value="{{ $value }}" @selected(old('submission_type',request('type', 'request'))===$value)>{{ __($label) }}</option>@endforeach</select></div>
<div class="col-md-6 mb-3"><label for="category" class="form-label">{{ __('Issue category') }} *</label><select class="form-select" name="category" id="category" required><option value="">{{ __('Select a category') }}</option>@foreach(\App\Models\CitizenRequest::CATEGORIES as $category)<option value="{{ $category }}" @selected(old('category',request('type')==='suggestion' ? 'Other' : '')===$category)>{{ __($category) }}</option>@endforeach</select></div></div>
<x-field name="locality" label="Locality / address (optional)" maxlength="255" />
<x-field name="description" label="Description" type="textarea" required help="15–5,000 characters. Explain the issue and location. Do not include identity, banking or medical documents." />
<x-field name="attachment" label="Photograph (optional)" type="file" accept=".jpg,.jpeg,.png,.webp" help="JPG, PNG or WebP; maximum 5 MB. Private to authorized office staff." />
<div class="honeypot" aria-hidden="true"><label for="website">{{ __('Leave this field empty') }}</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off"></div>
<div class="form-check mt-4"><input class="form-check-input" id="consent" type="checkbox" name="consent" value="1" required @checked(old('consent') && old('privacy_notice_version') === $policy['privacy_version'])><label class="form-check-label small" for="consent">{{ __('I have read the') }} <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('privacy notice (:version)', ['version' => $policy['privacy_version']]) }}</a> {{ __('and consent to the ward office using my submitted information to handle and follow up on this request.') }}</label></div>
</div><button class="btn btn-primary">{{ __('Send to the ward office') }} →</button><p class="small text-muted mt-3">{{ __('You’ll receive a reference on the next screen. Save it before leaving the page.') }}</p>
</form>@endunless</div></section>
@endsection
