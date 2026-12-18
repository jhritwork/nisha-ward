@props(['name', 'label', 'value' => '', 'type' => 'text', 'required' => false, 'help' => null])
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ __($label) }} @if($required)<span aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="5" class="form-control @error($name) is-invalid @enderror" @if($required) required @endif @if($help) aria-describedby="{{ $name }}-help" @endif>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if($type !== 'file') value="{{ old($name, $value) }}" @endif class="form-control @error($name) is-invalid @enderror" @if($required) required @endif @if($help) aria-describedby="{{ $name }}-help" @endif {{ $attributes }}>
    @endif
    @if($help)<div class="form-text" id="{{ $name }}-help">{{ __($help) }}</div>@endif
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
