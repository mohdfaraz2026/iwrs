@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Studies</title>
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

    .study-list-header {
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

    .study-scope-note {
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

    .study-scope-note-icon {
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

    .study-table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.79rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
    }

    .study-table tbody tr:hover {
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
    $isCraRole = $userRole === 'cra';
    $isHospitalRole = $userRole === 'hospital';
    $isPiRole = $userRole === 'pi';
    $studyScopeHelp = match ($userRole) {
        'cra'
            => 'Only studies assigned to you are shown here. Use the linked site, subject, and visit pages to work inside your allocated study scope.',
        'hospital'
            => 'Only studies assigned to your hospital account are shown here. Downstream site, subject, and visit records are limited to those linked studies.',
        'pi' => 'Only studies connected to sites where you are assigned as Principal Investigator are shown here.',
        default => null,
    };
    $studyEmptyText = match ($userRole) {
        'cra' => 'No studies are assigned to your CRA account yet.',
        'hospital' => 'No studies are assigned to your hospital account yet.',
        'pi' => 'No studies are linked to your PI-assigned sites yet.',
        default => 'No studies found.',
    };
    $canAddStudies = has_admin_permission('studies', 'add');
    $canEditStudies = has_admin_permission('studies', 'edit');
    $canDeleteStudies = has_admin_permission('studies', 'delete');
    $canManageStudies = $canAddStudies || $canEditStudies;
    $assignedCraIds = old('cra_user_ids', $study?->craUsers->pluck('id')->all() ?? []);
    $assignedHospitalIds = old('hospital_user_ids', $study?->hospitalUsers->pluck('id')->all() ?? []);
    $assignedSponsorIds = old('sponsor_user_ids', $study?->sponsorUsers->pluck('id')->all() ?? []);
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Clinical Studies',
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => 'Studies']],
      ])

      <x-result-notification-field />

      <div class="row">
        @if ($canManageStudies)
          <div class="col-lg-12">
            <div class="card builder-shell">
              <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                  <div>
                    <h4 class="card-title mb-1">{{ $study ? 'Update Study' : 'Create Study' }}</h4>
                    <div class="builder-helper">Open this builder only when you need to add or edit a study. Use the study
                      list below for browsing.</div>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-primary builder-toggle" id="toggleStudyBuilder">
                    <span id="studyBuilderToggleIcon">{{ $study ? '-' : '+' }}</span>
                    <span>{{ $study ? 'Hide Builder' : 'Show Builder' }}</span>
                  </button>
                </div>
              </div>
              <div class="card-body builder-panel {{ $study ? '' : 'collapsed' }}" id="studyBuilderPanel">
                <form method="POST"
                  action="{{ $study ? admin_url('studies/update/' . $study->id) : admin_url('studies/store') }}">
                  @csrf
                  <div class="row">
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Protocol Number</label>
                      <input type="text" name="protocol_number" class="form-control"
                        value="{{ old('protocol_number', $study?->protocol_number) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Study Title</label>
                      <input type="text" name="title" class="form-control"
                        value="{{ old('title', $study?->title) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Phase</label>
                      <select name="phase" class="form-control select2">
                        <option value="">Select phase</option>
                        @foreach ($phases as $phase)
                          <option value="{{ $phase }}" @selected(old('phase', $study?->phase) === $phase)>{{ $phase }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Sponsor Name</label>
                      <input type="text" name="sponsor_name" class="form-control"
                        value="{{ old('sponsor_name', $study?->sponsor_name) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Status</label>
                      <select name="status" class="form-control select2">
                        @foreach ($statuses as $key => $label)
                          <option value="{{ $key }}" @selected(old('status', $study?->status ?? 'planning') === $key)>{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Start Date</label>
                      <input type="date" name="start_date" class="form-control"
                        value="{{ old('start_date', optional($study?->start_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">End Date</label>
                      <input type="date" name="end_date" class="form-control"
                        value="{{ old('end_date', optional($study?->end_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-12 mb-3">
                      <label class="form-label">Description</label>
                      <textarea name="description" rows="4" class="form-control">{{ old('description', $study?->description) }}</textarea>
                    </div>
                    <div class="col-md-12 mb-3">
                      <label class="form-label">Assign CRA Users</label>
                      <select name="cra_user_ids[]" class="form-control select2" multiple>
                        @foreach ($craUsers as $user)
                          <option value="{{ $user->id }}" @selected(in_array($user->id, $assignedCraIds))>{{ $user->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-12 mb-3">
                      <label class="form-label">Assign Hospital Users</label>
                      <select name="hospital_user_ids[]" class="form-control select2" multiple>
                        @foreach ($hospitalUsers as $user)
                          <option value="{{ $user->id }}" @selected(in_array($user->id, $assignedHospitalIds))>{{ $user->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-12 mb-3">
                      <label class="form-label">Assign Sponsor Users</label>
                      <select name="sponsor_user_ids[]" class="form-control select2" multiple>
                        @foreach ($sponsorUsers as $user)
                          <option value="{{ $user->id }}" @selected(in_array($user->id, $assignedSponsorIds))>{{ $user->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="d-flex gap-2">
                      <button class="btn btn-primary"
                        type="submit">{{ $study ? 'Update Study' : 'Save Study' }}</button>
                      @if ($study)
                        <a class="btn btn-light" href="{{ admin_url('studies') }}">Cancel</a>
                      @endif
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif

        <div class="col-lg-12">
          <div class="card list-shell">
            <div class="card-header study-list-header">
              <h4 class="card-title mb-0">Study List</h4>
              @if (!$study && $canAddStudies)
                <button type="button" class="btn btn-sm btn-primary" id="openStudyBuilder">Create New Study</button>
              @endif
            </div>
            <div class="card-body table-responsive">
              @if ($studyScopeHelp)
                <div class="study-scope-note mb-3" role="alert">
                  <span class="study-scope-note-icon">i</span>
                  <span>{{ $studyScopeHelp }}</span>
                </div>
              @endif
              <table class="table table-bordered align-middle mb-0 study-table">
                <thead>
                  <tr>
                    <th>Sr. No.</th>
                    <th>Protocol</th>
                    <th>Title</th>
                    <th>Status</th>
                    <th>Sites</th>
                    <th>Subjects</th>
                    <th>Visits</th>
                    <th>Open Queries</th>
                    <th>Total Queries</th>
                    <th>SLA</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($studies as $row)
                    <tr>
                      <td>{{ ($studies->firstItem() ?: 1) + $loop->index }}</td>
                      <td>{{ $row->protocol_number }}</td>
                      <td>
                        <div class="fw-semibold">{{ $row->title }}</div>
                        <small class="text-muted">{{ $row->phase ?: 'N/A' }}</small>
                      </td>
                      <td>{{ ucwords($row->status) }}</td>
                      <td>{{ $row->sites_count }}</td>
                      <td>{{ $row->subjects_count }}</td>
                      <td>{{ $row->visits_count }}</td>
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
                          href="{{ admin_url('sites?study_id=' . $row->id) }}">Sites</a>
                        @if ($canEditStudies)
                          <x-edit-button :url="admin_url('studies/update/' . $row->id)" tooltip="Edit Study" />
                        @endif
                        @if ($canDeleteStudies)
                          <x-delete-button :id="$row->id" tooltip="Delete Study" />
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="11" class="text-center text-muted">{{ $studyEmptyText }}</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div class="card-footer">{{ $studies->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @if ($canManageStudies)
    <script>
      const studyBuilderPanel = document.getElementById('studyBuilderPanel');
      const toggleStudyBuilderButton = document.getElementById('toggleStudyBuilder');
      const studyBuilderToggleIcon = document.getElementById('studyBuilderToggleIcon');
      const openStudyBuilderButton = document.getElementById('openStudyBuilder');

      function syncStudyBuilderState() {
        const isCollapsed = studyBuilderPanel.classList.contains('collapsed');
        studyBuilderToggleIcon.textContent = isCollapsed ? '+' : '-';
        toggleStudyBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' :
          'Hide Builder';
      }

      toggleStudyBuilderButton.addEventListener('click', function() {
        studyBuilderPanel.classList.toggle('collapsed');
        syncStudyBuilderState();
      });

      if (openStudyBuilderButton) {
        openStudyBuilderButton.addEventListener('click', function() {
          studyBuilderPanel.classList.remove('collapsed');
          syncStudyBuilderState();
          window.scrollTo({
            top: 0,
            behavior: 'smooth'
          });
        });
      }

      syncStudyBuilderState();
    </script>
  @endif
  @include('admin.js.delete-data')
@endsection
