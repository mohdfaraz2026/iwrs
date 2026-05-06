@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  <div class="row">
    <div class="col-xl-3">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Setup Sections</h4>
        </div>
        <div class="card-body p-3">
          <div class="d-grid gap-2">
            @foreach ($localNav as $item)
              <a href="{{ $item['url'] }}"
                class="btn {{ $activeSection === $item['key'] ? 'btn-primary' : 'btn-light border' }} btn-admin-soft text-start">
                {{ $item['label'] }}
              </a>
            @endforeach
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-9">
      @if (iwrs_can('study_setup.manage') && $activeSection === 'strata')
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">{{ $editStratum ? 'Edit Stratum' : 'Create Stratum' }}</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.strata.store') }}">
              @csrf
              <input type="hidden" name="randomization_stratum_id" value="{{ $editStratum?->id }}">
              <div class="mb-3">
                <label class="form-label">Scheme</label>
                <select name="randomization_scheme_id" class="form-select" required>
                  <option value="">Select scheme</option>
                  @foreach ($schemeRecords as $scheme)
                    <option value="{{ $scheme->id }}" @selected(old('randomization_scheme_id', $editStratum?->randomization_scheme_id) == $scheme->id)>
                      {{ $studyMap->get($scheme->study_id)?->protocol_number ?? ('Study '.$scheme->study_id) }} / {{ $scheme->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Stratum Key</label>
                <input name="stratum_key" class="form-control" value="{{ old('stratum_key', $editStratum?->stratum_key) }}" placeholder="SITE-01 / GENDER-F" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Factors</label>
                <textarea name="factors_input" rows="4" class="form-control" placeholder="site_code: SITE-01&#10;gender: Female">{{ old('factors_input', $editStratum && $editStratum->factors ? collect($editStratum->factors)->map(fn ($value, $key) => $key . ': ' . $value)->implode("\n") : '') }}</textarea>
                <small class="text-muted">One factor per line using <code>key: value</code>.</small>
              </div>
              <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="is_active" class="form-select" required>
                  <option value="1" @selected((string) old('is_active', $editStratum?->is_active ? '1' : '0') === '1')>Active</option>
                  <option value="0" @selected((string) old('is_active', $editStratum?->is_active ? '1' : '0') === '0')>Inactive</option>
                </select>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-admin-soft">{{ $editStratum ? 'Update' : 'Save' }}</button>
                @if ($editStratum)
                  <a href="{{ route('iwrs.modules.strata-blocks', ['section' => 'strata']) }}" class="btn btn-light border btn-admin-soft">Cancel</a>
                @endif
              </div>
            </form>
          </div>
        </div>
      @endif

      @if (iwrs_can('study_setup.manage') && $activeSection === 'blocks')
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">{{ $editBlock ? 'Edit Block' : 'Create Block' }}</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.blocks.store') }}">
              @csrf
              <input type="hidden" name="randomization_block_id" value="{{ $editBlock?->id }}">
              <div class="mb-3">
                <label class="form-label">Stratum</label>
                <select name="randomization_stratum_id" class="form-select" required>
                  <option value="">Select stratum</option>
                  @foreach ($stratumRecords as $stratum)
                    <option value="{{ $stratum->id }}" @selected(old('randomization_stratum_id', $editBlock?->randomization_stratum_id) == $stratum->id)>
                      {{ $schemeMap->get($stratum->randomization_scheme_id)?->name ?? 'Scheme' }} / {{ $stratum->stratum_key }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Block Number</label>
                  <input type="number" min="1" name="block_number" class="form-control" value="{{ old('block_number', $editBlock?->block_number) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Block Size</label>
                  <input type="number" min="1" name="block_size" class="form-control" value="{{ old('block_size', $editBlock?->block_size ?? 4) }}" required>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                  @foreach ($blockStatusOptions as $status)
                    <option value="{{ $status }}" @selected(old('status', $editBlock?->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
                  @endforeach
                </select>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-admin-soft">{{ $editBlock ? 'Update' : 'Save' }}</button>
                @if ($editBlock)
                  <a href="{{ route('iwrs.modules.strata-blocks', ['section' => 'blocks']) }}" class="btn btn-light border btn-admin-soft">Cancel</a>
                @endif
              </div>
            </form>
          </div>
        </div>
      @endif

      @if (iwrs_can('study_setup.manage') && $activeSection === 'entries')
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">{{ $editEntry ? 'Edit List Entry' : 'Create List Entry' }}</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.list-entries.store') }}">
              @csrf
              <input type="hidden" name="randomization_list_entry_id" value="{{ $editEntry?->id }}">
              <div class="mb-3">
                <label class="form-label">Block</label>
                <select name="randomization_block_id" class="form-select" required>
                  <option value="">Select block</option>
                  @foreach ($blockRecords as $block)
                    <option value="{{ $block->id }}" @selected(old('randomization_block_id', $editEntry?->randomization_block_id) == $block->id)>
                      {{ $stratumMap->get($block->randomization_stratum_id)?->stratum_key ?? 'Stratum' }} / Block {{ $block->block_number }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Treatment Arm</label>
                <select name="randomization_arm_id" class="form-select" required>
                  <option value="">Select arm</option>
                  @foreach ($armRecords as $arm)
                    <option value="{{ $arm->id }}" @selected(old('randomization_arm_id', $editEntry?->randomization_arm_id) == $arm->id)>
                      {{ $studyMap->get($arm->edc_study_id)?->protocol_number ?? ('Study '.$arm->edc_study_id) }} / {{ $arm->code }} / {{ $arm->name }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Sequence Number</label>
                  <input type="number" min="1" name="sequence_number" class="form-control" value="{{ old('sequence_number', $editEntry?->sequence_number) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Assignment Code</label>
                  <input name="assignment_code" class="form-control text-uppercase" value="{{ old('assignment_code', $editEntry?->assignment_code) }}" placeholder="A001" required>
                </div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-admin-soft">{{ $editEntry ? 'Update' : 'Save' }}</button>
                @if ($editEntry)
                  <a href="{{ route('iwrs.modules.strata-blocks', ['section' => 'entries']) }}" class="btn btn-light border btn-admin-soft">Cancel</a>
                @endif
              </div>
            </form>
          </div>
        </div>
      @endif
    </div>
  </div>

  @if ($activeSection === 'strata')
    <div class="row">
      <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Strata</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $strataCount }}</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest 50</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Study</th>
                  <th>Scheme</th>
                  <th>Stratum Key</th>
                  <th>Factors</th>
                  <th>Status</th>
                  @if (iwrs_can('study_setup.manage'))
                    <th class="text-end">Action</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($stratumRecords as $stratum)
                  <tr>
                    <td>{{ $studyMap->get($schemeMap->get($stratum->randomization_scheme_id)?->study_id)?->protocol_number ?? '-' }}</td>
                    <td>{{ $schemeMap->get($stratum->randomization_scheme_id)?->name ?? '-' }}</td>
                    <td>{{ $stratum->stratum_key }}</td>
                    <td>{{ $stratum->factors ? collect($stratum->factors)->map(fn ($value, $key) => $key . ': ' . $value)->implode(', ') : '-' }}</td>
                    <td>{{ $stratum->is_active ? 'Active' : 'Inactive' }}</td>
                    @if (iwrs_can('study_setup.manage'))
                      <td class="text-end">
                        <div class="d-inline-flex gap-2">
                          <a href="{{ route('iwrs.modules.strata-blocks', ['edit_stratum' => $stratum->id]) }}" class="btn btn-light border btn-sm btn-admin-soft">Edit</a>
                          @if ($stratum->is_active)
                            <form method="post" action="{{ route('iwrs.strata.deactivate') }}" class="d-inline">
                              @csrf
                              <input type="hidden" name="randomization_stratum_id" value="{{ $stratum->id }}">
                              <button type="submit" class="btn btn-warning btn-sm btn-admin-soft">Deactivate</button>
                            </form>
                          @endif
                        </div>
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ iwrs_can('study_setup.manage') ? 6 : 5 }}" class="text-center text-muted py-4">No strata yet.</td>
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

  @if ($activeSection === 'blocks')
    <div class="row">
      <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Blocks</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $blocksCount }}</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest 50</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Scheme</th>
                  <th>Stratum</th>
                  <th>Block Number</th>
                  <th>Block Size</th>
                  <th>Status</th>
                  @if (iwrs_can('study_setup.manage'))
                    <th class="text-end">Action</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($blockRecords as $block)
                  <tr>
                    <td>{{ $schemeMap->get($stratumMap->get($block->randomization_stratum_id)?->randomization_scheme_id)?->name ?? '-' }}</td>
                    <td>{{ $stratumMap->get($block->randomization_stratum_id)?->stratum_key ?? '-' }}</td>
                    <td>{{ $block->block_number }}</td>
                    <td>{{ $block->block_size }}</td>
                    <td>{{ ucfirst($block->status) }}</td>
                    @if (iwrs_can('study_setup.manage'))
                      <td class="text-end">
                        <div class="d-inline-flex gap-2">
                          <a href="{{ route('iwrs.modules.strata-blocks', ['edit_block' => $block->id]) }}" class="btn btn-light border btn-sm btn-admin-soft">Edit</a>
                          <form method="post" action="{{ route('iwrs.blocks.delete') }}" class="d-inline delete-block-form">
                            @csrf
                            <input type="hidden" name="randomization_block_id" value="{{ $block->id }}">
                            <button type="submit" class="btn btn-danger btn-sm btn-admin-soft">Delete</button>
                          </form>
                        </div>
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ iwrs_can('study_setup.manage') ? 6 : 5 }}" class="text-center text-muted py-4">No blocks yet.</td>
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

  @if ($activeSection === 'entries')
    <div class="row">
      <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">List Entries</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $entriesCount }}</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest 75</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Block</th>
                  <th>Arm</th>
                  <th>Sequence</th>
                  <th>Assignment Code</th>
                  <th>Allocated</th>
                  @if (iwrs_can('study_setup.manage'))
                    <th class="text-end">Action</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($entryRecords as $entry)
                  <tr>
                    <td>
                      {{ $stratumMap->get($blockMap->get($entry->randomization_block_id)?->randomization_stratum_id)?->stratum_key ?? '-' }}
                      / Block {{ $blockMap->get($entry->randomization_block_id)?->block_number ?? '-' }}
                    </td>
                    <td>{{ $armMap->get($entry->randomization_arm_id)?->code ?? '-' }} / {{ $armMap->get($entry->randomization_arm_id)?->name ?? '-' }}</td>
                    <td>{{ $entry->sequence_number }}</td>
                    <td>{{ $entry->assignment_code }}</td>
                    <td>{{ $entry->is_allocated ? 'Yes' : 'No' }}</td>
                    @if (iwrs_can('study_setup.manage'))
                      <td class="text-end">
                        <div class="d-inline-flex gap-2">
                          @if (! $entry->is_allocated)
                            <a href="{{ route('iwrs.modules.strata-blocks', ['edit_entry' => $entry->id]) }}" class="btn btn-light border btn-sm btn-admin-soft">Edit</a>
                            <form method="post" action="{{ route('iwrs.list-entries.delete') }}" class="d-inline delete-entry-form">
                              @csrf
                              <input type="hidden" name="randomization_list_entry_id" value="{{ $entry->id }}">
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
                    <td colspan="{{ iwrs_can('study_setup.manage') ? 6 : 5 }}" class="text-center text-muted py-4">No list entries yet.</td>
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
      document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.delete-block-form, .delete-entry-form').forEach(function (form) {
          form.addEventListener('submit', function (event) {
            event.preventDefault();
            Swal.fire({
              title: 'Delete setup record?',
              text: 'This works only for unused setup records. Linked or allocated records will be blocked.',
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
