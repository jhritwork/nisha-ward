@props(['item', 'kind'])
<article class="content-card">
    <a href="{{ route($kind.'.show', $item->slug) }}" tabindex="-1" aria-hidden="true">
    @if($item->cover_image)<img class="card-image" src="{{ Storage::disk('public')->url($item->cover_image) }}" alt="" loading="lazy">
    @else<div class="image-placeholder"><span aria-hidden="true">{{ $kind === 'events' ? '◷' : ($kind === 'gallery' ? '▧' : '⌂') }}</span>{{ __('Approved photograph not yet provided') }}</div>@endif</a>
    <div class="card-body"><div class="d-flex justify-content-between align-items-center gap-2 mb-3"><span class="card-meta">{{ $item->category ?: __(\App\Support\ContentType::LABELS[$kind]) }}</span>@if($item->status)<span class="status status-{{ $item->status }}">{{ __(str_replace('_', ' ', $item->status)) }}</span>@endif</div>
        <h3 class="mb-3"><a href="{{ route($kind.'.show', $item->slug) }}">{{ $item->title }}</a></h3>
        @if($item->event_date)<p class="small mb-2">{{ $item->event_date->timezone($branding['timezone'] ?? \App\Models\Setting::branding()['timezone'])->locale(app()->getLocale())->translatedFormat(app()->getLocale() === 'hi' ? 'd F Y · g:i A' : 'd M Y · g:i A') }} @if($item->event_date->isPast() && $item->status === 'upcoming')<span class="d-block text-muted">{{ __('Scheduled date passed · completion not confirmed') }}</span>@endif</p>@endif
        <p class="small text-muted">{{ Str::limit($item->summary ?: $item->description, 130) }}</p>
        <a class="small fw-bold" href="{{ route($kind.'.show', $item->slug) }}">{{ __('Read more') }} <span aria-hidden="true">↗</span><span class="visually-hidden"> {{ __('about :title', ['title' => $item->title]) }}</span></a>
    </div>
</article>
