@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : {{ $page_title }}</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <style>
    .role-default-shell {
      border: 0 !important;
      overflow: hidden;
    }

    .role-default-shell .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .role-default-shell .card-title {
      color: #fff;
    }

    .role-default-shell .card-body {
      background: rgba(255, 255, 255, 0.96);
    }

    .role-summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 14px;
      margin-bottom: 1.25rem;
    }

    .role-summary-card {
      border: 1px solid #e3ebf3;
      border-radius: 0.75rem;
      background: #f8fbff;
      padding: 1rem;
    }

    .role-summary-label {
      font-size: 0.84rem;
      font-weight: 700;
      color: #5d6f82;
      margin-bottom: 0.35rem;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .role-summary-value {
      font-size: 1.9rem;
      font-weight: 700;
      color: #23364a;
      line-height: 1;
    }

    .perm-switch-view:checked {
      background-color: #0d6efd;
      border-color: #0d6efd;
    }

    .perm-switch-add:checked {
      background-color: #20c997;
      border-color: #20c997;
    }

    .perm-switch-edit:checked {
      background-color: #fd7e14;
      border-color: #fd7e14;
    }

    .perm-switch-delete:checked {
      background-color: #dc3545;
      border-color: #dc3545;
    }
  </style>
@endpush
@section('main-section')
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => $page_title,
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => $page_title]],
      ])

      <x-result-notification-field />

      <div class="role-summary-grid">
        @foreach ($rolePermissionRoles as $roleValue => $roleLabel)
          <div class="role-summary-card">
            <div class="role-summary-label">{{ $roleLabel }} Users</div>
            <div class="role-summary-value">{{ $roleUserCounts[$roleValue] ?? 0 }}</div>
          </div>
        @endforeach
      </div>

      <div class="card role-default-shell">
        <div class="card-header">
          <h4 class="card-title mb-0">Role Default Permissions</h4>
        </div>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-end mb-3" style="gap:12px; flex-wrap:wrap;">
            <div style="min-width:320px;">
              <label class="form-label mb-1" for="rolePermissionRoleSelect">Role</label>
              <select class="form-select" id="rolePermissionRoleSelect">
                @foreach ($rolePermissionRoles as $roleValue => $roleLabel)
                  <option value="{{ $roleValue }}">{{ $roleLabel }}</option>
                @endforeach
              </select>
            </div>
            <div class="d-flex align-items-end" style="gap:8px; flex-wrap:wrap;">
              <button type="button" class="btn btn-sm btn-secondary btn-admin-soft" id="rolePermResetToBase">Reset To Base</button>
              <button type="button" class="btn btn-sm btn-secondary btn-admin-soft" id="rolePermSelectNone">Select None</button>
            </div>
          </div>

          <div class="alert alert-light border mb-3">
            Super-admin can manage the default permissions for each role here. Newly created users automatically inherit
            the selected role defaults.
          </div>

          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 legacy-table">
              <thead>
                <tr>
                  <th style="width:46%;">Module</th>
                  <th class="text-start">
                    All
                    <div class="mt-1 form-check form-switch">
                      <input type="checkbox" class="form-check-input" id="rolePermissionGlobalAll">
                    </div>
                  </th>
                  @foreach ($permissionActions as $action)
                    <th class="text-start">
                      {{ ucwords($action) }}
                      <div class="mt-1 form-check form-switch">
                        <input type="checkbox"
                          class="form-check-input role-permission-col-toggle perm-switch-{{ $action }}"
                          data-action="{{ $action }}">
                      </div>
                    </th>
                  @endforeach
                </tr>
              </thead>
              <tbody id="rolePermissionsBody"></tbody>
            </table>
          </div>

          <div class="mt-3 d-flex gap-2">
            <button type="button" class="btn btn-primary btn-admin-soft" id="saveRolePermissionsBtn">Save Defaults</button>
            <a href="{{ admin_url('users') }}" class="btn btn-light btn-admin-soft">Back To Users</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    const permissionModulesMap = @json($permissionModules);
    const permissionActions = @json($permissionActions);
    const rolePermissionDefaultsMap = @json($roleDefaultPermissions);
    const rolePermissionBaseMap = @json($roleBasePermissions);
    let activeRolePermissionRole = null;

    $.ajaxSetup({
      headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
      }
    });

    $(document).ready(function() {
      $('#rolePermissionsBody').html(buildRolePermissionRows());

      $('#rolePermissionRoleSelect').on('change', function() {
        loadRolePermissions($(this).val());
      });

      $('#rolePermSelectNone').on('click', function() {
        $('.role-permission-checkbox').prop('checked', false);
        syncRolePermissionToggles();
      });

      $('#rolePermResetToBase').on('click', function() {
        if (!activeRolePermissionRole) {
          return;
        }

        applyRolePermissions(rolePermissionBaseMap[activeRolePermissionRole] || {});
        syncRolePermissionToggles();
      });

      $('#rolePermissionGlobalAll').on('change', function() {
        const checked = $(this).is(':checked');
        $('.role-permission-checkbox').prop('checked', checked);
        syncRolePermissionToggles();
      });

      $(document).on('change', '.role-permission-col-toggle', function() {
        const action = $(this).data('action');
        const checked = $(this).is(':checked');
        $('.role-permission-checkbox[data-action="' + action + '"]').prop('checked', checked);
        syncRolePermissionToggles();
      });

      $(document).on('change', '.role-permission-row-toggle', function() {
        const module = $(this).data('module');
        const checked = $(this).is(':checked');
        $('.role-permission-checkbox[data-module="' + module + '"]').prop('checked', checked);
        syncRolePermissionToggles();
      });

      $(document).on('change', '.role-permission-checkbox', function() {
        syncRolePermissionToggles();
      });

      $('#saveRolePermissionsBtn').on('click', function() {
        saveRolePermissions();
      });

      loadRolePermissions($('#rolePermissionRoleSelect').val());
    });

    function buildRolePermissionRows() {
      let html = '';
      Object.keys(permissionModulesMap).forEach(function(moduleKey) {
        html += '<tr>';
        html += '<td>' + permissionModulesMap[moduleKey] + '</td>';
        html +=
          '<td><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input role-permission-row-toggle" data-module="' +
          moduleKey + '"></div></td>';

        permissionActions.forEach(function(action) {
          html +=
            '<td><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input role-permission-checkbox perm-switch-' +
            action + '" data-module="' + moduleKey + '" data-action="' + action + '"></div></td>';
        });

        html += '</tr>';
      });
      return html;
    }

    function loadRolePermissions(role) {
      activeRolePermissionRole = role;
      $('.role-permission-checkbox').prop('checked', false);

      $.ajax({
        url: "{{ admin_url('users/role-permissions') }}/" + role,
        method: "GET",
        success: function(response) {
          applyRolePermissions(response || {});
          syncRolePermissionToggles();
        },
        error: function() {
          showToastr('Failed', 'Unable to load role default permissions.', 'danger');
        }
      });
    }

    function applyRolePermissions(permissions) {
      $('.role-permission-checkbox').prop('checked', false);
      Object.keys(permissions || {}).forEach(function(module) {
        Object.keys(permissions[module] || {}).forEach(function(action) {
          const value = permissions[module][action];
          const isEnabled = value === true || value === 1 || value === '1' || value === 'true';
          if (isEnabled) {
            $('.role-permission-checkbox[data-module="' + module + '"][data-action="' + action + '"]').prop(
              'checked', true);
          }
        });
      });
    }

    function syncRolePermissionToggles() {
      let allChecked = true;

      $('.role-permission-row-toggle').each(function() {
        const module = $(this).data('module');
        const moduleChecks = $('.role-permission-checkbox[data-module="' + module + '"]');
        const checkedCount = moduleChecks.filter(':checked').length;
        const rowAll = checkedCount === moduleChecks.length && moduleChecks.length > 0;
        $(this).prop('checked', rowAll);
        if (!rowAll) {
          allChecked = false;
        }
      });

      $('.role-permission-col-toggle').each(function() {
        const action = $(this).data('action');
        const actionChecks = $('.role-permission-checkbox[data-action="' + action + '"]');
        const checkedCount = actionChecks.filter(':checked').length;
        $(this).prop('checked', checkedCount === actionChecks.length && actionChecks.length > 0);
      });

      if ($('.role-permission-checkbox').length === 0) {
        allChecked = false;
      }

      $('#rolePermissionGlobalAll').prop('checked', allChecked);
    }

    function saveRolePermissions() {
      if (!activeRolePermissionRole) {
        return;
      }

      const permissions = {};
      $('.role-permission-checkbox:checked').each(function() {
        const module = $(this).data('module');
        const action = $(this).data('action');
        if (!permissions[module]) {
          permissions[module] = {};
        }
        permissions[module][action] = 1;
      });

      const saveButton = $('#saveRolePermissionsBtn');
      saveButton.prop('disabled', true).text('Saving...');

      $.ajax({
        url: "{{ admin_url('users/role-permissions') }}/" + activeRolePermissionRole,
        method: "POST",
        data: {
          permissions: permissions
        },
        success: function(response) {
          saveButton.prop('disabled', false).text('Save Defaults');
          rolePermissionDefaultsMap[activeRolePermissionRole] = permissions;
          showToastr('Success', response.success || 'Role default permissions updated successfully.', 'success');
        },
        error: function(xhr) {
          saveButton.prop('disabled', false).text('Save Defaults');
          const message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
            'Unable to update role default permissions.';
          showToastr('Failed', message, 'danger');
        }
      });
    }
  </script>
@endsection
