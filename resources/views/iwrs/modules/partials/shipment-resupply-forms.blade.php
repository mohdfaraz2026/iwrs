@if (iwrs_can('shipments.edit'))
  <div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
      <div class="card h-100 border-0 shadow-sm">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold mb-2">Pending / Submitted</div>
          <div class="display-6 fw-bold mb-0">{{ $resupplySummary['pending'] ?? 0 }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="card h-100 border-0 shadow-sm">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold mb-2">Approved</div>
          <div class="display-6 fw-bold mb-0">{{ $resupplySummary['approved'] ?? 0 }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="card h-100 border-0 shadow-sm">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold mb-2">Fulfilled</div>
          <div class="display-6 fw-bold mb-0">{{ $resupplySummary['fulfilled'] ?? 0 }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="card h-100 border-0 shadow-sm">
        <div class="card-body">
          <div class="text-muted small text-uppercase fw-semibold mb-2">Threshold Open</div>
          <div class="display-6 fw-bold mb-0">{{ $resupplySummary['threshold'] ?? 0 }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 align-items-start">
    <div class="col-xl-7">
      <div class="card mb-4">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Create Resupply Request</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.resupply.store') }}">
            @csrf
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Study</label>
                <select name="study_id" id="resupplyStudySelect" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($studies as $study)
                    <option value="{{ $study->id }}">{{ $study->protocol_number }} - {{ $study->title }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Site</label>
                <select name="site_id" id="resupplySiteSelect" class="form-select" required>
                  <option value="">Select site</option>
                  @foreach ($sites as $site)
                    <option value="{{ $site->id }}" data-study-id="{{ $site->study_id }}">
                      {{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Requested Quantity</label>
                <input name="requested_quantity" class="form-control" type="number" min="1" max="999" value="2" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Trigger Type</label>
                <select name="trigger_type" class="form-select" required>
                  <option value="manual">Manual</option>
                  <option value="threshold">Threshold</option>
                </select>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Reason</label>
              <textarea name="reason" class="form-control" rows="3" placeholder="Why does this site need resupply?"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-clipboard-plus-outline me-1"></i> Submit Request
            </button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center gap-3 flex-wrap">
          <h4 class="card-title mb-0">Resupply Request List</h4>
          <span class="badge bg-light text-dark">{{ $allResupplyRequests->count() }} recent request{{ $allResupplyRequests->count() === 1 ? '' : 's' }}</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Request Number</th>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Trigger</th>
                  <th>Requested</th>
                  <th>Approved</th>
                  <th>Status</th>
                  <th>Created</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($allResupplyRequests as $requestRow)
                  <tr>
                    <td>{{ $requestRow->request_number }}</td>
                    <td>{{ $studyNames[$requestRow->study_id] ?? ('Study ' . $requestRow->study_id) }}</td>
                    <td>{{ $siteNames[$requestRow->site_id] ?? ('Site ' . $requestRow->site_id) }}</td>
                    <td>
                      <span class="badge bg-light text-dark">{{ ucfirst(str_replace('_', ' ', $requestRow->trigger_type)) }}</span>
                    </td>
                    <td>{{ $requestRow->requested_quantity }}</td>
                    <td>{{ $requestRow->approved_quantity ?: '-' }}</td>
                    <td>
                      @php
                        $statusClass = match ($requestRow->status) {
                            'approved' => 'bg-success-subtle text-success',
                            'fulfilled' => 'bg-info-subtle text-info',
                            'pending', 'submitted' => 'bg-warning-subtle text-warning',
                            default => 'bg-light text-dark',
                        };
                      @endphp
                      <span class="badge {{ $statusClass }}">{{ ucfirst($requestRow->status) }}</span>
                    </td>
                    <td>{{ optional($requestRow->created_at)->format('d M Y H:i') ?: '-' }}</td>
                    <td class="text-end">
                      @if (in_array($requestRow->status, ['pending', 'submitted'], true))
                        <form method="post" action="{{ route('iwrs.resupply.delete') }}" class="d-inline delete-resupply-request-form">
                          @csrf
                          <input type="hidden" name="resupply_request_id" value="{{ $requestRow->id }}">
                          <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="mdi mdi-delete-outline me-1"></i> Delete
                          </button>
                        </form>
                      @else
                        <span class="badge bg-light text-muted">Locked</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted py-4">No resupply requests yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card mb-4">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Approve Resupply Request</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.resupply.approve') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Pending Request</label>
              <select name="resupply_request_id" class="form-select" required>
                <option value="">Select request</option>
                @foreach ($pendingResupplyRequests as $requestRow)
                  <option value="{{ $requestRow->id }}">
                    {{ $requestRow->request_number }} / {{ $studyNames[$requestRow->study_id] ?? 'Study '.$requestRow->study_id }} / {{ $siteNames[$requestRow->site_id] ?? 'Site '.$requestRow->site_id }} / Qty {{ $requestRow->requested_quantity }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Approved Quantity</label>
              <input name="approved_quantity" class="form-control" type="number" min="1" max="999" value="2" required>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-check-decagram-outline me-1"></i> Approve Request
            </button>
          </form>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Fulfill Approved Request</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.resupply.fulfill') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Approved Request</label>
              <select name="resupply_request_id" id="fulfillRequestSelect" class="form-select" required>
                <option value="">Select approved request</option>
                @foreach ($approvedResupplyRequests as $requestRow)
                  <option value="{{ $requestRow->id }}" data-study-id="{{ $requestRow->study_id }}">
                    {{ $requestRow->request_number }} / {{ $studyNames[$requestRow->study_id] ?? 'Study '.$requestRow->study_id }} / {{ $siteNames[$requestRow->site_id] ?? 'Site '.$requestRow->site_id }} / Approved Qty {{ $requestRow->approved_quantity }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Carrier</label>
                <input name="carrier" class="form-control" placeholder="Resupply Dispatch">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Tracking Number</label>
                <input name="tracking_number" class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Depot / Warehouse Kits</label>
              <select name="drug_kit_ids[]" id="fulfillableKitsSelect" class="form-select" multiple size="8" required>
                @foreach ($fulfillableKits as $inventory)
                  <option value="{{ $inventory->drug_kit_id }}" data-study-id="{{ $inventory->study_id }}">
                    {{ $studyNames[$inventory->study_id] ?? 'Study '.$inventory->study_id }} / {{ $inventory->drugKit?->kit_number ?? 'Kit' }} / {{ $inventory->location_type }} / {{ $inventory->location_name ?? 'N/A' }}
                  </option>
                @endforeach
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-package-variant-closed-check me-1"></i> Fulfill Request
            </button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Recent Resupply Activity</h4>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Request</th>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Action</th>
                  <th>When</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($recentResupplyEvents as $event)
                  <tr>
                    <td>{{ data_get($event->payload, 'request_number', data_get($event->payload, 'request.request_number', '-')) }}</td>
                    <td>{{ $studyNames[$event->study_id] ?? ('Study ' . $event->study_id) }}</td>
                    <td>{{ $siteNames[$event->site_id] ?? ($event->site_id ? ('Site ' . $event->site_id) : '-') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $event->event_type)) }}</td>
                    <td>{{ optional($event->occurred_at)->format('d M Y H:i') ?: '-' }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">No recent resupply activity.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const studySelect = document.getElementById('resupplyStudySelect');
      const siteSelect = document.getElementById('resupplySiteSelect');
      const requestSelect = document.getElementById('fulfillRequestSelect');
      const kitsSelect = document.getElementById('fulfillableKitsSelect');

      if (studySelect && siteSelect) {
        const siteOptions = Array.from(siteSelect.querySelectorAll('option[data-study-id]'));

        const filterSites = () => {
          const selectedStudy = studySelect.value;
          siteOptions.forEach((option) => {
            option.hidden = !!selectedStudy && option.dataset.studyId !== selectedStudy;
          });

          if (siteSelect.selectedOptions[0]?.hidden) {
            siteSelect.value = '';
          }
        };

        studySelect.addEventListener('change', filterSites);
        filterSites();
      }

      if (requestSelect && kitsSelect) {
        const kitOptions = Array.from(kitsSelect.querySelectorAll('option[data-study-id]'));

        const filterKits = () => {
          const selectedStudy = requestSelect.selectedOptions[0]?.dataset.studyId ?? '';

          kitOptions.forEach((option) => {
            option.hidden = !!selectedStudy && option.dataset.studyId !== selectedStudy;
            if (option.hidden) {
              option.selected = false;
            }
          });
        };

        requestSelect.addEventListener('change', filterKits);
        filterKits();
      }

      document.querySelectorAll('.delete-resupply-request-form').forEach((form) => {
        form.addEventListener('submit', function (event) {
          event.preventDefault();

          Swal.fire({
            title: 'Delete resupply request?',
            text: 'This will permanently remove the pending request.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#d33',
          }).then((result) => {
            if (result.isConfirmed) {
              form.submit();
            }
          });
        });
      });
    });
  </script>
@endif
