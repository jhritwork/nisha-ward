@extends('layouts.public')
@section('title', $item->title)
@section('description', Str::limit($item->summary ?: $item->description, 160))
@section('og_type', 'article')
@if($item->cover_image)@section('og_image', Storage::disk('public')->url($item->cover_image))@endif
@if($preview ?? false)@push('head')<meta name="robots" content="noindex,nofollow">@endpush @endif
@section('content')
@if($preview ?? false)<div class="container mt-3"><div class="alert alert-warning" role="status">{{ __('Private preview — this update is not public.') }}</div></div>@endif
<header class="page-hero"><div class="container reading"><a class="small" href="{{ route($kind.'.index') }}">← {{ __(\App\Support\ContentType::LABELS[$kind]) }}</a><h1>{{ $item->title }}</h1>@if($item->status)<span class="status status-{{ $item->status }}">{{ __(str_replace('_', ' ', $item->status)) }}</span>@endif
@if($item->event_date)<p class="mt-3 mb-0">{{ $item->event_date->timezone($branding['timezone'])->locale(app()->getLocale())->translatedFormat('l, d F Y · g:i A') }} ({{ $branding['timezone'] }}) · {{ $item->venue }}</p>@if($item->event_date->isPast() && $item->status==='upcoming')<p class="small mt-2 mb-0">{{ __('Scheduled date passed. Completion has not been confirmed.') }}</p>@endif @endif
@if($item->activity_date)<p class="small mt-3 mb-0">{{ $item->activity_date->locale(app()->getLocale())->translatedFormat('d F Y') }} @if($item->location) · {{ $item->location }}@endif · {{ $item->category }}</p>@endif
</div></header>
<section class="section"><div class="container reading">@if($item->cover_image)<img class="detail-cover mb-4" src="{{ Storage::disk('public')->url($item->cover_image) }}" alt="{{ $item->title }}">@endif
@if($item->summary)<p class="lead">{{ $item->summary }}</p>@endif<div class="prose">{{ $item->description }}</div>
@if($item->location_url)<p class="mt-4"><a href="{{ $item->location_url }}" rel="noopener noreferrer" target="_blank">{{ __('View location on map') }} ↗</a></p>@endif
@if(in_array($kind,['activities','gallery'], true))<div class="row g-4 mt-3">@foreach($item->media as $media)<div class="col-sm-6"><figure>@if($media->media_type==='video_link')<div class="form-section"><span class="eyebrow mb-3">{{ __('Video') }}</span><a href="{{ $media->video_url }}" rel="noopener noreferrer" target="_blank">{{ $media->alt_text ?: __('Watch video') }} ↗</a></div>@else<a href="{{ Storage::disk('public')->url($media->file_path) }}"><img class="gallery-image" src="{{ Storage::disk('public')->url($media->file_path) }}" alt="{{ $media->alt_text ?: $item->title }}" loading="lazy"></a>@endif @if($media->alt_text)<figcaption class="small text-muted mt-2">{{ $media->alt_text }}</figcaption>@endif</figure></div>@endforeach</div>@endif
@unless($preview ?? false)@include('components.share')@endunless</div></section>
@endsection
