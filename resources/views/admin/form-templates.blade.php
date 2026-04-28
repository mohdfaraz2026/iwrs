@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Form Templates</title>
  <style>
    .template-builder-shell,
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

    .field-builder-card {
      background: #f8fbff;
      border: 1px solid #d8e4f0;
      border-radius: 10px;
      padding: 12px;
    }

    .field-row {
      background: #fff;
      border: 1px solid #dbe5ef;
      border-radius: 10px;
      padding: 12px;
    }

    .field-row-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 10px;
      cursor: pointer;
    }

    .field-row-title {
      font-size: 0.9rem;
      font-weight: 600;
      color: #243244;
    }

    .field-row-toggle {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 24px;
      height: 24px;
      border-radius: 999px;
      background: #eef4fa;
      color: #35506c;
      font-size: 0.85rem;
      font-weight: 700;
      border: 1px solid #d6e1ec;
    }

    .field-row-actions {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .field-row-body.collapsed {
      display: none;
    }

    .field-row .form-label {
      font-size: 0.78rem;
      font-weight: 600;
      margin-bottom: 0.25rem;
      color: #526579;
    }

    .field-row .form-control,
    .field-row .form-select {
      min-height: calc(1.5em + 0.55rem + 2px);
      padding: 0.275rem 0.55rem;
      font-size: 0.85rem;
    }

    .field-row textarea.form-control {
      min-height: 72px;
    }

    .field-row .form-check-label,
    .field-row small {
      font-size: 0.78rem;
    }

    .field-builder-footer {
      border-top: 1px dashed #c8d7e6;
      margin-top: 12px;
      padding-top: 12px;
    }

    .template-builder-shell {
      width: 100%;
      margin-bottom: 24px;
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
  </style>
@endpush
@section('main-section')
  @php
    $existingFields = $formTemplate?->fields ?? collect();
    $fieldRows = $existingFields->count()
        ? $existingFields
        : collect([
            (object) [
                'label' => '',
                'field_key' => '',
                'type' => 'text',
                'options' => [],
                'placeholder' => '',
                'is_required' => false,
                'settings' => [],
            ],
        ]);
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Form Templates',
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => 'Form Templates']],
      ])
      <x-result-notification-field />
      <div class="row">
        <div class="col-lg-12">
          <div class="card template-builder-shell">
            <div class="card-header">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <h4 class="card-title mb-1">{{ $formTemplate ? 'Update Form Template' : 'Create Form Template' }}</h4>
                  <div class="builder-helper">Use this section only when you want to add or edit a template. The template
                    list stays separate below for easier browsing.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary builder-toggle" id="toggleTemplateBuilder">
                  <span id="builderToggleIcon">{{ $formTemplate ? '-' : '+' }}</span>
                  <span>{{ $formTemplate ? 'Hide Builder' : 'Show Builder' }}</span>
                </button>
              </div>
            </div>
            <div class="card-body builder-panel {{ $formTemplate ? '' : 'collapsed' }}" id="templateBuilderPanel">
              <form method="POST"
                action="{{ $formTemplate ? admin_url('form-templates/update/' . $formTemplate->id) : admin_url('form-templates/store') }}">
                @csrf
                <div class="mb-3">
                  <label class="form-label">Title</label>
                  <input type="text" name="title" class="form-control"
                    value="{{ old('title', $formTemplate?->title) }}">
                </div>
                <div class="mb-3">
                  <label class="form-label">Description</label>
                  <textarea name="description" class="form-control" rows="2">{{ old('description', $formTemplate?->description) }}</textarea>
                </div>
                <div class="form-check form-switch mb-3">
                  <input class="form-check-input" type="checkbox" name="status" value="1" id="formStatus"
                    @checked(old('status', $formTemplate?->status ?? true))>
                  <label class="form-check-label" for="formStatus">Active</label>
                </div>

                <div class="field-builder-card">
                  <div class="mb-3">
                    <strong>Fields</strong>
                    <div class="text-muted small mt-1">Build the screening step by step. Add a new field only when you
                      need one.</div>
                  </div>
                  <div id="fieldRows">
                    @foreach ($fieldRows as $index => $field)
                      <div class="field-row mb-3">
                        <div class="field-row-header">
                          <div class="d-flex align-items-center gap-2">
                            <span class="field-row-toggle">-</span>
                            <div class="field-row-title">Field {{ $index + 1 }}</div>
                          </div>
                          <div class="field-row-actions">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-field-row">Remove</button>
                          </div>
                        </div>
                        <div class="field-row-body">
                          <div class="row">
                            <div class="col-md-6 mb-2">
                              <label class="form-label">Label</label>
                              <input type="text" name="field_label[]" class="form-control form-control-sm"
                                value="{{ old('field_label.' . $index, $field->label) }}">
                            </div>
                            <div class="col-md-6 mb-2">
                              <label class="form-label">Key</label>
                              <input type="text" name="field_key[]" class="form-control form-control-sm"
                                value="{{ old('field_key.' . $index, $field->field_key) }}">
                            </div>
                            <div class="col-md-4 mb-2">
                              <label class="form-label">Type</label>
                              <select name="field_type[]" class="form-control form-control-sm">
                                @foreach ($fieldTypes as $label => $type)
                                  <option value="{{ $type }}" @selected(old('field_type.' . $index, $field->type) === $type)>{{ $label }}
                                  </option>
                                @endforeach
                              </select>
                            </div>
                            <div class="col-md-5 mb-2">
                              <label class="form-label">Options</label>
                              <textarea name="field_options[]" class="form-control form-control-sm" rows="2" placeholder="One option per line">{{ old('field_options.' . $index, implode("\n", $field->options ?? [])) }}</textarea>
                            </div>
                            <div class="col-md-3 mb-2">
                              <label class="form-label">Placeholder</label>
                              <input type="text" name="field_placeholder[]" class="form-control form-control-sm"
                                value="{{ old('field_placeholder.' . $index, $field->placeholder) }}">
                            </div>
                            <div class="col-md-12 mb-2">
                              <label class="form-label">Settings / Columns</label>
                              <textarea name="field_settings[]" class="form-control form-control-sm" rows="3"
                                placeholder='For table: column_key|Column Label|type|required(yes/no)|option1,option2'>{{ old(
                                    'field_settings.' . $index,
                                    collect($field->settings['columns'] ?? [])->map(
                                            fn($column) => implode('|', [
                                                $column['key'] ?? '',
                                                $column['label'] ?? '',
                                                $column['type'] ?? 'text',
                                                !empty($column['required']) ? 'yes' : 'no',
                                                implode(',', $column['options'] ?? []),
                                            ]),
                                        )->implode("\n"),
                                ) }}</textarea>
                              <small class="text-muted">For repeatable table fields, add one column per line. Example:
                                `history_term|Medical History term / Surgical procedure|text|yes|`</small>
                            </div>
                          </div>
                          <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="field_required[]"
                              value="{{ $index }}" @checked(old('field_required.' . $index, $field->is_required))>
                            <label class="form-check-label">Required</label>
                          </div>
                        </div>
                      </div>
                    @endforeach
                  </div>
                  <div class="field-builder-footer">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addFieldRow">Add Field</button>
                  </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                  <button class="btn btn-primary"
                    type="submit">{{ $formTemplate ? 'Update Template' : 'Save Template' }}</button>
                  @if ($formTemplate)
                    <a class="btn btn-light" href="{{ admin_url('form-templates') }}">Cancel</a>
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
                <h4 class="card-title mb-0">Form Templates</h4>
                @if (!$formTemplate)
                  <button type="button" class="btn btn-sm btn-primary" id="openTemplateBuilder">Create New
                    Template</button>
                @endif
              </div>
            </div>
            <div class="card-body table-responsive">
              <table class="table table-bordered align-middle mb-0 legacy-table">
                <thead>
                  <tr>
                    <th>Sr. No.</th>
                    <th>Title</th>
                    <th>Key</th>
                    <th>Fields</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($formTemplates as $row)
                    <tr>
                      <td>{{ ($formTemplates->firstItem() ?: 1) + $loop->index }}</td>
                      <td>{{ $row->title }}</td>
                      <td>{{ $row->key }}</td>
                      <td>{{ $row->fields_count }}</td>
                      <td>{{ $row->status ? 'Active' : 'Inactive' }}</td>
                      <td class="text-nowrap">
                        <x-edit-button :url="admin_url('form-templates/update/' . $row->id)" tooltip="Edit Form Template" />
                        <x-delete-button :id="$row->id" :url="admin_url('form-templates/delete/' . $row->id)"
                          module="form-templates" tooltip="Delete Form Template"
                          confirmMessage="Delete this form template?" />
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center text-muted">No form templates found.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div class="card-footer">{{ $formTemplates->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    const templateBuilderPanel = document.getElementById('templateBuilderPanel');
    const toggleTemplateBuilderButton = document.getElementById('toggleTemplateBuilder');
    const builderToggleIcon = document.getElementById('builderToggleIcon');
    const openTemplateBuilderButton = document.getElementById('openTemplateBuilder');

    function syncBuilderToggleState() {
      const isCollapsed = templateBuilderPanel.classList.contains('collapsed');
      builderToggleIcon.textContent = isCollapsed ? '+' : '-';
      toggleTemplateBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' :
        'Hide Builder';
    }

    toggleTemplateBuilderButton.addEventListener('click', function() {
      templateBuilderPanel.classList.toggle('collapsed');
      syncBuilderToggleState();
    });

    if (openTemplateBuilderButton) {
      openTemplateBuilderButton.addEventListener('click', function() {
        templateBuilderPanel.classList.remove('collapsed');
        syncBuilderToggleState();
        window.scrollTo({
          top: 0,
          behavior: 'smooth'
        });
      });
    }

    syncBuilderToggleState();

    function updateFieldNumbers() {
      document.querySelectorAll('#fieldRows .field-row').forEach(function(row, index) {
        const title = row.querySelector('.field-row-title');
        if (title) {
          title.textContent = 'Field ' + (index + 1);
        }
      });
    }

    document.getElementById('addFieldRow').addEventListener('click', function() {
      const container = document.getElementById('fieldRows');
      const index = container.querySelectorAll('.field-row').length;
      const row = document.createElement('div');
      row.className = 'field-row mb-3';
      row.innerHTML = `
        <div class="field-row-header">
          <div class="d-flex align-items-center gap-2">
            <span class="field-row-toggle">-</span>
            <div class="field-row-title">Field ${index + 1}</div>
          </div>
          <div class="field-row-actions">
            <button type="button" class="btn btn-sm btn-outline-danger remove-field-row">Remove</button>
          </div>
        </div>
        <div class="field-row-body">
        <div class="row">
          <div class="col-md-6 mb-2"><label class="form-label">Label</label><input type="text" name="field_label[]" class="form-control form-control-sm"></div>
          <div class="col-md-6 mb-2"><label class="form-label">Key</label><input type="text" name="field_key[]" class="form-control form-control-sm"></div>
          <div class="col-md-4 mb-2"><label class="form-label">Type</label><select name="field_type[]" class="form-control form-control-sm">
            @foreach ($fieldTypes as $label => $type)
              <option value="{{ $type }}">{{ $label }}</option>
            @endforeach
          </select></div>
          <div class="col-md-5 mb-2"><label class="form-label">Options</label><textarea name="field_options[]" class="form-control form-control-sm" rows="2" placeholder="One option per line"></textarea></div>
          <div class="col-md-3 mb-2"><label class="form-label">Placeholder</label><input type="text" name="field_placeholder[]" class="form-control form-control-sm"></div>
          <div class="col-md-12 mb-2"><label class="form-label">Settings / Columns</label><textarea name="field_settings[]" class="form-control form-control-sm" rows="3" placeholder="For table: column_key|Column Label|type|required(yes/no)|option1,option2"></textarea></div>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="field_required[]" value="${index}">
          <label class="form-check-label">Required</label>
        </div>
        </div>`;
      container.appendChild(row);
      updateFieldNumbers();
    });

    document.addEventListener('click', function(event) {
      const header = event.target.closest('.field-row-header');
      if (header && !event.target.classList.contains('remove-field-row')) {
        const row = header.closest('.field-row');
        const body = row?.querySelector('.field-row-body');
        const toggle = row?.querySelector('.field-row-toggle');
        body?.classList.toggle('collapsed');
        if (toggle) {
          toggle.textContent = body?.classList.contains('collapsed') ? '+' : '-';
        }
        return;
      }

      if (!event.target.classList.contains('remove-field-row')) {
        return;
      }

      event.target.closest('.field-row')?.remove();
      updateFieldNumbers();
    });
  </script>
  @include('admin.js.delete-data')
@endsection
