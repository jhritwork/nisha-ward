@extends('layouts.public')
@section('title', __('ui.contact'))
@section('content')
<header class="page-hero"><div class="container"><p class="eyebrow">{{ __('The conversation starts here') }}</p><h1>{{ __('Let’s stay connected.') }}</h1><p class="text-muted mb-0">{{ __('Reach the office, share an idea or tell us what needs attention.') }}</p></div></header>
<section class="section"><div class="container"><div class="row g-5"><div class="col-lg-6"><h2 class="mb-4">{{ __('Your ward office.') }}</h2>
<dl>@foreach(['phone'=>'Phone','email'=>'Email','office_address'=>'Office address','office_hours'=>'Office hours'] as $field=>$label)@if($member->$field)<dt class="mt-4">{{ __($label) }}</dt><dd>@if($field==='phone')<a href="tel:{{ preg_replace('/[^+0-9]/', '', $member->phone) }}">{{ $member->phone }}</a>@elseif($field==='email')<a href="mailto:{{ $member->email }}">{{ $member->email }}</a>@else{{ $member->$field }}@endif</dd>@endif @endforeach</dl>
@if(!$member->phone && !$member->office_address)<p class="text-muted">{{ __('Verified contact details are awaiting owner approval.') }}</p>@endif
@if($member->whatsapp)<a class="btn btn-secondary mb-3" href="{{ $member->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">{{ __('WhatsApp the office') }} ↗</a>@endif
@if($member->location_url)<p><a href="{{ $member->location_url }}" target="_blank" rel="noopener noreferrer">{{ __('Open office map') }} ↗</a></p>@endif
@foreach($member->social_links ?? [] as $social)<p><a href="{{ $social }}" target="_blank" rel="noopener noreferrer">{{ parse_url($social, PHP_URL_HOST) }} ↗</a></p>@endforeach
</div><div class="col-lg-6"><div class="form-section section-tinted"><p class="eyebrow">{{ __('Citizen connect') }}</p><h3 class="my-3">{{ __('A concern, a request, an idea.') }}</h3><p>{{ __('Use our protected citizen form to send a request, complaint or suggestion. You don’t need an account.') }}</p><a class="btn btn-primary" href="{{ route('citizen.create') }}">{{ __('ui.submit') }} →</a><p class="small text-muted mt-4 mb-0">{{ __('This is an independently operated ward-member office. A submission here is not an official municipal registration or an emergency service.') }}</p></div></div></div></div></section>
@endsection
