<div class="row">
  @if (iwrs_can('supply.manage'))
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">{{ $editKit ? 'Edit Kit' : 'Add Kit' }}</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.kits.store') }}">
            @csrf
            <input type="hidden" name="kit_id" value="{{ $editKit?->id }}">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Study</label>
                <select name="edc_study_id" class="form-select" required>
                  <option value="">Select study</option>
                  @foreach ($studies as $study)
                    <option value="{{ $study->id }}" @selected(old('edc_study_id', $editKit?->edc_study_id) == $study->id)>{{ $study->protocol_number }} - {{ $study->title }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Site</label>
                <select name="edc_site_id" class="form-select">
                  <option value="">Any site</option>
                  @foreach ($sites as $site)
                    <option value="{{ $site->id }}" @selected(old('edc_site_id', $editKit?->edc_site_id) == $site->id)>{{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Arm</label>
                <select name="randomization_arm_id" class="form-select">
                  <option value="">Any arm</option>
                  @foreach ($arms as $arm)
                    <option value="{{ $arm->id }}" @selected(old('randomization_arm_id', $editKit?->randomization_arm_id) == $arm->id)>{{ $studyNames[$arm->edc_study_id] ?? 'Study '.$arm->edc_study_id }} / {{ $arm->code }} - {{ $arm->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Kit Number</label>
                <input name="kit_number" class="form-control" value="{{ old('kit_number', $editKit?->kit_number) }}" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Expiry</label>
                <input name="expires_at" class="form-control" type="date" value="{{ old('expires_at', optional($editKit?->expires_at)->format('Y-m-d')) }}">
              </div>
            </div>
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-primary btn-admin-soft">
                <i class="mdi mdi-content-save-outline me-1"></i> {{ $editKit ? 'Update Kit' : 'Save Kit' }}
              </button>
              @if ($editKit)
                <a href="{{ route('iwrs.modules.drug-supply.kits-inventory') }}" class="btn btn-light border btn-admin-soft">Cancel</a>
              @endif
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Inventory Action</h4>
        </div>
        <div class="card-body">
          <div class="row g-2 mb-3">
            <div class="col-sm-4">
              <div class="border rounded-3 p-2">
                <div class="text-muted small">Available</div>
                <div class="fw-semibold">{{ $inventorySummary['available'] ?? 0 }}</div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="border rounded-3 p-2">
                <div class="text-muted small">Quarantined</div>
                <div class="fw-semibold">{{ $inventorySummary['quarantined'] ?? 0 }}</div>
              </div>
            </div>
            <div class="col-sm-4">
              <div class="border rounded-3 p-2">
                <div class="text-muted small">Damaged/Expired</div>
                <div class="fw-semibold">{{ ($inventorySummary['damaged'] ?? 0) + ($inventorySummary['expired'] ?? 0) }}</div>
              </div>
            </div>
          </div>
          <form method="post" action="{{ route('iwrs.inventory.update') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Inventory Record</label>
              <select name="inventory_id" class="form-select" required>
                <option value="">Select inventory row</option>
                @foreach ($inventoryItems as $inventory)
                  <option value="{{ $inventory->id }}">
                    {{ $inventory->drugKit?->kit_number ?? 'Kit' }} / {{ $studyNames[$inventory->study_id] ?? 'Study '.$inventory->study_id }} / {{ $siteNames[$inventory->site_id] ?? ($inventory->location_name ?: 'No site') }} / {{ ucfirst($inventory->status) }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Action Status</label>
                <select name="status" class="form-select" required>
                  <option value="available">Available</option>
                  <option value="quarantined">Quarantined</option>
                  <option value="damaged">Damaged</option>
                  <option value="expired">Expired</option>
                  <option value="returned_to_depot">Returned to Depot</option>
                  <option value="lost">Lost</option>
                  <option value="in_transit">In Transit</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Location Type</label>
                <select name="location_type" class="form-select" required>
                  <option value="site">Site</option>
                  <option value="depot">Depot</option>
                  <option value="subject">Subject</option>
                  <option value="transit">Transit</option>
                  <option value="quarantine">Quarantine</option>
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Site</label>
                <select name="site_id" class="form-select">
                  <option value="">No site / keep generic</option>
                  @foreach ($sites as $site)
                    <option value="{{ $site->id }}">{{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Location Name</label>
                <input name="location_name" class="form-control" placeholder="Example: Quarantine Shelf A">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Reason / Notes</label>
              <textarea name="quarantine_reason" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-clipboard-edit-outline me-1"></i> Apply Inventory Action
            </button>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
