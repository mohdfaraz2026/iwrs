@extends('iwrs.layouts.main')

@section('title', 'IWRS Role Defaults')

@push('styles')
  @include('iwrs.access.partials.styles')
@endpush

@section('main-section')
  <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="mb-sm-0">IWRS Role Default Permissions</h4>
      <p class="text-muted mb-0 mt-1">Super-admin can define default module permissions for IWRS roles.</p>
    </div>
    <a class="btn btn-light btn-admin-soft" href="{{ admin_url('access/users') }}">User Overrides</a>
  </div>

  <x-result-notification-field />

  <div class="access-summary-grid">
    @foreach ($roles as $role => $label)
      <div class="access-summary-card">
        <div class="access-summary-label">{{ $label }} Users</div>
        <div class="access-summary-value">{{ $userCounts[$role] ?? 0 }}</div>
      </div>
    @endforeach
  </div>

  @foreach ($roles as $role => $label)
    <form method="post" action="{{ admin_url('access/roles/'.$role) }}" class="mb-4">
      @csrf
      <div class="card access-shell">
        <div class="card-header d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">{{ $label }}</h4>
            <p class="mb-0 mt-1" style="color: rgba(255,255,255,.72);">{{ $userCounts[$role] ?? 0 }} user(s)</p>
          </div>
          <div>
            <button class="btn btn-primary btn-admin-soft" type="submit">Save Defaults</button>
            <button class="btn btn-light btn-admin-soft" type="submit" form="reset-role-{{ $role }}">Reset Base</button>
          </div>
        </div>
        <div class="card-body">
          @include('iwrs.access.partials.permission-table', ['permissions' => $roleDefaults[$role] ?? []])
        </div>
      </div>
    </form>
    <form id="reset-role-{{ $role }}" method="post" action="{{ admin_url('access/roles/'.$role.'/reset') }}">
      @csrf
    </form>
  @endforeach
@endsection
