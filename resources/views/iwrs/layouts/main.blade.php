<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <title>@yield('title', 'IWRS') | {{ config('app.name') }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="shortcut icon" href="{{ storage_url('backend/assets/images/favicon.ico') }}" />
  <link href="{{ storage_url('backend/assets/libs/choices.js/public/assets/styles/choices.min.css') }}" rel="stylesheet"
    type="text/css" />
  <link href="{{ storage_url('backend/assets/libs/datatables.net-bs4/css/dataTables.bootstrap4.min.css') }}"
    rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/assets/libs/datatables.net-responsive-bs4/css/responsive.bootstrap4.min.css') }}"
    rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/assets/css/bootstrap.min.css') }}" id="bootstrap-style" rel="stylesheet"
    type="text/css" />
  <link href="{{ storage_url('backend/assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/assets/css/app.min.css') }}" id="app-style" rel="stylesheet" type="text/css" />
  <script src="{{ storage_url('backend/assets/libs/jquery/jquery.min.js') }}"></script>
  <style>
    :root {
      --admin-ink: #1f2937;
      --admin-slate: #334155;
      --admin-border: #d8e1ec;
      --admin-primary: #0f6cbd;
      --admin-primary-deep: #114a8b;
      --admin-accent: #14b8a6;
      --admin-shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
    }

    body[data-topbar="dark"] {
      background:
        radial-gradient(circle at top left, rgba(20, 184, 166, 0.08), transparent 28%),
        radial-gradient(circle at top right, rgba(15, 108, 189, 0.1), transparent 26%),
        linear-gradient(180deg, #edf4fb 0%, #f7fbff 100%);
      color: var(--admin-ink);
    }

    #page-topbar {
      background: linear-gradient(135deg, #18212d 0%, #243647 52%, #163f5f 100%);
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    #page-topbar .navbar-header {
      min-height: 69px;
      max-width: 100%;
      padding: 0 1.5rem;
      gap: 1rem;
    }

    .navbar-brand-box {
      display: flex;
      align-items: center;
      width: auto;
      min-width: 0;
      padding: 0;
      background: transparent !important;
      box-shadow: none;
    }

    .navbar-brand-box .logo {
      align-items: center;
      gap: 0.8rem;
      height: auto;
      padding: 0;
      background: transparent !important;
      color: #fff;
    }

    .logo-txt {
      color: #fff;
      font-weight: 700;
      letter-spacing: 0.01em;
    }

    #page-header-user-dropdown {
      display: inline-flex;
      align-items: center;
      gap: 0.6rem;
      padding: 0.45rem 0.7rem;
      border: 0 !important;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.08) !important;
      box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.08);
      color: #fff;
    }

    .header-profile-user {
      width: 42px;
      height: 42px;
      object-fit: cover;
      border: 1px solid rgba(255, 255, 255, 0.18);
    }

    .header-user-meta {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      line-height: 1.1;
    }

    .header-user-name {
      color: rgba(255, 255, 255, 0.95);
      font-weight: 700;
      white-space: nowrap;
    }

    .header-role-badge {
      margin-top: 0.12rem;
      color: rgba(255, 255, 255, 0.62);
      font-size: 0.66rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .topnav {
      background: rgba(255, 255, 255, 0.82);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid rgba(148, 163, 184, 0.2);
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
    }

    .topnav .navbar-nav .nav-link {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      margin: 0.55rem 0.2rem;
      padding: 0.72rem 1rem !important;
      border-radius: 999px;
      font-weight: 700;
      color: var(--admin-slate) !important;
    }

    .topnav .navbar-nav .nav-link:hover,
    .topnav .navbar-nav .nav-link.active,
    .topnav .navbar-nav .show>.nav-link {
      color: var(--admin-primary-deep) !important;
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.12), rgba(20, 184, 166, 0.12));
      box-shadow: inset 0 0 0 1px rgba(15, 108, 189, 0.12);
    }

    .topnav .dropdown-menu {
      margin-top: 0.3rem;
      padding: 0.5rem;
      border-radius: 1rem;
      border: 1px solid rgba(148, 163, 184, 0.2);
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 22px 44px rgba(15, 23, 42, 0.12);
    }

    .topnav .dropdown-item {
      border-radius: 0.8rem;
      padding: 0.68rem 0.9rem;
      font-weight: 600;
      color: var(--admin-slate);
    }

    .topnav .dropdown-item:hover,
    .topnav .dropdown-item.active {
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.1), rgba(20, 184, 166, 0.1));
      color: var(--admin-primary-deep);
    }

    .page-content {
      padding-top: calc(70px + 1.2rem);
    }

    .page-title-box {
      padding: 1rem 1.25rem;
      border: 1px solid rgba(148, 163, 184, 0.16);
      border-radius: 1rem;
      background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(8px);
      box-shadow: 0 10px 25px rgba(15, 23, 42, 0.04);
    }

    .breadcrumb-item a,
    .page-title-box .breadcrumb-item {
      color: #4f6480;
      font-weight: 600;
    }

    .page-title-box .breadcrumb-item.active {
      color: var(--admin-primary-deep);
    }

    .card {
      border: 1px solid rgba(148, 163, 184, 0.16);
      border-radius: 1rem;
      background: rgba(255, 255, 255, 0.88);
      box-shadow: var(--admin-shadow);
    }

    .card {
      overflow: hidden;
    }

    .card-header {
      padding: 1rem 1.25rem;
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%) !important;
      color: #fff;
      border-bottom: 0 !important;
    }

    .card-header .card-title {
      color: #fff;
      font-weight: 700;
    }

    .card-header p,
    .card-header .text-muted,
    .card-header .badge.bg-primary-subtle {
      color: rgba(255, 255, 255, 0.76) !important;
    }

    .card-header .badge.bg-primary-subtle {
      background: rgba(255, 255, 255, 0.12) !important;
      border: 1px solid rgba(255, 255, 255, 0.14);
    }

    .btn-admin-soft {
      border-radius: 999px;
      padding-inline: 1rem;
      font-weight: 700;
    }

    .hide-this {
      display: none;
    }
  </style>
  @stack('styles')
</head>

<body data-layout="horizontal" data-layout-size="boxed" data-layout-mode="light" data-topbar="dark"
  data-sidebar="light">
  <div id="layout-wrapper">
    <header id="page-topbar">
      <div class="navbar-header">
        <div class="d-flex">
          <div class="navbar-brand-box">
            <a href="{{ admin_url('dashboard') }}" class="logo">
              <span class="logo-sm">
                <img src="{{ storage_url('backend/assets/images/logo-sm.svg') }}" alt="{{ config('app.name') }}"
                  height="24" />
              </span>
              <span class="logo-lg">
                <img src="{{ storage_url('backend/assets/images/logo-sm.svg') }}" alt="{{ config('app.name') }}"
                  height="24" />
                <span class="logo-txt">{{ config('app.name') }}</span>
              </span>
            </a>
          </div>
          <button type="button" class="btn btn-sm px-3 font-size-16 d-lg-none header-item waves-effect waves-light"
            data-bs-toggle="collapse" data-bs-target="#topnav-menu-content">
            <i class="fa fa-fw fa-bars"></i>
          </button>
        </div>

        <div class="d-flex ms-auto">
          <div class="dropdown d-inline-block">
            <button type="button" class="btn header-item bg-soft-light border-start border-end"
              id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <img class="rounded-circle header-profile-user"
                src="{{ userIcon(Auth::user()->profile_picture ?? null) }}" alt="Header Avatar" />
              <span class="d-none d-xl-flex header-user-meta">
                <span class="header-user-name">{{ Auth::user()->name ?? 'User' }}</span>
                <span class="header-role-badge">{{ unslugify(Auth::user()->role ?? 'user') }}</span>
              </span>
              <i class="mdi mdi-chevron-down d-none d-xl-inline-block"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
              <a class="dropdown-item" href="{{ admin_url('profile') }}">
                <i class="mdi mdi-face-man-profile font-size-16 align-middle me-1"></i>
                Profile
              </a>
              @if (Auth::user()?->isSuperAdmin())
                <a class="dropdown-item" href="{{ admin_url('settings/sponsor-portal') }}">
                  <i class="mdi mdi-cog-outline font-size-16 align-middle me-1"></i>
                  Settings
                </a>
              @endif
              <div class="dropdown-divider"></div>
              <a class="dropdown-item" href="{{ url('logout') }}">
                <i class="mdi mdi-logout font-size-16 align-middle me-1"></i>
                Logout
              </a>
            </div>
          </div>
        </div>
      </div>
    </header>

    <div class="topnav">
      <div class="container">
        <nav class="navbar navbar-light navbar-expand-lg topnav-menu">
          <div class="collapse navbar-collapse" id="topnav-menu-content">
            <ul class="navbar-nav">
              @if (iwrs_can('dashboard.view'))
                <li class="nav-item">
                  <a class="nav-link {{ request()->is(admin_prefix() . '/dashboard') || request()->is(admin_prefix() . '/dashboard/*') || request()->is(admin_prefix()) ? 'active' : '' }}"
                    href="{{ admin_url('dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
                </li>
              @endif
              @if (iwrs_can_any(['randomization.view', 'study_setup.view']))
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle {{ request()->is(admin_prefix() . '/randomization') || request()->is(admin_prefix() . '/study-settings') || request()->is(admin_prefix() . '/schemes') || request()->is(admin_prefix() . '/randomization-design') || request()->is(admin_prefix() . '/strata-blocks') || request()->is(admin_prefix() . '/treatment-arms') ? 'active' : '' }}"
                    href="#" id="setupMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="mdi mdi-tune-variant"></i> Study Setup
                  </a>
                  <div class="dropdown-menu" aria-labelledby="setupMenu">
                    @if (iwrs_can('study_setup.view'))
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/study-settings') ? 'active' : '' }}"
                        href="{{ admin_url('study-settings') }}">Study Settings</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/schemes') ? 'active' : '' }}"
                        href="{{ admin_url('schemes') }}">Schemes</a>
                    @endif
                    @if (iwrs_can('randomization.view'))
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/randomization') || request()->is(admin_prefix() . '/randomization-design') ? 'active' : '' }}"
                        href="{{ admin_url('randomization-design') }}">Randomization Design</a>
                    @endif
                    @if (iwrs_can('study_setup.view'))
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/strata-blocks') ? 'active' : '' }}"
                        href="{{ admin_url('strata-blocks') }}">Strata & Blocks</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/treatment-arms') ? 'active' : '' }}"
                        href="{{ admin_url('treatment-arms') }}">Treatment Arms</a>
                    @endif
                  </div>
                </li>
              @endif
              @if (iwrs_can_any(['supply.view', 'shipments.view']))
                <li class="nav-item dropdown hide-this">
                  <a class="nav-link dropdown-toggle {{ request()->is(admin_prefix() . '/drug-supply') || request()->is(admin_prefix() . '/drug-supply/*') || request()->is(admin_prefix() . '/shipments') || request()->is(admin_prefix() . '/shipments/*') ? 'active' : '' }}"
                    href="#" id="supplyMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="mdi mdi-package-variant-closed"></i> Supply Management
                  </a>
                  <div class="dropdown-menu" aria-labelledby="supplyMenu">
                    @if (iwrs_can('supply.view'))
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/drug-supply') ? 'active' : '' }}"
                        href="{{ admin_url('drug-supply') }}">Supply Overview</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/drug-supply/kits-inventory') ? 'active' : '' }}"
                        href="{{ admin_url('drug-supply/kits-inventory') }}">Kits & Inventory</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/drug-supply/dispensing') ? 'active' : '' }}"
                        href="{{ admin_url('drug-supply/dispensing') }}">Dispensing</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/drug-supply/returns-replacements') ? 'active' : '' }}"
                        href="{{ admin_url('drug-supply/returns-replacements') }}">Returns & Replacements</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/drug-supply/reconciliation') ? 'active' : '' }}"
                        href="{{ admin_url('drug-supply/reconciliation') }}">Reconciliation</a>
                    @endif
                    @if (iwrs_can('shipments.view'))
                      <div class="dropdown-divider"></div>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/shipments') ? 'active' : '' }}"
                        href="{{ admin_url('shipments') }}">Shipments Overview</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/shipments/lifecycle') ? 'active' : '' }}"
                        href="{{ admin_url('shipments/lifecycle') }}">Shipment Lifecycle</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/shipments/resupply') ? 'active' : '' }}"
                        href="{{ admin_url('shipments/resupply') }}">Resupply Management</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/shipments/threshold-watch') ? 'active' : '' }}"
                        href="{{ admin_url('shipments/threshold-watch') }}">Threshold Watch</a>
                    @endif
                  </div>
                </li>
              @endif
              @if (iwrs_can('unblinding.view'))
                <li class="nav-item">
                  <a class="nav-link {{ request()->is(admin_prefix() . '/unblinding') ? 'active' : '' }}"
                    href="{{ admin_url('unblinding') }}">
                    <i class="mdi mdi-alert-decagram-outline"></i> Emergency Unblinding
                  </a>
                </li>
              @endif
              @if (iwrs_can_any(['audit.view', 'notifications.view']))
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle {{ request()->is(admin_prefix() . '/audit-trail') || request()->is(admin_prefix() . '/notifications') || request()->is(admin_prefix() . '/notifications/*') ? 'active' : '' }}"
                    href="#" id="oversightMenu" role="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <i class="mdi mdi-shield-check-outline"></i> Oversight
                  </a>
                  <div class="dropdown-menu" aria-labelledby="oversightMenu">
                    @if (iwrs_can('audit.view'))
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/audit-trail') ? 'active' : '' }}"
                        href="{{ admin_url('audit-trail') }}">Audit Trail</a>
                    @endif
                    @if (iwrs_can('notifications.view'))
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/notifications') ? 'active' : '' }}"
                        href="{{ admin_url('notifications') }}">Notifications Overview</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/notifications/outbox') ? 'active' : '' }}"
                        href="{{ admin_url('notifications/outbox') }}">Outbox Queue</a>
                      <a class="dropdown-item {{ request()->is(admin_prefix() . '/notifications/alerts') ? 'active' : '' }}"
                        href="{{ admin_url('notifications/alerts') }}">Exception Alerts</a>
                    @endif
                  </div>
                </li>
              @endif
              @if (iwrs_can('api_logs.view'))
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle {{ request()->is(admin_prefix() . '/api-logs') ? 'active' : '' }}"
                    href="#" id="integrationMenu" role="button" data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <i class="mdi mdi-api"></i> Integrations
                  </a>
                  <div class="dropdown-menu" aria-labelledby="integrationMenu">
                    <a class="dropdown-item {{ request()->is(admin_prefix() . '/api-logs') ? 'active' : '' }}"
                      href="{{ admin_url('api-logs') }}">EDC API Logs</a>
                  </div>
                </li>
              @endif
              @if (iwrs_can('access_control.manage'))
                <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle {{ request()->is(admin_prefix() . '/access/*') ? 'active' : '' }}"
                    href="#" id="accessMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="mdi mdi-account-key-outline"></i> Access Control
                  </a>
                  <div class="dropdown-menu" aria-labelledby="accessMenu">
                    <a class="dropdown-item {{ request()->is(admin_prefix() . '/access/users*') ? 'active' : '' }}"
                      href="{{ admin_url('access/users') }}">User Permissions</a>
                    <a class="dropdown-item {{ request()->is(admin_prefix() . '/access/roles*') ? 'active' : '' }}"
                      href="{{ admin_url('access/roles') }}">Role Defaults</a>
                  </div>
                </li>
              @endif
            </ul>
          </div>
        </nav>
      </div>
    </div>

    <div class="main-content">
      <div class="page-content">
        <div class="container-fluid">
          @yield('main-section')
        </div>
      </div>

      <footer class="footer">
        <div class="container-fluid">
          <div class="row">
            <div class="col-sm-6">
              <script>
                document.write(new Date().getFullYear());
              </script> &copy; {{ config('app.name') }}
            </div>
            <div class="col-sm-6">
              <div class="text-sm-end d-none d-sm-block">Innayat CRO</div>
            </div>
          </div>
        </div>
      </footer>
    </div>
  </div>

  <script src="{{ storage_url('backend/assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/metismenu/metisMenu.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/simplebar/simplebar.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/node-waves/waves.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/feather-icons/feather.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/pace-js/pace.min.js') }}"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="{{ storage_url('backend/assets/libs/datatables.net/js/jquery.dataTables.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/datatables.net-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
  <script src="{{ storage_url('backend/assets/libs/datatables.net-responsive/js/dataTables.responsive.min.js') }}">
  </script>
  <script src="{{ storage_url('backend/assets/libs/datatables.net-responsive-bs4/js/responsive.bootstrap4.min.js') }}">
  </script>
  <script src="{{ storage_url('backend/assets/js/app.js') }}"></script>
  @include('shared.table-serial-script')
  @stack('scripts')
</body>

</html>
