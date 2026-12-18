@extends('layouts.public')
@section('title', __('Request received'))
@push('head')<meta name="robots" content="noindex,nofollow">@endpush
@section('content')
<section class="section"><div class="container reading"><p class="eyebrow">{{ __('Thank you for reaching out') }}</p><h1 class="my-4" style="font-size:clamp(2rem,4vw,3.8rem)">{{ __('Request received') }}<br>{{ __('by the ward office.') }}</h1><p>{{ __('Save your reference below. If you contact the office about this submission, quote this reference.') }}</p><p class="request-ref">{{ $reference }}</p><p class="small text-muted">{{ __('This confirmation is shown once in this browser session. There is no public tracking or lookup page. The reference does not give anyone access to your personal information.') }}</p>
@if(session('notification_failed'))<div class="alert alert-warning">{{ __('Your request is safely saved. Email notification to the office was unavailable; authorized staff can still see it in their dashboard.') }}</div>@endif
<p class="small">{{ __('This is not an official municipal registration, a promised resolution time or an emergency service.') }}</p><div class="d-flex flex-wrap gap-3 mt-4"><a class="btn btn-primary" href="{{ route('home') }}">{{ __('Back to home') }}</a><a class="btn btn-outline-dark" href="{{ route('contact') }}">{{ __('Contact the office') }}</a></div></div></section>
@endsection
