@if (Auth::user()->isSuperAdmin() || in_array(Auth::user()->role, ['admin', 'pi', 'investigator', 'study-manager'], true))
  <div class="row">
    <div class="col-xl-7">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Emergency Unblinding</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.unblinding.store') }}">
            @csrf
            <div class="mb-3">
              <label class="form-label">Randomized Subject</label>
              <select name="randomization_id" class="form-select" required>
                <option value="">Select randomization</option>
                @foreach ($recentRandomizations as $randomization)
                  @continue(in_array($randomization->id, $existingUnblinds, true))
                  <option value="{{ $randomization->id }}">
                    {{ $randomization->randomization_number }} / Subject {{ $randomization->edc_subject_id }} / {{ $randomization->arm?->code ?? 'Arm' }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Medical Necessity Confirmation</label>
              <select name="medical_necessity_confirmation" class="form-select" required>
                <option value="confirmed">Confirmed</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Reason</label>
              <textarea name="reason" class="form-control" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn btn-danger btn-admin-soft">
              <i class="mdi mdi-lock-open-alert-outline me-1"></i> Unblind Subject
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Control Notes</h4>
        </div>
        <div class="card-body">
          <p class="text-muted mb-2">
            Emergency unblinding is restricted to operationally authorized users and writes an IWRS audit trail entry with reason capture.
          </p>
          <p class="text-muted mb-0">
            CRA and hospital users can review event history, but cannot execute the reveal action.
          </p>
        </div>
      </div>
    </div>
  </div>
@endif
