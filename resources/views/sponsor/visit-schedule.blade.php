@extends('sponsor.layouts.main')

@section('title', 'Visit Schedule')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Visit Schedule</li>
@endsection

@push('styles')
  <style>
    .visit-shell {
      padding-top: 0.3rem;
    }

    .visit-heading {
      font-size: 1.95rem;
      font-weight: 300;
      color: #162c76;
      margin-bottom: 0.9rem;
      text-transform: uppercase;
    }

    .visit-summary {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 0.85rem;
      margin-bottom: 1rem;
    }

    .visit-stat {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid #dce5f0;
      border-radius: 0.65rem;
      padding: 0.95rem 1rem;
    }

    .visit-stat-label {
      font-size: 0.78rem;
      font-weight: 700;
      color: #70839a;
      text-transform: uppercase;
    }

    .visit-stat-value {
      margin-top: 0.4rem;
      font-size: 1.35rem;
      font-weight: 700;
      color: #1f2f45;
    }

    .visit-board {
      background: rgba(255, 255, 255, 0.88);
      padding: 1rem;
    }

    .visit-table {
      font-size: 0.88rem;
    }

    .visit-table thead th {
      background: #0f6f9c;
      color: #fff;
      white-space: nowrap;
      font-size: 0.8rem;
      padding: 0.58rem 0.7rem;
    }

    .visit-table tbody td {
      padding: 0.55rem 0.7rem;
      vertical-align: middle;
    }

    .visit-status-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.28rem 0.6rem;
      border-radius: 999px;
      background: #eef4fb;
      color: #35506d;
      font-size: 0.76rem;
      font-weight: 700;
    }

    @media (max-width: 1100px) {
      .visit-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 700px) {
      .visit-summary {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
  <div class="visit-shell">
    <h2 class="visit-heading">Visit Schedule</h2>

    <div class="visit-summary">
      <div class="visit-stat">
        <div class="visit-stat-label">Total Visits</div>
        <div class="visit-stat-value">{{ $visitSummary['total_visits'] }}</div>
      </div>
      <div class="visit-stat">
        <div class="visit-stat-label">Completed</div>
        <div class="visit-stat-value">{{ $visitSummary['completed_visits'] }}</div>
      </div>
      <div class="visit-stat">
        <div class="visit-stat-label">In Progress</div>
        <div class="visit-stat-value">{{ $visitSummary['in_progress_visits'] }}</div>
      </div>
      <div class="visit-stat">
        <div class="visit-stat-label">Upcoming</div>
        <div class="visit-stat-value">{{ $visitSummary['upcoming_visits'] }}</div>
      </div>
    </div>

    <div class="visit-board">
      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0 visit-table">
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
                <td><span class="visit-status-pill">{{ unslugify($visit->status) }}</span></td>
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
  </div>
@endsection
