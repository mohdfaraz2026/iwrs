@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Queries</title>
  <style>
    .query-worklist-shell {
      border: 0 !important;
      overflow: hidden;
    }

    .query-worklist-shell .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .query-worklist-shell .card-title {
      color: #fff;
    }

    .query-worklist-shell .card-body,
    .query-worklist-shell .card-footer {
      background: rgba(255, 255, 255, 0.96);
    }

    .query-summary-grid {
      display: grid;
      grid-template-columns: repeat(6, minmax(160px, 1fr));
      gap: 16px;
      margin-bottom: 1rem;
    }

    .query-summary-card {
      border: 1px solid #e1e8f0;
      border-radius: 0.75rem;
      background: #f8fbff;
      padding: 1rem 1.1rem;
    }

    .query-summary-label {
      font-size: 0.82rem;
      font-weight: 600;
      color: #637487;
      margin-bottom: 0.4rem;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .query-summary-value {
      font-size: 1.9rem;
      font-weight: 700;
      color: #23364a;
      line-height: 1;
    }

    .query-filter-grid {
      display: grid;
      grid-template-columns: repeat(5, minmax(160px, 220px));
      gap: 12px;
      margin-bottom: 1rem;
    }

    .query-filter-grid .form-label {
      font-size: 0.78rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
      color: #526579;
    }

    .query-status-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.3rem 0.65rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
    }

    .query-status-badge.open {
      background: #fff3e8;
      color: #b45309;
    }

    .query-status-badge.resolved {
      background: #e9f9ee;
      color: #15803d;
    }

    .query-priority-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.3rem 0.65rem;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
    }

    .query-priority-badge.low {
      background: #eef4ff;
      color: #305a9a;
    }

    .query-priority-badge.medium {
      background: #fff7e6;
      color: #b26a00;
    }

    .query-priority-badge.high {
      background: #ffe9d8;
      color: #c2410c;
    }

    .query-priority-badge.critical {
      background: #fee2e2;
      color: #b91c1c;
    }

    .query-age-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.28rem 0.55rem;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 600;
      background: #eef3f8;
      color: #46617d;
    }

    .query-age-badge.stale {
      background: #fff0c7;
      color: #8a6414;
    }

    .query-age-badge.aging {
      background: #ffe2d5;
      color: #b45309;
    }

    .query-meta {
      font-size: 0.82rem;
      color: #637487;
    }

    @media (max-width: 991px) {
      .query-summary-grid,
      .query-filter-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush
@section('main-section')
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Query Dashboard',
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => 'Queries']],
      ])

      <x-result-notification-field />

      <div class="query-summary-grid">
        <div class="query-summary-card">
          <div class="query-summary-label">Total Queries</div>
          <div class="query-summary-value">{{ $summary['total'] }}</div>
        </div>
        <div class="query-summary-card">
          <div class="query-summary-label">Open Queries</div>
          <div class="query-summary-value">{{ $summary['open'] }}</div>
        </div>
        <div class="query-summary-card">
          <div class="query-summary-label">Resolved Queries</div>
          <div class="query-summary-value">{{ $summary['resolved'] }}</div>
        </div>
        <div class="query-summary-card">
          <div class="query-summary-label">Aging Open</div>
          <div class="query-summary-value">{{ $summary['aging_open'] }}</div>
        </div>
        <div class="query-summary-card">
          <div class="query-summary-label">Critical Open</div>
          <div class="query-summary-value">{{ $summary['critical_open'] }}</div>
        </div>
        <div class="query-summary-card">
          <div class="query-summary-label">Affected Visits</div>
          <div class="query-summary-value">{{ $summary['affected_visits'] }}</div>
        </div>
      </div>

      <div class="card query-worklist-shell">
        <div class="card-header">
          <h4 class="card-title mb-0">Query Worklist</h4>
        </div>
        <div class="card-body">
          <form method="GET" action="{{ admin_url('queries') }}" class="query-filter-grid legacy-filter-shell">
            <div>
              <label class="form-label">Study</label>
              <select name="study_id" class="form-control select2" onchange="this.form.submit()">
                <option value="">All studies</option>
                @foreach ($studyOptions as $studyOption)
                  <option value="{{ $studyOption->id }}" @selected($selectedStudyId == $studyOption->id)>{{ $studyOption->protocol_number }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="form-label">Site</label>
              <select name="site_id" class="form-control select2" onchange="this.form.submit()">
                <option value="">All sites</option>
                @foreach ($siteOptions as $siteOption)
                  <option value="{{ $siteOption->id }}" @selected($selectedSiteId == $siteOption->id)>{{ $siteOption->site_code }} - {{ $siteOption->name }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="form-label">Subject</label>
              <select name="subject_id" class="form-control select2" onchange="this.form.submit()">
                <option value="">All subjects</option>
                @foreach ($subjectOptions as $subjectOption)
                  <option value="{{ $subjectOption->id }}" @selected($selectedSubjectId == $subjectOption->id)>{{ $subjectOption->subject_code }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="form-label">Status</label>
              <select name="status" class="form-control select2" onchange="this.form.submit()">
                @foreach ($statusOptions as $key => $label)
                  <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label class="form-label">Priority</label>
              <select name="priority" class="form-control select2" onchange="this.form.submit()">
                @foreach ($priorityOptions as $key => $label)
                  <option value="{{ $key }}" @selected($selectedPriority === $key)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0 legacy-table">
              <thead>
                <tr>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Subject</th>
                  <th>Visit</th>
                  <th>Panel</th>
                  <th>Field</th>
                  <th>Query</th>
                  <th>Priority</th>
                  <th>Status</th>
                  <th>Age</th>
                  <th>Raised By</th>
                  <th>Raised At</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($queries as $query)
                  @php
                    $ageInDays = $query->ageInDays();
                    $ageClass = $ageInDays >= 14 ? 'aging' : ($ageInDays >= 7 ? 'stale' : '');
                  @endphp
                  <tr>
                    <td>{{ $query->visit->study->protocol_number }}</td>
                    <td>{{ $query->visit->site->site_code }}</td>
                    <td>{{ $query->visit->subject->subject_code }}</td>
                    <td>{{ $query->visit->visit_name }}</td>
                    <td>{{ $query->panel?->title ?: 'N/A' }}</td>
                    <td>
                      <div class="fw-semibold">{{ $query->field_label }}</div>
                      <div class="query-meta">{{ $query->field_key }}</div>
                    </td>
                    <td style="min-width: 240px;">
                      <div>{{ $query->query_text }}</div>
                      @if ($query->status === 'resolved' && $query->resolution_note)
                        <div class="query-meta mt-2">Resolution: {{ $query->resolution_note }}</div>
                      @endif
                    </td>
                    <td>
                      <span class="query-priority-badge {{ $query->priority }}">{{ ucfirst($query->priority) }}</span>
                    </td>
                    <td>
                      <span class="query-status-badge {{ $query->status }}">{{ ucfirst($query->status) }}</span>
                    </td>
                    <td>
                      <span class="query-age-badge {{ $ageClass }}">
                        {{ $ageInDays }} day{{ $ageInDays === 1 ? '' : 's' }}
                      </span>
                    </td>
                    <td>
                      <div>{{ $query->raisedBy?->name ?: 'System' }}</div>
                      @if ($query->resolvedBy)
                        <div class="query-meta">Resolved by {{ $query->resolvedBy->name }}</div>
                      @endif
                    </td>
                    <td>
                      <div>{{ $query->created_at?->format('d M Y') }}</div>
                      <div class="query-meta">{{ $query->created_at?->format('h:i A') }}</div>
                    </td>
                    <td class="text-nowrap">
                      <a class="btn btn-sm btn-outline-primary"
                        href="{{ admin_url('visit-panels/' . $query->visit_id . '/' . $query->visit_panel_id) . '#query-' . $query->field_key }}">
                        Open Panel
                      </a>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="13" class="text-center text-muted">No queries found for the selected filters.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
        <div class="card-footer">{{ $queries->links('pagination::bootstrap-5') }}</div>
      </div>
    </div>
  </div>
@endsection
