@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Visit Panels</title>
  <style>
    .panel-shell { display: grid; grid-template-columns: 300px 1fr; gap: 20px; }
    .panel-nav { background: #edf3f8; border: 1px solid #d4dee8; border-radius: 10px; padding: 18px; }
    .panel-nav-group-title { font-weight: 700; color: #243244; margin-bottom: 12px; }
    .visit-group { margin-bottom: 14px; border-bottom: 1px solid #d9e2eb; padding-bottom: 10px; }
    .visit-group:last-child { margin-bottom: 0; border-bottom: none; padding-bottom: 0; }
    .visit-heading { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-weight: 700; color: #233140; margin-bottom: 8px; }
    .visit-window { display: block; font-size: 12px; color: #5f7285; font-weight: 600; }
    .panel-subnav { padding-left: 14px; }
    .panel-link { display: flex; align-items: center; justify-content: space-between; gap: 8px; text-decoration: none; color: #233140; padding: 9px 10px; border-radius: 8px; margin-bottom: 6px; }
    .panel-link.active { background: #dbe7f2; color: #0d3b66; }
    .panel-status { font-size: 11px; padding: 3px 7px; border-radius: 999px; }
    .panel-status.completed { background: #d4edda; color: #24613a; }
    .panel-status.in-progress { background: #fff3cd; color: #8a6d1d; }
    .panel-status.not-started { background: #e2e3e5; color: #4c5157; }
    .panel-content-card { border: 1px solid #d4dee8; border-radius: 12px; overflow: hidden; }
    .panel-content-head { background: #233140; color: #fff; padding: 16px 20px; }
    .visit-meta-chip { display: inline-block; background: #2d3f52; color: #fff; padding: 5px 10px; border-radius: 4px; margin-right: 6px; margin-bottom: 6px; font-size: 12px; }
    .field-row { border-bottom: 1px solid #edf1f5; padding: 14px 18px; }
    .field-row:last-child { border-bottom: none; }
    .field-label { font-weight: 600; color: #44576b; margin-bottom: 8px; display: block; }
    .table-field th, .table-field td { vertical-align: middle; }
    .table-field .btn-add-row { white-space: nowrap; }
    .query-block { margin-top: 12px; padding-top: 12px; border-top: 1px dashed #d8e0e8; }
    .query-summary { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 10px; }
    .query-pill { font-size: 11px; padding: 3px 8px; border-radius: 999px; background: #e9f0f7; color: #35506c; }
    .query-card { border: 1px solid #d8e2ec; border-radius: 8px; padding: 10px 12px; background: #fafcff; margin-bottom: 10px; }
    .query-card.open { border-left: 4px solid #f39c12; }
    .query-card.resolved { border-left: 4px solid #28a745; }
    .query-meta { font-size: 12px; color: #66788b; margin-bottom: 6px; }
    .query-text { color: #243244; margin-bottom: 8px; }
    .query-priority-badge { display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-right: 6px; }
    .query-priority-badge.low { background: #eef4ff; color: #305a9a; }
    .query-priority-badge.medium { background: #fff7e6; color: #b26a00; }
    .query-priority-badge.high { background: #ffe9d8; color: #c2410c; }
    .query-priority-badge.critical { background: #fee2e2; color: #b91c1c; }
    .query-age { font-size: 11px; color: #66788b; margin-left: 6px; }
    .query-resolution { font-size: 13px; color: #35506c; background: #eef7f0; border-radius: 6px; padding: 8px 10px; }
    .query-form textarea { min-height: 82px; }
    .panel-meta-links { padding: 0 18px 16px; }
    .audit-section { border-top: 1px solid #d4dee8; padding: 18px; background: #fbfcfe; }
    .audit-table th, .audit-table td { vertical-align: top; font-size: 0.9rem; }
    @media (max-width: 991px) { .panel-shell { grid-template-columns: 1fr; } }
  </style>
@endpush
@section('main-section')
  @php
    $canEditVisits = has_admin_permission('visits', 'edit');
    $canAddQueries = has_admin_permission('queries', 'add');
    $canEditQueries = has_admin_permission('queries', 'edit');
  @endphp
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Visit Panels',
          'breadcrumbs' => [
              ['label' => 'Admin', 'url' => admin_url('dashboard')],
              ['label' => 'Studies', 'url' => admin_url('studies')],
              ['label' => 'Sites', 'url' => admin_url('sites?study_id=' . $visit->study_id)],
              ['label' => 'Subjects', 'url' => admin_url('subjects?study_id=' . $visit->study_id . '&site_id=' . $visit->site_id)],
              ['label' => 'Visits', 'url' => admin_url('visits?study_id=' . $visit->study_id . '&site_id=' . $visit->site_id . '&subject_id=' . $visit->subject_id)],
              ['label' => $panel->title],
          ],
      ])
      <x-result-notification-field />
      <div class="mb-3">
        <a href="{{ admin_url('visits?study_id=' . $visit->study_id . '&site_id=' . $visit->site_id . '&subject_id=' . $visit->subject_id) }}" class="btn btn-sm btn-light">Back to Subject Visits</a>
      </div>
      <div class="mb-3">
        <span class="visit-meta-chip">{{ $visit->study->protocol_number }}</span>
        <span class="visit-meta-chip">{{ $visit->site->site_code }}</span>
        <span class="visit-meta-chip">{{ $visit->subject->subject_code }}</span>
        <span class="visit-meta-chip">{{ $visit->site->name }}</span>
      </div>
      <div class="panel-shell">
        <aside class="panel-nav">
          <div class="panel-nav-group-title">Subject Visit Tree</div>
          @foreach ($subjectVisits as $subjectVisit)
            @php
              $isCurrentVisit = $subjectVisit->id === $visit->id;
              $visitLabel = $subjectVisit->visitTemplate?->name ?: $subjectVisit->visit_name;
              $windowLabel = $subjectVisit->visitTemplate?->window_label;
            @endphp
            <div class="visit-group">
              <div class="visit-heading">
                <div>
                  <div>{{ strtoupper($visitLabel) }}</div>
                  @if ($windowLabel)
                    <span class="visit-window">({{ $windowLabel }})</span>
                  @endif
                </div>
                <span class="panel-status {{ $isCurrentVisit ? 'completed' : 'not-started' }}">{{ $subjectVisit->panels->count() }} forms</span>
              </div>
              @if ($isCurrentVisit)
                <div class="panel-subnav">
                  @foreach ($subjectVisit->panels as $navPanel)
                    <a class="panel-link {{ $panel->id === $navPanel->id ? 'active' : '' }}" href="{{ admin_url('visit-panels/' . $subjectVisit->id . '/' . $navPanel->id) }}">
                      <span>{{ $navPanel->title }}</span>
                      <span class="panel-status {{ $navPanel->status }}">{{ str_replace('-', ' ', $navPanel->status) }}</span>
                    </a>
                  @endforeach
                </div>
              @else
                <a class="panel-link" href="{{ admin_url('visit-panels/' . $subjectVisit->id) }}">
                  <span>Open Visit</span>
                  <span class="panel-status not-started">view</span>
                </a>
              @endif
            </div>
          @endforeach
        </aside>
        <section class="panel-content-card bg-white">
          <div class="panel-content-head">
            <h2 class="mb-0 fs-2">{{ strtoupper($panel->title) }} - {{ strtoupper($visit->visit_name) }}</h2>
          </div>
          @if ($canEditVisits)
            <form method="POST" action="{{ admin_url('visit-panels/' . $visit->id . '/' . $panel->id) }}">
              @csrf
          @endif
            @foreach ((array) $panel->schema as $field)
              @php
                $value = old($field['key'], $panel->form_data[$field['key']] ?? '');
                $fieldQueries = $queryEntries->where('field_key', $field['key'])->values();
                $openFieldQueries = $fieldQueries->where('status', 'open');
              @endphp
              <div class="field-row" id="query-{{ $field['key'] }}">
                <label class="field-label">{{ $field['label'] }}</label>
                @if (!$canEditVisits)
                  @if ($field['type'] === 'table')
                    @php
                      $columns = (array) ($field['settings']['columns'] ?? []);
                      $rows = is_array($value) && !empty($value) ? $value : [];
                    @endphp
                    <div class="table-responsive table-field">
                      <table class="table table-sm table-bordered align-middle mb-0">
                        <thead>
                          <tr>
                            @foreach ($columns as $column)
                              <th>{{ $column['label'] }}</th>
                            @endforeach
                          </tr>
                        </thead>
                        <tbody>
                          @forelse ($rows as $row)
                            <tr>
                              @foreach ($columns as $column)
                                @php
                                  $columnValue = $row[$column['key']] ?? null;
                                @endphp
                                <td>{{ is_bool($columnValue) ? ($columnValue ? 'Yes' : 'No') : ($columnValue ?: 'N/A') }}</td>
                              @endforeach
                            </tr>
                          @empty
                            <tr>
                              <td colspan="{{ max(count($columns), 1) }}" class="text-muted">No data entered.</td>
                            </tr>
                          @endforelse
                        </tbody>
                      </table>
                    </div>
                  @else
                    <div class="form-control bg-light">{{ is_bool($value) ? ($value ? 'Yes' : 'No') : ($value !== '' && $value !== null ? $value : 'N/A') }}</div>
                  @endif
                @elseif ($field['type'] === 'textarea')
                  <textarea name="{{ $field['key'] }}" rows="3" class="form-control">{{ $value }}</textarea>
                @elseif ($field['type'] === 'radio')
                  <div>
                    @foreach (($field['options'] ?? []) as $option)
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="{{ $field['key'] }}" value="{{ $option }}" id="{{ $field['key'] . '_' . \Illuminate\Support\Str::slug($option) }}" @checked($value === $option)>
                        <label class="form-check-label" for="{{ $field['key'] . '_' . \Illuminate\Support\Str::slug($option) }}">{{ $option }}</label>
                      </div>
                    @endforeach
                  </div>
                @elseif ($field['type'] === 'select')
                  <select name="{{ $field['key'] }}" class="form-control">
                    <option value="">Select</option>
                    @foreach ($field['options'] as $option)
                      <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
                    @endforeach
                  </select>
                @elseif ($field['type'] === 'checkbox')
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="{{ $field['key'] }}" value="1" id="{{ $field['key'] }}" @checked((bool) $value)>
                    <label class="form-check-label" for="{{ $field['key'] }}">Yes</label>
                  </div>
                @elseif ($field['type'] === 'table')
                  @php
                    $columns = (array) ($field['settings']['columns'] ?? []);
                    $rows = is_array($value) && !empty($value) ? $value : [[]];
                  @endphp
                  <div class="table-responsive table-field">
                    <table class="table table-bordered align-middle mb-3" data-table-field="{{ $field['key'] }}">
                      <thead>
                        <tr>
                          @foreach ($columns as $column)
                            <th>{{ $column['label'] }}</th>
                          @endforeach
                          <th style="width: 120px;">Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach ($rows as $rowIndex => $row)
                          <tr>
                            @foreach ($columns as $column)
                              @php
                                $columnKey = $column['key'];
                                $columnValue = $row[$columnKey] ?? null;
                              @endphp
                              <td>
                                @if (($column['type'] ?? 'text') === 'select')
                                  <select name="{{ $field['key'] }}[{{ $rowIndex }}][{{ $columnKey }}]" class="form-control">
                                    <option value="">Select</option>
                                    @foreach (($column['options'] ?? []) as $option)
                                      <option value="{{ $option }}" @selected($columnValue === $option)>{{ $option }}</option>
                                    @endforeach
                                  </select>
                                @elseif (($column['type'] ?? 'text') === 'checkbox')
                                  <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="{{ $field['key'] }}[{{ $rowIndex }}][{{ $columnKey }}]" value="1" @checked((bool) $columnValue)>
                                  </div>
                                @else
                                  <input type="{{ $column['type'] ?? 'text' }}" name="{{ $field['key'] }}[{{ $rowIndex }}][{{ $columnKey }}]" class="form-control" value="{{ $columnValue }}">
                                @endif
                              </td>
                            @endforeach
                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-table-row">Remove</button></td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-primary btn-add-row" data-field-key="{{ $field['key'] }}">Add Row</button>
                    <template id="tpl-{{ $field['key'] }}">
                      <tr>
                        @foreach ($columns as $column)
                          <td>
                            @if (($column['type'] ?? 'text') === 'select')
                              <select class="form-control" data-column-name="{{ $column['key'] }}">
                                <option value="">Select</option>
                                @foreach (($column['options'] ?? []) as $option)
                                  <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                              </select>
                            @elseif (($column['type'] ?? 'text') === 'checkbox')
                              <div class="form-check">
                                <input type="checkbox" class="form-check-input" value="1" data-column-name="{{ $column['key'] }}">
                              </div>
                            @else
                              <input type="{{ $column['type'] ?? 'text' }}" class="form-control" data-column-name="{{ $column['key'] }}">
                            @endif
                          </td>
                        @endforeach
                        <td><button type="button" class="btn btn-sm btn-outline-danger remove-table-row">Remove</button></td>
                      </tr>
                    </template>
                @else
                  <input type="{{ $field['type'] }}" name="{{ $field['key'] }}" class="form-control" value="{{ $value }}">
                @endif
                <div class="query-block">
                  <div class="query-summary">
                    <span class="query-pill">{{ $fieldQueries->count() }} query(s)</span>
                    @if ($openFieldQueries->isNotEmpty())
                      <span class="query-pill">{{ $openFieldQueries->count() }} open</span>
                    @endif
                  </div>
                  @foreach ($fieldQueries as $query)
                    <div class="query-card {{ $query->status }}">
                      <div class="query-meta">
                        <span class="query-priority-badge {{ $query->priority }}">{{ ucfirst($query->priority) }}</span>
                        <strong>{{ ucfirst($query->status) }}</strong>
                        by {{ $query->raisedBy?->name ?: 'System' }}
                        on {{ $query->created_at?->format('d M Y h:i A') ?: 'N/A' }}
                        <span class="query-age">{{ $query->ageInDays() }} day(s)</span>
                      </div>
                      <div class="query-text">{{ $query->query_text }}</div>
                      @if ($query->status === 'resolved')
                        <div class="query-resolution">
                          <strong>Resolved</strong>
                          by {{ $query->resolvedBy?->name ?: 'System' }}
                          @if ($query->resolved_at)
                            on {{ $query->resolved_at->format('d M Y h:i A') }}
                          @endif
                          @if ($query->resolution_note)
                            <div class="mt-1">{{ $query->resolution_note }}</div>
                          @endif
                        </div>
                      @elseif ($canEditQueries)
                        <form method="POST" action="{{ admin_url('visit-panels/' . $visit->id . '/' . $panel->id . '/queries/' . $query->id . '/resolve') }}" class="mt-2">
                          @csrf
                            <div class="mb-2">
                              <textarea name="resolution_note" rows="2" class="form-control form-control-sm" placeholder="Resolution note (optional)"></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-success">Resolve Query</button>
                        </form>
                      @endif
                    </div>
                  @endforeach
                  @if ($canAddQueries)
                    <form method="POST" action="{{ admin_url('visit-panels/' . $visit->id . '/' . $panel->id . '/queries') }}" class="query-form">
                      @csrf
                      <input type="hidden" name="field_key" value="{{ $field['key'] }}">
                      <div class="mb-2">
                        <textarea name="query_text" class="form-control form-control-sm" placeholder="Raise a field query for {{ $field['label'] }}"></textarea>
                      </div>
                      <div class="d-flex flex-wrap align-items-center gap-2">
                        <select name="priority" class="form-control form-control-sm" style="max-width: 180px;">
                          <option value="medium">Medium Priority</option>
                          <option value="low">Low Priority</option>
                          <option value="high">High Priority</option>
                          <option value="critical">Critical Priority</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-warning">Raise Query</button>
                      </div>
                    </form>
                  @endif
                </div>
              </div>
            @endforeach
            <div class="panel-meta-links">
              <a href="#audit-trail" class="me-3 text-decoration-none">Audit Trail</a>
              <a href="javascript:void(0)" class="text-decoration-none">Printable View</a>
            </div>
            @if ($canEditVisits)
              <div class="p-3 border-top">
                <button class="btn btn-primary" type="submit">Save Panel</button>
              </div>
            </form>
            @endif
          <div class="audit-section" id="audit-trail">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h4 class="mb-0">Audit Trail</h4>
              <span class="text-muted small">{{ $auditEntries->count() }} change(s)</span>
            </div>
            @if ($auditEntries->isEmpty())
              <div class="text-muted">No audit history yet for this panel.</div>
            @else
              <div class="table-responsive">
                <table class="table table-sm table-bordered audit-table mb-0">
                  <thead>
                    <tr>
                      <th style="width: 170px;">Changed At</th>
                      <th style="width: 180px;">Changed By</th>
                      <th style="width: 220px;">Field</th>
                      <th>Old Value</th>
                      <th>New Value</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($auditEntries as $audit)
                      <tr>
                        <td>{{ $audit->created_at?->format('d M Y h:i A') ?: 'N/A' }}</td>
                        <td>{{ $audit->changedBy?->name ?: 'System' }}</td>
                        <td>{{ $audit->field_label }}</td>
                        <td><x-audit-value :value="$audit->old_value" /></td>
                        <td><x-audit-value :value="$audit->new_value" /></td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>
        </section>
      </div>
    </div>
  </div>
  @if ($canEditVisits)
    <script>
      document.querySelectorAll('.btn-add-row').forEach(function(button) {
        button.addEventListener('click', function() {
          const fieldKey = this.dataset.fieldKey;
          const table = document.querySelector('table[data-table-field="' + fieldKey + '"] tbody');
          const template = document.getElementById('tpl-' + fieldKey);
          const nextIndex = table.querySelectorAll('tr').length;
          const fragment = template.content.cloneNode(true);

          fragment.querySelectorAll('[data-column-name]').forEach(function(input) {
            const columnName = input.dataset.columnName;
            input.setAttribute('name', fieldKey + '[' + nextIndex + '][' + columnName + ']');
            input.removeAttribute('data-column-name');
          });

          table.appendChild(fragment);
        });
      });

      document.addEventListener('click', function(event) {
        if (!event.target.classList.contains('remove-table-row')) {
          return;
        }

        const row = event.target.closest('tr');
        const tbody = row.closest('tbody');
        if (tbody.querySelectorAll('tr').length === 1) {
          row.querySelectorAll('input').forEach(function(input) {
            if (input.type === 'checkbox') {
              input.checked = false;
            } else {
              input.value = '';
            }
          });
          row.querySelectorAll('select').forEach(function(select) {
            select.value = '';
          });
          return;
        }

        row.remove();
      });
    </script>
  @endif
@endsection
