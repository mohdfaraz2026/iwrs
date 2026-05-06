@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  @include('iwrs.modules.partials.supply-kits-inventory-forms')

  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Kit Master</h4>
            <p class="text-muted mb-0 mt-1">Latest {{ $kits->count() }} kits</p>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Study</th>
                  <th>Kit Number</th>
                  <th>Site</th>
                  <th>Arm</th>
                  <th>Status</th>
                  <th>Expiry</th>
                  @if (iwrs_can('supply.manage'))
                    <th class="text-end">Action</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($kits as $kit)
                  <tr>
                    <td>{{ $studyNames[$kit->edc_study_id] ?? ('Study '.$kit->edc_study_id) }}</td>
                    <td>{{ $kit->kit_number }}</td>
                    <td>{{ $siteNames[$kit->edc_site_id] ?? 'Depot / Unassigned' }}</td>
                    <td>{{ $kit->arm?->code ? ($kit->arm->code.' - '.$kit->arm->name) : 'Any arm' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', (string) $kit->status)) }}</td>
                    <td>{{ optional($kit->expires_at)->format('d M Y') ?: '-' }}</td>
                    @if (iwrs_can('supply.manage'))
                      <td class="text-end">
                        <div class="d-inline-flex gap-2">
                          <a href="{{ route('iwrs.modules.drug-supply.kits-inventory', ['edit' => $kit->id]) }}" class="btn btn-light border btn-sm btn-admin-soft">Edit</a>
                          @if ($kit->status === 'available')
                            <form method="post" action="{{ route('iwrs.kits.delete') }}" class="d-inline delete-kit-form">
                              @csrf
                              <input type="hidden" name="kit_id" value="{{ $kit->id }}">
                              <button type="submit" class="btn btn-danger btn-sm btn-admin-soft">Delete</button>
                            </form>
                          @else
                            <span class="badge bg-secondary-subtle text-secondary">Locked</span>
                          @endif
                        </div>
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ iwrs_can('supply.manage') ? 7 : 6 }}" class="text-center text-muted py-4">No kits found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Inventory</h4>
            <p class="text-muted mb-0 mt-1">Latest {{ $inventoryItems->count() }} inventory rows</p>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Kit</th>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Location</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($inventoryItems as $inventory)
                  <tr>
                    <td>{{ $inventory->drugKit?->kit_number ?? 'Kit' }}</td>
                    <td>{{ $studyNames[$inventory->study_id] ?? ('Study '.$inventory->study_id) }}</td>
                    <td>{{ $siteNames[$inventory->site_id] ?? 'Depot / Unassigned' }}</td>
                    <td>{{ ucfirst((string) $inventory->location_type) }} / {{ $inventory->location_name ?: '-' }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', (string) $inventory->status)) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">No inventory rows found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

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
