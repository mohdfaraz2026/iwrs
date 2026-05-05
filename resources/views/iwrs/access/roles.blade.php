@extends('iwrs.layouts.main')

@section('title', 'IWRS Role Defaults')

@push('styles')
  @include('iwrs.access.partials.styles')
@endpush

@section('main-section')
  <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="mb-sm-0">IWRS Role Default Permissions</h4>
      <p class="text-muted mb-0 mt-1">Pick a role first, then manage its default access on a dedicated page instead of one long stacked form.</p>
    </div>
    <a class="btn btn-light btn-admin-soft" href="{{ admin_url('access/users') }}">User Overrides</a>
  </div>

  <x-result-notification-field />

  <div class="card mb-4">
    <div class="card-body py-3">
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ admin_url('access/users') }}" class="btn btn-light border btn-admin-soft">User Overrides</a>
        <a href="{{ admin_url('access/roles') }}" class="btn btn-primary btn-admin-soft">Role Defaults</a>
      </div>
    </div>
  </div>

  <div class="access-summary-grid">
    @foreach ($roles as $role => $label)
      <div class="access-summary-card">
        <div class="access-summary-label">{{ $label }} Users</div>
        <div class="access-summary-value">{{ $userCounts[$role] ?? 0 }}</div>
      </div>
    @endforeach
  </div>

  <div class="row">
    @foreach ($roles as $role => $label)
      <div class="col-xl-4 col-md-6">
        <div class="card access-shell h-100">
          <div class="card-header">
            <h4 class="card-title mb-0">{{ $label }}</h4>
          </div>
          <div class="card-body d-flex flex-column">
            <div class="mb-3">
              <div class="text-muted small text-uppercase fw-semibold">Assigned Users</div>
              <div class="fs-3 fw-semibold">{{ $userCounts[$role] ?? 0 }}</div>
            </div>
            <div class="mb-4">
              <div class="text-muted small text-uppercase fw-semibold mb-2">Enabled Actions Snapshot</div>
              <div class="d-flex flex-wrap gap-2">
                @foreach ($actions as $action)
                  @php
                    $enabledCount = collect($modules)->filter(fn ($_label, $moduleKey) => (bool) data_get($roleDefaults[$role] ?? [], $moduleKey.'.'.$action, false))->count();
                  @endphp
                  <span class="permission-source-pill {{ $enabledCount > 0 ? 'bg-primary text-white' : 'bg-light text-dark border' }}">
                    {{ ucwords($action) }}: {{ $enabledCount }}
                  </span>
                @endforeach
              </div>
            </div>
            <div class="mt-auto">
              <a href="{{ admin_url('access/roles/'.$role) }}" class="btn btn-primary btn-admin-soft">Manage Role</a>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>
@endsection
