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
            Source: EDC provides study/site/subject IDs. IWRS inserts randomization, supply, audit, notification, and API records in the IWRS database.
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

  @if ($formPartial)
    @include($formPartial, $formData)
  @endif

  @if (iwrs_can('study_setup.manage'))
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-body d-md-flex align-items-center justify-content-between gap-3">
            <div>
              <h5 class="mb-1">Need data to check these modules?</h5>
              <p class="text-muted mb-md-0">
                Click this once to create a small linked RTSM sample using the first EDC study, site, and subject. This is only for local verification.
              </p>
            </div>
            <form method="post" action="{{ route('iwrs.sample-data') }}">
              @csrf
              <button class="btn btn-primary btn-admin-soft" type="submit">
                <i class="mdi mdi-database-plus-outline me-1"></i> Create Sample Data
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endif

  @foreach ($sections as $section)
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
            <div>
              <h4 class="card-title mb-0">{{ $section['title'] }}</h4>
              <p class="text-muted mb-0 mt-1">Total records: {{ $section['count'] }}</p>
            </div>
            <span class="badge bg-primary-subtle text-primary">Latest 25</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    @foreach ($section['columns'] as $column)
                      <th>{{ ucwords(str_replace('_', ' ', $column)) }}</th>
                    @endforeach
                  </tr>
                </thead>
                <tbody>
                  @forelse ($section['records'] as $record)
                    <tr>
                      @foreach ($section['columns'] as $column)
                        <td>{{ filled($record[$column]) ? $record[$column] : '-' }}</td>
                      @endforeach
                    </tr>
                  @empty
                    <tr>
                      <td colspan="{{ count($section['columns']) }}" class="text-center text-muted py-4">
                        No records yet.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endforeach
@endsection
