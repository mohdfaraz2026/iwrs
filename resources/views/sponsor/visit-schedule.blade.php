@extends('sponsor.layouts.main')

@section('title', 'Visit Schedule')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Visit Schedule</li>
@endsection

@section('content')
  <div class="panel">
    <div class="panel-title">Visit Schedule</div>
    <div class="table-responsive p-3">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <th>Visit</th>
            <th>Visit Date</th>
            <th>Site</th>
            <th>Subject</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($visits as $visit)
            <tr>
              <td>{{ $visit->visit_name }}</td>
              <td>{{ optional($visit->visit_date)->format('d M Y') ?: 'N/A' }}</td>
              <td>{{ $visit->site?->site_code ?: 'N/A' }}</td>
              <td>{{ $visit->subject?->subject_code ?: 'N/A' }}</td>
              <td>{{ unslugify($visit->status) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="sponsor-empty-state">
                <div class="sponsor-empty-state-inner">
                  <i class="mdi mdi-calendar-remove-outline"></i>
                  <strong>No visits scheduled</strong>
                  <span>Visit records from EDC will appear here for this study.</span>
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="sponsor-pagination-wrap">{{ $visits->links('pagination::bootstrap-5') }}</div>
  </div>
@endsection
