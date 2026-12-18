@extends('layouts.admin')
@section('title', __('Dashboard'))
@section('content')
<p class="eyebrow">{{ __('Your digital office') }}</p><h1 class="admin-title mb-2">{{ __('A clear view of your ward.') }}</h1><p class="text-muted mb-4">{{ __('Publish verified updates. Listen to residents. Keep the community informed.') }}</p>
@unless(\App\Support\Privacy::ready())<div class="privacy-warning mb-4"><strong>{{ __('Citizen intake is closed') }}:</strong> {{ __('Complete and approve the privacy policy to enable the citizen form.') }} @can('manage-branding')<a href="{{ route('admin.settings.operations') }}">{{ __('Configure Citizen Connect') }} →</a>@else<a href="{{ route('privacy') }}">{{ __('Review public privacy notice') }}</a>@endcan</div>@endunless
<div class="row g-3 mb-4">@foreach($counts as $label=>$count)<div class="col-6 col-xl-4"><div class="metric"><span class="small text-muted">{{ __($label) }}</span><strong>{{ number_format($count) }}</strong></div></div>@endforeach</div>
<div class="form-section"><div class="d-flex justify-content-between gap-2"><h2>{{ __('Recent citizen requests') }}</h2><a href="{{ route('admin.requests.index') }}" class="small">{{ __('View all') }} →</a></div>
@forelse($recentRequests as $item)<div class="d-flex justify-content-between border-top py-3 gap-3"><a href="{{ route('admin.requests.show', $item) }}">{{ $item->reference_number }}</a><span class="status status-{{ $item->status }}">{{ __(str_replace('_', ' ', $item->status)) }}</span></div>@empty<p class="text-muted mb-0">{{ __('No requests received yet.') }}</p>@endforelse
</div>
@endsection
