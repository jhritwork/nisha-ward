@extends('layouts.admin')
@section('title', __('Member Profile'))
@section('content')
<p class="eyebrow">{{ __('Public identity') }}</p><h1 class="admin-title mb-4">{{ __('Member Profile') }}</h1>
<form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
<div class="form-section"><h2>{{ __('Introduce the member') }}</h2><div class="row">
    @foreach(['name' => 'Approved member name', 'designation' => 'Designation', 'ward_number' => 'Ward number', 'locality' => 'Locality', 'city' => 'City', 'district' => 'District', 'state' => 'State'] as $field => $label)<div class="col-md-6"><x-field :name="$field" :label="$label" :value="$member->$field" :required="in_array($field, ['name','designation'])" /></div>@endforeach
    </div><x-field name="short_intro" label="Short introduction" :value="$member->short_intro" type="textarea" />
    <x-field name="biography" label="Biography" :value="$member->biography" type="textarea" help="Plain text. Publish only verified, approved information." />
    <x-field name="responsibilities" label="Experience and responsibilities" :value="$member->responsibilities" type="textarea" />
    @if($member->profile_photo)<img class="thumbnail mb-3" src="{{ Storage::disk('public')->url($member->profile_photo) }}" alt="{{ __('Current profile photograph') }}"><div class="form-check mb-3"><input class="form-check-input" id="remove_photo" name="remove_photo" type="checkbox" value="1"><label class="form-check-label" for="remove_photo">{{ __('Remove photograph') }}</label></div>@endif
    <x-field name="photo" label="Authentic profile photograph" type="file" accept=".jpg,.jpeg,.png,.webp" help="JPG, PNG or WebP; maximum 5 MB. Use an owner-authorized photograph." />
</div>
<div class="form-section"><h2>{{ __('Homepage banner') }}</h2>
    <p class="small text-muted">{{ __('A wide photograph adds personality to the homepage hero. The member portrait stays separate. Without a banner, the homepage uses its abstract neighbourhood illustration.') }}</p>
    @if($member->banner_image)
        <img class="img-fluid rounded mb-3" style="max-height:240px" src="{{ Storage::disk('public')->url($member->banner_image) }}" alt="{{ $member->banner_alt }}">
        <div class="form-check mb-3"><input class="form-check-input" id="remove_banner" name="remove_banner" type="checkbox" value="1" @checked(old('remove_banner'))><label class="form-check-label" for="remove_banner">{{ __('Remove banner') }}</label></div>
    @endif
    <x-field name="banner" label="Homepage banner image" type="file" accept=".jpg,.jpeg,.png,.webp" help="JPG, PNG or WebP; maximum 5 MB. Recommended 1920 × 900 pixels. Use an approved image without embedded text; it is cropped responsively behind the introduction." />
    <x-field name="banner_alt" label="Banner image description" :value="$member->banner_alt" help="Required when a banner is present. Briefly describe the image for visitors using screen readers." maxlength="255" />
</div>
<div class="form-section"><h2>{{ __('Public office & contact') }}</h2><div class="row">
    @foreach(['phone' => 'Phone', 'whatsapp' => 'WhatsApp (country code, e.g. +91…)', 'email' => 'Public email', 'office_hours' => 'Office hours', 'location_url' => 'Map link (https://…)'] as $field => $label)<div class="col-md-6"><x-field :name="$field" :label="$label" :value="$member->$field" :type="$field === 'email' ? 'email' : ($field === 'location_url' ? 'url' : 'text')" /></div>@endforeach
    </div><x-field name="office_address" label="Office address" type="textarea" :value="$member->office_address" />
    <label class="form-label">{{ __('Verified social links') }}</label>
    @for($i=0; $i<5; $i++)<input class="form-control mb-2" aria-label="{{ __('Social link :number', ['number' => $i+1]) }}" type="url" name="social_links[]" value="{{ old('social_links.'.$i, $member->social_links[$i] ?? '') }}" placeholder="https://">@endfor
</div><button class="btn btn-primary">{{ __('Save profile') }}</button>
</form>
@if($member->exists)@can('delete-profile')<div class="form-section border-danger mt-5"><h2>{{ __('Remove the member profile') }}</h2><p class="small">{{ __('Permanently remove this public profile, photograph, and homepage banner. Branding and portfolio updates are kept separate and are not changed.') }}</p><form method="POST" action="{{ route('admin.profile.destroy') }}" data-confirm="{{ __('Permanently remove the member profile, photograph and banner?') }}">@csrf @method('DELETE')<x-field name="confirm_name" label="Type the approved member name to confirm" required /><div class="form-check mb-3"><input class="form-check-input" id="confirm_delete" name="confirm_delete" type="checkbox" value="1" required><label class="form-check-label" for="confirm_delete">{{ __('I confirm this profile should be removed.') }}</label></div><button class="btn btn-outline-danger">{{ __('Remove profile') }}</button></form></div>@endcan @endif
@endsection
