@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Subjects</title>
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

    .subject-list-header {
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

    .subject-list-filters {
      display: grid;
      grid-template-columns: repeat(2, minmax(220px, 320px));
      gap: 12px;
      margin-bottom: 1rem;
      padding: 1rem;
      border-radius: 1rem;
      background: linear-gradient(135deg, #f6fbff, #fcfdff);
      border: 1px solid #dbe6f1;
    }

    .subject-list-filters .form-label {
      font-size: 0.78rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
      color: #526579;
    }

    @media (max-width: 991px) {
      .subject-list-filters {
        grid-template-columns: 1fr;
      }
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

    .subject-scope-note {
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

    .subject-scope-note-icon {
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

    .subject-table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.79rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
    }

    .subject-table tbody tr:hover {
      background: rgba(15, 108, 189, 0.035);
    }
  </style>
@endpush
@section('main-section')
  @php
    $userRole = Auth::user()->role;
    $subjectScopeHelp = match ($userRole) {
        'cra'
            => 'Only subjects from your assigned study scope are shown here. Narrow by study and site to review your working set.',
        'hospital' => 'Only subjects from studies assigned to your hospital account are shown here.',
        'pi' => 'Only subjects enrolled under sites where you are assigned as Principal Investigator are shown here.',
        default => null,
    };
    $subjectEmptyText = match ($userRole) {
        'cra' => 'No subjects are available in your assigned CRA scope yet.',
        'hospital' => 'No subjects are available in your hospital scope yet.',
        'pi' => 'No subjects are available under your PI-assigned sites yet.',
        default => 'No subjects found.',
    };
    $canAddSubjects = has_admin_permission('subjects', 'add');
    $canEditSubjects = has_admin_permission('subjects', 'edit');
    $canDeleteSubjects = has_admin_permission('subjects', 'delete');
    $canManageSubjects = $canAddSubjects || $canEditSubjects;
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Subjects',
          'breadcrumbs' => [
              ['label' => 'Admin', 'url' => admin_url('dashboard')],
              ['label' => 'Studies', 'url' => admin_url('studies')],
              [
                  'label' => 'Sites',
                  'url' => admin_url('sites' . ($selectedStudyId ? '?study_id=' . $selectedStudyId : '')),
              ],
              ['label' => 'Subjects'],
          ],
      ])

      <x-result-notification-field />

      <div class="row">
        @if ($canManageSubjects)
          <div class="col-lg-12">
            <div class="card builder-shell">
              <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                  <div>
                    <h4 class="card-title mb-1">{{ $subject ? 'Update Subject' : 'Create Subject' }}</h4>
                    <div class="builder-helper">Open this builder only when you need to add or edit a subject. Use the
                      subject list below for browsing and filtering.</div>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-primary builder-toggle" id="toggleSubjectBuilder">
                    <span id="subjectBuilderToggleIcon">{{ $subject ? '-' : '+' }}</span>
                    <span>{{ $subject ? 'Hide Builder' : 'Show Builder' }}</span>
                  </button>
                </div>
              </div>
              <div class="card-body builder-panel {{ $subject ? '' : 'collapsed' }}" id="subjectBuilderPanel">
                <form method="POST"
                  action="{{ $subject ? admin_url('subjects/update/' . $subject->id) : admin_url('subjects/store') }}">
                  @csrf
                  <div class="row">
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Study</label>
                      <select name="study_id" class="form-control select2">
                        @foreach ($studyOptions as $studyOption)
                          <option value="{{ $studyOption->id }}" @selected(old('study_id', $subject?->study_id ?? $selectedStudyId) == $studyOption->id)>
                            {{ $studyOption->protocol_number }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Site</label>
                      <select name="site_id" class="form-control select2">
                        @foreach ($siteOptions as $siteOption)
                          <option value="{{ $siteOption->id }}" @selected(old('site_id', $subject?->site_id ?? $selectedSiteId) == $siteOption->id)>{{ $siteOption->site_code }}
                            -
                            {{ $siteOption->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Subject ID</label>
                      <input type="text" name="subject_code" class="form-control"
                        value="{{ old('subject_code', $subject?->subject_code) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Initials</label>
                      <input type="text" name="initials" class="form-control"
                        value="{{ old('initials', $subject?->initials) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Screening No</label>
                      <input type="text" name="screening_number" class="form-control"
                        value="{{ old('screening_number', $subject?->screening_number) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Randomization No</label>
                      <input type="text" name="randomization_number" class="form-control"
                        value="{{ old('randomization_number', $subject?->randomization_number) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Status</label>
                      <select name="status" class="form-control select2">
                        @foreach ($statuses as $key => $label)
                          <option value="{{ $key }}" @selected(old('status', $subject?->status ?? 'screened') === $key)>{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Enrolled At</label>
                      <input type="date" name="enrolled_at" class="form-control"
                        value="{{ old('enrolled_at', optional($subject?->enrolled_at)->format('Y-m-d')) }}">
                    </div>
                  </div>
                  <div class="d-flex gap-2">
                    <button class="btn btn-primary"
                      type="submit">{{ $subject ? 'Update Subject' : 'Save Subject' }}</button>
                    @if ($subject)
                      <a class="btn btn-light"
                        href="{{ admin_url('subjects?study_id=' . $selectedStudyId . '&site_id=' . $selectedSiteId) }}">Cancel</a>
                    @endif
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif

        <div class="col-lg-12">
          <div class="card list-shell">
            <div class="card-header subject-list-header">
              <h4 class="card-title mb-0">Subject List</h4>
              @if (!$subject && $canAddSubjects)
                <button type="button" class="btn btn-sm btn-primary" id="openSubjectBuilder">Create New Subject</button>
              @endif
            </div>
            <div class="card-body">
              @if ($subjectScopeHelp)
                <div class="subject-scope-note mb-3" role="alert">
                  <span class="subject-scope-note-icon">i</span>
                  <span>{{ $subjectScopeHelp }}</span>
                </div>
              @endif
              <form method="GET" action="{{ admin_url('subjects') }}" class="subject-list-filters">
                <div>
                  <label class="form-label">Study</label>
                  <select name="study_id" class="form-control select2" onchange="this.form.submit()">
                    <option value="">Select study</option>
                    @foreach ($studyOptions as $studyOption)
                      <option value="{{ $studyOption->id }}" @selected($selectedStudyId == $studyOption->id)>
                        {{ $studyOption->protocol_number }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <label class="form-label">Site</label>
                  <select name="site_id" class="form-control select2" onchange="this.form.submit()">
                    <option value="">All sites</option>
                    @foreach ($siteOptions as $siteOption)
                      <option value="{{ $siteOption->id }}" @selected($selectedSiteId == $siteOption->id)>{{ $siteOption->site_code }} -
                        {{ $siteOption->name }}</option>
                    @endforeach
                  </select>
                </div>
              </form>
              <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 subject-table">
                  <thead>
                    <tr>
                      <th>Sr. No.</th>
                      <th>Subject ID</th>
                      <th>Site</th>
                      <th>Initials</th>
                      <th>Status</th>
                      <th>Visits</th>
                      <th>Open Queries</th>
                      <th>Total Queries</th>
                      <th>SLA</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($subjects as $row)
                      <tr>
                        <td>{{ ($subjects->firstItem() ?: 1) + $loop->index }}</td>
                        <td>{{ $row->subject_code }}</td>
                        <td>{{ $row->site->site_code }}</td>
                        <td>{{ $row->initials ?: 'N/A' }}</td>
                        <td>{{ ucwords($row->status) }}</td>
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
                            href="{{ admin_url('visits?study_id=' . $row->study_id . '&site_id=' . $row->site_id . '&subject_id=' . $row->id) }}">Visits</a>
                          @if ($canEditSubjects)
                            <x-edit-button :url="admin_url('subjects/update/' . $row->id . '?study_id=' . $row->study_id . '&site_id=' . $row->site_id)" tooltip="Edit Subject" />
                          @endif
                          @if ($canDeleteSubjects)
                            <x-delete-button :id="$row->id" :url="admin_url('subjects/delete/' . $row->id)" method="DELETE" module="subjects"
                              tooltip="Delete Subject" confirmMessage="Delete this subject?" />
                          @endif
                        </td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="10" class="text-center text-muted">{{ $subjectEmptyText }}</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card-footer">{{ $subjects->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @if ($canManageSubjects)
    <script>
      const subjectBuilderPanel = document.getElementById('subjectBuilderPanel');
      const toggleSubjectBuilderButton = document.getElementById('toggleSubjectBuilder');
      const subjectBuilderToggleIcon = document.getElementById('subjectBuilderToggleIcon');
      const openSubjectBuilderButton = document.getElementById('openSubjectBuilder');

      function syncSubjectBuilderState() {
        const isCollapsed = subjectBuilderPanel.classList.contains('collapsed');
        subjectBuilderToggleIcon.textContent = isCollapsed ? '+' : '-';
        toggleSubjectBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' :
          'Hide Builder';
      }

      toggleSubjectBuilderButton.addEventListener('click', function() {
        subjectBuilderPanel.classList.toggle('collapsed');
        syncSubjectBuilderState();
      });

      if (openSubjectBuilderButton) {
        openSubjectBuilderButton.addEventListener('click', function() {
          subjectBuilderPanel.classList.remove('collapsed');
          syncSubjectBuilderState();
          window.scrollTo({
            top: 0,
            behavior: 'smooth'
          });
        });
      }

      syncSubjectBuilderState();
    </script>
  @endif
  @include('admin.js.delete-data')
@endsection
