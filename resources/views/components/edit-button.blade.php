@php
  $module = request()->segment(2);
  $path = parse_url($url, PHP_URL_PATH);
  if (!empty($path)) {
    $segments = explode('/', trim($path, '/'));
    $module = $segments[1] ?? $module;
  }
  $tooltip = $tooltip ?? 'Edit';
@endphp

@if (has_admin_permission($module, 'edit'))
  <a href="{{ $url }}" class="waves-effect waves-light btn btn-sm btn-outline-info btn-admin-soft"
    data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $tooltip }}" aria-label="{{ $tooltip }}">
    <i class="fa fa-edit" aria-hidden="true"></i>
  </a>
@endif
