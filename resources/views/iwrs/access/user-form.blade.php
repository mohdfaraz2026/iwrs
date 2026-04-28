@extends('iwrs.layouts.main')

@section('title', 'Manage User Permissions')

@push('styles')
  @include('iwrs.access.partials.styles')
@endpush

@section('main-section')
  <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="mb-sm-0">Manage User Permissions</h4>
      <p class="text-muted mb-0 mt-1">{{ $user->name }} / {{ $user->email }} / {{ unslugify($user->role) }}</p>
    </div>
    <a class="btn btn-light btn-admin-soft" href="{{ admin_url('access/users') }}">Back</a>
  </div>

  <div class="alert {{ $usingOverride ? 'alert-warning' : 'alert-info' }} border">
    {{ $usingOverride ? 'This user has custom IWRS permissions.' : 'This user is currently using role default permissions.' }}
  </div>

  <form method="post" action="{{ admin_url('access/users/'.$user->id) }}">
    @csrf
    <div class="card access-shell">
      <div class="card-header">
        <h4 class="card-title mb-0">Module Permissions</h4>
      </div>
      <div class="card-body">
        @include('iwrs.access.partials.permission-table')
        <div class="mt-3">
          <button class="btn btn-primary btn-admin-soft" type="submit">Save User Permissions</button>
        </div>
      </div>
    </div>
  </form>
@endsection
