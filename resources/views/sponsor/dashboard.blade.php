@extends('sponsor.layouts.main')

@section('title', 'Study Dashboard')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $study->protocol_number }}</li>
@endsection

@push('styles')
  <style>
    .dashboard-kpis {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .dashboard-kpis + .dashboard-kpis {
      margin-bottom: 1.5rem;
    }

    .dashboard-kpis .metric {
      min-height: 0;
      padding-bottom: 1rem;
    }

    .dashboard-kpis .metric .count {
      margin-top: 0.35rem;
    }

    .metric.metric-cyan::before { background: #38bdf8; }
    .metric.metric-red::before { background: #ef4444; }
    .metric.metric-amber::before { background: #f59e0b; }
    .metric.metric-green::before { background: #22c55e; }
    .metric.metric-pink::before { background: #db2777; }
    .metric.metric-lime::before { background: #84cc16; }
    .metric.metric-slate::before { background: #64748b; }
    .metric.metric-purple::before { background: #c084fc; }

    .study-banner {
      position: relative;
      overflow: hidden;
      padding: 1.45rem 1.55rem;
      margin-bottom: 1.25rem;
      border-radius: 1.2rem;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.18), transparent 28%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.18), transparent 30%),
        linear-gradient(135deg, #18314b 0%, #214866 56%, #0f766e 100%);
      color: #fff;
      box-shadow: 0 22px 46px rgba(15, 23, 42, 0.14);
    }

    .study-banner::after {
      content: "";
      position: absolute;
      right: -70px;
      top: -70px;
      width: 210px;
      height: 210px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.06);
    }

    .study-banner > * {
      position: relative;
      z-index: 1;
    }

    .study-banner h2 {
      color: #fff;
      margin-bottom: 0.25rem;
    }

    .study-banner p {
      margin: 0;
      color: rgba(255, 255, 255, 0.8);
      max-width: 760px;
    }

    .table-scroll {
      overflow: auto;
    }

    .table-scroll table {
      min-width: 1200px;
    }

    .table-scroll thead th {
      position: sticky;
      top: 0;
      z-index: 2;
      background: #f6faff;
      box-shadow: inset 0 -1px 0 #dce5f0;
    }

    .mini-table td,
    .mini-table th {
      font-size: 0.84rem;
    }

    @media (max-width: 1200px) {
      .dashboard-kpis {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 767px) {
      .dashboard-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 575px) {
      .dashboard-kpis {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
  <div class="study-banner">
    <h2>{{ $study->protocol_number }}</h2>
    <p>{{ $study->title }}. Sponsor-facing enrollment and IP accountability overview built from EDC study/site/subject data plus IWRS inventory, shipment, assignment, and audit activity.</p>
  </div>

  <div class="dashboard-kpis">
    <div class="panel"><div class="metric"><div class="metric-label">Total Number of Sites</div><div class="count">{{ $activityCards['total_sites'] }}</div><div class="metric-foot">All linked sites in this study</div></div></div>
    <div class="panel"><div class="metric metric-green"><div class="metric-label">Active Sites</div><div class="count">{{ $activityCards['active_sites'] }}</div><div class="metric-foot">Sites with active operational status</div></div></div>
    <div class="panel"><div class="metric metric-cyan"><div class="metric-label">Total Screened Subjects</div><div class="count">{{ $activityCards['screened_subjects'] }}</div><div class="metric-foot">All subjects in sponsor scope</div></div></div>
    <div class="panel"><div class="metric metric-red"><div class="metric-label">Total Screen Fail Subjects</div><div class="count">{{ $activityCards['screen_fail_subjects'] }}</div><div class="metric-foot">Subjects marked as screen failures</div></div></div>
    <div class="panel"><div class="metric metric-amber"><div class="metric-label">Total Enrolled</div><div class="count">{{ $activityCards['enrolled_subjects'] }}</div><div class="metric-foot">Enrolled, randomized, completed, or withdrawn</div></div></div>
  </div>

  <div class="dashboard-kpis">
    <div class="panel"><div class="metric"><div class="metric-label">Visit 3</div><div class="count">{{ $activityCards['visit_3'] }}</div><div class="metric-foot">Subjects with a Visit 3 record</div></div></div>
    <div class="panel"><div class="metric metric-pink"><div class="metric-label">Visit 4</div><div class="count">{{ $activityCards['visit_4'] }}</div><div class="metric-foot">Subjects with a Visit 4 record</div></div></div>
    <div class="panel"><div class="metric metric-lime"><div class="metric-label">EOT</div><div class="count">{{ $activityCards['eot'] }}</div><div class="metric-foot">Subjects with an EOT visit</div></div></div>
    <div class="panel"><div class="metric metric-slate"><div class="metric-label">Subject Withdrawn</div><div class="count">{{ $activityCards['withdrawn'] }}</div><div class="metric-foot">Withdrawn subject count</div></div></div>
    <div class="panel"><div class="metric metric-purple"><div class="metric-label">Total Completed</div><div class="count">{{ $activityCards['completed'] }}</div><div class="metric-foot">Completed subject count</div></div></div>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-xl-8">
      <div class="panel" id="ip-status">
        <div class="panel-title">IP Status</div>
        <div class="table-scroll">
          <table class="table table-bordered align-middle mb-0">
            <thead>
              <tr>
                <th>Site Number</th>
                <th>Site Name</th>
                <th>Total Shipped Kit Count</th>
                <th>Available Kits</th>
                <th>Used Kits</th>
                <th>Damaged Kits</th>
                <th>Lost Kits</th>
                <th>Returned to Depot</th>
                <th>Quarantined at Site</th>
                <th>Expired at Site</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($siteRows as $row)
                <tr>
                  <td>{{ $row['site_code'] }}</td>
                  <td>{{ $row['site_name'] }}</td>
                  <td>{{ $row['shipped_count'] }}</td>
                  <td>{{ $row['available_kits'] }}</td>
                  <td>{{ $row['used_kits'] }}</td>
                  <td>{{ $row['damaged_kits'] }}</td>
                  <td>{{ $row['lost_kits'] }}</td>
                  <td>{{ $row['returned_to_depot'] }}</td>
                  <td>{{ $row['quarantined_at_site'] }}</td>
                  <td>{{ $row['expired_at_site'] }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="10" class="sponsor-empty-state">
                    <div class="sponsor-empty-state-inner">
                      <i class="mdi mdi-package-variant-closed-remove"></i>
                      <strong>No IP accountability rows available</strong>
                      <span>Shipments and site inventory will appear here once IWRS supply records are linked to this study.</span>
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="panel mb-4">
        <div class="panel-title">Supply Snapshot</div>
        <div class="p-3">
          <div class="row g-3">
            <div class="col-6">
              <div class="metric"><div class="metric-label">Depot Available</div><div class="count">{{ $kitCounts['depot_available'] }}</div></div>
            </div>
            <div class="col-6">
              <div class="metric metric-green"><div class="metric-label">Site Available</div><div class="count">{{ $kitCounts['site_available'] }}</div></div>
            </div>
            <div class="col-6">
              <div class="metric metric-cyan"><div class="metric-label">Assigned Kits</div><div class="count">{{ $kitCounts['assigned'] }}</div></div>
            </div>
            <div class="col-6">
              <div class="metric metric-amber"><div class="metric-label">Total Kits</div><div class="count">{{ $kitCounts['kits_total'] }}</div></div>
            </div>
          </div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-title">Recent Randomizations</div>
        <div class="table-responsive">
          <table class="table table-sm mini-table align-middle mb-0">
            <thead>
              <tr>
                <th>Randomization</th>
                <th>Site</th>
                <th>Subject</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($recentRandomizations as $row)
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $row->randomization_number }}</div>
                    <div class="text-muted small">{{ optional($row->randomized_at)->format('d M Y') }}</div>
                  </td>
                  <td>{{ $sitesById[$row->edc_site_id]->site_code ?? 'N/A' }}</td>
                  <td>{{ $subjectsById[$row->edc_subject_id]->subject_code ?? 'N/A' }}</td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center text-muted py-4">No randomization records yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-title d-flex justify-content-between align-items-center">
      <span>Recent Audit Activity</span>
      <a href="{{ route('sponsor.audit', $study) }}" class="btn btn-light btn-sm">Open Audit Trail</a>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered align-middle mb-0">
        <thead>
          <tr>
            <th>Occurred At</th>
            <th>Event Type</th>
            <th>Site</th>
            <th>Subject</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($recentAudit as $row)
            <tr>
              <td>{{ optional($row->occurred_at)->format('d M Y h:i A') }}</td>
              <td>{{ unslugify(str_replace('_', ' ', $row->event_type)) }}</td>
              <td>{{ $row->site_id ? ($sitesById[$row->site_id]->site_code ?? 'N/A') : 'N/A' }}</td>
              <td>{{ $row->subject_id ? ($subjectsById[$row->subject_id]->subject_code ?? 'N/A') : 'N/A' }}</td>
              <td>{{ $row->reason ?: 'System recorded event' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No audit events logged for this study yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
