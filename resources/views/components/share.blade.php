<div class="border-top mt-5 pt-4"><h2 class="h5">{{ __('Share this update') }}</h2><div class="share-row mt-3">
<button type="button" class="btn btn-outline-dark" data-share data-url="{{ url()->current() }}">{{ __('Share') }} ↗</button>
<button type="button" class="btn btn-outline-dark" data-copy data-url="{{ url()->current() }}">{{ __('Copy link') }}</button>
<a class="btn btn-outline-dark" href="https://wa.me/?text={{ rawurlencode($item->title.' '.url()->current()) }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>
</div><p id="share-feedback" role="status" aria-live="polite" class="small mt-2" data-copied="{{ __('Link copied.') }}" data-copy-link="{{ __('Copy this link: :url') }}" data-share-error="{{ __('Unable to share. Copy this link: :url') }}"></p></div>
