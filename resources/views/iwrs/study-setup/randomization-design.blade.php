@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">{{ $title }}</h4>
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
              <a href="{{ $item['url'] }}"
                class="btn {{ $item['active'] ? 'btn-primary' : 'btn-light border' }} btn-admin-soft">
                {{ $item['label'] }}
              </a>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Design Notes</h4>
        </div>
        <div class="card-body">
          <p class="text-muted mb-0">
            Use the dedicated setup pages to create study settings and randomization schemes. This page is focused on
            execution review and recent randomization activity.
          </p>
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
                    <option value="{{ $subject->id }}">{{ $subject->study?->protocol_number }} /
                      {{ $subject->site?->site_code }} / {{ $subject->subject_code }}</option>
                  @endforeach
                </select>
                @if ($subjects->isEmpty())
                  <div class="alert alert-warning mt-3 mb-0">
                    <div class="fw-semibold mb-1">No subjects are currently eligible for IWRS randomization.</div>
                    <div class="small">
                      Accessible subjects: {{ $emptyState['accessible_subjects'] }},
                      blocked by existing EDC randomization number: {{ $emptyState['blocked_by_edc_number'] }},
                      blocked by incomplete screening visit: {{ $emptyState['blocked_by_screening'] }},
                      already randomized in IWRS: {{ $emptyState['iwrs_randomized_subjects'] }},
                      recovery-ready: {{ $emptyState['recovery_candidates'] }},
                      terminal / non-recoverable: {{ $emptyState['non_recoverable_blocked'] }}.
                    </div>
                  </div>
                @endif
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

      @if (iwrs_can('study_setup.manage') && $recoveryCandidates->isNotEmpty())
        <div class="col-xl-6">
          <div class="card">
            <div class="card-header bg-transparent border-bottom">
              <h4 class="card-title mb-0">Recovery Candidates</h4>
            </div>
            <div class="card-body">
              <p class="text-muted">
                These screened or enrolled EDC subjects still carry a randomization number, but they have no IWRS
                randomization row. Clear the stale EDC value first if you want them to appear in the randomization
                dropdown again.
              </p>

              <form method="post" action="{{ route('iwrs.randomization.reset-candidate') }}">
                @csrf
                <div class="mb-3">
                  <label class="form-label">EDC Subject</label>
                  <select name="edc_subject_id" class="form-select" required>
                    <option value="">Select recovery subject</option>
                    @foreach ($recoveryCandidates as $subject)
                      <option value="{{ $subject->id }}">
                        {{ $subject->study?->protocol_number }} / {{ $subject->site?->site_code }} / {{ $subject->subject_code }}
                        / {{ $subject->randomization_number }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <button type="submit" class="btn btn-outline-primary btn-admin-soft">
                  <i class="mdi mdi-refresh me-1"></i> Clear EDC Randomization Marker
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
                    <td>
                      {{ $studyMap->get($randomization->edc_study_id)?->protocol_number ?? 'Study ' . $randomization->edc_study_id }}
                    </td>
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
