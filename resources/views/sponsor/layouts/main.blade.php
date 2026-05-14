<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Sponsor Dashboard') | {{ config('app.name') }}</title>
  <link href="{{ storage_url('backend/assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
  <style>
    body {
      background:
        radial-gradient(circle at top left, rgba(20, 184, 166, 0.08), transparent 20%),
        linear-gradient(180deg, #eef4fb 0%, #f7fbff 100%);
      color: #243244;
    }

    .sponsor-shell {
      min-height: 100vh;
      display: flex;
    }

    .sponsor-shell.compact {
      display: block;
    }

    .sponsor-sidebar {
      width: 240px;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.12), transparent 28%),
        linear-gradient(180deg, #d9e7f4 0%, #d1e0ef 100%);
      padding: 30px 20px;
      border-right: 1px solid rgba(70, 94, 121, 0.08);
      box-shadow: inset -1px 0 0 rgba(255, 255, 255, 0.24);
    }

    .sponsor-main {
      flex: 1;
      min-width: 0;
    }

    .brand-mark {
      font-size: 1.3rem;
      font-weight: 800;
      color: #1d4f7d;
      margin-bottom: 14px;
      display: inline-flex;
      align-items: center;
      gap: 0.8rem;
      text-decoration: none;
    }

    .brand-mark-icon {
      width: 48px;
      height: 48px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 16px;
      background: linear-gradient(135deg, #1c4f7b, #157a79);
      color: #fff;
      box-shadow: 0 14px 28px rgba(35, 62, 90, 0.16);
      font-size: 1.35rem;
      flex-shrink: 0;
    }

    .sidebar-tagline {
      margin-bottom: 1.6rem;
      padding-left: 0.2rem;
      color: #617488;
      font-size: 0.86rem;
      font-weight: 600;
    }

    .sponsor-nav {
      display: grid;
      gap: 0.22rem;
    }

    .nav-link-sponsor,
    .nav-sub-link-sponsor {
      display: flex;
      align-items: center;
      gap: 0.8rem;
      color: #203245;
      text-decoration: none;
      padding: 0.56rem 0.9rem;
      font-weight: 700;
      border-radius: 1rem;
      transition: all 0.18s ease;
    }

    .nav-sub-link-sponsor {
      font-weight: 600;
      color: #425669;
      padding-left: 1.05rem;
    }

    .nav-link-sponsor.active,
    .nav-sub-link-sponsor.active {
      color: #123d67;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.72), rgba(245, 251, 255, 0.9));
      box-shadow: 0 10px 20px rgba(35, 62, 90, 0.08);
    }

    .nav-link-sponsor:hover,
    .nav-sub-link-sponsor:hover {
      color: #123d67;
      background: rgba(255, 255, 255, 0.42);
    }

    .nav-link-icon {
      width: 20px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: #55708a;
      font-size: 1.05rem;
      flex-shrink: 0;
    }

    .reports-toggle {
      display: inline-flex;
      align-items: center;
      gap: 0.8rem;
      width: 100%;
      border: 0;
      text-align: left;
      padding: 0.56rem 0.9rem;
      border-radius: 1rem;
      background: transparent;
      color: #203245;
      font-weight: 700;
      transition: all 0.18s ease;
    }

    .reports-toggle:hover,
    .reports-toggle.open {
      color: #123d67;
      background: rgba(255, 255, 255, 0.42);
    }

    .reports-toggle-label {
      flex: 1;
    }

    .reports-toggle-arrow {
      color: #607286;
      transition: transform 0.18s ease;
    }

    .reports-toggle.open .reports-toggle-arrow {
      transform: rotate(180deg);
    }

    .reports-group-shell {
      padding: 0.04rem 0;
    }

    .reports-group {
      display: none;
      gap: 0;
      padding: 0.4rem 0;
      background: #fff;
      border-radius: 1rem;
      box-shadow: 0 10px 24px rgba(40, 55, 110, 0.18);
      overflow: hidden;
      max-height: 0;
      transition: max-height 0.2s ease;
      width: 100%;
    }

    .reports-group.open {
      display: grid;
      max-height: 880px;
    }

    .reports-group .nav-sub-link-sponsor.active {
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.1), rgba(20, 184, 166, 0.1));
      color: #123d67;
      font-weight: 700;
      box-shadow: none;
    }

    .reports-group .nav-sub-link-sponsor:hover {
      background: rgba(15, 108, 189, 0.06);
      color: #123d67;
    }

    .sidebar-divider {
      margin-top: auto;
      border-top: 1px solid rgba(70, 94, 121, 0.12);
      padding-top: 0.62rem;
    }

    .logout-link {
      color: #8f2f2f;
    }

    .logout-link .nav-link-icon {
      color: #b24b4b;
    }

    .topbar {
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.12), transparent 24%),
        linear-gradient(135deg, rgba(255, 255, 255, 0.98), rgba(244, 249, 255, 0.95));
      padding: 1.15rem 1.6rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid #dbe3ee;
      box-shadow: 0 12px 26px rgba(35, 62, 90, 0.05);
      gap: 1rem;
      flex-wrap: wrap;
    }

    .topbar-study {
      display: flex;
      flex-direction: column;
      gap: 0.18rem;
      min-width: 0;
    }

    .topbar-study-label {
      color: #6d8096;
      font-size: 0.76rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .topbar-study-value {
      color: #243244;
      font-size: 1.15rem;
      font-weight: 800;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: min(58vw, 720px);
    }

    .topbar-user {
      display: flex;
      align-items: center;
      gap: 0.9rem;
      text-decoration: none;
      color: #243244;
      min-width: 0;
    }

    .topbar-user:hover {
      color: #0d3b66;
    }

    .topbar-avatar {
      width: 46px;
      height: 46px;
      border-radius: 16px;
      object-fit: cover;
      border: 2px solid rgba(35, 92, 135, 0.12);
      box-shadow: 0 10px 22px rgba(35, 62, 90, 0.12);
    }

    .topbar-user-name {
      font-size: 1.05rem;
      font-weight: 800;
      color: #243244;
      line-height: 1.1;
      margin-bottom: 0.18rem;
    }

    .topbar-user-role {
      color: #617488;
      font-size: 0.88rem;
      font-weight: 600;
    }

    .content-wrap {
      padding: 1rem 1.1rem 1.1rem;
    }

    .panel {
      background: rgba(255, 255, 255, 0.96);
      border-radius: 1.2rem;
      box-shadow: 0 16px 34px rgba(34, 62, 90, 0.08);
      border: 1px solid #dce5f0;
      overflow: hidden;
    }

    .panel-title {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      padding: 1rem 1.2rem;
      font-size: 1.08rem;
      font-weight: 700;
      letter-spacing: 0.01em;
    }

    .metric {
      position: relative;
      padding: 1.25rem;
      min-height: 150px;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(246, 250, 255, 0.96));
    }

    .metric::before {
      content: "";
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, #1c4f7b, #157a79);
    }

    .metric .count {
      font-size: 2.25rem;
      font-weight: 800;
      color: #0d3b66;
      line-height: 1;
    }

    .metric-label {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.35rem 0.68rem;
      border-radius: 999px;
      background: #edf5ff;
      color: #24537a;
      font-size: 0.78rem;
      font-weight: 700;
      margin-bottom: 1rem;
    }

    .metric-foot {
      margin-top: 0.65rem;
      color: #6a7d92;
      font-size: 0.82rem;
      font-weight: 600;
    }

    .breadcrumb-bar {
      margin-bottom: 14px;
      display: flex;
      justify-content: flex-start;
    }

    .page-title-box {
      padding: 0.3rem 1.3rem;
      border: 1px solid rgba(207, 222, 238, 0.9);
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(8px);
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.04);
      display: flex;
      width: 100%;
      max-width: 100%;
    }

    .breadcrumb {
      margin-bottom: 0;
      gap: 0.18rem;
      flex-wrap: wrap;
    }

    .breadcrumb-item,
    .breadcrumb-item a {
      color: #4f6480;
      text-decoration: none;
      font-weight: 500;
      font-size: 0.72rem;
      line-height: 1;
    }

    .breadcrumb-item.active {
      color: #114a8b;
      font-weight: 700;
    }

    .breadcrumb-item + .breadcrumb-item::before {
      padding-right: 0.55rem;
      padding-left: 0.15rem;
      color: #7f93aa;
      font-weight: 700;
    }

    .panel .table {
      margin-bottom: 0;
    }

    .panel .table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.79rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
      padding-top: 0.85rem;
      padding-bottom: 0.85rem;
      white-space: nowrap;
    }

    .panel .table tbody td {
      vertical-align: middle;
      padding-top: 0.85rem;
      padding-bottom: 0.85rem;
    }

    .panel .table tbody tr:hover {
      background: rgba(13, 59, 102, 0.03);
    }

    .panel .btn {
      border-radius: 999px;
      font-weight: 700;
      padding-inline: 1rem;
    }

    .panel .btn-primary {
      border-color: transparent;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      box-shadow: 0 10px 20px rgba(95, 93, 231, 0.22);
    }

    .panel .btn-light {
      background: linear-gradient(180deg, #ffffff 0%, #f4f8fc 100%);
      border-color: #d9e4ef;
      color: #43586e;
    }

    .sponsor-empty-state {
      padding: 1.3rem 1rem !important;
      text-align: center;
      background: linear-gradient(180deg, #fbfdff 0%, #f4f8fc 100%);
    }

    .sponsor-empty-state-inner {
      display: inline-flex;
      flex-direction: column;
      align-items: center;
      gap: 0.45rem;
      color: #6a7d92;
    }

    .sponsor-empty-state-inner i {
      width: 2.6rem;
      height: 2.6rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 999px;
      background: #eaf2fa;
      color: #40607d;
      font-size: 1.15rem;
    }

    .sponsor-pagination-wrap {
      padding: 1rem 1.1rem 1.05rem;
      border-top: 1px solid #e4ecf4;
      background: linear-gradient(180deg, rgba(249, 252, 255, 0.92), rgba(244, 248, 252, 0.96));
    }

    .sponsor-pagination-wrap .pagination {
      gap: 0.35rem;
      margin-bottom: 0;
      flex-wrap: wrap;
    }

    .sponsor-pagination-wrap .page-item .page-link {
      border-radius: 999px;
      border: 1px solid #d8e3ef;
      color: #36506a;
      min-width: 2.35rem;
      height: 2.35rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0 0.78rem;
      background: linear-gradient(180deg, #ffffff 0%, #f6f9fc 100%);
      box-shadow: 0 8px 16px rgba(15, 23, 42, 0.04);
    }

    .sponsor-pagination-wrap .page-item.active .page-link {
      border-color: transparent;
      color: #fff;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      box-shadow: 0 10px 20px rgba(95, 93, 231, 0.22);
    }

    @media (max-width: 991px) {
      .sponsor-shell {
        display: block;
      }

      .sponsor-sidebar {
        width: 100%;
      }

      .content-wrap {
        padding: 0.85rem;
      }
    }
  </style>
  @stack('styles')
</head>

<body>
  @php($currentStudy = $study ?? null)
  @php($isStudyContext = request()->routeIs('sponsor.studies.*') || request()->routeIs('sponsor.report') || request()->routeIs('sponsor.report.download') || request()->routeIs('sponsor.reports') || request()->routeIs('sponsor.visit-schedule') || request()->routeIs('sponsor.audit') || request()->routeIs('sponsor.dcf') || request()->routeIs('sponsor.help'))
  @php($sponsorSettings = iwrs_sponsor_settings())
  @php($sponsorLogoUrl = iwrs_sponsor_logo_url())
  @php($reportRoutes = [
    'screening-report' => 'Screening Report',
    'randomization-report' => 'Randomization Report',
    'screen-failure-report' => 'Screen Failure Report',
    'end-of-treatment-report' => 'End of Treatment Report',
    'end-of-study-report' => 'End of Study Report',
    'ip-dispensing-report' => 'IP Dispensing Report',
    'ip-transfer-return-report' => 'IP Transfer/Return Report',
    'ip-shipment-report' => 'IP Shipment Report',
    'ip-acknowledgment-report' => 'IP Acknowledgment Report',
    'kit-request-report' => 'Kit Request Report',
    'follow-up-visits-report' => 'Follow Up Visits Report',
    'ip-transfer-report' => 'IP Transfer Report',
    'ip-return-report' => 'IP Return Report',
    'kit-re-dispensing-report' => 'Kit Re-dispensing Report',
    'damaged-expired-kit-report' => 'Damaged/Expired Kit Report',
    'kit-status-report' => 'Kit Status Report',
  ])
  @php($reportsOpen = request()->routeIs('sponsor.report') || request()->routeIs('sponsor.reports'))
  <div class="sponsor-shell">
    <aside class="sponsor-sidebar">
      <a href="{{ sponsor_url('dashboard') }}" class="brand-mark">
        @if ($sponsorLogoUrl)
          <img src="{{ $sponsorLogoUrl }}" alt="{{ $sponsorSettings['brand_name'] }}" style="max-height: 42px; width: auto;">
        @else
          <span class="brand-mark-icon"><i class="mdi mdi-flask-outline"></i></span>
          <span>{{ $sponsorSettings['brand_name'] }}</span>
        @endif
      </a>
      <div class="sidebar-tagline">{{ $sponsorSettings['portal_label'] }}</div>

      <nav class="sponsor-nav">
        <a class="nav-link-sponsor {{ request()->routeIs('sponsor.dashboard') ? 'active' : '' }}" href="{{ sponsor_url('dashboard') }}">
          <span class="nav-link-icon"><i class="mdi mdi-home"></i></span>
          <span>Home</span>
        </a>

        @if ($currentStudy && $isStudyContext)
          <a class="nav-link-sponsor {{ request()->routeIs('sponsor.studies.show') || request()->routeIs('sponsor.studies.activity') || request()->routeIs('sponsor.studies.supply') || request()->routeIs('sponsor.studies.oversight') ? 'active' : '' }}" href="{{ route('sponsor.studies.show', $currentStudy) }}">
            <span class="nav-link-icon"><i class="mdi mdi-view-dashboard-outline"></i></span>
            <span>Study Workspace</span>
          </a>

          <button type="button" class="reports-toggle {{ $reportsOpen ? 'open' : '' }}" id="sponsorReportsToggle" aria-expanded="{{ $reportsOpen ? 'true' : 'false' }}">
            <span class="nav-link-icon"><i class="mdi mdi-file-document-outline"></i></span>
            <span class="reports-toggle-label">Reports</span>
            <span class="reports-toggle-arrow"><i class="mdi mdi-chevron-down"></i></span>
          </button>
          <div class="reports-group-shell">
            <div class="reports-group {{ $reportsOpen ? 'open' : '' }}" id="sponsorReportsGroup">
              <a class="nav-sub-link-sponsor {{ request()->routeIs('sponsor.reports') ? 'active' : '' }}" href="{{ route('sponsor.reports', $currentStudy) }}">
                <span>Reports Home</span>
              </a>
              @foreach ($reportRoutes as $slug => $label)
                <a class="nav-sub-link-sponsor {{ request()->routeIs('sponsor.report') && request()->route('report') === $slug ? 'active' : '' }}" href="{{ route('sponsor.report', [$currentStudy, $slug]) }}">
                  <span>{{ $label }}</span>
                </a>
              @endforeach
            </div>
          </div>

          <a class="nav-link-sponsor {{ request()->routeIs('sponsor.visit-schedule') ? 'active' : '' }}" href="{{ route('sponsor.visit-schedule', $currentStudy) }}">
            <span class="nav-link-icon"><i class="mdi mdi-briefcase-outline"></i></span>
            <span>Visit Schedule</span>
          </a>

          <a class="nav-link-sponsor {{ request()->routeIs('sponsor.audit') ? 'active' : '' }}" href="{{ route('sponsor.audit', $currentStudy) }}">
            <span class="nav-link-icon"><i class="mdi mdi-camera-outline"></i></span>
            <span>Audit Trail</span>
          </a>

          <a class="nav-link-sponsor {{ request()->routeIs('sponsor.dcf') ? 'active' : '' }}" href="{{ route('sponsor.dcf', $currentStudy) }}">
            <span class="nav-link-icon"><i class="mdi mdi-file-document-multiple-outline"></i></span>
            <span>Data Correction Form (DCF)</span>
          </a>

          <a class="nav-link-sponsor {{ request()->routeIs('sponsor.help') ? 'active' : '' }}" href="{{ route('sponsor.help', $currentStudy) }}">
            <span class="nav-link-icon"><i class="mdi mdi-help-circle-outline"></i></span>
            <span>Help</span>
          </a>
        @endif

        <div class="sidebar-divider">
          <a class="nav-link-sponsor {{ request()->routeIs('sponsor.profile') ? 'active' : '' }}" href="{{ sponsor_url('profile') }}">
            <span class="nav-link-icon"><i class="mdi mdi-account-circle-outline"></i></span>
            <span>Profile</span>
          </a>

          <a class="nav-link-sponsor logout-link" href="{{ url('logout') }}">
            <span class="nav-link-icon"><i class="mdi mdi-logout"></i></span>
            <span>Logout</span>
          </a>
        </div>
      </nav>
    </aside>

    <main class="sponsor-main">
      <div class="topbar">
        @if ($currentStudy && $isStudyContext)
          <div class="topbar-study">
            <div class="topbar-study-label">Selected Study</div>
            <div class="topbar-study-value">{{ $study->protocol_number.' - '.$study->title }}</div>
          </div>
        @else
          <div class="topbar-study">
            <div class="topbar-study-label">Sponsor Workspace</div>
            <div class="topbar-study-value">Assigned study oversight and reporting access</div>
          </div>
        @endif
        <a href="{{ sponsor_url('profile') }}" class="topbar-user">
          <img src="{{ userIcon(Auth::user()->profile_picture ?? null) }}" alt="{{ Auth::user()->name }}" class="topbar-avatar">
          <div>
            <div class="topbar-user-name">{{ Auth::user()->name }}</div>
            <div class="topbar-user-role">{{ Auth::user()->isSuperAdmin() ? 'Super Admin Sponsor View' : 'Sponsor Reporting Access' }}</div>
          </div>
        </a>
      </div>

      <div class="content-wrap">
        @if (session()->has('smsg'))
          <div class="alert alert-success">{{ session('smsg') }}</div>
        @endif
        @if (session()->has('emsg'))
          <div class="alert alert-danger">{{ session('emsg') }}</div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @hasSection('breadcrumb')
          <div class="breadcrumb-bar">
            <div class="page-title-box">
              <div class="page-title-right">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb m-0">
                    @yield('breadcrumb')
                  </ol>
                </nav>
              </div>
            </div>
          </div>
        @endif

        @yield('content')
      </div>
    </main>
  </div>
  <script>
    (function() {
      const toggle = document.getElementById('sponsorReportsToggle');
      const group = document.getElementById('sponsorReportsGroup');

      if (!toggle || !group) {
        return;
      }

      toggle.addEventListener('click', function() {
        const isOpen = group.classList.toggle('open');
        toggle.classList.toggle('open', isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
    })();
  </script>
  @include('components.part11-signature-modal')
  @include('shared.table-serial-script')
</body>

</html>
