@extends('layouts.public')
@section('title', __(\App\Support\ContentType::LABELS[$kind]))
@section('content')
<header class="page-hero"><div class="container"><p class="eyebrow">{{ __('From your ward office') }}</p><h1>{{ __(\App\Support\ContentType::LABELS[$kind]) }}</h1><p class="text-muted mb-0">{{ __('Verified information. Shared with the community.') }}</p></div></header>
<section class="section"><div class="container">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">@if($kind==='events')
<nav class="event-navigation" aria-label="{{ __('Event period') }}">
    <div class="event-period-switch">
        <a class="event-period-link" href="{{ route('events.index') }}" @if(request('period')!=='past') aria-current="page" @endif>{{ __('Upcoming') }}</a>
        <a class="event-period-link" href="{{ route('events.index', ['period'=>'past']) }}" @if(request('period')==='past') aria-current="page" @endif>{{ __('Past dates') }}</a>
    </div>
    <a class="event-announcements-link" href="{{ route('announcements.index') }}">{{ __('ui.announcements') }} <span aria-hidden="true">↗</span></a>
</nav>
@else<span></span>@endif
<form class="d-flex gap-2" method="GET"><label for="q" class="visually-hidden">{{ __('Search :section', ['section' => __(\App\Support\ContentType::LABELS[$kind])]) }}</label><input id="q" name="q" class="form-control" value="{{ request('q') }}" placeholder="{{ __('Search published updates') }}" maxlength="150">@if(request('period'))<input type="hidden" name="period" value="{{ request('period') }}">@endif<button class="btn btn-outline-dark">{{ __('Search') }}</button></form></div>
<div class="row g-4">@forelse($items as $item)<div class="col-md-6 col-lg-4"><x-card :item="$item" :kind="$kind" /></div>@empty<div class="col-12"><div class="empty-state"><h3>{{ __('Nothing published here yet.') }}</h3><p class="mb-0">{{ __('Please check back for approved updates, or try a different search.') }}</p></div></div>@endforelse</div><div class="mt-4">{{ $items->links() }}</div>
</div></section>
@endsection
