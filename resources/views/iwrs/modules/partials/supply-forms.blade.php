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
          <button type="submit" class="btn btn-primary btn-admin-soft">
            <i class="mdi mdi-package-variant-closed me-1"></i> Dispense
          </button>
        </form>
      </div>
    </div>
    </div>
  @endif
</div>
