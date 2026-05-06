@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  @if (iwrs_can('study_setup.manage'))
    <div class="row">
      <div class="col-xl-6">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">{{ $editScheme ? 'Edit Scheme' : 'Create Scheme' }}</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.schemes.store') }}">
              @csrf
              <input type="hidden" name="randomization_scheme_id" value="{{ $editScheme?->id }}">
              <div class="mb-3">
                <label class="form-label">Study</label>
                <select name="study_id" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($availableStudies as $study)
                    <option value="{{ $study->id }}" @selected(old('study_id', $editScheme?->study_id) == $study->id)>{{ $study->protocol_number }}</option>
                  @endforeach
                </select>
                @if (! $editScheme && $availableStudies->isEmpty())
                  <small class="text-muted d-block mt-2">All accessible studies already have a randomization scheme.</small>
                @endif
              </div>
              <div class="mb-3">
                <label class="form-label">Scheme Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $editScheme?->name) }}" required>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Method</label>
                  <select name="method" class="form-select" required>
                    @foreach ($methodOptions as $value => $label)
                      <option value="{{ $value }}" @selected(old('method', $editScheme?->method ?? 'block_stratified') === $value)>{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Allocation Mode</label>
                  <select name="allocation_mode" class="form-select" required>
                    @foreach ($allocationModeOptions as $value => $label)
                      <option value="{{ $value }}" @selected(old('allocation_mode', $editScheme?->allocation_mode ?? 'pre_generated_list') === $value)>{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Block Sizes</label>
                  <input type="text" name="block_sizes_input" class="form-control" value="{{ old('block_sizes_input', $editScheme?->block_sizes ? implode(',', $editScheme->block_sizes) : '4') }}" placeholder="4,6,8">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Stratification Factors</label>
                  <input type="text" name="stratification_factors_input" class="form-control" value="{{ old('stratification_factors_input', $editScheme?->stratification_factors ? implode(',', $editScheme->stratification_factors) : 'site_id') }}" placeholder="site_id,gender">
                </div>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Blinded</label>
                  <select name="is_blinded" class="form-select" required>
                    <option value="1" @selected((string) old('is_blinded', $editScheme?->is_blinded ? '1' : '0') === '1')>Yes</option>
                    <option value="0" @selected((string) old('is_blinded', $editScheme?->is_blinded ? '1' : '0') === '0')>No</option>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select" required>
                    @foreach ($statusOptions as $status)
                      <option value="{{ $status }}" @selected(old('status', $editScheme?->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-admin-soft">{{ $editScheme ? 'Update' : 'Save' }}</button>
                @if ($editScheme)
                  <a href="{{ route('iwrs.modules.schemes') }}" class="btn btn-light border btn-admin-soft">Cancel</a>
                @endif
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-6">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">What this page controls</h4>
          </div>
          <div class="card-body">
            <ul class="mb-0 text-muted ps-3">
              <li>Randomization method and allocation mode</li>
              <li>Block sizes for block-based randomization</li>
              <li>Stratification factors used before block/list allocation</li>
              <li>Blinding state and scheme lifecycle status</li>
            </ul>
          </div>
        </div>

        @if (iwrs_can('study_setup.manage'))
          <div class="card mt-4">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Deactivate Scheme</h4>
            </div>
            <div class="card-body">
              <form method="post" action="{{ route('iwrs.schemes.deactivate') }}">
                @csrf
                <div class="mb-3">
                  <label class="form-label">Randomization Scheme</label>
                  <select name="randomization_scheme_id" class="form-select" required>
                    <option value="">Select scheme</option>
                    @foreach ($schemeRecords->whereIn('status', ['approved', 'active', 'draft']) as $scheme)
                      <option value="{{ $scheme->id }}">{{ $studyMap->get($scheme->study_id)?->protocol_number ?? ('Study ' . $scheme->study_id) }} / {{ $scheme->name }} / {{ ucfirst($scheme->status) }}</option>
                    @endforeach
                  </select>
                </div>
                <button type="submit" class="btn btn-warning btn-admin-soft">Deactivate Scheme</button>
              </form>
            </div>
          </div>
        @endif
      </div>
    </div>
  @endif

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Schemes</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $schemesCount }}</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest 25</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Study</th>
                  <th>Name</th>
                  <th>Method</th>
                  <th>Allocation Mode</th>
                  <th>Status</th>
                  <th>Blinded</th>
                  @if (iwrs_can('study_setup.manage'))
                    <th>Action</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($schemeRecords as $scheme)
                  <tr>
                    <td>{{ $studyMap->get($scheme->study_id)?->protocol_number ?? ('Study '.$scheme->study_id) }}</td>
                    <td>{{ $scheme->name ?: '-' }}</td>
                    <td>{{ filled($scheme->method) ? ucwords(str_replace('_', ' ', $scheme->method)) : '-' }}</td>
                    <td>{{ filled($scheme->allocation_mode) ? ucwords(str_replace('_', ' ', $scheme->allocation_mode)) : '-' }}</td>
                    <td>{{ filled($scheme->status) ? ucfirst($scheme->status) : '-' }}</td>
                    <td>{{ $scheme->is_blinded ? 'Yes' : 'No' }}</td>
                    @if (iwrs_can('study_setup.manage'))
                      <td><a href="{{ route('iwrs.modules.schemes', ['edit' => $scheme->id]) }}" class="btn btn-light border btn-sm btn-admin-soft">Edit</a></td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ iwrs_can('study_setup.manage') ? 7 : 6 }}" class="text-center text-muted py-4">No randomization schemes yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
