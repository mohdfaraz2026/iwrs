@extends('sponsor.layouts.main')

@section('title', 'Data Correction Form')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Data Correction Form (DCF)</li>
@endsection

@section('content')
  <div class="panel">
    <div class="panel-title">Data Correction Form (DCF)</div>
    <div class="table-responsive p-3">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <th>Occurred At</th>
            <th>Event Type</th>
            <th>Subject ID</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($auditRows as $row)
            <tr>
              <td>{{ optional($row->occurred_at)->format('d M Y h:i A') }}</td>
              <td>{{ unslugify(str_replace('_', ' ', $row->event_type)) }}</td>
              <td>{{ $row->subject_id ?: 'N/A' }}</td>
              <td>{{ $row->reason ?: 'System recorded event' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="sponsor-empty-state">
                <div class="sponsor-empty-state-inner">
                  <i class="mdi mdi-file-document-edit-outline"></i>
                  <strong>No DCF activity logged</strong>
                  <span>DCF-style correction events will appear here when recorded in IWRS audit activity.</span>
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="sponsor-pagination-wrap">{{ $auditRows->links('pagination::bootstrap-5') }}</div>
  </div>
@endsection
