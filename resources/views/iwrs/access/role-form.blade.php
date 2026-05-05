@extends('iwrs.layouts.main')

@section('title', $roleLabel.' Role Defaults')

@push('styles')
  @include('iwrs.access.partials.styles')
@endpush

@section('main-section')
  <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="mb-sm-0">{{ $roleLabel }} Default Permissions</h4>
      <p class="text-muted mb-0 mt-1">Manage the baseline IWRS access for this role. User overrides can still be applied separately when needed.</p>
    </div>
    <a class="btn btn-light btn-admin-soft" href="{{ admin_url('access/roles') }}">Back to Roles</a>
  </div>

  <x-result-notification-field />

  <div class="card mb-4">
    <div class="card-body py-3">
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ admin_url('access/users') }}" class="btn btn-light border btn-admin-soft">User Overrides</a>
        <a href="{{ admin_url('access/roles') }}" class="btn btn-light border btn-admin-soft">Role Defaults</a>
        <span class="btn btn-primary btn-admin-soft disabled">{{ $roleLabel }}</span>
      </div>
    </div>
  </div>

  <div class="access-summary-grid">
    <div class="access-summary-card">
      <div class="access-summary-label">Role</div>
      <div class="access-summary-value" style="font-size:1.5rem;">{{ $roleLabel }}</div>
    </div>
    <div class="access-summary-card">
      <div class="access-summary-label">Assigned Users</div>
      <div class="access-summary-value">{{ $userCount }}</div>
    </div>
    <div class="access-summary-card">
      <div class="access-summary-label">Modules</div>
      <div class="access-summary-value">{{ count($modules) }}</div>
    </div>
  </div>

  <form method="post" action="{{ admin_url('access/roles/'.$role) }}">
    @csrf
    <div class="card access-shell">
      <div class="card-header d-flex align-items-center justify-content-between">
        <div>
          <h4 class="card-title mb-0">{{ $roleLabel }}</h4>
          <p class="mb-0 mt-1" style="color: rgba(255,255,255,.72);">{{ $userCount }} user(s) currently mapped to this role</p>
        </div>
        <div>
          <button class="btn btn-primary btn-admin-soft" type="submit">Save Defaults</button>
          <button class="btn btn-light btn-admin-soft" type="submit" form="reset-role-{{ $role }}">Reset Base</button>
        </div>
      </div>
      <div class="card-body">
        @include('iwrs.access.partials.permission-table', ['permissions' => $permissions])
      </div>
    </div>
  </form>

  <form id="reset-role-{{ $role }}" method="post" action="{{ admin_url('access/roles/'.$role.'/reset') }}">
    @csrf
  </form>
@endsection
