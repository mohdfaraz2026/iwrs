@php
  $resolvedModule = trim((string) request()->segment(2), '/');
  $moduleAliases = (array) config('admin_permissions.route_module_aliases', []);
  if (array_key_exists($resolvedModule, $moduleAliases)) {
      $resolvedModule = $moduleAliases[$resolvedModule];
  }

  $currentPath = trim((string) request()->path(), '/');
  $currentFormType = isset($ft) ? trim((string) $ft) : null;
  $isEditPageByRoute = str_contains($currentPath, '/update/');
  $requiredFormAction =
      $currentFormType === null
          ? ($isEditPageByRoute
              ? 'edit'
              : 'add')
          : ($currentFormType === 'edit'
              ? 'edit'
              : 'add');

  $shouldCheckFormPermission =
      request()->segment(1) === admin_prefix() &&
      !empty($resolvedModule) &&
      $resolvedModule !== 'dashboard' &&
      $resolvedModule !== 'profile';

  $canManageCurrentForm = $shouldCheckFormPermission
      ? has_admin_permission($resolvedModule, $requiredFormAction)
      : true;

  $userManagementLinks = [];

  if (has_admin_permission('users', 'view')) {
      $userManagementLinks[] = ['label' => 'Users', 'url' => aurl('users')];
  }

  if (Auth::check() && Auth::user()->isSuperAdmin()) {
      $userManagementLinks[] = ['label' => 'Role Defaults', 'url' => admin_url('role-defaults')];
  }

  $clinicalDataLinks = [];
  foreach (
      [
          ['module' => 'studies', 'label' => 'Studies', 'url' => aurl('studies')],
          ['module' => 'sites', 'label' => 'Sites', 'url' => aurl('sites')],
          ['module' => 'site-directory', 'label' => 'Site Directory', 'url' => aurl('site-directory')],
          ['module' => 'subjects', 'label' => 'Subjects', 'url' => aurl('subjects')],
          ['module' => 'visits', 'label' => 'Visits', 'url' => aurl('visits')],
      ]
      as $item
  ) {
      if (has_admin_permission($item['module'], 'view')) {
          $clinicalDataLinks[] = ['label' => $item['label'], 'url' => $item['url']];
      }
  }

  $builderLinks = [];
  foreach (
      [
          ['module' => 'visit-templates', 'label' => 'Visit Templates', 'url' => aurl('visit-templates')],
          ['module' => 'form-templates', 'label' => 'Form Templates', 'url' => aurl('form-templates')],
      ]
      as $item
  ) {
      if (has_admin_permission($item['module'], 'view')) {
          $builderLinks[] = ['label' => $item['label'], 'url' => $item['url']];
      }
  }

  $headerRoleLabel = Auth::check() ? unslugify(Auth::user()->role ?? 'user') : 'User';
@endphp

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  @stack('title')
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta content="{{ config('app.name') }} Britannica Overseas Education" name="description" />
  <meta content="Themesbrand" name="author" />
  <!-- choices css -->
  <link href="{{ storage_url('backend/') }}/assets/libs/choices.js/public/assets/styles/choices.min.css" rel="stylesheet"
    type="text/css" />

  <!-- DataTables -->
  <link href="{{ storage_url('backend/') }}/assets/libs/datatables.net-bs4/css/dataTables.bootstrap4.min.css"
    rel="stylesheet" type="text/css" />
  <link href="{{ storage_url('backend/') }}/assets/libs/datatables.net-buttons-bs4/css/buttons.bootstrap4.min.css"
    rel="stylesheet" type="text/css" />

  <!-- Responsive datatable examples -->
  <link href="{{ storage_url('backend/') }}/assets/libs/datatables.net-responsive-bs4/css/responsive.bootstrap4.min.css"
    rel="stylesheet" type="text/css" />
  <!-- App favicon -->
  <link rel="shortcut icon" href="{{ storage_url('backend/') }}/assets/images/favicon.ico" />

  <!-- plugin css -->
  <link href="{{ storage_url('backend/') }}/assets/libs/admin-resources/jquery.vectormap/jquery-jvectormap-1.2.2.css"
    rel="stylesheet" type="text/css" />

  <!-- Bootstrap Css -->
  <link href="{{ storage_url('backend/') }}/assets/css/bootstrap.min.css" id="bootstrap-style" rel="stylesheet"
    type="text/css" />
  <!-- Icons Css -->
  <link href="{{ storage_url('backend/') }}/assets/css/icons.min.css" rel="stylesheet" type="text/css" />
  <!-- App Css-->
  <link href="{{ storage_url('backend/') }}/assets/css/app.min.css" id="app-style" rel="stylesheet" type="text/css" />

  <script src="https://cdn.jsdelivr.net/gh/f4r424hm3d/ckeditor@master/ckeditor.js"></script>

  <script src="{{ storage_url('backend/') }}/assets/libs/jquery/jquery.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  @if (!$canManageCurrentForm)
    <style>
      #tblCDiv,
      form#dataForm,
      form#editForm,
      .card:has(#tblCDiv),
      .card:has(form#dataForm),
      .card:has(form#editForm),
      .tglBtn {
        display: none !important;
      }
    </style>
  @endif
  <style>
    :root {
      --admin-ink: #1f2937;
      --admin-slate: #334155;
      --admin-border: #d8e1ec;
      --admin-soft: #eef4fb;
      --admin-soft-2: #f7fbff;
      --admin-primary: #0f6cbd;
      --admin-primary-deep: #114a8b;
      --admin-accent: #14b8a6;
      --admin-warm: #f59e0b;
      --admin-danger: #dc2626;
      --admin-surface: rgba(255, 255, 255, 0.9);
      --admin-shadow: 0 18px 50px rgba(15, 23, 42, 0.08);
    }

    body[data-topbar="dark"] {
      background:
        radial-gradient(circle at top left, rgba(20, 184, 166, 0.08), transparent 28%),
        radial-gradient(circle at top right, rgba(15, 108, 189, 0.1), transparent 26%),
        linear-gradient(180deg, #edf4fb 0%, #f7fbff 100%);
      color: var(--admin-ink);
    }

    .hide-this {
      display: none;
    }

    .f-rgt {
      float: right;
    }

    .btn-xs,
    .btn-group-xs>.btn {
      padding: 1px 5px;
      font-size: 0.8571rem;
      line-height: 1.5;
      border-radius: 3px;
    }

    .float-right {
      float: right;
    }

    .chr {
      margin-top: 3px;
      margin-bottom: 3px
    }

    .just {
      text-align: justify;
      text-justify: inter-word;
    }

    .setBtn {
      margin-top: 31px;
    }

    .card {
      border: 1px solid var(--admin-border) !important;
      border-radius: 1rem;
      box-shadow: var(--admin-shadow);
      overflow: hidden;
      background: rgba(255, 255, 255, 0.94);
    }

    .modal-content {
      border: 0;
      border-radius: 1.1rem;
      overflow: hidden;
      box-shadow: 0 28px 70px rgba(15, 23, 42, 0.22);
    }

    .modal-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .modal-header .modal-title {
      color: #fff;
      font-weight: 700;
    }

    .modal-header .btn-close {
      filter: invert(1) grayscale(1) brightness(200%);
      opacity: 0.85;
    }

    .modal-body,
    .modal-footer {
      background: rgba(255, 255, 255, 0.98);
    }

    .modal-footer {
      border-top: 1px solid #e3ebf3;
      padding: 0.95rem 1.25rem;
    }

    .legacy-filter-shell {
      padding: 1rem;
      border-radius: 1rem;
      background: linear-gradient(135deg, #f6fbff, #fcfdff);
      border: 1px solid #dbe6f1;
      margin-bottom: 1rem;
    }

    .legacy-filter-shell .form-label {
      font-size: 0.78rem;
      font-weight: 700;
      margin-bottom: 0.35rem;
      color: #526579;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .legacy-table {
      margin-bottom: 0;
    }

    .legacy-table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.79rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
      padding-top: 0.8rem;
      padding-bottom: 0.8rem;
    }

    .legacy-table tbody td {
      padding-top: 0.8rem;
      padding-bottom: 0.8rem;
      vertical-align: middle;
    }

    .legacy-table tbody tr:hover {
      background: rgba(15, 108, 189, 0.035);
    }

    .btn-admin-soft {
      border-radius: 999px;
      padding-inline: 1rem;
      font-weight: 700;
    }

    .select2-container {
      width: 100% !important;
    }

    .select2-container--default .select2-selection--multiple {
      min-height: 42px;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
      padding: 4px 6px;
      background: #fff;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice {
      background: #eef4ff;
      border: 1px solid #c7d8ff;
      color: #35506c;
      border-radius: 999px;
      padding: 2px 8px;
      margin-top: 4px;
      font-size: 0.875rem;
    }

    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
      color: #35506c;
      margin-right: 6px;
      border-right: 0;
    }

    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
      background-color: #4f5bd5;
    }

    .header-query-bell {
      position: relative;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .header-query-bell-count {
      position: absolute;
      top: -6px;
      right: -2px;
      min-width: 18px;
      height: 18px;
      padding: 0 5px;
      border-radius: 999px;
      background: #dc3545;
      color: #fff;
      font-size: 11px;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .query-notification-menu {
      width: 360px;
      padding: 0;
    }

    .query-notification-list {
      max-height: 420px;
      overflow-y: auto;
      overscroll-behavior: contain;
    }

    .query-notification-item {
      display: block;
      padding: 12px 14px;
      border-bottom: 1px solid #edf1f5;
      border-left: 4px solid transparent;
      text-decoration: none;
      color: #233140;
    }

    .query-notification-item:last-child {
      border-bottom: none;
    }

    .query-notification-item.unread {
      background: #f8fbff;
    }

    .query-notification-item.aging {
      border-left-color: #f59e0b;
    }

    .query-notification-item.critical {
      border-left-color: #dc2626;
    }

    .query-notification-title {
      font-size: 0.82rem;
      font-weight: 700;
      margin-bottom: 0.2rem;
    }

    .query-notification-level {
      display: inline-flex;
      align-items: center;
      padding: 0.18rem 0.45rem;
      border-radius: 999px;
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      margin-bottom: 0.45rem;
    }

    .query-notification-level.aging {
      background: #fff3cd;
      color: #8a6414;
    }

    .query-notification-level.critical {
      background: #fee2e2;
      color: #b91c1c;
    }

    .query-notification-message {
      font-size: 0.82rem;
      color: #607286;
      line-height: 1.4;
      white-space: normal;
    }

    .query-notification-meta {
      font-size: 0.74rem;
      color: #8a97a6;
      margin-top: 0.35rem;
    }

    .header-role-badge {
      display: block;
      margin-top: 0.12rem;
      color: rgba(255, 255, 255, 0.62);
      font-size: 0.66rem;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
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
      position: relative;
      overflow: hidden;
      display: flex;
      align-items: center;
      width: auto;
      min-width: 0;
      padding: 0;
      background: transparent !important;
      box-shadow: none;
    }

    .navbar-brand-box::before {
      display: none;
    }

    .navbar-brand-box .logo-lg,
    .navbar-brand-box .logo-sm {
      position: relative;
      z-index: 1;
    }

    .navbar-brand-box .logo {
      align-items: center;
      gap: 0.8rem;
      height: auto;
      padding: 0;
      background: transparent !important;
    }

    body[data-topbar="dark"] .navbar-brand-box .logo-dark {
      display: none !important;
    }

    body[data-topbar="dark"] .navbar-brand-box .logo-light {
      display: inline-flex !important;
    }

    body[data-topbar="light"] .navbar-brand-box .logo-dark {
      display: inline-flex !important;
    }

    body[data-topbar="light"] .navbar-brand-box .logo-light {
      display: none !important;
    }

    .navbar-brand-box .logo-lg {
      white-space: nowrap;
    }

    .logo-txt {
      font-weight: 700;
      letter-spacing: 0.01em;
    }

    #page-topbar .header-item {
      color: rgba(255, 255, 255, 0.92);
      transition: 0.22s ease;
    }

    #page-topbar .header-item:hover {
      background: rgba(255, 255, 255, 0.08);
      color: #fff;
    }

    #page-topbar .bg-soft-light {
      background: transparent !important;
      border-color: transparent !important;
    }

    .header-profile-user {
      border: 1px solid rgba(255, 255, 255, 0.18);
      box-shadow: none;
      display: block;
      width: 42px;
      height: 42px;
      padding: 0;
      object-fit: cover;
      background: transparent;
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
    }

    #page-header-user-dropdown:hover {
      background: rgba(255, 255, 255, 0.12) !important;
    }

    #page-topbar .navbar-header>.d-flex:first-child,
    #page-topbar .navbar-header>.d-flex:last-child {
      align-items: center;
    }

    #page-topbar .navbar-header>.d-flex:last-child {
      gap: 0.25rem;
      margin-left: auto;
    }

    .header-user-meta {
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      min-width: 0;
      line-height: 1.1;
    }

    .header-user-name {
      color: rgba(255, 255, 255, 0.95);
      font-weight: 700;
      white-space: nowrap;
    }

    .topnav {
      background: rgba(255, 255, 255, 0.82);
      backdrop-filter: blur(14px);
      border-bottom: 1px solid rgba(148, 163, 184, 0.2);
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
    }

    .topnav .navbar-nav .nav-link {
      position: relative;
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      margin: 0.55rem 0.2rem;
      padding: 0.72rem 1rem !important;
      border-radius: 999px;
      font-weight: 700;
      color: var(--admin-slate) !important;
      transition: all 0.2s ease;
    }

    .topnav .navbar-nav .nav-link:hover,
    .topnav .navbar-nav .nav-item.active>.nav-link,
    .topnav .navbar-nav .nav-link.active {
      color: var(--admin-primary-deep) !important;
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.12), rgba(20, 184, 166, 0.12));
      box-shadow: inset 0 0 0 1px rgba(15, 108, 189, 0.12);
    }

    .topnav .dropdown-menu {
      margin-top: 0.3rem;
      padding: 0.5rem;
      border-radius: 1rem;
      border: 1px solid rgba(148, 163, 184, 0.2);
      background: rgba(255, 255, 255, 0.96);
      box-shadow: 0 22px 44px rgba(15, 23, 42, 0.12);
    }

    .topnav .dropdown-item {
      border-radius: 0.8rem;
      padding: 0.7rem 0.95rem;
      font-weight: 600;
      color: var(--admin-slate);
      transition: 0.18s ease;
    }

    .topnav .dropdown-item:hover {
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.1), rgba(20, 184, 166, 0.1));
      color: var(--admin-primary-deep);
    }

    .topnav .arrow-down {
      border-color: currentColor transparent transparent !important;
      opacity: 0.7;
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

    @media (max-width: 991px) {
      #page-topbar .navbar-header {
        padding: 0 0.9rem;
      }

      .navbar-brand-box .logo-lg .logo-txt {
        font-size: 1.05rem;
      }

      #page-header-user-dropdown {
        padding: 0.42rem 0.6rem;
      }
    }
  </style>
</head>

<body data-layout="horizontal" data-layout-size="boxed" data-layout-mode="light" data-topbar="dark"
  data-sidebar="light">
  <!-- Begin page -->
  <div id="layout-wrapper">
    <header id="page-topbar">
      <div class="navbar-header">
        <div class="d-flex">
          <!-- LOGO -->
          <div class="navbar-brand-box">
            <a href="{{ admin_url() }}" class="logo logo-dark">
              <span class="logo-sm">
                <img src="{{ storage_url('backend/') }}/assets/images/logo-sm.svg" alt="{{ Config('app.name') }}"
                  height="24" />
              </span>
              <span class="logo-lg">
                <img src="{{ storage_url('backend/') }}/assets/images/logo-sm.svg" alt="{{ Config('app.name') }}"
                  height="24" />
                <span class="logo-txt">{{ config('app.name') }}</span>
              </span>
            </a>

            <a href="{{ admin_url() }}" class="logo logo-light">
              <span class="logo-sm">
                <img src="{{ storage_url('backend/') }}/assets/images/logo-sm.svg" alt="{{ Config('app.name') }}"
                  height="24" />
              </span>
              <span class="logo-lg">
                <img src="{{ storage_url('backend/') }}/assets/images/logo-sm.svg" alt="{{ Config('app.name') }}"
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

        <div class="d-flex">
          <div class="dropdown d-inline-block me-1">
            <button type="button" class="btn header-item noti-icon position-relative"
              id="page-header-notifications-dropdown" data-bs-toggle="dropdown" aria-haspopup="true"
              aria-expanded="false">
              <span class="header-query-bell">
                <i data-feather="bell"></i>
                @if (($adminUnreadQueryNotificationCount ?? 0) > 0)
                  <span class="header-query-bell-count">{{ min($adminUnreadQueryNotificationCount, 99) }}</span>
                @endif
              </span>
            </button>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end query-notification-menu">
              <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                  <h6 class="m-0">Query Alerts</h6>
                  <small class="text-muted">{{ $adminUnreadQueryNotificationCount ?? 0 }} unread</small>
                </div>
                <form method="POST" action="{{ admin_url('notifications/read-all') }}">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-link text-decoration-none p-0">Mark all read</button>
                </form>
              </div>
              <div class="query-notification-list">
                @forelse (($adminQueryNotifications ?? collect()) as $notification)
                  <a href="{{ admin_url('notifications/' . $notification->id . '/read') }}"
                    class="query-notification-item {{ $notification->isUnread() ? 'unread' : '' }} {{ $notification->level }}">
                    <div class="query-notification-level {{ $notification->level }}">{{ $notification->level }}</div>
                    <div class="query-notification-title">{{ $notification->title }}</div>
                    <div class="query-notification-message">{{ $notification->message }}</div>
                    <div class="query-notification-meta">{{ $notification->created_at?->format('d M Y h:i A') }}</div>
                  </a>
                @empty
                  <div class="p-3 text-muted text-center">No query alerts right now.</div>
                @endforelse
              </div>
              <div class="p-2 border-top text-center">
                <a href="{{ admin_url('queries') }}" class="btn btn-sm btn-light">Open Query Dashboard</a>
              </div>
            </div>
          </div>
          <div class="dropdown d-inline-block">
            <button type="button" class="btn header-item bg-soft-light border-start border-end"
              id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <img class="rounded-circle header-profile-user"
                src="{{ userIcon(Auth::user()->profile_picture ?? null) }}" alt="Header Avatar" />
              <span class="d-none d-xl-flex header-user-meta">
                <span class="header-user-name">{{ Auth::user()->name ?? 'User' }}</span>
                <span class="header-role-badge">{{ $headerRoleLabel }}</span>
              </span>
              <i class="mdi mdi-chevron-down d-none d-xl-inline-block"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
              <!-- item-->
              <a class="dropdown-item" href="{{ admin_url('profile') }}">
                <i class="mdi mdi-face-profile font-size-16 align-middle me-1"></i>
                Profile
              </a>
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
              @if (count($userManagementLinks) === 1)
                <x-single-menu-item :label="$userManagementLinks[0]['label']" :url="$userManagementLinks[0]['url']" />
              @elseif (count($userManagementLinks) > 1)
                <x-menu-dropdown-list title="User Management" :links="$userManagementLinks" />
              @endif

              @if (count($clinicalDataLinks) === 1)
                <x-single-menu-item :label="$clinicalDataLinks[0]['label']" :url="$clinicalDataLinks[0]['url']" />
              @elseif (count($clinicalDataLinks) > 1)
                <x-menu-dropdown-list title="Clinical Data" :links="$clinicalDataLinks" />
              @endif

              @if (has_admin_permission('queries', 'view'))
                <x-single-menu-item label="Queries" :url="aurl('queries')" />
              @endif

              @if (count($builderLinks) === 1)
                <x-single-menu-item :label="$builderLinks[0]['label']" :url="$builderLinks[0]['url']" />
              @elseif (count($builderLinks) > 1)
                <x-menu-dropdown-list title="Builder" :links="$builderLinks" />
              @endif

              @if (Auth::check() && Auth::user()->isSuperAdmin())
                <x-single-menu-item label="Sponsor Dashboard" :url="url('sponsor/dashboard')" />
              @endif
            </ul>
          </div>
        </nav>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
