@if (iwrs_can('shipments.edit'))
  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Create Shipment</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.shipments.store') }}">
            @csrf
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Study</label>
                <select name="study_id" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($studies as $study)
                    <option value="{{ $study->id }}">{{ $study->protocol_number }} - {{ $study->title }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Destination Site</label>
                <select name="site_id" class="form-select" required>
                  <option value="">Select site</option>
                  @foreach ($sites as $site)
                    <option value="{{ $site->id }}">{{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Available Kits</label>
              <select name="drug_kit_ids[]" class="form-select" multiple size="8" required>
                @foreach ($inventoryKits as $inventory)
                  <option value="{{ $inventory->drug_kit_id }}">
                    {{ $studyNames[$inventory->study_id] ?? 'Study '.$inventory->study_id }} / {{ $inventory->drugKit?->kit_number ?? 'Kit' }} / {{ $inventory->location_type }} / {{ $inventory->location_name ?? 'N/A' }}
                  </option>
                @endforeach
              </select>
              <small class="text-muted">Hold Ctrl or Cmd to select multiple kits.</small>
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
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-truck-delivery-outline me-1"></i> Create Shipment
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-3">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Receive Shipment</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.shipments.receive') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Open Shipment</label>
              <select name="shipment_id" class="form-select" required>
                <option value="">Select shipment</option>
                @foreach ($openShipments as $shipment)
                  <option value="{{ $shipment->id }}">
                    {{ $shipment->shipment_number }} / {{ $studyNames[$shipment->study_id] ?? 'Study '.$shipment->study_id }} / {{ $siteNames[$shipment->site_id] ?? 'Site '.$shipment->site_id }} / {{ ucfirst($shipment->status) }}
                  </option>
                @endforeach
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-clipboard-check-outline me-1"></i> Mark Received
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-3">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Acknowledge Shipment</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.shipments.acknowledge') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Received Shipment</label>
              <select name="shipment_id" class="form-select" required>
                <option value="">Select shipment</option>
                @foreach ($receivedShipments as $shipment)
                  <option value="{{ $shipment->id }}">
                    {{ $shipment->shipment_number }} / {{ $studyNames[$shipment->study_id] ?? 'Study '.$shipment->study_id }} / {{ $siteNames[$shipment->site_id] ?? 'Site '.$shipment->site_id }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Acknowledgment Notes</label>
              <textarea name="acknowledgment_notes" class="form-control" rows="3" placeholder="Receipt confirmed, kits intact, temperature acceptable, etc."></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-check-all me-1"></i> Acknowledge
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Create Resupply Request</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.resupply.store') }}">
            @csrf
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Study</label>
                <select name="study_id" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($studies as $study)
                    <option value="{{ $study->id }}">{{ $study->protocol_number }} - {{ $study->title }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Site</label>
                <select name="site_id" class="form-select" required>
                  <option value="">Select site</option>
                  @foreach ($sites as $site)
                    <option value="{{ $site->id }}">{{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}</option>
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
              <textarea name="reason" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-clipboard-plus-outline me-1"></i> Submit Request
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card">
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
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Fulfill Approved Request</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.resupply.fulfill') }}">
            @csrf
            <div class="row">
              <div class="col-lg-4 mb-3">
                <label class="form-label">Approved Request</label>
                <select name="resupply_request_id" class="form-select" required>
                  <option value="">Select approved request</option>
                  @foreach ($approvedResupplyRequests as $requestRow)
                    <option value="{{ $requestRow->id }}">
                      {{ $requestRow->request_number }} / {{ $studyNames[$requestRow->study_id] ?? 'Study '.$requestRow->study_id }} / {{ $siteNames[$requestRow->site_id] ?? 'Site '.$requestRow->site_id }} / Approved Qty {{ $requestRow->approved_quantity }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-lg-4 mb-3">
                <label class="form-label">Carrier</label>
                <input name="carrier" class="form-control" placeholder="Resupply Dispatch">
              </div>
              <div class="col-lg-4 mb-3">
                <label class="form-label">Tracking Number</label>
                <input name="tracking_number" class="form-control">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Depot / Warehouse Kits</label>
              <select name="drug_kit_ids[]" class="form-select" multiple size="8" required>
                @foreach ($fulfillableKits as $inventory)
                  <option value="{{ $inventory->drug_kit_id }}">
                    {{ $studyNames[$inventory->study_id] ?? 'Study '.$inventory->study_id }} / {{ $inventory->drugKit?->kit_number ?? 'Kit' }} / {{ $inventory->location_type }} / {{ $inventory->location_name ?? 'N/A' }}
                  </option>
                @endforeach
              </select>
              <small class="text-muted">Select kits up to the approved quantity for the request.</small>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-package-variant-closed-check me-1"></i> Fulfill Request
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <div class="d-flex align-items-start justify-content-between gap-3">
            <div>
            <h4 class="card-title mb-0">Low Stock Watch</h4>
            <p class="text-muted mb-0 mt-1">Sites with two or fewer available kits currently in inventory.</p>
            </div>
            <form method="post" action="{{ route('iwrs.resupply.generate-threshold') }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-admin-soft">
                <i class="mdi mdi-auto-fix me-1"></i> Generate Threshold Requests
              </button>
            </form>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Study</th>
                  <th>Site</th>
                  <th>Available Kits</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($lowStockSites as $row)
                  <tr>
                    <td>{{ $studyNames[$row->study_id] ?? 'Study '.$row->study_id }}</td>
                    <td>{{ $siteNames[$row->site_id] ?? 'Site '.$row->site_id }}</td>
                    <td><span class="badge bg-warning text-dark">{{ $row->available_kits }}</span></td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="3" class="text-center text-muted py-4">No low-stock site alerts right now.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
@endif
