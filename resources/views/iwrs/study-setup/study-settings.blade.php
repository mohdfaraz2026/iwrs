@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  @include('iwrs.partials.module-page-start')

  @if (iwrs_can('study_setup.manage'))
    <div class="row">
      <div class="col-xl-5">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">{{ $editSetting ? 'Edit Study Setting' : 'Create Study Setting' }}</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.study-settings.store') }}">
              @csrf
              <input type="hidden" name="study_setting_id" value="{{ $editSetting?->id }}">
              <div class="mb-3">
                <label class="form-label">Study</label>
                <select name="study_id" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($availableStudies as $study)
                    <option value="{{ $study->id }}" @selected(old('study_id', $editSetting?->study_id) == $study->id)>{{ $study->protocol_number }}</option>
                  @endforeach
                </select>
                @if (! $editSetting && $availableStudies->isEmpty())
                  <small class="text-muted d-block mt-2">All accessible studies already have a study settings record.</small>
                @endif
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Blinded</label>
                  <select name="is_blinded" class="form-select" required>
                    <option value="1" @selected((string) old('is_blinded', $editSetting?->is_blinded ? '1' : '0') === '1')>Yes</option>
                    <option value="0" @selected((string) old('is_blinded', $editSetting?->is_blinded ? '1' : '0') === '0')>No</option>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select" required>
                    @foreach ($statusOptions as $status)
                      <option value="{{ $status }}" @selected(old('status', $editSetting?->status ?? 'draft') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Randomization Prefix</label>
                  <input type="text" name="randomization_number_prefix" class="form-control" maxlength="25" value="{{ old('randomization_number_prefix', $editSetting?->randomization_number_prefix) }}" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Next Number</label>
                  <input type="number" min="1" name="randomization_number_next" class="form-control" value="{{ old('randomization_number_next', $editSetting?->randomization_number_next ?? 1) }}" required>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">Kit Prefix</label>
                <input type="text" name="kit_number_prefix" class="form-control" maxlength="25" value="{{ old('kit_number_prefix', $editSetting?->kit_number_prefix) }}">
              </div>
              <div class="mb-3">
                <label class="form-label">Settings JSON</label>
                <textarea name="settings_json" rows="4" class="form-control">{{ old('settings_json', $editSetting && $editSetting->settings ? json_encode($editSetting->settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-admin-soft">{{ $editSetting ? 'Update' : 'Save' }}</button>
                @if ($editSetting)
                  <a href="{{ route('iwrs.modules.study-settings') }}" class="btn btn-light border btn-admin-soft">Cancel</a>
                @endif
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-7">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">What this page controls</h4>
          </div>
          <div class="card-body">
            <ul class="mb-0 text-muted ps-3">
              <li>Study-level blinding state</li>
              <li>Randomization number prefix and next sequence</li>
              <li>Kit prefix and optional extra JSON settings</li>
              <li>Status used by IWRS operational setup</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  @endif

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Study Settings</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $settingsCount }}</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest 25</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Study</th>
                  <th>Status</th>
                  <th>Blinded</th>
                  <th>Number Prefix</th>
                  <th>Next Number</th>
                  <th>Kit Prefix</th>
                  @if (iwrs_can('study_setup.manage'))
                    <th>Action</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @forelse ($settingsRecords as $setting)
                  <tr>
                    <td>{{ $studyMap->get($setting->study_id)?->protocol_number ?? ('Study '.$setting->study_id) }}</td>
                    <td>{{ filled($setting->status) ? ucfirst($setting->status) : '-' }}</td>
                    <td>{{ $setting->is_blinded ? 'Yes' : 'No' }}</td>
                    <td>{{ $setting->randomization_number_prefix ?: '-' }}</td>
                    <td>{{ $setting->randomization_number_next ?: '-' }}</td>
                    <td>{{ $setting->kit_number_prefix ?: '-' }}</td>
                    @if (iwrs_can('study_setup.manage'))
                      <td><a href="{{ route('iwrs.modules.study-settings', ['edit' => $setting->id]) }}" class="btn btn-light border btn-sm btn-admin-soft">Edit</a></td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ iwrs_can('study_setup.manage') ? 7 : 6 }}" class="text-center text-muted py-4">No study settings yet.</td>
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
