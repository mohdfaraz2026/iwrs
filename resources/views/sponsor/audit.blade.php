@extends('sponsor.layouts.main')

@section('title', 'Audit Trail')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Audit Trail</li>
@endsection

@section('content')
  <div class="panel">
    <div class="panel-title">Audit Trail</div>
    <div class="table-responsive p-3">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <th>Occurred At</th>
            <th>Event Type</th>
            <th>Actor Role</th>
            <th>Site ID</th>
            <th>Subject ID</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($auditRows as $row)
            <tr>
              <td>{{ optional($row->occurred_at)->format('d M Y h:i A') }}</td>
              <td>{{ unslugify(str_replace('_', ' ', $row->event_type)) }}</td>
              <td>{{ $row->actor_role ? unslugify($row->actor_role) : 'System' }}</td>
              <td>{{ $row->site_id ?: 'N/A' }}</td>
              <td>{{ $row->subject_id ?: 'N/A' }}</td>
              <td>{{ $row->reason ?: 'System recorded event' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="sponsor-empty-state">
                <div class="sponsor-empty-state-inner">
                  <i class="mdi mdi-clipboard-text-outline"></i>
                  <strong>No audit events available</strong>
                  <span>Once sponsor-visible IWRS actions occur for this study, they will appear here.</span>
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
