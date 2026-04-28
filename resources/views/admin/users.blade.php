@extends('admin.layouts.main')
@push('title')
  <title>{{ $page_title }}</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <style>
    .builder-shell,
    .list-shell {
      border: 0 !important;
      overflow: hidden;
    }

    .builder-shell .card-header,
    .list-shell .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .builder-shell .card-title,
    .list-shell .card-title {
      color: #fff;
      margin-bottom: 0;
    }

    .builder-shell .card-body,
    .list-shell .card-body,
    .list-shell .card-footer {
      background: rgba(255, 255, 255, 0.96);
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
      <div class="row">
        <div class="col-xl-12">
          <x-result-notification-field />
        </div>
      </div>
      <div class="row">
        <div class="col-xl-12">
          <div class="card builder-shell">
            <div class="card-header">
              <h4 class="card-title">
                {{ $title }} Record
                <span style="float:right;">
                  <button class="btn btn-xs btn-info tglBtn">+</button>
                  <button class="btn btn-xs btn-info tglBtn hide-this">-</button>
                </span>
              </h4>
            </div>
            <div class="card-body {{ $ft == 'edit' ? '' : 'hide-this' }}" id="tblCDiv">
              <form id="{{ $ft == 'add' ? 'dataForm' : 'editForm' }}" {{ $ft == 'edit' ? 'action=' . $url : '' }}
                class="needs-validation" method="post" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="row">
                  <div class="col-md-3 col-sm-12 mb-3">
                    <x-input-field type="text" label="Name" name="name" id="name" :ft="$ft"
                      :sd="$sd" />
                  </div>
                  <div class="col-md-3 col-sm-12 mb-3">
                    <x-input-field type="email" label="Email" name="email" id="email" :ft="$ft"
                      :sd="$sd" />
                  </div>
                  <div class="col-md-3 col-sm-12 mb-3">
                    <x-input-field type="text" label="Mobile" name="mobile" id="mobile" :ft="$ft"
                      :sd="$sd" />
                  </div>
                  <div class="col-md-3 col-sm-12 mb-3">
                    <div class="form-group">
                      <label>Password</label>
                      <input name="password" id="password" type="text" class="form-control" placeholder="Password"
                        value="{{ old('password') }}">
                      <span class="text-danger" id="password-err">
                        @error('password')
                          {{ $message }}
                        @enderror
                      </span>
                    </div>
                  </div>
                  <div class="col-md-3 col-sm-12 mb-3">
                    <x-s-d-a-select-field type="text" label="Role" name="role" id="role" :ft="$ft"
                      :sd="$sd" :list="$roles" />
                  </div>
                </div>

                @if ($ft == 'add')
                  <button type="reset" class="btn btn-sm btn-warning btn-admin-soft mr-1"><i class="ti-trash"></i> Reset</button>
                @endif
                @if ($ft == 'edit')
                  <a href="{{ aurl($page_route) }}" class="btn btn-sm btn-info btn-admin-soft"><i class="ti-trash"></i> Cancel</a>
                @endif
                <button class="btn btn-sm btn-primary btn-admin-soft" type="submit">Submit</button>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-12">
          <div class="card list-shell">
            <div class="card-header">
              <h4 class="card-title">{{ $page_title }} List </h4>
            </div>
            <div class="card-body">
              <form id="filterForm" class="legacy-filter-shell row g-3 mb-3">
                <div class="row">
                  <div class="col-md-3">
                    <label class="form-label">Filter by Name</label>
                    <input type="text" name="filter_name" id="filter_name" class="form-control"
                      value="{{ $filters['name'] }}">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Filter by Email</label>
                    <input type="text" name="filter_email" id="filter_email" class="form-control"
                      value="{{ $filters['email'] }}">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label">Filter by Role</label>
                    <select name="filter_role" id="filter_role" class="form-control">
                      <option value="">All roles</option>
                      @foreach ($roles as $label => $value)
                        <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-md-3 setBtn gap-2">
                    <button type="submit" class="btn btn-sm btn-primary btn-admin-soft">Apply Filters</button>
                    <button type="button" class="btn btn-sm btn-light btn-admin-soft" id="resetUserFilters">Reset</button>
                  </div>
                </div>
              </form>
              <div id="trdata">
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="userPermissionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Manage Module Permissions</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex justify-content-between align-items-center mb-3" style="gap:12px; flex-wrap:wrap;">
            <div>
              <strong id="modalPermissionsUserName"></strong>
            </div>
            <div class="d-flex align-items-end" style="gap:8px; flex-wrap:wrap;">
              <div>
                <label class="form-label mb-1" for="modalCopyPermissionsFromUser">Copy From User</label>
                <select class="form-select form-select-sm" id="modalCopyPermissionsFromUser" style="min-width:320px;">
                  <option value="">Select user</option>
                  @foreach ($permissionTemplateUsers as $templateUser)
                    <option value="{{ $templateUser->id }}">
                      {{ $templateUser->name }}{{ !empty($templateUser->email) ? ' (' . $templateUser->email . ')' : '' }}
                    </option>
                  @endforeach
                </select>
              </div>
              <button type="button" class="btn btn-sm btn-secondary" id="modalPermSelectNone">Select None</button>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 legacy-table">
              <thead>
                <tr>
                  <th style="width:46%;">Module</th>
                  <th class="text-start">
                    All
                    <div class="mt-1 form-check form-switch">
                      <input type="checkbox" class="form-check-input" id="modalPermissionGlobalAll">
                    </div>
                  </th>
                  @foreach ($permissionActions as $action)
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
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" class="btn btn-primary" id="saveUserPermissionsBtn">Save</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    const copyPermissionsMap = @json(
        $permissionTemplateUsers->mapWithKeys(fn($u) => [
                    $u->id => $u->permissions ?? [],
                ])->toArray());
    const permissionModulesMap = @json($permissionModules);
    const permissionActions = @json($permissionActions);
    const canManageRoleDefaults = @json($canManageRoleDefaults ?? false);
    let activePermissionsUserId = null;

    $.ajaxSetup({
      headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
      }
    });

    $(document).ready(function() {
      $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        getData(1);
      });

      $('#resetUserFilters').on('click', function() {
        $('#filter_name').val('');
        $('#filter_email').val('');
        $('#filter_role').val('');
        getData(1);
      });

      $(document).on('click', '.manage-permissions-btn, .module-permission-link', function() {
        const userId = $(this).data('id') || $(this).data('user-id');
        const userName = $(this).data('name') || $(this).data('user-name');
        openPermissionsModal(userId, userName);
      });

      $(document).on('click', '.reset-role-default-btn', function() {
        const userId = $(this).data('id');
        const userName = $(this).data('name');
        const userRole = $(this).data('role');
        resetUserPermissionsToRoleDefault(userId, userName, userRole);
      });

      $('#modalPermSelectNone').on('click', function() {
        $('.modal-permission-checkbox').prop('checked', false);
        syncModalPermissionToggles();
      });

      $('#modalCopyPermissionsFromUser').on('change', function() {
        const userId = $(this).val();
        if (!userId || !copyPermissionsMap[userId]) {
          return;
        }

        applyModalPermissions(copyPermissionsMap[userId]);
        syncModalPermissionToggles();
      });

      $('#modalPermissionGlobalAll').on('change', function() {
        const checked = $(this).is(':checked');
        $('.modal-permission-checkbox').prop('checked', checked);
        syncModalPermissionToggles();
      });

      $(document).on('change', '.modal-permission-col-toggle', function() {
        const action = $(this).data('action');
        const checked = $(this).is(':checked');
        $('.modal-permission-checkbox[data-action="' + action + '"]').prop('checked', checked);
        syncModalPermissionToggles();
      });

      $(document).on('change', '.modal-permission-row-toggle', function() {
        const module = $(this).data('module');
        const checked = $(this).is(':checked');
        $('.modal-permission-checkbox[data-module="' + module + '"]').prop('checked', checked);
        syncModalPermissionToggles();
      });

      $(document).on('change', '.modal-permission-checkbox', function() {
        syncModalPermissionToggles();
      });

      $('#saveUserPermissionsBtn').on('click', function() {
        saveUserPermissions();
      });
    });

    function openPermissionsModal(userId, userName) {
      activePermissionsUserId = userId;
      $('#modalPermissionsUserName').text(userName);
      $('#modalCopyPermissionsFromUser').val('');
      $('#modalCopyPermissionsFromUser option').prop('disabled', false);
      $('#modalCopyPermissionsFromUser option[value="' + userId + '"]').prop('disabled', true);
      $('#modalPermissionsBody').html(buildModalPermissionRows());
      syncModalPermissionToggles();

      $.ajax({
        url: "{{ admin_url('users/get-permissions') }}/" + userId,
        method: "GET",
        success: function(response) {
          const permissions = (response && response.permissions) ? response.permissions : response;
          if (!permissions || typeof permissions !== 'object') {
            showToastr('Failed', 'Unable to load permissions.', 'danger');
            return;
          }

          applyModalPermissions(permissions);
          syncModalPermissionToggles();
          showPermissionsModal();
        },
        error: function() {
          showToastr('Failed', 'Unable to load permissions.', 'danger');
        }
      });
    }

    function buildModalPermissionRows() {
      let html = '';
      Object.keys(permissionModulesMap).forEach(function(moduleKey) {
        html += '<tr>';
        html += '<td>' + permissionModulesMap[moduleKey] + '</td>';
        html +=
          '<td><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input modal-permission-row-toggle" data-module="' +
          moduleKey + '"></div></td>';

        permissionActions.forEach(function(action) {
          html +=
            '<td><div class="form-check form-switch mb-0"><input type="checkbox" class="form-check-input modal-permission-checkbox perm-switch-' +
            action + '" data-module="' + moduleKey + '" data-action="' + action + '"></div></td>';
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
            $('.modal-permission-checkbox[data-module="' + module + '"][data-action="' + action + '"]').prop(
              'checked', true);
          }
        });
      });
    }

    function syncModalPermissionToggles() {
      let allChecked = true;

      $('.modal-permission-row-toggle').each(function() {
        const module = $(this).data('module');
        const moduleChecks = $('.modal-permission-checkbox[data-module="' + module + '"]');
        const checkedCount = moduleChecks.filter(':checked').length;
        const rowAll = checkedCount === moduleChecks.length && moduleChecks.length > 0;
        $(this).prop('checked', rowAll);
        if (!rowAll) {
          allChecked = false;
        }
      });

      $('.modal-permission-col-toggle').each(function() {
        const action = $(this).data('action');
        const actionChecks = $('.modal-permission-checkbox[data-action="' + action + '"]');
        const checkedCount = actionChecks.filter(':checked').length;
        $(this).prop('checked', checkedCount === actionChecks.length && actionChecks.length > 0);
      });

      if ($('.modal-permission-checkbox').length === 0) {
        allChecked = false;
      }
      $('#modalPermissionGlobalAll').prop('checked', allChecked);
    }

    function saveUserPermissions() {
      if (!activePermissionsUserId) {
        return;
      }

      const permissions = {};
      $('.modal-permission-checkbox:checked').each(function() {
        const module = $(this).data('module');
        const action = $(this).data('action');
        if (!permissions[module]) {
          permissions[module] = {};
        }
        permissions[module][action] = 1;
      });

      const saveButton = $('#saveUserPermissionsBtn');
      saveButton.prop('disabled', true).text('Saving...');

      $.ajax({
        url: "{{ admin_url('users/update-permissions') }}/" + activePermissionsUserId,
        method: "POST",
        data: {
          permissions: permissions
        },
        success: function(response) {
          saveButton.prop('disabled', false).text('Save');
          if (response && (response.success || response.message)) {
            showToastr('Success', response.message || response.success || 'Permissions updated successfully.',
              'success');
            hidePermissionsModal();
            getData();
            return;
          }
          showToastr('Failed', 'Unable to update permissions.', 'danger');
        },
        error: function(xhr) {
          saveButton.prop('disabled', false).text('Save');
          const message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
            'Unable to update permissions.';
          showToastr('Failed', message, 'danger');
        }
      });
    }

    function resetUserPermissionsToRoleDefault(userId, userName, userRole) {
      if (!canManageRoleDefaults) {
        return;
      }

      Swal.fire({
        title: 'Reset permissions?',
        text: 'Reset ' + userName + ' to the latest ' + userRole + ' role default permissions?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, reset'
      }).then(function(result) {
        if (!result.isConfirmed) {
          return;
        }

        $.ajax({
          url: "{{ admin_url('users/reset-to-role-default') }}/" + userId,
          method: "POST",
          success: function(response) {
            showToastr('Success', response.success || 'User permissions reset successfully.', 'success');
            getData();
          },
          error: function(xhr) {
            const message = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
              'Unable to reset user permissions.';
            showToastr('Failed', message, 'danger');
          }
        });
      });
    }

    function showPermissionsModal() {
      const modalElement = document.getElementById('userPermissionsModal');
      if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
      } else {
        $('#userPermissionsModal').modal('show');
      }
    }

    function hidePermissionsModal() {
      const modalElement = document.getElementById('userPermissionsModal');
      if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalElement).hide();
      } else {
        $('#userPermissionsModal').modal('hide');
      }
    }
  </script>
  @include('admin.js.common-ajax-page')
@endsection
