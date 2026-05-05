@if (iwrs_can('shipments.edit'))
  @php
    $shipmentStatusMeta = [
      'draft' => ['label' => 'Draft', 'badge' => 'bg-secondary-subtle text-secondary'],
      'shipped' => ['label' => 'Shipped', 'badge' => 'bg-primary-subtle text-primary'],
      'in_transit' => ['label' => 'In Transit', 'badge' => 'bg-info-subtle text-info'],
      'received' => ['label' => 'Received', 'badge' => 'bg-warning-subtle text-warning'],
      'acknowledged' => ['label' => 'Acknowledged', 'badge' => 'bg-success-subtle text-success'],
      'deleted' => ['label' => 'Deleted', 'badge' => 'bg-danger-subtle text-danger'],
    ];

    $eventMeta = [
      'shipment_draft_created' => ['label' => 'Draft Saved', 'badge' => 'bg-secondary-subtle text-secondary'],
      'shipment_created' => ['label' => 'Shipped', 'badge' => 'bg-primary-subtle text-primary'],
      'shipment_dispatched_from_draft' => ['label' => 'Draft Dispatched', 'badge' => 'bg-info-subtle text-info'],
      'shipment_received' => ['label' => 'Received', 'badge' => 'bg-warning-subtle text-warning'],
      'shipment_acknowledged' => ['label' => 'Acknowledged', 'badge' => 'bg-success-subtle text-success'],
      'shipment_deleted' => ['label' => 'Deleted', 'badge' => 'bg-danger-subtle text-danger'],
      'shipment_created_from_resupply' => ['label' => 'Resupply Shipment', 'badge' => 'bg-dark-subtle text-dark'],
    ];
  @endphp

  <div class="row">
    <div class="col-xl-3 col-md-6">
      <div class="card">
        <div class="card-body">
          <div class="text-muted text-uppercase small fw-semibold mb-2">Draft</div>
          <div class="d-flex align-items-center justify-content-between">
            <div class="fs-3 fw-bold">{{ $lifecycleSummary['draft'] }}</div>
            <span class="badge {{ $shipmentStatusMeta['draft']['badge'] }}">{{ $shipmentStatusMeta['draft']['label'] }}</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card">
        <div class="card-body">
          <div class="text-muted text-uppercase small fw-semibold mb-2">Shipped / Transit</div>
          <div class="d-flex align-items-center justify-content-between">
            <div class="fs-3 fw-bold">{{ $lifecycleSummary['shipped'] }}</div>
            <span class="badge {{ $shipmentStatusMeta['shipped']['badge'] }}">Active</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card">
        <div class="card-body">
          <div class="text-muted text-uppercase small fw-semibold mb-2">Received</div>
          <div class="d-flex align-items-center justify-content-between">
            <div class="fs-3 fw-bold">{{ $lifecycleSummary['received'] }}</div>
            <span class="badge {{ $shipmentStatusMeta['received']['badge'] }}">{{ $shipmentStatusMeta['received']['label'] }}</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-md-6">
      <div class="card">
        <div class="card-body">
          <div class="text-muted text-uppercase small fw-semibold mb-2">Acknowledged</div>
          <div class="d-flex align-items-center justify-content-between">
            <div class="fs-3 fw-bold">{{ $lifecycleSummary['acknowledged'] }}</div>
            <span class="badge {{ $shipmentStatusMeta['acknowledged']['badge'] }}">{{ $shipmentStatusMeta['acknowledged']['label'] }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-7">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Create Shipment</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.shipments.store') }}" id="createShipmentForm">
            @csrf
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Study</label>
                <select name="study_id" id="shipmentStudySelect" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($studies as $study)
                    <option value="{{ $study->id }}">{{ $study->protocol_number }} - {{ $study->title }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Destination Site</label>
                <select name="site_id" id="shipmentSiteSelect" class="form-select" required>
                  <option value="">Select site</option>
                  @foreach ($sites as $site)
                    <option value="{{ $site->id }}" data-study-id="{{ $site->study_id }}">{{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Available Kits</label>
              <select name="drug_kit_ids[]" id="shipmentKitsSelect" class="form-select" multiple size="8" required>
                @foreach ($inventoryKits as $inventory)
                  <option
                    value="{{ $inventory->drug_kit_id }}"
                    data-study-id="{{ $inventory->study_id }}"
                    data-site-id="{{ $inventory->site_id }}"
                    data-location-type="{{ $inventory->location_type }}">
                    {{ $studyNames[$inventory->study_id] ?? 'Study '.$inventory->study_id }} / {{ $inventory->drugKit?->kit_number ?? 'Kit' }} / {{ $inventory->location_type }} / {{ $inventory->location_name ?? 'N/A' }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Carrier</label>
                <input name="carrier" class="form-control">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Tracking Number</label>
                <input name="tracking_number" class="form-control">
              </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button type="submit" name="shipment_mode" value="draft" class="btn btn-light border btn-admin-soft">
                <i class="mdi mdi-content-save-outline me-1"></i> Save as Draft
              </button>
              <button type="submit" name="shipment_mode" value="ship_now" class="btn btn-primary btn-admin-soft">
                <i class="mdi mdi-truck-delivery-outline me-1"></i> Ship Now
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
          <div>
            <h4 class="card-title mb-0">Shipment List</h4>
            <p class="text-muted mb-0 mt-1">Recent shipment records with draft-only delete action.</p>
          </div>
          <span class="badge bg-primary-subtle text-primary">Latest {{ $allShipments->count() }}</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Shipment</th>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Kits</th>
                  <th>Status</th>
                  <th>Carrier</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($allShipments as $shipment)
                  @php
                    $statusKey = strtolower((string) $shipment->status);
                    $statusUi = $shipmentStatusMeta[$statusKey] ?? ['label' => ucfirst(str_replace('_', ' ', $statusKey)), 'badge' => 'bg-light text-dark'];
                  @endphp
                  <tr>
                    <td class="fw-semibold">{{ $shipment->shipment_number }}</td>
                    <td>{{ $studyNames[$shipment->study_id] ?? 'Study '.$shipment->study_id }}</td>
                    <td>{{ $siteNames[$shipment->site_id] ?? 'Site '.$shipment->site_id }}</td>
                    <td>{{ $shipment->items_count }}</td>
                    <td><span class="badge {{ $statusUi['badge'] }}">{{ $statusUi['label'] }}</span></td>
                    <td>{{ $shipment->carrier ?: '-' }}</td>
                    <td>
                      @if ($shipment->status === 'draft')
                        <form method="post" action="{{ route('iwrs.shipments.delete') }}" class="delete-draft-shipment-form">
                          @csrf
                          <input type="hidden" name="shipment_id" value="{{ $shipment->id }}">
                          <button type="submit" class="btn btn-sm btn-danger btn-admin-soft">
                            <i class="mdi mdi-delete-outline"></i> Delete
                          </button>
                        </form>
                      @else
                        <span class="text-muted small">Locked</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">No shipment records yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Operational Actions</h4>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-12">
              <form method="post" action="{{ route('iwrs.shipments.receive') }}" class="mb-4">
                @csrf
                <label class="form-label">Receive Shipment</label>
                <select name="shipment_id" class="form-select mb-3" required>
                  <option value="">Select shipment</option>
                  @foreach ($openShipments as $shipment)
                    <option value="{{ $shipment->id }}">
                      {{ $shipment->shipment_number }} / {{ $studyNames[$shipment->study_id] ?? 'Study '.$shipment->study_id }} / {{ $siteNames[$shipment->site_id] ?? 'Site '.$shipment->site_id }} / {{ ucfirst($shipment->status) }}
                    </option>
                  @endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-admin-soft">
                  <i class="mdi mdi-clipboard-check-outline me-1"></i> Mark Received
                </button>
              </form>
            </div>

            <div class="col-12">
              <form method="post" action="{{ route('iwrs.shipments.acknowledge') }}" class="mb-4">
                @csrf
                <label class="form-label">Acknowledge Shipment</label>
                <select name="shipment_id" class="form-select mb-3" required>
                  <option value="">Select shipment</option>
                  @foreach ($receivedShipments as $shipment)
                    <option value="{{ $shipment->id }}">
                      {{ $shipment->shipment_number }} / {{ $studyNames[$shipment->study_id] ?? 'Study '.$shipment->study_id }} / {{ $siteNames[$shipment->site_id] ?? 'Site '.$shipment->site_id }}
                    </option>
                  @endforeach
                </select>
                <textarea name="acknowledgment_notes" class="form-control mb-3" rows="3" placeholder="Acknowledgment notes"></textarea>
                <button type="submit" class="btn btn-primary btn-admin-soft">
                  <i class="mdi mdi-check-all me-1"></i> Acknowledge
                </button>
              </form>
            </div>

            <div class="col-12">
              <form method="post" action="{{ route('iwrs.shipments.dispatch') }}">
                @csrf
                <label class="form-label">Dispatch Draft Shipment</label>
                <select name="shipment_id" class="form-select mb-3" required>
                  <option value="">Select shipment</option>
                  @foreach ($draftShipments as $shipment)
                    <option value="{{ $shipment->id }}">
                      {{ $shipment->shipment_number }} / {{ $studyNames[$shipment->study_id] ?? 'Study '.$shipment->study_id }} / {{ $siteNames[$shipment->site_id] ?? 'Site '.$shipment->site_id }}
                    </option>
                  @endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-admin-soft">
                  <i class="mdi mdi-send-outline me-1"></i> Dispatch Draft
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Recent Shipment Activity</h4>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Shipment</th>
                  <th>Action</th>
                  <th>Status</th>
                  <th>When</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($recentShipmentEvents as $event)
                  @php
                    $eventType = $eventMeta[$event->event_type] ?? ['label' => ucwords(str_replace('_', ' ', $event->event_type)), 'badge' => 'bg-light text-dark'];
                    $status = $event->new_values['status'] ?? $event->old_values['status'] ?? null;
                    $statusKey = strtolower((string) $status);
                    $statusUi = $shipmentStatusMeta[$statusKey] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $status)), 'badge' => 'bg-light text-dark'];
                  @endphp
                  <tr>
                    <td class="fw-semibold">{{ $event->new_values['shipment_number'] ?? $event->old_values['shipment_number'] ?? 'Shipment' }}</td>
                    <td><span class="badge {{ $eventType['badge'] }}">{{ $eventType['label'] }}</span></td>
                    <td>
                      @if ($status)
                        <span class="badge {{ $statusUi['badge'] }}">{{ $statusUi['label'] }}</span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>{{ optional($event->occurred_at)->format('d M Y H:i') }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center text-muted py-4">No shipment activity yet.</td>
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
    (function() {
      const studySelect = document.getElementById('shipmentStudySelect');
      const siteSelect = document.getElementById('shipmentSiteSelect');
      const kitsSelect = document.getElementById('shipmentKitsSelect');

      if (!studySelect || !siteSelect || !kitsSelect) {
        return;
      }

      const siteOptions = Array.from(siteSelect.options).map((option) => ({
        value: option.value,
        text: option.text,
        studyId: option.dataset.studyId || '',
        selected: option.selected,
      }));

      const kitOptions = Array.from(kitsSelect.options).map((option) => ({
        value: option.value,
        text: option.text,
        studyId: option.dataset.studyId || '',
        siteId: option.dataset.siteId || '',
        locationType: option.dataset.locationType || '',
        selected: option.selected,
      }));

      function rebuildSiteOptions() {
        const selectedStudyId = studySelect.value;
        const previousSite = siteSelect.value;

        siteSelect.innerHTML = '<option value="">Select site</option>';

        siteOptions.forEach((option) => {
          if (!option.value) {
            return;
          }

          if (selectedStudyId && option.studyId !== selectedStudyId) {
            return;
          }

          const el = document.createElement('option');
          el.value = option.value;
          el.textContent = option.text;
          el.dataset.studyId = option.studyId;
          if (option.value === previousSite) {
            el.selected = true;
          }
          siteSelect.appendChild(el);
        });

        if (![...siteSelect.options].some((option) => option.value === previousSite)) {
          siteSelect.value = '';
        }
      }

      function rebuildKitOptions() {
        const selectedStudyId = studySelect.value;
        const selectedSiteId = siteSelect.value;
        const previousValues = new Set(Array.from(kitsSelect.selectedOptions).map((option) => option.value));

        kitsSelect.innerHTML = '';

        kitOptions.forEach((option) => {
          if (!option.value) {
            return;
          }

          if (selectedStudyId && option.studyId !== selectedStudyId) {
            return;
          }

          if (!selectedSiteId) {
            return;
          }

          if (option.siteId && option.siteId !== selectedSiteId) {
            return;
          }

          const el = document.createElement('option');
          el.value = option.value;
          el.textContent = option.text;
          el.dataset.studyId = option.studyId;
          el.dataset.siteId = option.siteId;
          el.dataset.locationType = option.locationType;
          if (previousValues.has(option.value)) {
            el.selected = true;
          }
          kitsSelect.appendChild(el);
        });
      }

      studySelect.addEventListener('change', function() {
        rebuildSiteOptions();
        rebuildKitOptions();
      });

      siteSelect.addEventListener('change', rebuildKitOptions);

      rebuildSiteOptions();
      rebuildKitOptions();
    })();

    (function() {
      document.querySelectorAll('.delete-draft-shipment-form').forEach((form) => {
        form.addEventListener('submit', function(event) {
          event.preventDefault();

          Swal.fire({
            title: 'Delete draft shipment?',
            text: 'This draft shipment will be removed permanently.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel'
          }).then((result) => {
            if (result.isConfirmed) {
              form.submit();
            }
          });
        });
      });
    })();
  </script>
@endif
