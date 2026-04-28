@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Visits</title>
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

    .visit-builder-card .form-label {
      font-size: 0.82rem;
      font-weight: 600;
      margin-bottom: 0.3rem;
      color: #526579;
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

    .visit-builder-card .form-control,
    .visit-builder-card .form-select {
      min-height: calc(1.5em + 0.6rem + 2px);
      padding: 0.3rem 0.6rem;
      font-size: 0.9rem;
    }

    .visit-list-filters {
      display: grid;
      grid-template-columns: repeat(4, minmax(180px, 220px));
      gap: 12px;
      align-items: end;
    }

    .visit-list-filters .form-label {
      font-size: 0.78rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
      color: #526579;
    }

    .visit-list-toolbar {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: flex-end;
      gap: 16px;
      margin-bottom: 1rem;
      padding: 1rem;
      border-radius: 1rem;
      background: linear-gradient(135deg, #f6fbff, #fcfdff);
      border: 1px solid #dbe6f1;
    }

    .visit-list-header {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }

    .visit-list-filters .select2-container {
      width: 100% !important;
    }

    .manual-panels-shell {
      padding: 12px;
      border: 1px dashed #d7e0ea;
      border-radius: 0.5rem;
      background: #f8fbff;
    }

    .manual-panels-shell.collapsed {
      display: none;
    }

    .manual-panels-helper {
      font-size: 0.8rem;
      color: #607286;
      margin-top: 0.35rem;
    }

    .visit-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
    }

    .no-panels-badge {
      display: inline-flex;
      align-items: center;
      min-height: 31px;
      padding: 0.375rem 0.75rem;
      border: 1px solid #d9e2ec;
      border-radius: 0.375rem;
      color: #7a8797;
      background: #f8fafc;
      font-size: 0.875rem;
      font-weight: 500;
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

    .visit-scope-note {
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

    .visit-scope-note-icon {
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

    .visit-table thead th {
      background: #f6faff;
      color: #38516b;
      font-size: 0.79rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      border-bottom-width: 1px;
    }

    .visit-table tbody tr:hover {
      background: rgba(15, 108, 189, 0.035);
    }

    @media (max-width: 991px) {
      .visit-list-filters {
        grid-template-columns: 1fr;
      }

      .visit-list-header,
      .visit-list-toolbar {
        align-items: stretch;
      }
    }
  </style>
@endpush
@section('main-section')
  @php
    $userRole = Auth::user()->role;
    $visitScopeHelp = match ($userRole) {
        'cra'
            => 'Only visits connected to your assigned study scope are shown here. Filter by study, site, subject, or query status to focus your review.',
        'hospital' => 'Only visits connected to your hospital-linked studies are shown here.',
        'pi'
            => 'Only visits belonging to subjects under your PI-assigned sites are shown here. PI access remains read-only on visit panels.',
        default => null,
    };
    $visitEmptyText = match ($userRole) {
        'cra' => 'No visits are available in your assigned CRA scope yet.',
        'hospital' => 'No visits are available in your hospital scope yet.',
        'pi' => 'No visits are available under your PI-assigned sites yet.',
        default => 'No visits found.',
    };
    $canAddVisits = has_admin_permission('visits', 'add');
    $canEditVisits = has_admin_permission('visits', 'edit');
    $canDeleteVisits = has_admin_permission('visits', 'delete');
    $canManageVisits = $canAddVisits || $canEditVisits;
    $siteMap = $studyOptions->mapWithKeys(
        fn($studyOption) => [
            $studyOption->id => \App\Models\Site::where('study_id', $studyOption->id)
                ->orderBy('site_code')
                ->get(['id', 'study_id', 'site_code', 'name'])
                ->map(
                    fn($site) => [
                        'id' => $site->id,
                        'study_id' => $site->study_id,
                        'label' => $site->site_code . ' - ' . $site->name,
                        'code' => $site->site_code,
                    ],
                )
                ->values()
                ->all(),
        ],
    );
    $subjectMap = $studyOptions->mapWithKeys(
        fn($studyOption) => [
            $studyOption->id => \App\Models\Subject::where('study_id', $studyOption->id)
                ->orderBy('subject_code')
                ->get(['id', 'study_id', 'site_id', 'subject_code'])
                ->map(
                    fn($subject) => [
                        'id' => $subject->id,
                        'study_id' => $subject->study_id,
                        'site_id' => $subject->site_id,
                        'label' => $subject->subject_code,
                    ],
                )
                ->values()
                ->all(),
        ],
    );
    $visitTemplateMap = $studyOptions->mapWithKeys(
        fn($studyOption) => [
            $studyOption->id => \App\Models\VisitTemplate::where('study_id', $studyOption->id)
                ->orderBy('position')
                ->get(['id', 'study_id', 'position', 'name'])
                ->map(
                    fn($template) => [
                        'id' => $template->id,
                        'study_id' => $template->study_id,
                        'label' => $template->position . '. ' . $template->name,
                    ],
                )
                ->values()
                ->all(),
        ],
    );
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Subject Visits',
          'breadcrumbs' => [
              ['label' => 'Admin', 'url' => admin_url('dashboard')],
              ['label' => 'Studies', 'url' => admin_url('studies')],
              [
                  'label' => 'Sites',
                  'url' => admin_url('sites' . ($selectedStudyId ? '?study_id=' . $selectedStudyId : '')),
              ],
              [
                  'label' => 'Subjects',
                  'url' => admin_url(
                      'subjects' .
                          ($selectedStudyId ? '?study_id=' . $selectedStudyId : '') .
                          ($selectedSiteId ? '&site_id=' . $selectedSiteId : '')),
              ],
              ['label' => 'Visits'],
          ],
      ])

      <x-result-notification-field />

      <div class="row">
        @if ($canManageVisits)
          <div class="col-lg-12">
            <div class="card builder-shell visit-builder-card">
              <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                  <div>
                    <h4 class="card-title mb-1">{{ $visit ? 'Update Visit' : 'Create Visit' }}</h4>
                    <div class="builder-helper">Open this builder only when you need to create or edit a visit. Use the
                      filters in the list section below to browse existing visits.</div>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-primary builder-toggle" id="toggleVisitBuilder">
                    <span id="visitBuilderToggleIcon">{{ $visit ? '-' : '+' }}</span>
                    <span>{{ $visit ? 'Hide Builder' : 'Show Builder' }}</span>
                  </button>
                </div>
              </div>
              <div class="card-body builder-panel {{ $visit ? '' : 'collapsed' }}" id="visitBuilderPanel">
                <form method="POST"
                  action="{{ $visit ? admin_url('visits/update/' . $visit->id) : admin_url('visits/store') }}">
                  @csrf
                  <div class="row">
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Study</label>
                      <select name="study_id" class="form-control select2" id="visitStudySelect">
                        @foreach ($studyOptions as $studyOption)
                          <option value="{{ $studyOption->id }}" @selected(old('study_id', $visit?->study_id ?? $selectedStudyId) == $studyOption->id)>
                            {{ $studyOption->protocol_number }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Site</label>
                      <select name="site_id" class="form-control select2" id="visitSiteSelect">
                        @foreach ($siteOptions as $siteOption)
                          <option value="{{ $siteOption->id }}" @selected(old('site_id', $visit?->site_id ?? $selectedSiteId) == $siteOption->id)>{{ $siteOption->site_code }}
                            -
                            {{ $siteOption->name }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Subject</label>
                      <select name="subject_id" class="form-control select2" id="visitSubjectSelect">
                        @foreach ($subjectOptions as $subjectOption)
                          <option value="{{ $subjectOption->id }}" @selected(old('subject_id', $visit?->subject_id ?? $selectedSubjectId) == $subjectOption->id)>
                            {{ $subjectOption->subject_code }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Visit Template</label>
                      <select name="visit_template_id" class="form-control select2" id="visitTemplateSelect">
                        <option value="">Custom / Manual</option>
                        @foreach ($visitTemplateOptions as $template)
                          <option value="{{ $template->id }}" @selected(old('visit_template_id', $visit?->visit_template_id) == $template->id)>{{ $template->position }}.
                            {{ $template->name }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-12 mb-3">
                      <div class="manual-panels-shell" id="manualPanelsShell">
                        <label class="form-label">Manual Panels</label>
                        <select name="manual_form_template_ids[]" class="form-control" id="manualPanelTemplateSelect"
                          data-placeholder="Click to select form templates" multiple>
                          @foreach ($formTemplateOptions as $formTemplate)
                            <option value="{{ $formTemplate->id }}" @selected(in_array($formTemplate->id, array_map('intval', (array) $selectedManualFormTemplateIds), true))>
                              {{ $formTemplate->title }}
                            </option>
                          @endforeach
                        </select>
                        <div class="manual-panels-helper">
                          Choose the screening forms you want to attach when this visit is created as custom/manual.
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-4 mb-3">
                      <label class="form-label">Visit Name</label>
                      <input type="text" name="visit_name" class="form-control"
                        value="{{ old('visit_name', $visit?->visit_name) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Visit Date</label>
                      <input type="date" name="visit_date" class="form-control"
                        value="{{ old('visit_date', optional($visit?->visit_date)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label">Status</label>
                      <select name="status" class="form-control select2">
                        @foreach ($statuses as $key => $label)
                          <option value="{{ $key }}" @selected(old('status', $visit?->status ?? 'scheduled') === $key)>{{ $label }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" rows="4" class="form-control">{{ old('notes', $visit?->notes) }}</textarea>
                  </div>
                  <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit">{{ $visit ? 'Update Visit' : 'Save Visit' }}</button>
                    @if ($visit)
                      <a class="btn btn-light"
                        href="{{ admin_url('visits?study_id=' . $selectedStudyId . '&site_id=' . $selectedSiteId . '&subject_id=' . $selectedSubjectId) }}">Cancel</a>
                    @endif
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif
        <div class="col-lg-12">
          <div class="card list-shell">
            <div class="card-header visit-list-header">
              <h4 class="card-title mb-0">Visit List</h4>
              @if (!$visit && $canAddVisits)
                <button type="button" class="btn btn-sm btn-primary" id="openVisitBuilder">Create New Visit</button>
              @endif
            </div>
            <div class="card-body">
              @if ($visitScopeHelp)
                <div class="visit-scope-note mb-3" role="alert">
                  <span class="visit-scope-note-icon">i</span>
                  <span>{{ $visitScopeHelp }}</span>
                </div>
              @endif
              <div class="visit-list-toolbar">
                <div class="d-flex flex-wrap align-items-end gap-2">
                  <form method="GET" action="{{ admin_url('visits') }}" class="visit-list-filters">
                    <div>
                      <label class="form-label">Study</label>
                      <select name="study_id" class="form-control form-control-sm select2"
                        onchange="this.form.submit()">
                        <option value="">All studies</option>
                        @foreach ($studyOptions as $studyOption)
                          <option value="{{ $studyOption->id }}" @selected($selectedStudyId == $studyOption->id)>
                            {{ $studyOption->protocol_number }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div>
                      <label class="form-label">Site</label>
                      <select name="site_id" class="form-control form-control-sm select2"
                        onchange="this.form.submit()">
                        <option value="">All sites</option>
                        @foreach ($siteOptions as $siteOption)
                          <option value="{{ $siteOption->id }}" @selected($selectedSiteId == $siteOption->id)>
                            {{ $siteOption->site_code }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div>
                      <label class="form-label">Subject</label>
                      <select name="subject_id" class="form-control form-control-sm select2"
                        onchange="this.form.submit()">
                        <option value="">All subjects</option>
                        @foreach ($subjectOptions as $subjectOption)
                          <option value="{{ $subjectOption->id }}" @selected($selectedSubjectId == $subjectOption->id)>
                            {{ $subjectOption->subject_code }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div>
                      <label class="form-label">Query Status</label>
                      <select name="query_status" class="form-control form-control-sm select2"
                        onchange="this.form.submit()">
                        @foreach ($queryStatuses as $key => $label)
                          <option value="{{ $key }}" @selected($selectedQueryStatus === $key)>{{ $label }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                  </form>
                </div>

              </div>
              <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 visit-table">
                  <thead>
                    <tr>
                      <th>Sr. No.</th>
                      <th>Visit</th>
                      <th>Date</th>
                      <th>Subject</th>
                      <th>Site</th>
                      <th>Template</th>
                      <th>Status</th>
                      <th>Panels</th>
                      <th>Open Queries</th>
                      <th>Total Queries</th>
                      <th>SLA</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($visits as $row)
                      <tr>
                        <td>{{ ($visits->firstItem() ?: 1) + $loop->index }}</td>
                        <td>{{ $row->visit_name }}</td>
                        <td>{{ optional($row->visit_date)->format('d M Y') ?: 'N/A' }}</td>
                        <td>{{ $row->subject->subject_code }}</td>
                        <td>{{ $row->site->site_code }}</td>
                        <td>{{ $row->visitTemplate?->name ?: 'Manual' }}</td>
                        <td>{{ ucwords(str_replace('-', ' ', $row->status)) }}</td>
                        <td>{{ $row->panels_count }}</td>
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
                          <div class="visit-actions">
                            @if ($row->panels_count > 0)
                              <a class="btn btn-sm btn-outline-primary"
                                href="{{ admin_url('visit-panels/' . $row->id) }}">Open Panels</a>
                            @else
                              <span class="no-panels-badge">No Panels</span>
                            @endif
                            @if ($canEditVisits)
                              <x-edit-button :url="admin_url('visits/update/' . $row->id . '?study_id=' . $row->study_id . '&site_id=' . $row->site_id . '&subject_id=' . $row->subject_id)" tooltip="Edit Visit" />
                            @endif
                            @if ($canDeleteVisits)
                              <x-delete-button :id="$row->id" tooltip="Delete Visit" />
                            @endif
                          </div>
                        </td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="12" class="text-center text-muted">{{ $visitEmptyText }}</td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
            <div class="card-footer">{{ $visits->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @if ($canManageVisits)
    <script>
      const visitBuilderPanel = document.getElementById('visitBuilderPanel');
      const toggleVisitBuilderButton = document.getElementById('toggleVisitBuilder');
      const visitBuilderToggleIcon = document.getElementById('visitBuilderToggleIcon');
      const openVisitBuilderButton = document.getElementById('openVisitBuilder');
      const siteMap = @json($siteMap);
      const subjectMap = @json($subjectMap);
      const visitTemplateMap = @json($visitTemplateMap);
      const visitStudySelect = document.getElementById('visitStudySelect');
      const visitSiteSelect = document.getElementById('visitSiteSelect');
      const visitSubjectSelect = document.getElementById('visitSubjectSelect');
      const visitTemplateSelect = document.getElementById('visitTemplateSelect');
      const manualPanelsShell = document.getElementById('manualPanelsShell');
      const manualPanelTemplateSelect = document.getElementById('manualPanelTemplateSelect');

      function syncVisitBuilderState() {
        const isCollapsed = visitBuilderPanel.classList.contains('collapsed');
        visitBuilderToggleIcon.textContent = isCollapsed ? '+' : '-';
        toggleVisitBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' :
          'Hide Builder';
      }

      toggleVisitBuilderButton.addEventListener('click', function() {
        visitBuilderPanel.classList.toggle('collapsed');
        syncVisitBuilderState();
      });

      if (openVisitBuilderButton) {
        openVisitBuilderButton.addEventListener('click', function() {
          visitBuilderPanel.classList.remove('collapsed');
          syncVisitBuilderState();
          window.scrollTo({
            top: 0,
            behavior: 'smooth'
          });
        });
      }

      function setSelectOptions(selectElement, items, selectedValue, includeBlank, blankLabel) {
        const currentValue = selectedValue ? String(selectedValue) : '';
        selectElement.innerHTML = '';

        if (includeBlank) {
          const blankOption = new Option(blankLabel, '');
          selectElement.add(blankOption);
        }

        items.forEach(function(item) {
          const option = new Option(item.label, item.id, false, String(item.id) === currentValue);
          selectElement.add(option);
        });

        $(selectElement).trigger('change.select2');
      }

      function syncManualPanelsVisibility() {
        if (!manualPanelsShell || !visitTemplateSelect) {
          return;
        }

        const isManualVisit = !visitTemplateSelect.value;
        manualPanelsShell.classList.toggle('collapsed', !isManualVisit);

        if (!isManualVisit && manualPanelTemplateSelect) {
          $(manualPanelTemplateSelect).val(null).trigger('change');
        }
      }

      function syncVisitBuilderOptions() {
        const selectedStudyId = visitStudySelect.value;
        const selectedSiteId = visitSiteSelect.dataset.selectedValue || visitSiteSelect.value;
        const selectedSubjectId = visitSubjectSelect.dataset.selectedValue || visitSubjectSelect.value;
        const selectedTemplateId = visitTemplateSelect.dataset.selectedValue || visitTemplateSelect.value;

        const studySites = siteMap[selectedStudyId] || [];
        const studySubjects = (subjectMap[selectedStudyId] || []).filter(function(subject) {
          return !selectedSiteId || String(subject.site_id) === String(selectedSiteId);
        });
        const studyTemplates = visitTemplateMap[selectedStudyId] || [];

        setSelectOptions(visitSiteSelect, studySites, selectedSiteId, false, '');
        const effectiveSiteId = visitSiteSelect.value;
        const filteredSubjects = (subjectMap[selectedStudyId] || []).filter(function(subject) {
          return !effectiveSiteId || String(subject.site_id) === String(effectiveSiteId);
        });
        setSelectOptions(visitSubjectSelect, filteredSubjects, selectedSubjectId, false, '');
        setSelectOptions(visitTemplateSelect, studyTemplates, selectedTemplateId, true, 'Custom / Manual');

        visitSiteSelect.dataset.selectedValue = '';
        visitSubjectSelect.dataset.selectedValue = '';
        visitTemplateSelect.dataset.selectedValue = '';
      }

      if (visitStudySelect && visitSiteSelect && visitSubjectSelect && visitTemplateSelect) {
        visitSiteSelect.dataset.selectedValue = visitSiteSelect.value;
        visitSubjectSelect.dataset.selectedValue = visitSubjectSelect.value;
        visitTemplateSelect.dataset.selectedValue = visitTemplateSelect.value;

        visitStudySelect.addEventListener('change', function() {
          visitSiteSelect.dataset.selectedValue = '';
          visitSubjectSelect.dataset.selectedValue = '';
          visitTemplateSelect.dataset.selectedValue = '';
          syncVisitBuilderOptions();
          syncManualPanelsVisibility();
        });

        visitSiteSelect.addEventListener('change', function() {
          visitSubjectSelect.dataset.selectedValue = '';
          syncVisitBuilderOptions();
        });

        visitTemplateSelect.addEventListener('change', syncManualPanelsVisibility);

        syncVisitBuilderOptions();
        syncManualPanelsVisibility();
      }

      syncVisitBuilderState();
    </script>
  @endif
  @include('admin.js.delete-data')
@endsection
