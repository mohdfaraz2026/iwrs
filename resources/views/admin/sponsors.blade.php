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
  }

  .builder-shell .card-body,
  .list-shell .card-body {
    background: rgba(255, 255, 255, 0.96);
  }
</style>
@endpush
@section('main-section')
<div class="page-content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
          <h4 class="mb-sm-0 font-size-18">
            {{ $page_title }}
          </h4>
          <div class="page-title-right">
            <ol class="breadcrumb m-0">
              <li class="breadcrumb-item"><a href="{{ admin_url() }}"><i class="mdi mdi-home-outline"></i></a></li>
              <li class="breadcrumb-item active" aria-current="page">{{ $page_title }}</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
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
          <div class="card-body" id="trdata">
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
            <button type="button" class="btn btn-sm btn-secondary btn-admin-soft" id="modalPermSelectNone">Select None</button>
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


@include('admin.js.common-ajax-page')
@endsection
