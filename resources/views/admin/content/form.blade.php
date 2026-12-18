@extends('layouts.admin')
@section('title', __($item->exists ? 'Edit :section' : 'Create :section', ['section' => __(\App\Support\ContentType::LABELS[$kind])]))
@section('content')
<a class="small" href="{{ route('admin.'.$kind.'.index') }}">← {{ __(\App\Support\ContentType::LABELS[$kind]) }}</a><h1 class="admin-title my-3">{{ __($item->exists ? 'Edit update' : 'Create update') }}</h1>
<form method="POST" action="{{ $item->exists ? route('admin.'.$kind.'.update', $item->id) : route('admin.'.$kind.'.store') }}" enctype="multipart/form-data">@csrf @if($item->exists) @method('PUT') @endif
<div class="form-section"><h2>{{ __('Content details') }}</h2>
    <x-field name="title" label="Title" :value="$item->title" required maxlength="200" />
    <x-field name="slug" label="URL slug" :value="$item->slug" help="Leave blank to generate from title. Lowercase English letters, numbers and hyphens; keep stable after sharing." />
    <x-field name="summary" label="Short summary" type="textarea" :value="$item->summary" />
    <x-field name="description" :label="$kind === 'announcements' ? 'Announcement body' : 'Description'" type="textarea" :value="$item->description" :required="$kind !== 'gallery'" help="Plain text only. Do not include private citizen details." />
    @if($kind==='activities')<div class="row"><div class="col-md-6"><x-field name="category" label="Category" :value="$item->category" required /></div><div class="col-md-6"><x-field name="activity_date" label="Activity date" type="date" :value="$item->activity_date?->format('Y-m-d')" /></div></div><x-field name="location" label="Location / locality" :value="$item->location" />@endif
    @if($kind==='events')<x-field name="event_date" :label="__('Event date & time (:timezone)', ['timezone' => $branding['timezone']])" type="datetime-local" :value="$item->event_date?->timezone($branding['timezone'])->format('Y-m-d\TH:i')" required /><x-field name="venue" label="Venue" :value="$item->venue" required /><x-field name="location_url" label="Map / location link" type="url" :value="$item->location_url" />@endif
    @if(in_array($kind,['activities','events'],true))
        <label class="form-label" for="status">{{ __('Status') }} *</label><select class="form-select mb-3" name="status" id="status" required>@foreach($kind==='activities' ? ['proposed','in_progress','completed','on_hold'] : ['upcoming','completed','cancelled'] as $status)<option value="{{ $status }}" @selected(old('status',$item->status)===$status)>{{ __(ucwords(str_replace('_',' ',$status))) }}</option>@endforeach</select>
        <p class="form-text">{{ __('Set Completed only when completion is verified. Dates alone do not mark work or events as completed.') }}</p>
    @endif
</div>
<div class="form-section"><h2>{{ __('Publication') }}</h2>
    <input type="hidden" name="is_published" value="{{ old('is_published', $item->is_published ? 1 : 0) }}">
    <p><strong>{{ __('Current visibility') }}:</strong> {{ __($item->publicationState()) }}</p>
    <p class="form-text">{{ __('Work completion and event status do not publish an update. Use Publish now below to make approved content public, or save a draft to keep it private.') }}</p>
    @if($kind==='events' && $item->event_date?->isPast())<div class="alert alert-info">{{ __('This event time has passed. Once published, it appears under Past dates, not the upcoming events section.') }}</div>@endif
    @if($item->exists)<p><a href="{{ route('admin.'.$kind.'.preview', $item->id) }}" target="_blank" rel="noopener">{{ __('Preview saved update privately') }} ↗</a>@if($item->publicationState()==='Published') · <a href="{{ route($kind.'.show', $item->slug) }}" target="_blank" rel="noopener">{{ __('View public page') }} ↗</a>@endif</p>@endif
    <x-field name="published_at" :label="__('Publication date & time (:timezone)', ['timezone' => $branding['timezone']])" type="datetime-local" :value="$item->published_at?->timezone($branding['timezone'])->format('Y-m-d\TH:i') ?? now()->timezone($branding['timezone'])->format('Y-m-d\TH:i')" help="Required when publishing. Future-dated items stay private until this time." />
    @if($kind==='announcements')<x-field name="expires_at" :label="__('Expiry date & time (:timezone)', ['timezone' => $branding['timezone']])" type="datetime-local" :value="$item->expires_at?->timezone($branding['timezone'])->format('Y-m-d\TH:i')" help="Optional. Expired announcements disappear everywhere public." />@endif
</div>
<div class="form-section"><h2>{{ __('Approved images') }}</h2>
    @if($item->cover_image)<img class="thumbnail mb-3" src="{{ Storage::disk('public')->url($item->cover_image) }}" alt="{{ __('Current cover') }}"><div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="remove_cover" name="remove_cover" value="1"><label for="remove_cover" class="form-check-label">{{ __('Remove cover image') }}</label></div>@endif
    <x-field name="cover" label="Cover / poster image" type="file" accept=".jpg,.jpeg,.png,.webp" help="JPG, PNG or WebP; maximum 5 MB. Only authentic, approved images." />
    @if(in_array($kind,['activities','gallery'],true))
        <x-field name="images[]" label="Add photographs (up to 12 at once)" type="file" accept=".jpg,.jpeg,.png,.webp" multiple help="Maximum 5 MB each. Save, then edit individual captions below." />
        <x-field name="new_media_alt" label="Description for new photographs" help="A concise accessible description. You can refine each photograph after saving." />
        @if($kind==='gallery')<hr><x-field name="video_url" label="Add video link" type="url" help="HTTPS YouTube or Vimeo links only; no video file uploads." /><x-field name="video_alt" label="Video title / description" />@endif
        @if($item->exists && $item->media->isNotEmpty())<hr><h3 class="mb-3">{{ __('Album / activity media') }}</h3>
            @foreach($item->media as $media)<div class="border rounded p-3 mb-3">
                @if($media->file_path)<img class="thumbnail mb-2" src="{{ Storage::disk('public')->url($media->file_path) }}" alt="{{ $media->alt_text }}">@else<p class="small text-break">{{ $media->video_url }}</p>@endif
                <label class="form-label" for="alt-{{ $media->id }}">{{ __('Alt text / caption') }}</label><input class="form-control mb-2" id="alt-{{ $media->id }}" name="media_alt[{{ $media->id }}]" value="{{ old('media_alt.'.$media->id, $media->alt_text) }}" maxlength="255">
                <label class="form-label" for="order-{{ $media->id }}">{{ __('Sort order') }}</label><input class="form-control mb-3" type="number" min="0" max="9999" id="order-{{ $media->id }}" name="media_order[{{ $media->id }}]" value="{{ old('media_order.'.$media->id, $media->sort_order) }}">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="remove-media-{{ $media->id }}" name="remove_media[]" value="{{ $media->id }}"><label class="form-check-label text-danger" for="remove-media-{{ $media->id }}">{{ __('Confirm removal of this media when saving') }}</label></div>
            </div>@endforeach
        @endif
    @endif
</div><div class="d-flex flex-wrap gap-2">
    @if($item->exists)<button class="btn btn-primary" name="publication_action" value="save">{{ __('Save changes') }}</button>
    @else<button class="btn btn-primary" name="publication_action" value="draft">{{ __('Save draft') }}</button>@endif
    <button class="btn btn-primary" name="publication_action" value="publish">{{ __('Publish now') }}</button>
    @if($item->exists)<button class="btn btn-outline-dark" name="publication_action" value="draft">{{ __('Save draft') }}</button>@endif
    <button class="btn btn-outline-dark" name="publication_action" value="schedule">{{ __('Schedule publication') }}</button>
</div></form>
@if($item->exists)<div class="form-section mt-5 border-danger"><h2>{{ __('Archive this update') }}</h2><p class="small">{{ __('Removes it from all public pages and sharing previews. Its record and media are retained for operator review.') }}</p><form method="POST" action="{{ route('admin.'.$kind.'.destroy', $item->id) }}" data-confirm="{{ __('Archive this update and remove it from the public website?') }}">@csrf @method('DELETE')<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm_delete" id="confirm_delete" value="1" required><label class="form-check-label" for="confirm_delete">{{ __('I confirm this update should be archived.') }}</label></div><button class="btn btn-outline-danger">{{ __('Archive update') }}</button></form></div>@endif
@endsection
