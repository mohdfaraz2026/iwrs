@extends('sponsor.layouts.main')

@section('title', 'Audit Trail')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Audit Trail</li>
@endsection

@push('styles')
  <style>
    .audit-shell {
      padding-top: 0.3rem;
    }

    .audit-heading {
      font-size: 1.95rem;
      font-weight: 300;
      color: #162c76;
      margin-bottom: 0.9rem;
      text-transform: uppercase;
    }

    .audit-summary {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 0.85rem;
      margin-bottom: 1rem;
    }

    .audit-stat {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid #dce5f0;
      border-radius: 0.65rem;
      padding: 0.95rem 1rem;
    }

    .audit-stat-label {
      font-size: 0.78rem;
      font-weight: 700;
      color: #70839a;
      text-transform: uppercase;
    }

    .audit-stat-value {
      margin-top: 0.4rem;
      font-size: 1.35rem;
      font-weight: 700;
      color: #1f2f45;
    }

    .audit-board {
      background: rgba(255, 255, 255, 0.88);
      padding: 1rem;
    }

    .audit-table {
      font-size: 0.88rem;
    }

    .audit-table thead th {
      background: #0f6f9c;
      color: #fff;
      white-space: nowrap;
      font-size: 0.8rem;
      padding: 0.58rem 0.7rem;
    }

    .audit-table tbody td {
      padding: 0.55rem 0.7rem;
      vertical-align: top;
    }

    @media (max-width: 900px) {
      .audit-summary {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
  <div class="audit-shell">
    <h2 class="audit-heading">IWRS Audit Trail</h2>

    <div class="audit-summary">
      <div class="audit-stat">
        <div class="audit-stat-label">Total Events</div>
        <div class="audit-stat-value">{{ $auditSummary['total_events'] }}</div>
      </div>
      <div class="audit-stat">
        <div class="audit-stat-label">Unblinding Events</div>
        <div class="audit-stat-value">{{ $auditSummary['unblinding_events'] }}</div>
      </div>
      <div class="audit-stat">
        <div class="audit-stat-label">Supply / Inventory Events</div>
        <div class="audit-stat-value">{{ $auditSummary['inventory_events'] }}</div>
      </div>
    </div>

    <div class="audit-board">
      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 audit-table">
          <thead>
            <tr>
              <th>Occurred At</th>
              <th>Event Type</th>
              <th>Actor Role</th>
              <th>Site ID</th>
              <th>Subject ID</th>
              <th>Reason</th>
              <th>Signature Meaning</th>
              <th>Hash Chain</th>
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
                <td>{{ $row->signature_meaning ?: 'N/A' }}</td>
                <td class="small">
                  <div><strong>Current:</strong> {{ $row->record_hash ? \Illuminate\Support\Str::limit($row->record_hash, 24) : 'N/A' }}</div>
                  <div><strong>Previous:</strong> {{ $row->previous_hash ? \Illuminate\Support\Str::limit($row->previous_hash, 24) : 'N/A' }}</div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="sponsor-empty-state">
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
  </div>
@endsection
