@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  @if (iwrs_can('study_setup.manage'))
    <div class="row">
      <div class="col-xl-12 col-lg-12 mb-4">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">{{ $editArm ? 'Edit Treatment Arm' : 'Create Treatment Arm' }}</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.arms.store') }}">
              @csrf
              <input type="hidden" name="randomization_arm_id" value="{{ $editArm?->id }}">
              <div class="mb-3">
                <label class="form-label">Study</label>
                <select name="edc_study_id" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($studies as $study)
                    <option value="{{ $study->id }}" @selected(old('edc_study_id', $editArm?->edc_study_id) == $study->id)>{{ $study->protocol_number }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Arm Name</label>
                  <input name="name" class="form-control" value="{{ old('name', $editArm?->name) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Arm Code</label>
                  <input name="code" class="form-control text-uppercase" value="{{ old('code', $editArm?->code) }}"
                    required>
                </div>
              </div>
              <div class="row">
                <div class="col-md-7 mb-3">
                  <label class="form-label">Blinded Label</label>
                  <input name="blinded_label" class="form-control"
                    value="{{ old('blinded_label', $editArm?->blinded_label) }}" placeholder="Example: Treatment A">
                </div>
                <div class="col-md-5 mb-3">
                  <label class="form-label">Ratio</label>
                  <input name="ratio" class="form-control" type="number" min="1" max="20"
                    value="{{ old('ratio', $editArm?->ratio ?? 1) }}" required>
                </div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-admin-soft">{{ $editArm ? 'Update' : 'Save' }}</button>
                @if ($editArm)
                  <a href="{{ route('iwrs.modules.treatment-arms') }}"
                    class="btn btn-light border btn-admin-soft">Cancel</a>
                @endif
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-12 col-lg-12 mb-4">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Treatment Arms</h4>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Study</th>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Blinded Label</th>
                    <th>Ratio</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($armRecords as $arm)
                    <tr>
                      <td>{{ $studyMap->get($arm->edc_study_id)?->protocol_number ?? 'Study ' . $arm->edc_study_id }}
                      </td>
                      <td>{{ $arm->name ?: '-' }}</td>
                      <td>{{ $arm->code ?: '-' }}</td>
                      <td>{{ $arm->blinded_label ?: '-' }}</td>
                      <td>{{ $arm->ratio ?: '-' }}</td>
                      <td>
                        <span
                          class="badge {{ $arm->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                          {{ $arm->is_active ? 'Active' : 'Inactive' }}
                        </span>
                      </td>
                      <td class="text-end">
                        <div class="d-inline-flex gap-2">
                          <a href="{{ route('iwrs.modules.treatment-arms', ['edit' => $arm->id]) }}"
                            class="btn btn-light border btn-sm btn-admin-soft">Edit</a>
                          @if ($arm->is_active)
                            <form method="post" action="{{ route('iwrs.arms.deactivate') }}" class="d-inline">
                              @csrf
                              <input type="hidden" name="randomization_arm_id" value="{{ $arm->id }}">
                              <button type="submit" class="btn btn-warning btn-sm btn-admin-soft">Deactivate</button>
                            </form>
                          @endif
                          <form method="post" action="{{ route('iwrs.arms.delete') }}"
                            class="d-inline delete-treatment-arm-form">
                            @csrf
                            <input type="hidden" name="randomization_arm_id" value="{{ $arm->id }}">
                            <button type="submit" class="btn btn-danger btn-sm btn-admin-soft">Delete</button>
                          </form>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="7" class="text-center text-muted py-4">No treatment arms yet.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  @else
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
            <div>
              <h4 class="card-title mb-0">Treatment Arms</h4>
              <p class="text-muted mb-0 mt-1">Total records: {{ $armsCount }}</p>
            </div>
            <span class="badge bg-primary-subtle text-primary">Latest 50</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Study</th>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Blinded Label</th>
                    <th>Ratio</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($armRecords as $arm)
                    <tr>
                      <td>{{ $studyMap->get($arm->edc_study_id)?->protocol_number ?? 'Study ' . $arm->edc_study_id }}
                      </td>
                      <td>{{ $arm->name ?: '-' }}</td>
                      <td>{{ $arm->code ?: '-' }}</td>
                      <td>{{ $arm->blinded_label ?: '-' }}</td>
                      <td>{{ $arm->ratio ?: '-' }}</td>
                      <td>{{ $arm->is_active ? 'Active' : 'Inactive' }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center text-muted py-4">No treatment arms yet.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif

  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.delete-treatment-arm-form').forEach(function(form) {
          form.addEventListener('submit', function(event) {
            event.preventDefault();
            Swal.fire({
              title: 'Delete treatment arm?',
              text: 'Only unused treatment arms can be deleted. Active linked records will block this action.',
              icon: 'warning',
              showCancelButton: true,
              confirmButtonText: 'Delete',
              confirmButtonColor: '#dc3545',
              cancelButtonText: 'Cancel',
              cancelButtonColor: '#64748b'
            }).then(function(result) {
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
