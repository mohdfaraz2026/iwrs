<div class="row">
  @if (iwrs_can('supply.manage'))
    <div class="col-xl-6">
    <div class="card">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Add Kit</h4>
      </div>
      <div class="card-body">
        <form method="post" action="{{ route('iwrs.kits.store') }}">
          @csrf
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Study</label>
              <select name="edc_study_id" class="form-select" required>
                <option value="">Select study</option>
                @foreach ($studies as $study)
                  <option value="{{ $study->id }}">{{ $study->protocol_number }} - {{ $study->title }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Site</label>
              <select name="edc_site_id" class="form-select">
                <option value="">Any site</option>
                @foreach ($sites as $site)
                  <option value="{{ $site->id }}">{{ $site->study?->protocol_number }} / {{ $site->site_code }} - {{ $site->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Arm</label>
              <select name="randomization_arm_id" class="form-select">
                <option value="">Any arm</option>
                @foreach ($arms as $arm)
                  <option value="{{ $arm->id }}">{{ $studyNames[$arm->edc_study_id] ?? 'Study '.$arm->edc_study_id }} / {{ $arm->code }} - {{ $arm->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Kit Number</label>
              <input name="kit_number" class="form-control" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Expiry</label>
              <input name="expires_at" class="form-control" type="date">
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-admin-soft">
            <i class="mdi mdi-content-save-outline me-1"></i> Save Kit
          </button>
        </form>
      </div>
    </div>
    </div>
  @endif

  @if (iwrs_can('supply.manage'))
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

  @if (iwrs_can('supply.dispense'))
    <div class="col-xl-6">
    <div class="card">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Dispense Kit</h4>
      </div>
      <div class="card-body">
        <form method="post" action="{{ route('iwrs.dispense') }}">
          @csrf
          <div class="mb-3">
            <label class="form-label">Randomization</label>
            <select name="randomization_id" class="form-select" required>
              <option value="">Select randomization</option>
              @foreach ($recentRandomizations->whereNull('kit_id') as $randomization)
                <option value="{{ $randomization->id }}">{{ $randomization->randomization_number }} / {{ $subjectNames[$randomization->edc_subject_id] ?? 'Subject '.$randomization->edc_subject_id }} / {{ $randomization->arm?->code }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Available Kit</label>
            <select name="kit_id" class="form-select" required>
              <option value="">Select kit</option>
              @foreach ($availableKits as $kit)
                <option value="{{ $kit->id }}">{{ $kit->kit_number }} / {{ $studyNames[$kit->edc_study_id] ?? 'Study '.$kit->edc_study_id }} / {{ $siteNames[$kit->edc_site_id] ?? 'Any site' }} / {{ $kit->arm?->code ?? 'Any arm' }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Visit</label>
            <select name="visit_id" class="form-select">
              <option value="">Select visit if applicable</option>
              @foreach ($visitNames as $visitId => $visitLabel)
                <option value="{{ $visitId }}">{{ $visitLabel }}</option>
              @endforeach
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-admin-soft">
            <i class="mdi mdi-package-variant-closed me-1"></i> Dispense
          </button>
        </form>
      </div>
    </div>
    </div>
  @endif
</div>

@if (iwrs_can('subject-services.edit'))
  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Record Kit Return</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.returns.store') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Active Assignment</label>
              <select name="kit_assignment_id" class="form-select" required>
                <option value="">Select assignment</option>
                @foreach ($activeAssignments as $assignment)
                  <option value="{{ $assignment->id }}">
                    {{ $assignment->assignment_number }} / {{ $subjectNames[$assignment->subject_id] ?? 'Subject '.$assignment->subject_id }} / {{ $assignment->drugKit?->kit_number ?? 'Kit' }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Condition</label>
                <select name="condition" class="form-select">
                  <option value="returned">Returned</option>
                  <option value="intact">Intact</option>
                  <option value="damaged">Damaged</option>
                  <option value="expired">Expired</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Quantity Returned</label>
                <input name="quantity_returned" class="form-control" type="number" min="0" value="1">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Accountability Notes</label>
              <textarea name="accountability_notes" class="form-control" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-keyboard-return me-1"></i> Record Return
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Replacement Kit Request</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.replacements.store') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Original Assignment</label>
              <select name="kit_assignment_id" class="form-select" required>
                <option value="">Select assignment</option>
                @foreach ($activeAssignments as $assignment)
                  <option value="{{ $assignment->id }}">
                    {{ $assignment->assignment_number }} / {{ $subjectNames[$assignment->subject_id] ?? 'Subject '.$assignment->subject_id }} / {{ $assignment->drugKit?->kit_number ?? 'Kit' }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Replacement Kit</label>
              <select name="replacement_drug_kit_id" class="form-select">
                <option value="">Submit as pending request</option>
                @foreach ($replacementKits as $kit)
                  <option value="{{ $kit->id }}">{{ $kit->kit_number }} / {{ $studyNames[$kit->study_id] ?? 'Study '.$kit->study_id }}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Reason</label>
              <textarea name="reason" class="form-control" rows="3" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-refresh-circle me-1"></i> Submit Replacement
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endif

<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header bg-transparent border-bottom">
        <div>
          <h4 class="card-title mb-0">Accountability Reconciliation</h4>
          <p class="text-muted mb-0 mt-1">Quick operational check of kit status, inventory, assignment, shipment, and return consistency.</p>
        </div>
      </div>
      <div class="card-body">
        <div class="row g-3 mb-4">
          <div class="col-md-2 col-sm-4">
            <div class="border rounded-3 p-3 h-100">
              <div class="text-muted small">Total Kits</div>
              <div class="fs-4 fw-semibold">{{ $reconciliation['summary']['total_kits'] }}</div>
            </div>
          </div>
          <div class="col-md-2 col-sm-4">
            <div class="border rounded-3 p-3 h-100">
              <div class="text-muted small">OK Rows</div>
              <div class="fs-4 fw-semibold text-success">{{ $reconciliation['summary']['ok_rows'] }}</div>
            </div>
          </div>
          <div class="col-md-2 col-sm-4">
            <div class="border rounded-3 p-3 h-100">
              <div class="text-muted small">Exceptions</div>
              <div class="fs-4 fw-semibold text-danger">{{ $reconciliation['summary']['exception_rows'] }}</div>
            </div>
          </div>
          <div class="col-md-2 col-sm-4">
            <div class="border rounded-3 p-3 h-100">
              <div class="text-muted small">Missing Inventory</div>
              <div class="fs-4 fw-semibold">{{ $reconciliation['summary']['missing_inventory'] }}</div>
            </div>
          </div>
          <div class="col-md-2 col-sm-4">
            <div class="border rounded-3 p-3 h-100">
              <div class="text-muted small">Status Mismatch</div>
              <div class="fs-4 fw-semibold">{{ $reconciliation['summary']['status_mismatch'] }}</div>
            </div>
          </div>
          <div class="col-md-2 col-sm-4">
            <div class="border rounded-3 p-3 h-100">
              <div class="text-muted small">Return Mismatch</div>
              <div class="fs-4 fw-semibold">{{ $reconciliation['summary']['return_mismatch'] }}</div>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Study</th>
                <th>Kit</th>
                <th>Kit Status</th>
                <th>Inventory Status</th>
                <th>Location</th>
                <th>Site</th>
                <th>Assignment</th>
                <th>Subject</th>
                <th>Shipment</th>
                <th>Return</th>
                <th>Issues</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($reconciliation['rows'] as $row)
                <tr>
                  <td>{{ $row['study'] }}</td>
                  <td class="fw-semibold">{{ $row['kit_number'] }}</td>
                  <td>{{ $row['kit_status'] }}</td>
                  <td>{{ $row['inventory_status'] }}</td>
                  <td>{{ $row['location'] }}</td>
                  <td>{{ $row['site'] }}</td>
                  <td>{{ $row['assignment'] }}</td>
                  <td>{{ $row['subject'] }}</td>
                  <td>{{ $row['shipment'] }}</td>
                  <td>{{ $row['return_number'] }}</td>
                  <td>
                    @if ($row['is_exception'])
                      <span class="badge bg-danger-subtle text-danger">{{ $row['issues'] }}</span>
                    @else
                      <span class="badge bg-success-subtle text-success">OK</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="11" class="text-center text-muted py-4">No reconciliation rows available.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
