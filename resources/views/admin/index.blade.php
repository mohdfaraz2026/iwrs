@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : {{ $dashboardHeading }}</title>
  <style>
    .dashboard-hero {
      position: relative;
      overflow: hidden;
      padding: 1.9rem 2rem;
      margin-bottom: 1.5rem;
      border-radius: 1.25rem;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.18), transparent 30%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.22), transparent 32%),
        linear-gradient(135deg, #17304a 0%, #214865 52%, #0f766e 100%);
      color: #f8fbff;
      box-shadow: 0 28px 60px rgba(15, 23, 42, 0.18);
    }

    .dashboard-hero::after {
      content: "";
      position: absolute;
      right: -70px;
      top: -70px;
      width: 220px;
      height: 220px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.06);
    }

    .dashboard-hero > * {
      position: relative;
      z-index: 1;
    }

    .dashboard-kicker {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.45rem 0.75rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      color: rgba(255, 255, 255, 0.92);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 0.9rem;
    }

    .dashboard-hero h2 {
      color: #fff;
      font-size: clamp(1.8rem, 2vw, 2.4rem);
      margin-bottom: 0.45rem;
    }

    .dashboard-hero p {
      max-width: 760px;
      color: rgba(255, 255, 255, 0.78);
      font-size: 1rem;
      margin-bottom: 0;
    }

    .dashboard-stat-card {
      position: relative;
      overflow: hidden;
      border: 0 !important;
      border-radius: 1.1rem;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(244, 249, 255, 0.96));
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .dashboard-stat-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 24px 48px rgba(15, 23, 42, 0.12);
    }

    .dashboard-stat-card::before {
      content: "";
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, #0f6cbd, #14b8a6);
    }

    .dashboard-stat-label {
      display: inline-flex;
      align-items: center;
      padding: 0.35rem 0.65rem;
      border-radius: 999px;
      background: #edf5ff;
      color: #24537a;
      font-size: 0.78rem;
      font-weight: 700;
      margin-bottom: 1rem;
    }

    .dashboard-stat-value {
      font-size: clamp(1.9rem, 2vw, 2.6rem);
      font-weight: 800;
      line-height: 1;
      color: #1e3550;
      margin-bottom: 0.45rem;
    }

    .dashboard-stat-foot {
      color: #6a7d92;
      font-size: 0.86rem;
      font-weight: 600;
    }

    .dashboard-section-card .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .dashboard-section-card .card-title {
      color: #fff;
      letter-spacing: 0.01em;
    }

    .dashboard-section-card .card-body {
      background: rgba(255, 255, 255, 0.96);
    }

    .attention-empty {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      padding: 1rem 1.1rem;
      border-radius: 1rem;
      background: linear-gradient(135deg, #f4fbff, #f9fcff);
      border: 1px dashed #cbd8e6;
      color: #5f7388;
      font-weight: 600;
    }

    .attention-empty-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 42px;
      height: 42px;
      border-radius: 50%;
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.15), rgba(20, 184, 166, 0.16));
      color: #0f6cbd;
      font-size: 1.05rem;
      font-weight: 800;
      flex-shrink: 0;
    }

    .dashboard-table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.82rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
    }

    .dashboard-table tbody tr:hover {
      background: rgba(15, 108, 189, 0.035);
    }

    .dashboard-table .btn-outline-primary,
    .dashboard-table .btn-outline-secondary {
      border-radius: 999px;
      font-weight: 700;
    }
  </style>
@endpush
@section('main-section')
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => $dashboardHeading,
          'breadcrumbs' => [
              ['label' => 'Admin', 'url' => admin_url('dashboard')],
              ['label' => $dashboardHeading],
          ],
      ])

      <div class="dashboard-hero">
        <div class="dashboard-kicker">Operational Overview</div>
        <h2>{{ $dashboardHeading }}</h2>
        <p>{{ $dashboardIntro }}</p>
      </div>

      <div class="row">
        @foreach ($dashboardCards as $card)
          <div class="col-xl-3 col-md-6">
            <div class="card card-h-100 dashboard-stat-card">
              <div class="card-body">
                <span class="dashboard-stat-label">{{ $card['label'] }}</span>
                <div class="dashboard-stat-value">{{ $card['value'] }}</div>
                <div class="dashboard-stat-foot">Live scoped platform snapshot</div>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card dashboard-section-card">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h4 class="card-title mb-0">Attention Needed</h4>
              <a href="{{ admin_url('queries') }}" class="btn btn-sm btn-outline-primary">Open Queries</a>
            </div>
            <div class="card-body">
              @if (($adminQueryNotifications ?? collect())->isEmpty())
                <div class="attention-empty">
                  <span class="attention-empty-badge">OK</span>
                  <span>No SLA-based query notifications right now. Everything is looking healthy.</span>
                </div>
              @else
                <div class="table-responsive">
                  <table class="table table-bordered align-middle mb-0 dashboard-table">
                    <thead>
                      <tr>
                        <th>Alert</th>
                        <th>Details</th>
                        <th>Created</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach (($adminQueryNotifications ?? collect()) as $notification)
                        <tr>
                          <td>
                            <div class="fw-semibold">{{ $notification->title }}</div>
                            <small class="text-muted">{{ $notification->isUnread() ? 'Unread' : 'Read' }}</small>
                          </td>
                          <td>{{ $notification->message }}</td>
                          <td>{{ $notification->created_at?->format('d M Y h:i A') }}</td>
                          <td><a class="btn btn-sm btn-outline-primary" href="{{ admin_url('notifications/' . $notification->id . '/read') }}">Review</a></td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>

      @if ($isPiDashboard)
        <div class="row">
          <div class="col-xl-5">
            <div class="card dashboard-section-card">
              <div class="card-header">
                <h4 class="card-title mb-0">My Sites</h4>
              </div>
              <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0 dashboard-table">
                  <thead>
                    <tr>
                      <th>Site</th>
                      <th>Study</th>
                      <th>Subjects</th>
                      <th>Open Queries</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($piSites as $site)
                      <tr>
                        <td>
                          <div class="fw-semibold">{{ $site->site_code }}</div>
                          <small class="text-muted">{{ $site->name }}</small>
                        </td>
                        <td>{{ $site->study->protocol_number }}</td>
                        <td>{{ $site->subjects_count }}</td>
                        <td>{{ $site->open_queries_count }}</td>
                      </tr>
                    @empty
                      <tr><td colspan="4" class="text-center text-muted">No assigned sites found.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-xl-7">
            <div class="card dashboard-section-card">
              <div class="card-header">
                <h4 class="card-title mb-0">Recent Subject Visits</h4>
              </div>
              <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0 dashboard-table">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Subject</th>
                      <th>Visit</th>
                      <th>Status</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($recentVisits as $recentVisit)
                      <tr>
                        <td>{{ optional($recentVisit->visit_date)->format('d M Y') ?: 'N/A' }}</td>
                        <td>{{ $recentVisit->study->protocol_number }}</td>
                        <td>{{ $recentVisit->site->site_code }}</td>
                        <td>{{ $recentVisit->subject->subject_code }}</td>
                        <td>{{ $recentVisit->visit_name }}</td>
                        <td>{{ ucwords(str_replace('-', ' ', $recentVisit->status)) }}</td>
                        <td>
                          @if ($recentVisit->panels_count > 0)
                            <a class="btn btn-sm btn-outline-primary" href="{{ admin_url('visit-panels/' . $recentVisit->id) }}">Open Panels</a>
                          @else
                            <a class="btn btn-sm btn-outline-secondary" href="{{ admin_url('visits?study_id=' . $recentVisit->study_id . '&site_id=' . $recentVisit->site_id . '&subject_id=' . $recentVisit->subject_id) }}">View Visit</a>
                          @endif
                        </td>
                      </tr>
                    @empty
                      <tr><td colspan="7" class="text-center text-muted">No recent visits found.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      @elseif ($isOperationalDashboard)
        <div class="row">
          <div class="col-xl-5">
            <div class="card dashboard-section-card">
              <div class="card-header">
                <h4 class="card-title mb-0">{{ $isCraDashboard ? 'Assigned Study Snapshot' : 'Hospital Site Snapshot' }}</h4>
              </div>
              <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0 dashboard-table">
                  <thead>
                    <tr>
                      <th>{{ $isCraDashboard ? 'Study' : 'Site' }}</th>
                      <th>{{ $isCraDashboard ? 'Status' : 'Study' }}</th>
                      <th>Subjects</th>
                      <th>Open Queries</th>
                    </tr>
                  </thead>
                  <tbody>
                    @if ($isCraDashboard)
                      @forelse ($recentStudies as $study)
                        <tr>
                          <td>
                            <div class="fw-semibold">{{ $study->protocol_number }}</div>
                            <small class="text-muted">{{ $study->title }}</small>
                          </td>
                          <td>{{ ucwords($study->status) }}</td>
                          <td>{{ $study->subjects_count }}</td>
                          <td>{{ $study->open_queries_count }}</td>
                        </tr>
                      @empty
                        <tr><td colspan="4" class="text-center text-muted">No assigned studies found.</td></tr>
                      @endforelse
                    @else
                      @forelse ($operationalSites as $site)
                        <tr>
                          <td>
                            <div class="fw-semibold">{{ $site->site_code }}</div>
                            <small class="text-muted">{{ $site->name }}</small>
                          </td>
                          <td>{{ $site->study->protocol_number }}</td>
                          <td>{{ $site->subjects_count }}</td>
                          <td>{{ $site->open_queries_count }}</td>
                        </tr>
                      @empty
                        <tr><td colspan="4" class="text-center text-muted">No assigned sites found.</td></tr>
                      @endforelse
                    @endif
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-xl-7">
            <div class="card dashboard-section-card">
              <div class="card-header">
                <h4 class="card-title mb-0">Recent Subject Visits</h4>
              </div>
              <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0 dashboard-table">
                  <thead>
                    <tr>
                      <th>Date</th>
                      <th>Study</th>
                      <th>Site</th>
                      <th>Subject</th>
                      <th>Visit</th>
                      <th>Open Queries</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($recentVisits as $recentVisit)
                      <tr>
                        <td>{{ optional($recentVisit->visit_date)->format('d M Y') ?: 'N/A' }}</td>
                        <td>{{ $recentVisit->study->protocol_number }}</td>
                        <td>{{ $recentVisit->site->site_code }}</td>
                        <td>{{ $recentVisit->subject->subject_code }}</td>
                        <td>{{ $recentVisit->visit_name }}</td>
                        <td>{{ $recentVisit->open_queries_count }}</td>
                        <td>
                          @if ($recentVisit->panels_count > 0)
                            <a class="btn btn-sm btn-outline-primary" href="{{ admin_url('visit-panels/' . $recentVisit->id) }}">Open Panels</a>
                          @else
                            <a class="btn btn-sm btn-outline-secondary" href="{{ admin_url('visits?study_id=' . $recentVisit->study_id . '&site_id=' . $recentVisit->site_id . '&subject_id=' . $recentVisit->subject_id) }}">View Visit</a>
                          @endif
                        </td>
                      </tr>
                    @empty
                      <tr><td colspan="7" class="text-center text-muted">No recent visits found.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      @else
        <div class="row">
          <div class="col-12">
            <div class="card dashboard-section-card">
              <div class="card-header">
                <h4 class="card-title mb-0">Recent Studies</h4>
              </div>
              <div class="card-body table-responsive">
                <table class="table table-bordered align-middle mb-0 dashboard-table">
                  <thead>
                    <tr>
                      <th>Protocol</th>
                      <th>Title</th>
                      <th>Status</th>
                      <th>Sponsor</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($recentStudies as $study)
                      <tr>
                        <td>{{ $study->protocol_number }}</td>
                        <td>{{ $study->title }}</td>
                        <td>{{ ucwords($study->status) }}</td>
                        <td>{{ $study->sponsor_name ?: 'N/A' }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ admin_url('sites?study_id=' . $study->id) }}">View Flow</a></td>
                      </tr>
                    @empty
                      <tr><td colspan="5" class="text-center text-muted">No studies yet.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>
@endsection
