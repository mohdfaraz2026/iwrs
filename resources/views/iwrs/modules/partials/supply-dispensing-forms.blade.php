@if (iwrs_can('supply.dispense'))
  <div class="row">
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

    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Active Assignment Snapshot</h4>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Assignment</th>
                  <th>Subject</th>
                  <th>Kit</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($activeAssignments->take(10) as $assignment)
                  <tr>
                    <td>{{ $assignment->assignment_number }}</td>
                    <td>{{ $subjectNames[$assignment->subject_id] ?? 'Subject '.$assignment->subject_id }}</td>
                    <td>{{ $assignment->drugKit?->kit_number ?? '-' }}</td>
                    <td>{{ ucfirst($assignment->status) }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center text-muted py-4">No active assignments right now.</td>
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
