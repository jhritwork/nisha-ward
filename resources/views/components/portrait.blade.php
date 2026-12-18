<div class="hero-portrait">
    <div class="portrait-frame">
        @if($member->profile_photo)<img src="{{ Storage::disk('public')->url($member->profile_photo) }}" alt="{{ $member->name }}" fetchpriority="high">
        @else<div class="portrait-placeholder"><span class="portrait-symbol" aria-hidden="true">⌂</span><strong class="mb-2">{{ __('A face you’ll know.') }}<br>{{ __('A connection that matters.') }}</strong><small>{{ __('Approved member portrait will appear here. No sample photograph is used.') }}</small></div>@endif
    </div>
    <div class="portrait-caption"><span class="eyebrow mb-1">{{ __('Ward office') }}</span><strong>{{ $member->name ?: __('Member profile awaiting approval') }}</strong><div class="small text-muted">{{ implode(' · ', array_filter([$member->designation, $member->ward_number ? __('Ward').' '.$member->ward_number : null, $member->city])) ?: __('Verified ward details to follow') }}</div></div>
</div>
