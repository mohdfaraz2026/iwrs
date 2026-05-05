@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">{{ $title }}</h4>
          <p class="text-muted mb-0 mt-1">{{ $description }}</p>
          <p class="text-muted mb-0 mt-1">
            Source: EDC provides study/site/subject IDs. IWRS stores randomization setup and execution in the IWRS database.
          </p>
        </div>
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><a href="{{ admin_url('dashboard') }}">IWRS</a></li>
            <li class="breadcrumb-item active">{{ $title }}</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <x-result-notification-field />

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body py-3">
          <div class="d-flex flex-wrap gap-2">
            @foreach ($subnav as $item)
              <a href="{{ $item['url'] }}" class="btn {{ $item['active'] ? 'btn-primary' : 'btn-light border' }} btn-admin-soft">
                {{ $item['label'] }}
              </a>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

  @if (iwrs_can('randomization.execute'))
    <div class="row">
      <div class="col-xl-6">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Randomize Subject</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.randomize') }}">
              @csrf
              <div class="mb-3">
                <label class="form-label">EDC Subject</label>
                <select name="edc_subject_id" class="form-select" required>
                  <option value="">Select subject</option>
                  @foreach ($subjects as $subject)
                    <option value="{{ $subject->id }}">{{ $subject->study?->protocol_number }} / {{ $subject->site?->site_code }} / {{ $subject->subject_code }}</option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="4"></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-admin-soft">
                <i class="mdi mdi-shuffle-variant me-1"></i> Randomize
              </button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-3">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Design Notes</h4>
          </div>
          <div class="card-body">
            <p class="text-muted mb-0">
              Randomization designs define study-level numbering, method, blinding, and active scheme. Strata, blocks, and treatment arms are managed on their own setup pages.
            </p>
          </div>
        </div>
      </div>

      @if (iwrs_can('study_setup.manage'))
        <div class="col-xl-3">
          <div class="card">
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
                    @foreach ($activeSchemes as $scheme)
                      <option value="{{ $scheme->id }}">{{ $studyMap->get($scheme->study_id)?->protocol_number ?? ('Study ' . $scheme->study_id) }} / {{ $scheme->name }} / {{ ucfirst($scheme->status) }}</option>
                    @endforeach
                  </select>
                </div>
                <button type="submit" class="btn btn-warning btn-admin-soft">
                  <i class="mdi mdi-pause-circle-outline me-1"></i> Deactivate Scheme
                </button>
              </form>
            </div>
          </div>
        </div>
      @endif
    </div>
  @endif

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Study Settings</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $studySettingsCount }}</p>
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
                </tr>
              </thead>
              <tbody>
                @forelse ($studySettings as $setting)
                  <tr>
                    <td>{{ $studyMap->get($setting->study_id)?->protocol_number ?? ('Study ' . $setting->study_id) }}</td>
                    <td>{{ filled($setting->status) ? ucfirst($setting->status) : '-' }}</td>
                    <td>{{ $setting->is_blinded ? 'Yes' : 'No' }}</td>
                    <td>{{ $setting->randomization_number_prefix ?: '-' }}</td>
                    <td>{{ $setting->randomization_number_next ?: '-' }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">No study settings yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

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
                  <th>Status</th>
                  <th>Blinded</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($schemes as $scheme)
                  <tr>
                    <td>{{ $studyMap->get($scheme->study_id)?->protocol_number ?? ('Study ' . $scheme->study_id) }}</td>
                    <td>{{ $scheme->name ?: '-' }}</td>
                    <td>{{ filled($scheme->method) ? ucwords(str_replace('_', ' ', $scheme->method)) : '-' }}</td>
                    <td>{{ filled($scheme->status) ? ucfirst($scheme->status) : '-' }}</td>
                    <td>{{ $scheme->is_blinded ? 'Yes' : 'No' }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">No randomization schemes yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Randomizations</h4>
            <p class="text-muted mb-0 mt-1">Total records: {{ $randomizationsCount }}</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest 25</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Study</th>
                  <th>Site ID</th>
                  <th>Subject ID</th>
                  <th>Randomization Number</th>
                  <th>Treatment Arm ID</th>
                  <th>Randomized At</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($randomizations as $randomization)
                  <tr>
                    <td>{{ $studyMap->get($randomization->edc_study_id)?->protocol_number ?? ('Study ' . $randomization->edc_study_id) }}</td>
                    <td>{{ $randomization->edc_site_id ?: '-' }}</td>
                    <td>{{ $randomization->edc_subject_id ?: '-' }}</td>
                    <td>{{ $randomization->randomization_number ?: '-' }}</td>
                    <td>{{ $randomization->randomization_arm_id ?: '-' }}</td>
                    <td>{{ optional($randomization->randomized_at)->format('d M Y H:i') ?: '-' }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">No randomizations yet.</td>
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
