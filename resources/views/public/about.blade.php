@extends('layouts.public')
@section('title', __('ui.about'))
@section('content')
<header class="page-hero"><div class="container"><p class="eyebrow">{{ __('The person behind the work') }}</p><h1>{{ $member->name ?: __('Meet your ward member') }}</h1><p class="text-muted mb-0">{{ $member->designation ?: __('Approved member profile coming soon') }}</p></div></header>
<section class="section"><div class="container"><div class="row g-5"><div class="col-lg-4">@include('components.portrait')</div><div class="col-lg-8"><h2 class="mb-4">{{ __('A little about me.') }}</h2><p class="prose">{{ $member->biography ?: __('The member’s approved biography will appear here. No personal details or achievements have been invented.') }}</p>@if($member->responsibilities)<h3 class="mt-5">{{ __('Experience & responsibilities') }}</h3><p class="prose">{{ $member->responsibilities }}</p>@endif
<dl class="row border-top pt-4 mt-4">@foreach(['ward_number'=>'Ward','locality'=>'Locality','city'=>'City','district'=>'District','state'=>'State'] as $field=>$label)@if($member->$field)<dt class="col-4">{{ __($label) }}</dt><dd class="col-8">{{ $member->$field }}</dd>@endif @endforeach</dl><a class="btn btn-primary" href="{{ route('contact') }}">{{ __('ui.contact') }} ↗</a></div></div></div></section>
@endsection
