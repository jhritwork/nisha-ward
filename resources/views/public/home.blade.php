@extends('layouts.public')
@if($member->banner_image)
    @section('og_image', Storage::disk('public')->url($member->banner_image))
@endif
@section('content')
<div class="home-page">
    @if($branding['show_party'] && $branding['leadership_banner'])
        <div class="home-leadership-strip">
            <img src="{{ Storage::disk('public')->url($branding['leadership_banner']) }}" alt="{{ $branding['leadership_banner_alt'] }}" fetchpriority="high">
        </div>
    @endif
    <section class="home-banner {{ $member->banner_image ? 'has-banner-image' : '' }}" aria-labelledby="home-heading">
        @if($member->banner_image)
            <img class="home-banner-image" src="{{ Storage::disk('public')->url($member->banner_image) }}" alt="{{ $member->banner_alt }}" fetchpriority="high">
        @endif
        <div class="home-banner-shade" aria-hidden="true"></div>
        <div class="container home-banner-grid">
            <div class="home-banner-copy">
                <p class="home-kicker"><span aria-hidden="true"></span>{{ __('ui.community') }}</p>
                <h1 id="home-heading">
                    @if($member->name)
                        {{ $member->name }}
                        <span class="home-member-role">{{ $member->designation }}</span>
                    @else
                        {{ __('A closer connection.') }}<span class="home-title-soft">{{ __('A stronger') }} <em>{{ __('community.') }}</em></span>
                    @endif
                </h1>
                <p class="home-banner-intro">{{ $member->short_intro ?: __('Local stories. Meaningful conversations. A digital space to discover what’s happening and share what matters in your neighbourhood.') }}</p>
                <div class="home-banner-actions">
                    <a class="btn btn-primary" href="{{ route('activities.index') }}">{{ __('ui.view_work') }} <span aria-hidden="true">↗</span></a>
                    <a class="home-text-link" href="{{ route('citizen.create') }}">{{ __('ui.get_in_touch') }} <span aria-hidden="true">↗</span></a>
                </div>
                <div class="home-banner-location">
                    <svg width="16" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <span>{{ implode(' · ', array_filter([$member->ward_number ? __('Ward').' '.$member->ward_number : null, $member->locality, $member->city])) ?: __('ui.digital_office') }}</span>
                </div>
            </div>
            <div class="home-banner-visual">
                @unless($member->banner_image)
                    <div class="home-orbit" aria-hidden="true"><span></span></div>
                    <svg class="home-neighbourhood" viewBox="0 0 620 400" fill="none" aria-hidden="true">
                        <path d="M0 350h620M38 350V211l62-51 62 51v139m-96 0v-85h68v85m42 0V124h95v226m-78-198h18v27h-18zm38 0h18v27h-18zm-38 55h18v27h-18zm38 0h18v27h-18zm-38 55h18v27h-18zm38 0h18v27h-18zM290 350V205l77-62 77 62v145m-118 0v-97h82v97m-58-135h35m-18-35v70M464 350V104h100v246m-78-215h22v30h-22zm36 0h22v30h-22zm-36 59h22v30h-22zm36 0h22v30h-22zm-36 59h22v30h-22zm36 0h22v30h-22z" fill="currentColor" fill-opacity=".08" stroke="currentColor" stroke-opacity=".45" stroke-width="1.5" stroke-linejoin="round"/>
                        <path d="M20 350v-61m0 14c-43-13-8-64 0-73 16 20 41 61 0 73Zm567 47v-61m0 14c-43-13-8-64 0-73 16 20 41 61 0 73Z" fill="currentColor" fill-opacity=".15" stroke="currentColor" stroke-opacity=".45" stroke-width="1.5"/>
                        <path d="M7 374h145m20 0h18m220 0h177M81 93h30m-15-15v30m319-43h22m-11-11v22" stroke="currentColor" stroke-opacity=".4" stroke-width="1.5"/>
                    </svg>
                @endunless
                @if($member->profile_photo)
                    <div class="home-member-portrait">
                        <img src="{{ Storage::disk('public')->url($member->profile_photo) }}" alt="{{ $member->name }}" width="400" height="500">
                        <div class="home-member-card"><div><span class="home-card-label">{{ __('Your ward member') }}</span><strong>{{ $member->name }}</strong><span>{{ $member->designation }}</span></div></div>
                    </div>
                @else
                    <div class="home-visual-note"><span class="home-note-symbol" aria-hidden="true">↗</span><p>{{ __('A digital space.') }}<br><strong>{{ __('A local connection.') }}</strong></p></div>
                @endif
                @unless($member->banner_image)<span class="home-illustration-label">{{ __('An illustration of a connected neighbourhood') }}</span>@endunless
            </div>
        </div>
        <div class="home-banner-bottom container">
            @if($branding['show_party'])
                <div class="home-party">
                    @if($branding['party_logo'])<img src="{{ Storage::disk('public')->url($branding['party_logo']) }}" alt="">@else<span>{{ $branding['party_abbreviation'] ?: __('Party') }}</span>@endif
                    <strong>{{ $branding['party_name'] }}</strong>
                </div>
            @else
                <span class="home-independent">{{ __('An independent digital office') }}</span>
            @endif
            <a href="#neighbourhood" class="home-scroll-link">{{ __('Discover more') }} <span aria-hidden="true">↓</span></a>
        </div>
    </section>

    <div class="container home-shortcuts" aria-label="{{ __('Connect with the ward office') }}">
        <a class="home-shortcut" href="{{ route('citizen.create') }}">
            <span class="home-shortcut-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 4h16v12H9l-5 4V4Z"/><path d="M8 8h8M8 12h5"/></svg></span>
            <span><strong>{{ __('ui.submit') }}</strong><small>{{ __('Something we should know?') }}</small></span><span class="home-shortcut-arrow" aria-hidden="true">↗</span>
        </a>
        <a class="home-shortcut" href="{{ route('citizen.create', ['type' => 'suggestion']) }}">
            <span class="home-shortcut-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 17c0-3-4-4-4-8a7 7 0 0 1 14 0c0 4-4 5-4 8H9Zm0 3h6M10 23h4M9 9l3 3 3-3m-3 3v5"/></svg></span>
            <span><strong>{{ __('Share an idea') }}</strong><small>{{ __('A fresh thought for your locality.') }}</small></span><span class="home-shortcut-arrow" aria-hidden="true">↗</span>
        </a>
        <a class="home-shortcut" href="{{ route('contact') }}">
            <span class="home-shortcut-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M4 21V8l8-5 8 5v13M2 21h20M9 21v-6h6v6M8 10h2m4 0h2"/></svg></span>
            <span><strong>{{ __('Your ward office') }}</strong><small>{{ __('Find the right way to reach us.') }}</small></span><span class="home-shortcut-arrow" aria-hidden="true">↗</span>
        </a>
    </div>

    <section class="section home-about" id="neighbourhood"><div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5"><p class="eyebrow">{{ __('The person behind the work') }}</p><h2>{{ __('Rooted here.') }}<br><span class="home-heading-serif">{{ __('Here to listen.') }}</span></h2>
                <a class="home-arrow-link" href="{{ route('about') }}">{{ __('ui.about') }} <span aria-hidden="true">↗</span></a>
            </div>
            <div class="col-lg-7"><div class="home-about-note">
                <span class="home-quote-mark" aria-hidden="true">↗</span>
                <p class="prose">{{ Str::limit($member->biography, 650) ?: __('A neighbourhood is more than a place on a map. It’s the people, the everyday conversations and the things we can make better, together.') }}</p>
                <div class="home-about-signature">
                    @if($member->profile_photo)<img src="{{ Storage::disk('public')->url($member->profile_photo) }}" alt="" width="44" height="44" loading="lazy">@endif
                    <div><strong>{{ $member->name ?: __('Meet your ward member') }}</strong><span>{{ $member->designation ?: __('Approved member profile coming soon') }}</span></div>
                </div>
            </div></div>
        </div>
    </div></section>

    @if($highlights->isNotEmpty())
        <section class="section home-work"><div class="container">
            <div class="section-head"><div><p class="eyebrow">{{ __('Published & verified') }}</p><h2>{{ __('Completed work.') }}<br><span class="home-heading-serif">{{ __('Visible progress.') }}</span></h2></div><a class="home-arrow-link" href="{{ route('activities.index') }}">{{ __('All work') }} <span aria-hidden="true">↗</span></a></div>
            <div class="row g-4">@foreach($highlights as $item)<div class="col-md-6 col-lg-4"><x-card :item="$item" kind="activities" /></div>@endforeach</div>
        </div></section>
    @endif

    <section class="section home-work"><div class="container">
        <div class="section-head"><div><p class="eyebrow">{{ __('From the neighbourhood') }}</p><h2>{{ __('Local work.') }}<br><span class="home-heading-serif">{{ __('The latest chapter.') }}</span></h2></div><a class="home-arrow-link" href="{{ route('activities.index') }}">{{ __('Explore all work') }} <span aria-hidden="true">↗</span></a></div>
        <div class="row g-4">@forelse($activities as $item)<div class="col-md-6 col-lg-4"><x-card :item="$item" kind="activities" /></div>@empty<div class="col-12"><div class="empty-state"><span class="home-empty-symbol" aria-hidden="true">↗</span><div><h3>{{ __('Good work deserves a place to be seen.') }}</h3><p class="mb-0">{{ __('Approved activities and development updates will appear here when published.') }}</p></div></div></div>@endforelse</div>
    </div></section>

    <section class="section"><div class="container">
        <div class="section-head"><div><p class="eyebrow">{{ __('Make a little room in your calendar') }}</p><h2>{{ __('Out in the community.') }}<br><span class="home-heading-serif">{{ __('In the conversation.') }}</span></h2></div><a class="home-arrow-link" href="{{ route('events.index') }}">{{ __('Events & news') }} <span aria-hidden="true">↗</span></a></div>
        <div class="row g-4">@forelse($events as $item)<div class="col-md-6 col-lg-4"><x-card :item="$item" kind="events" /></div>@empty<div class="col-12"><div class="empty-state"><span class="home-empty-symbol" aria-hidden="true">+</span><div><h3>{{ __('Let’s meet in the neighbourhood.') }}</h3><p class="mb-0">{{ __('Upcoming events will appear here once dates and venues are approved.') }}</p></div></div></div>@endforelse</div>
    </div></section>

    <section class="section home-news"><div class="container">
        <div class="section-head"><div><p class="eyebrow">{{ __('The noticeboard') }}</p><h2>{{ __('Worth knowing.') }}<br><span class="home-heading-serif">{{ __('Easy to find.') }}</span></h2></div><a class="home-arrow-link" href="{{ route('announcements.index') }}">{{ __('All announcements') }} <span aria-hidden="true">↗</span></a></div>
        <div class="row g-4">@forelse($announcements as $item)<div class="col-md-6 col-lg-4"><x-card :item="$item" kind="announcements" /></div>@empty<div class="col-12"><div class="empty-state"><span class="home-empty-symbol" aria-hidden="true">↗</span><div><h3>{{ __('A space for the updates that matter.') }}</h3><p class="mb-0">{{ __('There are no current announcements. Check back for published office updates.') }}</p></div></div></div>@endforelse</div>
    </div></section>

    <section class="section"><div class="container">
        <div class="section-head"><div><p class="eyebrow">{{ __('A closer look') }}</p><h2>{{ __('Our neighbourhood.') }}<br><span class="home-heading-serif">{{ __('One frame at a time.') }}</span></h2></div><a class="home-arrow-link" href="{{ route('gallery.index') }}">{{ __('View gallery') }} <span aria-hidden="true">↗</span></a></div>
        <div class="row g-4">@forelse($albums as $item)<div class="col-md-6 col-lg-4"><x-card :item="$item" kind="gallery" /></div>@empty<div class="col-12"><div class="empty-state"><span class="home-empty-symbol" aria-hidden="true">◎</span><div><h3>{{ __('Real moments. Real people.') }}</h3><p class="mb-0">{{ __('Authentic community photographs will be shared here after approval.') }}</p></div></div></div>@endforelse</div>
    </div></section>

    <section class="home-connect-wrap"><div class="container"><div class="home-connect">
        <div><p class="home-kicker">{{ __('Citizen connect') }}</p><h2>{{ __('A small conversation.') }}<br><span class="home-heading-serif">{{ __('A good place to start.') }}</span></h2><p>{{ __('A concern on your street? An idea for your locality? Your voice belongs in the conversation.') }}</p></div>
        <div class="home-connect-actions"><a class="btn btn-primary" href="{{ route('citizen.create') }}">{{ __('ui.submit') }} <span aria-hidden="true">↗</span></a>
            @if($member->whatsapp)<a class="home-text-link" href="{{ $member->whatsappUrl() }}">{{ __('Connect on WhatsApp') }} <span aria-hidden="true">↗</span></a>
            @else<a class="home-text-link" href="{{ route('citizen.create', ['type' => 'suggestion']) }}">{{ __('Share a suggestion') }} <span aria-hidden="true">↗</span></a>@endif
        </div>
    </div></div></section>
</div>
@endsection
