@extends('layouts.admin')
@section('title', __('Staff accounts'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><h1 class="admin-title mb-0">{{ __('Staff accounts') }}</h1><a class="btn btn-primary" href="{{ route('admin.users.create') }}">{{ __('Create staff account') }}</a></div>
<form class="d-flex gap-2 mb-4" method="GET"><label class="visually-hidden" for="q">{{ __('Search staff') }}</label><input class="form-control" id="q" name="q" value="{{ request('q') }}" maxlength="150"><button class="btn btn-outline-dark">{{ __('Search') }}</button></form>
<div class="form-section table-responsive"><table class="table"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Access') }}</th><th>{{ __('Actions') }}</th></tr></thead><tbody>
@foreach($users as $staff)<tr><td>{{ $staff->name }}</td><td>{{ $staff->email }}</td><td>{{ __($staff->role === 'admin' ? 'Admin' : 'Assistant') }}</td><td>{{ __($staff->is_active ? 'Active' : 'Inactive') }}</td><td><a href="{{ route('admin.users.edit', $staff) }}">{{ __('Edit') }}<span class="visually-hidden"> {{ $staff->name }}</span> →</a></td></tr>@endforeach
</tbody></table>{{ $users->links() }}</div>
@endsection
