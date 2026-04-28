@extends('iwrs.layouts.main')

@section('title', 'Dashboard')

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">IWRS Dashboard</h4>
          <p class="text-muted mb-0 mt-1">Separate IWRS workspace connected to EDC study, site, and subject data.</p>
        </div>
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><a href="{{ admin_url('dashboard') }}">IWRS</a></li>
            <li class="breadcrumb-item active">Dashboard</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <x-result-notification-field />

  @if (session('status'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('status') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  @endif

  <div class="row">
    <div class="col-xl-3 col-md-6">
      <div class="card card-h-100">
        <div class="card-body">
          <span class="text-muted text-uppercase fw-semibold font-size-12">EDC Studies</span>
          <h2 class="mt-2 mb-0">{{ $studies->count() }}</h2>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card card-h-100">
        <div class="card-body">
          <span class="text-muted text-uppercase fw-semibold font-size-12">EDC Sites</span>
          <h2 class="mt-2 mb-0">{{ $sites->count() }}</h2>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card card-h-100">
        <div class="card-body">
          <span class="text-muted text-uppercase fw-semibold font-size-12">Recent Subjects</span>
          <h2 class="mt-2 mb-0">{{ $subjects->count() }}</h2>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card card-h-100">
        <div class="card-body">
          <span class="text-muted text-uppercase fw-semibold font-size-12">Available Kits</span>
          <h2 class="mt-2 mb-0">{{ $availableKits->count() }}</h2>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-body d-flex align-items-center justify-content-between gap-3">
          <div>
            <h4 class="card-title mb-1">Randomization Operations</h4>
            <p class="text-muted mb-0">Add treatment arms and randomize EDC subjects from the Randomization module.</p>
          </div>
          <a href="{{ admin_url('randomization') }}" class="btn btn-primary btn-admin-soft">Open</a>
        </div>
      </div>
    </div>
    <div class="col-xl-6">
      <div class="card">
        <div class="card-body d-flex align-items-center justify-content-between gap-3">
          <div>
            <h4 class="card-title mb-1">Supply Operations</h4>
            <p class="text-muted mb-0">Add kits and dispense available kits from the Drug Supply module.</p>
          </div>
          <a href="{{ admin_url('drug-supply') }}" class="btn btn-primary btn-admin-soft">Open</a>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Recent Randomizations</h4>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Number</th>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Subject</th>
                  <th>Arm</th>
                  <th>Kit</th>
                  <th>Randomized</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($recentRandomizations as $randomization)
                  <tr>
                    <td class="fw-semibold">{{ $randomization->randomization_number }}</td>
                    <td>{{ $studyNames[$randomization->edc_study_id] ?? $randomization->edc_study_id }}</td>
                    <td>{{ $siteNames[$randomization->edc_site_id] ?? $randomization->edc_site_id }}</td>
                    <td>{{ $subjectNames[$randomization->edc_subject_id] ?? $randomization->edc_subject_id }}</td>
                    <td>{{ $randomization->arm?->code }}</td>
                    <td>
                      @if ($randomization->kit)
                        <span class="badge bg-success">{{ $randomization->kit->kit_number }}</span>
                      @else
                        <span class="badge bg-warning text-dark">Pending</span>
                      @endif
                    </td>
                    <td>{{ $randomization->randomized_at?->format('d M Y H:i') }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-muted text-center py-4">No IWRS randomizations yet.</td>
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
