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

  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Cancel Pending Replacement</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.replacements.cancel') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Pending Replacement Request</label>
              <select name="replacement_request_id" class="form-select" required>
                <option value="">Select request</option>
                @foreach ($cancellableReplacementRequests as $replacementRequest)
                  <option value="{{ $replacementRequest->id }}">
                    {{ $replacementRequest->assignment?->assignment_number ?? 'Assignment '.$replacementRequest->kit_assignment_id }} / {{ $replacementRequest->reason }}
                  </option>
                @endforeach
              </select>
            </div>
            <button type="submit" class="btn btn-warning btn-admin-soft">
              <i class="mdi mdi-close-circle-outline me-1"></i> Cancel Request
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endif
