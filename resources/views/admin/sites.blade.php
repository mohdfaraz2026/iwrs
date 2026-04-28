@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Sites</title>
  <style>
    .list-hero {
      position: relative;
      overflow: hidden;
      padding: 1rem 1.25rem;
      margin-bottom: 1rem;
      border-radius: 1.2rem;
      background:
        radial-gradient(circle at top right, rgba(20, 184, 166, 0.18), transparent 30%),
        radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.18), transparent 34%),
        linear-gradient(135deg, #18314b 0%, #214866 56%, #0f766e 100%);
      color: #f8fbff;
      box-shadow: 0 18px 38px rgba(15, 23, 42, 0.12);
    }

    .list-hero::after {
      content: "";
      position: absolute;
      right: -70px;
      top: -78px;
      width: 180px;
      height: 180px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.06);
    }

    .list-hero>* {
      position: relative;
      z-index: 1;
    }

    .list-kicker {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.32rem 0.65rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.12);
      color: rgba(255, 255, 255, 0.92);
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      margin-bottom: 0.55rem;
    }

    .list-hero h3 {
      color: #fff;
      font-size: clamp(1.28rem, 1.7vw, 1.7rem);
      margin-bottom: 0.2rem;
    }

    .list-hero p {
      max-width: 820px;
      margin: 0;
      color: rgba(255, 255, 255, 0.78);
      font-size: 0.92rem;
      line-height: 1.5;
    }

    .builder-shell {
      width: 100%;
      margin-bottom: 24px;
      border: 0 !important;
      background: linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(245, 250, 255, 0.96));
    }

    .builder-helper {
      font-size: 0.88rem;
      color: #637487;
    }

    .builder-toggle {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
    }

    .builder-panel.collapsed {
      display: none;
    }

    .site-list-header {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }

    .builder-shell .card-header,
    .list-shell .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .builder-shell .card-title,
    .list-shell .card-title {
      color: #fff;
    }

    .builder-shell .btn-outline-primary {
      border-color: rgba(255, 255, 255, 0.28);
      color: #fff;
      background: rgba(255, 255, 255, 0.06);
    }

    .builder-shell .btn-outline-primary:hover {
      background: rgba(255, 255, 255, 0.14);
      border-color: rgba(255, 255, 255, 0.42);
    }

    .builder-shell .card-body,
    .list-shell .card-body,
    .list-shell .card-footer {
      background: rgba(255, 255, 255, 0.96);
    }

    .site-list-filters {
      display: grid;
      grid-template-columns: minmax(220px, 320px);
      gap: 12px;
      margin-bottom: 1rem;
      padding: 1rem;
      border-radius: 1rem;
      background: linear-gradient(135deg, #f6fbff, #fcfdff);
      border: 1px solid #dbe6f1;
    }

    .site-list-filters .form-label {
      font-size: 0.78rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
      color: #526579;
    }

    .site-preview-shell {
      padding: 12px;
      border: 1px dashed #d7e0ea;
      border-radius: 0.5rem;
      background: #f8fbff;
      margin-bottom: 1rem;
    }

    .site-preview-helper {
      font-size: 0.8rem;
      color: #607286;
      margin-top: 0.35rem;
    }

    .site-scope-note {
      display: flex;
      align-items: flex-start;
      gap: 0.8rem;
      padding: 0.95rem 1rem;
      border-radius: 1rem;
      background: linear-gradient(135deg, #f4fbff, #f9fcff);
      border: 1px dashed #cdd9e7;
      color: #5d7388;
      font-weight: 600;
    }

    .site-scope-note-icon {
      width: 38px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      background: linear-gradient(135deg, rgba(15, 108, 189, 0.15), rgba(20, 184, 166, 0.15));
      color: #0f6cbd;
      font-size: 1rem;
      font-weight: 800;
      flex-shrink: 0;
    }

    .site-table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.79rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
    }

    .site-table tbody tr:hover {
      background: rgba(15, 108, 189, 0.035);
    }

    .sla-badge {
      display: inline-flex;
      align-items: center;
      padding: 0.28rem 0.6rem;
      border-radius: 999px;
      font-size: 0.76rem;
      font-weight: 700;
      margin-right: 0.35rem;
    }

    .sla-badge.aging {
      background: #fff0c7;
      color: #8a6414;
    }

    .sla-badge.critical {
      background: #fee2e2;
      color: #b91c1c;
    }
  </style>
@endpush
@section('main-section')
  @php
    $userRole = Auth::user()->role;
    $siteScopeHelp = match ($userRole) {
        'cra' => 'Only sites inside your assigned studies are shown here.',
        'hospital' => 'Only sites inside your hospital-linked studies are shown here.',
        'pi' => 'Only sites where you are selected as Principal Investigator are shown here.',
        default => null,
    };
    $siteEmptyText = match ($userRole) {
        'cra' => 'No study sites are available in your assigned CRA scope yet.',
        'hospital' => 'No study sites are available in your hospital scope yet.',
        'pi' => 'No sites are currently assigned to you as Principal Investigator.',
        default => 'No sites found.',
    };
    $canAddSites = has_admin_permission('sites', 'add');
    $canEditSites = has_admin_permission('sites', 'edit');
    $canDeleteSites = has_admin_permission('sites', 'delete');
    $canManageSites = $canAddSites || $canEditSites;
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Study Sites',
          'breadcrumbs' => [
              ['label' => 'Admin', 'url' => admin_url('dashboard')],
              ['label' => 'Studies', 'url' => admin_url('studies')],
              ['label' => 'Sites'],
          ],
      ])

      <x-result-notification-field />

      <div class="row">
        @if ($canManageSites)
          <div class="col-lg-12">
            <div class="card builder-shell">
              <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                  <div>
                    <h4 class="card-title mb-1">{{ $site ? 'Update Study Site' : 'Create Study Site' }}</h4>
                    <div class="builder-helper">Study sites are now linked from the reusable Site Directory. Select the
                      site,
                      assign a PI user, and set the study-specific status.</div>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-primary builder-toggle" id="toggleSiteBuilder">
                    <span id="siteBuilderToggleIcon">{{ $site ? '-' : '+' }}</span>
                    <span>{{ $site ? 'Hide Builder' : 'Show Builder' }}</span>
                  </button>
                </div>
              </div>
              <div class="card-body builder-panel {{ $site ? '' : 'collapsed' }}" id="siteBuilderPanel">
                <form method="POST"
                  action="{{ $site ? admin_url('sites/update/' . $site->id) : admin_url('sites/store') }}">
                  @csrf
                  <div class="row">
                    <div class="col-md-4 mb-3">
                      <label class="form-label">Study</label>
                      <select name="study_id" class="form-control select2">
                        @foreach ($studyOptions as $studyOption)
                          <option value="{{ $studyOption->id }}" @selected(old('study_id', $site?->study_id ?? $selectedStudyId) == $studyOption->id)>
                            {{ $studyOption->protocol_number }} - {{ $studyOption->title }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-5 mb-3">
                      <label class="form-label">Site / Hospital</label>
                      <select name="site_master_id" class="form-control select2" id="siteMasterSelect"
                        data-placeholder="Click to select a site from directory">
                        <option value="">Select site</option>
                        @foreach ($siteMasterOptions as $siteMaster)
                          <option value="{{ $siteMaster->id }}" @selected(old('site_master_id', $site?->site_master_id) == $siteMaster->id)
                            data-site-code="{{ $siteMaster->site_code }}" data-name="{{ $siteMaster->name }}"
                            data-city="{{ $siteMaster->city }}" data-state="{{ $siteMaster->state }}"
                            data-country="{{ $siteMaster->country }}">
                            {{ $siteMaster->site_code }} - {{ $siteMaster->name }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Principal Investigator</label>
                      <select name="pi_user_id" class="form-control select2">
                        <option value="">Select PI</option>
                        @foreach ($piUsers as $piUser)
                          <option value="{{ $piUser->id }}" @selected(old('pi_user_id', $site?->pi_user_id) == $piUser->id)>
                            {{ $piUser->name }}{{ $piUser->email ? ' (' . $piUser->email . ')' : '' }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Status</label>
                      <select name="status" class="form-control select2">
                        @foreach ($statuses as $key => $label)
                          <option value="{{ $key }}" @selected(old('status', $site?->status ?? 'active') === $key)>{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>

                  <div class="site-preview-shell">
                    <div class="row">
                      <div class="col-md-3 mb-3">
                        <label class="form-label">Site Code</label>
                        <input type="text" class="form-control" id="siteCodePreview"
                          value="{{ old('site_code', $site?->site_code) }}" readonly>
                      </div>
                      <div class="col-md-5 mb-3">
                        <label class="form-label">Site Name</label>
                        <input type="text" class="form-control" id="siteNamePreview"
                          value="{{ old('name', $site?->name) }}" readonly>
                      </div>
                      <div class="col-md-4 mb-3">
                        <label class="form-label">City</label>
                        <input type="text" class="form-control" id="siteCityPreview"
                          value="{{ old('city', $site?->city) }}" readonly>
                      </div>
                      <div class="col-md-6 mb-3">
                        <label class="form-label">State</label>
                        <input type="text" class="form-control" id="siteStatePreview"
                          value="{{ old('state', $site?->state) }}" readonly>
                      </div>
                      <div class="col-md-6 mb-3">
                        <label class="form-label">Country</label>
                        <input type="text" class="form-control" id="siteCountryPreview"
                          value="{{ old('country', $site?->country) }}" readonly>
                      </div>
                    </div>
                    <div class="site-preview-helper">
                      Site details come from the Site Directory. To change them, update the master site entry there.
                    </div>
                  </div>

                  <div class="d-flex gap-2">
                    <button class="btn btn-primary"
                      type="submit">{{ $site ? 'Update Study Site' : 'Save Study Site' }}</button>
                    @if ($site)
                      <a class="btn btn-light" href="{{ admin_url('sites?study_id=' . $selectedStudyId) }}">Cancel</a>
                    @endif
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif

        <div class="col-lg-12">
          <div class="card list-shell">
            <div class="card-header site-list-header">
              <h4 class="card-title mb-0">Site List</h4>
              @if (!$site && $canAddSites)
                <button type="button" class="btn btn-sm btn-primary" id="openSiteBuilder">Create New Site</button>
              @endif
            </div>
            <div class="card-body">
              @if ($siteScopeHelp)
                <div class="site-scope-note mb-3" role="alert">
                  <span class="site-scope-note-icon">i</span>
                  <span>{{ $siteScopeHelp }}</span>
                </div>
              @endif
              <form method="GET" action="{{ admin_url('sites') }}" class="site-list-filters">
                <div>
                  <label class="form-label">Filter by Study</label>
                  <select name="study_id" class="form-control select2" onchange="this.form.submit()">
                    <option value="">All accessible studies</option>
                    @foreach ($studyOptions as $studyOption)
                      <option value="{{ $studyOption->id }}" @selected($selectedStudyId == $studyOption->id)>
                        {{ $studyOption->protocol_number }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </form>

              <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 site-table">
                  <thead>
                    <tr>
                      <th>Sr. No.</th>
                      <th>Site Code</th>
                      <th>Name</th>
                      <th>Study</th>
                      <th>PI</th>
                      <th>Subject Count</th>
                      <th>Open Queries</th>
                      <th>Total Queries</th>
                      <th>SLA</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($sites as $row)
                      <tr>
                        <td>{{ ($sites->firstItem() ?: 1) + $loop->index }}</td>
                        <td>{{ $row->site_code }}</td>
                        <td>{{ $row->name }}</td>
                        <td>{{ $row->study->protocol_number }}</td>
                        <td>{{ $row->piUser?->name ?: ($row->principal_investigator ?: 'N/A') }}</td>
                        <td>{{ $row->subjects_count }}</td>
                        <td>{{ $row->open_queries_count }}</td>
                        <td>{{ $row->queries_count }}</td>
                        <td>
                          @if ($row->aging_open_queries_count || $row->critical_open_queries_count)
                            @if ($row->aging_open_queries_count)
                              <span class="sla-badge aging">{{ $row->aging_open_queries_count }} aged 7+ d</span>
                            @endif
                            @if ($row->critical_open_queries_count)
                              <span class="sla-badge critical">{{ $row->critical_open_queries_count }} aged 14+ d</span>
                            @endif
                          @else
                            <span class="text-muted">On track</span>
                          @endif
                        </td>
                        <td class="text-nowrap">
                          <a class="btn btn-sm btn-outline-primary"
                            href="{{ admin_url('subjects?study_id=' . $row->study_id . '&site_id=' . $row->id) }}">Subjects</a>
                          @if ($canEditSites)
                            <x-edit-button :url="admin_url('sites/update/' . $row->id . '?study_id=' . $row->study_id)" tooltip="Edit Site" />
@endif
                          @if ($canDeleteSites)
<x-delete-button :id="$row->id" :url="admin_url('sites/delete/' . $row->id)" method="DELETE" module="sites" tooltip="Delete Site"
                              confirmMessage="Delete this site?" />
                          @endif
                        </td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="10" class="text-center text-muted">{{ $siteEmptyText }}</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card-footer">{{ $sites->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @if ($canManageSites)
    <script>
      const siteBuilderPanel = document.getElementById('siteBuilderPanel');
      const toggleSiteBuilderButton = document.getElementById('toggleSiteBuilder');
      const siteBuilderToggleIcon = document.getElementById('siteBuilderToggleIcon');
      const openSiteBuilderButton = document.getElementById('openSiteBuilder');
      const siteMasterSelect = document.getElementById('siteMasterSelect');
      const siteCodePreview = document.getElementById('siteCodePreview');
      const siteNamePreview = document.getElementById('siteNamePreview');
      const siteCityPreview = document.getElementById('siteCityPreview');
      const siteStatePreview = document.getElementById('siteStatePreview');
      const siteCountryPreview = document.getElementById('siteCountryPreview');

      function syncSiteBuilderState() {
        const isCollapsed = siteBuilderPanel.classList.contains('collapsed');
        siteBuilderToggleIcon.textContent = isCollapsed ? '+' : '-';
        toggleSiteBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' :
          'Hide Builder';
      }

      function syncSitePreview() {
        if (!siteMasterSelect) {
          return;
        }

        const selectedOption = siteMasterSelect.options[siteMasterSelect.selectedIndex];

        if (!selectedOption || !selectedOption.value) {
          siteCodePreview.value = '';
          siteNamePreview.value = '';
          siteCityPreview.value = '';
          siteStatePreview.value = '';
          siteCountryPreview.value = '';
          return;
        }

        siteCodePreview.value = selectedOption.dataset.siteCode || '';
        siteNamePreview.value = selectedOption.dataset.name || '';
        siteCityPreview.value = selectedOption.dataset.city || '';
        siteStatePreview.value = selectedOption.dataset.state || '';
        siteCountryPreview.value = selectedOption.dataset.country || '';
      }

      toggleSiteBuilderButton.addEventListener('click', function() {
        siteBuilderPanel.classList.toggle('collapsed');
        syncSiteBuilderState();
      });

      if (openSiteBuilderButton) {
        openSiteBuilderButton.addEventListener('click', function() {
          siteBuilderPanel.classList.remove('collapsed');
          syncSiteBuilderState();
          window.scrollTo({
            top: 0,
            behavior: 'smooth'
          });
        });
      }

      if (siteMasterSelect) {
        siteMasterSelect.addEventListener('change', syncSitePreview);
        syncSitePreview();
      }

      syncSiteBuilderState();
    </script>
  @endif
  @include('admin.js.delete-data')
@endsection
