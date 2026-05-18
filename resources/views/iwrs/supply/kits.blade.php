@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  @include('iwrs.modules.partials.supply-kit-form')
  @include('iwrs.modules.partials.supply-kit-master-table')

  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.delete-kit-form').forEach(function (form) {
          form.addEventListener('submit', function (event) {
            event.preventDefault();
            Swal.fire({
              title: 'Delete unused kit?',
              text: 'Operationally used kits stay locked. Only unused available kits can be deleted.',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Delete',
              confirmButtonColor: '#dc3545',
              cancelButtonText: 'Cancel',
              cancelButtonColor: '#64748b'
            }).then(function (result) {
              if (result.isConfirmed) {
                form.submit();
              }
            });
          });
        });
      });
    </script>
  @endpush
@endsection
