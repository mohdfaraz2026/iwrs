@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Visit Templates</title>
  <style>
    .template-builder-shell {
      width: 100%;
      margin-bottom: 24px;
      border: 0 !important;
      overflow: hidden;
    }

    .template-list-shell {
      border: 0 !important;
      overflow: hidden;
    }

    .template-builder-shell .card-header,
    .template-list-shell .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .template-builder-shell .card-title,
    .template-list-shell .card-title {
      color: #fff;
    }

    .template-builder-shell .btn-outline-primary {
      border-color: rgba(255, 255, 255, 0.28);
      color: #fff;
      background: rgba(255, 255, 255, 0.06);
    }

    .template-builder-shell .btn-outline-primary:hover {
      background: rgba(255, 255, 255, 0.14);
      border-color: rgba(255, 255, 255, 0.42);
    }

    .template-builder-shell .card-body,
    .template-list-shell .card-body,
    .template-list-shell .card-footer {
      background: rgba(255, 255, 255, 0.96);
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

    .visit-builder-card .form-control,
    .visit-builder-card .form-select {
      min-height: calc(1.5em + 0.6rem + 2px);
      padding: 0.3rem 0.6rem;
      font-size: 0.9rem;
    }

  </style>
@endpush
@section('main-section')
  @php
    $selectedForms = old('form_template_ids', $visitTemplate?->forms->pluck('id')->all() ?? []);
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Visit Templates',
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => 'Visit Templates']],
      ])
      <x-result-notification-field />
      <div class="row">
        <div class="col-lg-12">
          <div class="card template-builder-shell visit-builder-card">
            <div class="card-header">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <h4 class="card-title mb-1">{{ $visitTemplate ? 'Update Visit Template' : 'Create Visit Template' }}</h4>
                  <div class="builder-helper">Use this builder only when you want to add or edit a visit template. Browse
                    existing templates in the list below.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary builder-toggle"
                  id="toggleVisitTemplateBuilder">
                  <span id="visitBuilderToggleIcon">{{ $visitTemplate ? '-' : '+' }}</span>
                  <span>{{ $visitTemplate ? 'Hide Builder' : 'Show Builder' }}</span>
                </button>
              </div>
            </div>
            <div class="card-body builder-panel {{ $visitTemplate ? '' : 'collapsed' }}" id="visitTemplateBuilderPanel">
              <form method="POST"
                action="{{ $visitTemplate ? admin_url('visit-templates/update/' . $visitTemplate->id) : admin_url('visit-templates/store') }}">
                @csrf
                <div class="row">
                  <div class="col-md-3 mb-3">
                    <label class="form-label">Study</label>
                    <select name="study_id" class="form-control select2">
                      @foreach ($studies as $study)
                        <option value="{{ $study->id }}" @selected(old('study_id', $visitTemplate?->study_id) == $study->id)>{{ $study->protocol_number }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-md-4 mb-3">
                    <label class="form-label">Visit Name</label>
                    <input type="text" name="name" class="form-control"
                      value="{{ old('name', $visitTemplate?->name) }}">
                  </div>
                  <div class="col-md-1 mb-3">
                    <label class="form-label">Position</label>
                    <input type="number" min="1" name="position" class="form-control"
                      value="{{ old('position', $visitTemplate?->position ?? 1) }}">
                  </div>
                  <div class="col-md-4 mb-3">
                    <label class="form-label">Window Label</label>
                    <input type="text" name="window_label" class="form-control"
                      value="{{ old('window_label', $visitTemplate?->window_label) }}" placeholder="DAY - 0 to DAY 21">
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label">Assign Forms</label>
                  <select name="form_template_ids[]" class="form-control" data-placeholder="Click to select form templates" multiple>
                    @foreach ($formTemplates as $form)
                      <option value="{{ $form->id }}" @selected(in_array($form->id, $selectedForms))>{{ $form->title }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" name="status" value="1" id="visitTemplateStatus"
                    @checked(old('status', $visitTemplate?->status ?? true))>
                  <label class="form-check-label" for="visitTemplateStatus">Active</label>
                </div>
                <div class="d-flex gap-2">
                  <button class="btn btn-primary"
                    type="submit">{{ $visitTemplate ? 'Update Template' : 'Save Template' }}</button>
                  @if ($visitTemplate)
                    <a class="btn btn-light" href="{{ admin_url('visit-templates') }}">Cancel</a>
                  @endif
                </div>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-12">
          <div class="card template-list-shell">
            <div class="card-header">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h4 class="card-title mb-0">Visit Templates</h4>
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <form method="GET" action="{{ admin_url('visit-templates') }}"
                    class="d-flex align-items-center gap-2 legacy-filter-shell p-2 mb-0">
                    <select name="filter_study_id" class="form-control form-control-sm" onchange="this.form.submit()">
                      <option value="">All studies</option>
                      @foreach ($studies as $study)
                        <option value="{{ $study->id }}" @selected($selectedStudyId == $study->id)>{{ $study->protocol_number }}
                        </option>
                      @endforeach
                    </select>
                  </form>
                  @if (!$visitTemplate)
                    <button type="button" class="btn btn-sm btn-primary" id="openVisitTemplateBuilder">Create New
                      Template</button>
                  @endif
                </div>
              </div>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-bordered align-middle mb-0 legacy-table">
                <thead>
                  <tr>
                    <th>Sr. No.</th>
                    <th>Study</th>
                    <th>Visit</th>
                    <th>Window</th>
                    <th>Forms</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($visitTemplates as $row)
                    <tr>
                      <td>{{ ($visitTemplates->firstItem() ?: 1) + $loop->index }}</td>
                      <td>{{ $row->study->protocol_number }}</td>
                      <td>{{ $row->position }}. {{ $row->name }}</td>
                      <td>{{ $row->window_label ?: 'N/A' }}</td>
                      <td>{{ $row->forms_count }}</td>
                      <td class="text-nowrap">
                        <x-edit-button :url="admin_url('visit-templates/update/' . $row->id)" tooltip="Edit Visit Template" />
                        <x-delete-button :id="$row->id" :url="admin_url('visit-templates/delete/' . $row->id)"
                          module="visit-templates" tooltip="Delete Visit Template"
                          confirmMessage="Delete this visit template?" />
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center text-muted">No visit templates found.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div class="card-footer">{{ $visitTemplates->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    const visitTemplateBuilderPanel = document.getElementById('visitTemplateBuilderPanel');
    const toggleVisitTemplateBuilderButton = document.getElementById('toggleVisitTemplateBuilder');
    const visitBuilderToggleIcon = document.getElementById('visitBuilderToggleIcon');
    const openVisitTemplateBuilderButton = document.getElementById('openVisitTemplateBuilder');

    function syncVisitBuilderToggleState() {
      const isCollapsed = visitTemplateBuilderPanel.classList.contains('collapsed');
      visitBuilderToggleIcon.textContent = isCollapsed ? '+' : '-';
      toggleVisitTemplateBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' :
        'Hide Builder';
    }

    toggleVisitTemplateBuilderButton.addEventListener('click', function() {
      visitTemplateBuilderPanel.classList.toggle('collapsed');
      syncVisitBuilderToggleState();
    });

    if (openVisitTemplateBuilderButton) {
      openVisitTemplateBuilderButton.addEventListener('click', function() {
        visitTemplateBuilderPanel.classList.remove('collapsed');
        syncVisitBuilderToggleState();
        window.scrollTo({
          top: 0,
          behavior: 'smooth'
        });
      });
    }
    syncVisitBuilderToggleState();
  </script>
  @include('admin.js.delete-data')
@endsection
