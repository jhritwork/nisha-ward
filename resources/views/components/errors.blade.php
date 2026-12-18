@if($errors->any())
    <div class="alert alert-danger" role="alert"><strong>{{ __('Please check the form.') }}</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
