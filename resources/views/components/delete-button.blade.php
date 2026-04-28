@php
  $resolvedModule = $module ?? request()->segment(2);
  $tooltip = $tooltip ?? 'Delete';
@endphp

@if (has_admin_permission($resolvedModule, 'delete'))
  <a href="javascript:void(0)" onclick="deleteData('{{ $id }}')"
    class="waves-effect waves-light btn btn-sm btn-outline-danger btn-admin-soft"
    data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $tooltip }}" aria-label="{{ $tooltip }}">
    <i class="fa fa-trash" aria-hidden="true"></i>
  </a>
@endif
