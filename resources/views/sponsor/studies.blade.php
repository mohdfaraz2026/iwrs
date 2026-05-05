@extends('sponsor.layouts.main')

@section('title', 'Study List')

@section('breadcrumb')
  <li class="breadcrumb-item active" aria-current="page">Study List</li>
@endsection

@push('styles')
  <style>
    .study-hero {
      position: relative;
      overflow: hidden;
      min-height: 370px;
      padding: 2rem 2.1rem;
      border-radius: 1.4rem;
      margin-bottom: 1.25rem;
      background:
        linear-gradient(90deg, rgba(2, 17, 31, 0.88) 0%, rgba(5, 29, 50, 0.82) 32%, rgba(14, 75, 119, 0.54) 100%),
        url('{{ storage_url('backend/assets/images/bg-3.jpg') }}') center/cover no-repeat;
      color: #fff;
      box-shadow: 0 24px 52px rgba(15, 23, 42, 0.16);
    }

    .study-hero-copy {
      max-width: 520px;
    }

    .study-hero-layout {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(280px, 360px);
      gap: 1.25rem;
      align-items: start;
    }

    .study-hero-kicker {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.42rem 0.72rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 0.85rem;
    }

    .study-hero h2 {
      color: #fff;
      font-size: clamp(2rem, 3vw, 2.8rem);
      margin-bottom: 0.55rem;
    }

    .study-hero p {
      color: rgba(255, 255, 255, 0.8);
      font-size: 0.98rem;
      line-height: 1.7;
      margin: 0;
    }

    .study-list-links {
      margin-top: 1.5rem;
      display: grid;
      gap: 0.7rem;
      max-width: 360px;
    }

    .study-list-links a {
      display: inline-flex;
      align-items: center;
      gap: 0.75rem;
      color: #fff;
      text-decoration: none;
      font-weight: 700;
      font-size: 1.05rem;
    }

    .study-list-links a i {
      color: rgba(255, 255, 255, 0.82);
    }

    .study-hero-side {
      display: grid;
      gap: 0.9rem;
      align-self: end;
    }

    .study-hero-stat {
      padding: 1rem 1.05rem;
      border-radius: 1rem;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.12);
      backdrop-filter: blur(4px);
    }

    .study-hero-stat-label {
      font-size: 0.74rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: rgba(255, 255, 255, 0.68);
      margin-bottom: 0.45rem;
    }

    .study-hero-stat-value {
      font-size: 1.65rem;
      font-weight: 800;
      line-height: 1.1;
    }

    .study-feature-list {
      display: grid;
      gap: 0.7rem;
    }

    .study-feature-card {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.8rem;
      padding: 0.9rem 1rem;
      border-radius: 1rem;
      background: rgba(255, 255, 255, 0.12);
      color: #fff;
      text-decoration: none;
    }

    .study-feature-card:hover {
      color: #fff;
      background: rgba(255, 255, 255, 0.16);
    }

    .study-feature-meta {
      display: grid;
      gap: 0.16rem;
    }

    .study-feature-meta small {
      color: rgba(255, 255, 255, 0.72);
      font-size: 0.76rem;
      font-weight: 600;
    }

    .study-summary-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 1rem;
      margin-bottom: 1.25rem;
    }

    .study-summary-card .metric-label i {
      width: 2rem;
      height: 2rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 0.8rem;
      background: rgba(37, 99, 235, 0.1);
      color: #1d4ed8;
      font-size: 1rem;
    }

    .study-summary-card:nth-child(2) .metric-label i {
      background: rgba(15, 118, 110, 0.12);
      color: #0f766e;
    }

    .study-summary-card:nth-child(3) .metric-label i {
      background: rgba(14, 165, 233, 0.12);
      color: #0284c7;
    }

    .study-summary-card:nth-child(4) .metric-label i {
      background: rgba(168, 85, 247, 0.12);
      color: #9333ea;
    }

    .study-link {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      font-weight: 700;
      color: #1d4ed8;
      text-decoration: none;
    }

    .study-link i {
      color: #0f766e;
    }

    .study-status-pill {
      display: inline-flex;
      align-items: center;
      padding: 0.32rem 0.7rem;
      border-radius: 999px;
      background: rgba(15, 118, 110, 0.1);
      color: #0f766e;
      font-size: 0.78rem;
      font-weight: 700;
      text-transform: capitalize;
    }

    @media (max-width: 991px) {
      .study-hero-layout {
        grid-template-columns: 1fr;
      }

      .study-summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 575px) {
      .study-summary-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
  <div class="study-hero">
    <div class="study-hero-layout">
      <div class="study-hero-copy">
        <div class="study-hero-kicker"><i class="mdi mdi-domain"></i> Sponsor Portfolio</div>
        <h2>Active studies assigned to your sponsor workspace.</h2>
        <p>Select a protocol to open enrollment and IP accountability status, review recent randomization activity, and
          monitor sponsor-facing oversight without touching blinded setup or operational controls.</p>

        {{-- <div class="study-list-links">
          @foreach ($studies->getCollection()->take(4) as $study)
            <a href="{{ route('sponsor.studies.show', $study) }}">
              <i class="mdi mdi-database"></i>
              <span>{{ $study->protocol_number }}</span>
            </a>
          @endforeach
        </div> --}}
      </div>

      <div class="study-hero-side">
        <div class="study-hero-stat">
          <div class="study-hero-stat-label">Live Protocols</div>
          <div class="study-hero-stat-value">{{ $summary['live_protocol_count'] }}</div>
        </div>
        <div class="study-hero-stat">
          <div class="study-hero-stat-label">Largest Subject Scope</div>
          <div class="study-hero-stat-value">{{ $summary['largest_subject_count'] }}</div>
        </div>
        <div class="study-feature-list">

        </div>
      </div>

      <div class="row">
        @foreach ($featuredStudies as $featuredStudy)
          <div class="col-md-4 mb-3">
            <a aahref="{{ route('sponsor.studies.show', $featuredStudy) }}" class="study-feature-card">
              <span class="study-feature-meta">
                <span>{{ $featuredStudy->protocol_number }}</span>
                <small>{{ $featuredStudy->subjects_count }} subjects · {{ $featuredStudy->sites_count }} sites</small>
              </span>
              <i class="mdi mdi-arrow-right-circle-outline"></i>
            </a>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <div class="study-summary-grid">
    <div class="panel study-summary-card">
      <div class="metric">
        <div class="metric-label d-flex justify-content-between"><span>Assigned Studies</span><i
            class="mdi mdi-flask-outline"></i></div>
        <div class="count">{{ $summary['study_count'] }}</div>
        <div class="metric-foot">Sponsor-visible protocols</div>
      </div>
    </div>
    <div class="panel study-summary-card">
      <div class="metric">
        <div class="metric-label d-flex justify-content-between"><span>Total Sites</span><i
            class="mdi mdi-hospital-building"></i></div>
        <div class="count">{{ $summary['site_count'] }}</div>
        <div class="metric-foot">All linked study sites</div>
      </div>
    </div>
    <div class="panel study-summary-card">
      <div class="metric">
        <div class="metric-label d-flex justify-content-between"><span>Active Sites</span><i
            class="mdi mdi-hospital-box-outline"></i></div>
        <div class="count">{{ $summary['active_site_count'] }}</div>
        <div class="metric-foot">Operational site coverage</div>
      </div>
    </div>
    <div class="panel study-summary-card">
      <div class="metric">
        <div class="metric-label d-flex justify-content-between"><span>Subjects</span><i
            class="mdi mdi-account-group-outline"></i></div>
        <div class="count">{{ $summary['subject_count'] }}</div>
        <div class="metric-foot">Screened subject scope</div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-title">Study List</div>
    <div class="table-responsive p-3">
      <table class="table table-bordered align-middle">
        <thead>
          <tr>
            <th>Protocol No</th>
            <th>Study Title</th>
            <th>Status</th>
            <th>Sites</th>
            <th>Subjects</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($studies as $study)
            <tr>
              <td>
                <a href="{{ route('sponsor.studies.show', $study) }}" class="study-link">
                  <i class="mdi mdi-arrow-top-right-thin-circle-outline"></i>
                  <span>{{ $study->protocol_number }}</span>
                </a>
              </td>
              <td>{{ $study->title }}</td>
              <td><span class="study-status-pill">{{ ucwords($study->status) }}</span></td>
              <td>{{ $study->sites_count }}</td>
              <td>{{ $study->subjects_count }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="sponsor-empty-state">
                <div class="sponsor-empty-state-inner">
                  <i class="mdi mdi-folder-search-outline"></i>
                  <strong>No assigned studies found</strong>
                  <span>Study records will appear here once sponsor access is linked to a study in EDC.</span>
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="sponsor-pagination-wrap">{{ $studies->links('pagination::bootstrap-5') }}</div>
  </div>
@endsection
