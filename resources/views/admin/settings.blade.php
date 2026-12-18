@extends('layouts.admin')
@section('title', __('Website Settings'))
@section('content')
<p class="eyebrow">{{ __('Admin only') }}</p><h1 class="admin-title mb-4">{{ __('Website Settings') }}</h1>
<div class="form-section"><h2>{{ __('Citizen Connect & email') }}</h2><p>{{ __('Manage citizen submissions, approve the privacy policy, and configure office email delivery without editing environment files.') }}</p><a class="btn btn-outline-dark" href="{{ route('admin.settings.operations') }}">{{ __('Open operational settings') }} →</a></div>
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
<div class="form-section"><h2>{{ __('Site & party identity') }}</h2><p class="small text-muted">{{ __('Party identity is separate from the member profile. Only upload authorized assets. Without a logo, the website uses text identity.') }}</p>
<x-field name="site_title" label="Website title" :value="$settings['site_title']" required />
<x-field name="party_name" label="Party name" :value="$settings['party_name']" />
<x-field name="party_abbreviation" label="Party abbreviation" :value="$settings['party_abbreviation']" />
<input type="hidden" name="show_party" value="0"><div class="form-check mb-4"><input class="form-check-input" id="show_party" name="show_party" type="checkbox" value="1" @checked(old('show_party', $settings['show_party']))><label for="show_party" class="form-check-label">{{ __('Show party identity publicly') }}</label></div>
<div class="row">@foreach(['primary_color'=>'Primary colour','secondary_color'=>'Secondary colour','accent_color'=>'Accent colour'] as $field=>$label)<div class="col-md-4"><x-field :name="$field" :label="$label" :value="$settings[$field]" required pattern="#[0-9a-fA-F]{6}" /></div>@endforeach</div><p class="form-text">{{ __('Use #RRGGBB. Primary and secondary colours must contrast against white by at least 3:1. Button text automatically switches to a readable light or dark colour; focus and status colours remain independent.') }}</p>
<x-field name="timezone" label="Display and input timezone" :value="$settings['timezone']" required help="IANA timezone, e.g. Asia/Kolkata. Dates are stored in UTC." />
</div>
<div class="form-section"><h2>{{ __('Authorized logo assets') }}</h2>@foreach(['party_logo'=>'Party logo','site_logo'=>'Independent website logo','favicon'=>'Favicon (PNG only)'] as $field=>$label)
@if($settings[$field])<img class="thumbnail mb-2" src="{{ Storage::disk('public')->url($settings[$field]) }}" alt="{{ __($label) }}"><div class="form-check mb-3"><input class="form-check-input" id="remove_{{ $field }}" name="remove_{{ $field }}" type="checkbox" value="1"><label for="remove_{{ $field }}" class="form-check-label">{{ __('Remove :asset', ['asset' => __(strtolower($label))]) }}</label></div>@endif
<x-field :name="$field" :label="$label" type="file" :accept="$field === 'favicon' ? '.png' : '.png,.jpg,.jpeg,.webp'" :help="$field === 'favicon' ? 'PNG; maximum 512 KB.' : 'PNG, JPG or WebP; maximum 2 MB. No SVG files.'" />
@endforeach</div><button class="btn btn-primary">{{ __('Save website settings') }}</button></form>
@endsection
