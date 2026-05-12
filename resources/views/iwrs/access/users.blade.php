@extends('iwrs.layouts.main')

@section('title', 'IWRS User Permissions')

@push('styles')
  @include('iwrs.access.partials.styles')
@endpush

@section('main-section')
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
    <div>
      <h4 class="mb-sm-0">IWRS User Permissions</h4>
    </div>
    <a class="btn btn-primary btn-admin-soft" href="{{ admin_url('access/roles') }}">Role Defaults</a>
  </div>

  <x-result-notification-field />

  <div class="card mb-4">
    <div class="card-body py-3">
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ admin_url('access/users') }}" class="btn btn-primary btn-admin-soft">User Overrides</a>
        <a href="{{ admin_url('access/roles') }}" class="btn btn-light border btn-admin-soft">Role Defaults</a>
      </div>
    </div>
  </div>

  <div class="access-summary-grid">
    <div class="access-summary-card">
      <div class="access-summary-label">IWRS Users</div>
      <div class="access-summary-value">{{ $users->count() }}</div>
    </div>
    <div class="access-summary-card">
      <div class="access-summary-label">User Overrides</div>
      <div class="access-summary-value">{{ $userPermissions->count() }}</div>
    </div>
    <div class="access-summary-card">
      <div class="access-summary-label">Role Defaults</div>
      <div class="access-summary-value">{{ max(0, $users->count() - $userPermissions->count()) }}</div>
    </div>
  </div>

  <div class="card access-shell">
    <div class="card-header">
      <h4 class="card-title mb-0">User Permission Overrides</h4>
    </div>
    <div class="card-body">
      <div class="access-filter-shell">
        <form method="GET" action="{{ admin_url('access/users') }}" class="row g-3 align-items-end">
          <div class="col-xl-3 col-md-6">
            <label class="form-label">Filter by Name</label>
            <input type="text" name="filter_name" class="form-control" value="{{ $filters['name'] ?? '' }}">
          </div>
          <div class="col-xl-3 col-md-6">
            <label class="form-label">Filter by Email</label>
            <input type="text" name="filter_email" class="form-control" value="{{ $filters['email'] ?? '' }}">
          </div>
          <div class="col-xl-2 col-md-6">
            <label class="form-label">Filter by Role</label>
            <select name="filter_role" class="form-select">
              <option value="">All roles</option>
              @foreach (($roles ?? []) as $role => $label)
                <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-xl-2 col-md-6">
            <label class="form-label">Permission Source</label>
            <select name="filter_source" class="form-select">
              <option value="">All sources</option>
              <option value="override" @selected(($filters['source'] ?? '') === 'override')>User Override</option>
              <option value="role-default" @selected(($filters['source'] ?? '') === 'role-default')>Role Default</option>
            </select>
          </div>
          <div class="col-xl-2 col-md-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-admin-soft">Apply Filters</button>
            <a href="{{ admin_url('access/users') }}" class="btn btn-light border btn-admin-soft">Reset</a>
          </div>
        </form>
        <div class="text-muted small mt-3">
          EDC users with IWRS-enabled roles only. Sponsors are intentionally excluded until the separate sponsor dashboard is built.
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 access-permission-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Permission Source</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($users as $user)
              <tr>
                <td>{{ $user->name }}</td>
                <td>{{ $user->email }}</td>
                <td>{{ unslugify($user->role) }}</td>
                <td>
                  @if ($userPermissions->has($user->id))
                    <span class="permission-source-pill bg-warning text-dark">User Override</span>
                  @else
                    <span class="permission-source-pill bg-success text-white">Role Default</span>
                  @endif
                </td>
                <td class="text-end">
                  <button type="button" class="btn btn-sm btn-primary btn-admin-soft manage-permissions-btn"
                    data-user-id="{{ $user->id }}" data-user-name="{{ $user->name }}"
                    data-user-role="{{ unslugify($user->role) }}"
                    data-action="{{ admin_url('access/users/'.$user->id) }}">
                    Manage
                  </button>
                  @if ($userPermissions->has($user->id))
                    <form method="post" action="{{ admin_url('access/users/'.$user->id.'/reset') }}" class="d-inline">
                      @csrf
                      <button class="btn btn-sm btn-light btn-admin-soft" type="submit">Reset</button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="text-muted text-center py-4">No IWRS users match the selected filters.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="modal fade" id="userPermissionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <form method="post" id="userPermissionsForm">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Manage IWRS Module Permissions</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="d-flex justify-content-between align-items-center mb-3" style="gap:12px; flex-wrap:wrap;">
              <div>
                <strong id="modalPermissionsUserName"></strong>
                <div class="text-muted" id="modalPermissionsUserRole"></div>
              </div>
              <div class="d-flex align-items-end" style="gap:8px; flex-wrap:wrap;">
                <div>
                  <label class="form-label mb-1" for="modalCopyPermissionsFromUser">Copy From User</label>
                  <select class="form-select form-select-sm" id="modalCopyPermissionsFromUser" style="min-width:320px;">
                    <option value="">Select user</option>
                    @foreach (($templateUsers ?? $users) as $templateUser)
                      <option value="{{ $templateUser->id }}">
                        {{ $templateUser->name }}{{ !empty($templateUser->email) ? ' (' . $templateUser->email . ')' : '' }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <button type="button" class="btn btn-sm btn-secondary btn-admin-soft" id="modalPermSelectNone">Select None</button>
              </div>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered table-sm align-middle mb-0 access-permission-table">
                <thead>
                  <tr>
                    <th style="width:46%;">Module</th>
                    <th class="text-start">
                      All
                      <div class="mt-1 form-check form-switch">
                        <input type="checkbox" class="form-check-input" id="modalPermissionGlobalAll">
                      </div>
                    </th>
                    @foreach ($actions as $action)
                      <th class="text-start">
                        {{ ucwords($action) }}
                        <div class="mt-1 form-check form-switch">
                          <input type="checkbox"
                            class="form-check-input modal-permission-col-toggle perm-switch-{{ $action }}"
                            data-action="{{ $action }}">
                        </div>
                      </th>
                    @endforeach
                  </tr>
                </thead>
                <tbody id="modalPermissionsBody"></tbody>
              </table>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-admin-soft" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary btn-admin-soft">Save</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
    const permissionModulesMap = @json($modules);
    const permissionActions = @json($actions);
    const userPermissionsMap = @json($effectivePermissions);
    let activePermissionsUserId = null;

    $(document).ready(function() {
      $(document).on('click', '.manage-permissions-btn', function() {
        const userId = $(this).data('user-id');
        activePermissionsUserId = userId;

        $('#modalPermissionsUserName').text($(this).data('user-name'));
        $('#modalPermissionsUserRole').text($(this).data('user-role'));
        $('#userPermissionsForm').attr('action', $(this).data('action'));
        $('#modalCopyPermissionsFromUser').val('');
        $('#modalCopyPermissionsFromUser option').prop('disabled', false);
        $('#modalCopyPermissionsFromUser option[value="' + userId + '"]').prop('disabled', true);
        $('#modalPermissionsBody').html(buildModalPermissionRows());
        applyModalPermissions(userPermissionsMap[userId] || {});
        syncModalPermissionToggles();

        bootstrap.Modal.getOrCreateInstance(document.getElementById('userPermissionsModal')).show();
      });

      $('#modalPermSelectNone').on('click', function() {
        $('.modal-permission-checkbox').prop('checked', false);
        syncModalPermissionToggles();
      });

      $('#modalCopyPermissionsFromUser').on('change', function() {
        const userId = $(this).val();
        if (!userId || !userPermissionsMap[userId]) {
          return;
        }

        applyModalPermissions(userPermissionsMap[userId]);
        syncModalPermissionToggles();
      });

      $('#modalPermissionGlobalAll').on('change', function() {
        $('.modal-permission-checkbox').prop('checked', $(this).is(':checked'));
        syncModalPermissionToggles();
      });

      $(document).on('change', '.modal-permission-col-toggle', function() {
        const action = $(this).data('action');
        $('.modal-permission-checkbox[data-action="' + action + '"]').prop('checked', $(this).is(':checked'));
        syncModalPermissionToggles();
      });

      $(document).on('change', '.modal-permission-row-toggle', function() {
        const module = $(this).data('module');
        $('.modal-permission-checkbox[data-module="' + module + '"]').prop('checked', $(this).is(':checked'));
        syncModalPermissionToggles();
      });

      $(document).on('change', '.modal-permission-checkbox', function() {
        syncModalPermissionToggles();
      });
    });

    function buildModalPermissionRows() {
      let html = '';
      Object.keys(permissionModulesMap).forEach(function(moduleKey) {
        html += '<tr>';
        html += '<td class="fw-semibold">' + permissionModulesMap[moduleKey] + '</td>';
        html += '<td><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input modal-permission-row-toggle" data-module="' + moduleKey + '"></div></td>';

        permissionActions.forEach(function(action) {
          html += '<td><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input modal-permission-checkbox perm-switch-' + action + '" data-module="' + moduleKey + '" data-action="' + action + '" name="permissions[' + moduleKey + '][' + action + ']" value="1"></div></td>';
        });

        html += '</tr>';
      });
      return html;
    }

    function applyModalPermissions(permissions) {
      $('.modal-permission-checkbox').prop('checked', false);
      Object.keys(permissions || {}).forEach(function(module) {
        Object.keys(permissions[module] || {}).forEach(function(action) {
          const value = permissions[module][action];
          const isEnabled = value === true || value === 1 || value === '1' || value === 'true';
          if (isEnabled) {
            $('.modal-permission-checkbox[data-module="' + module + '"][data-action="' + action + '"]').prop('checked', true);
          }
        });
      });
    }

    function syncModalPermissionToggles() {
      let allChecked = true;

      $('.modal-permission-row-toggle').each(function() {
        const module = $(this).data('module');
        const moduleChecks = $('.modal-permission-checkbox[data-module="' + module + '"]');
        const rowAll = moduleChecks.length > 0 && moduleChecks.filter(':checked').length === moduleChecks.length;
        $(this).prop('checked', rowAll);
        if (!rowAll) {
          allChecked = false;
        }
      });

      $('.modal-permission-col-toggle').each(function() {
        const action = $(this).data('action');
        const actionChecks = $('.modal-permission-checkbox[data-action="' + action + '"]');
        $(this).prop('checked', actionChecks.length > 0 && actionChecks.filter(':checked').length === actionChecks.length);
      });

      $('#modalPermissionGlobalAll').prop('checked', $('.modal-permission-checkbox').length > 0 && allChecked);
    }
  </script>
@endsection
