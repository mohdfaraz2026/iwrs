@if (iwrs_can('supply.manage'))
  <div class="card mb-4" id="kit-master-form-section">
    <div class="card-header bg-transparent border-bottom">
      <div>
        <h4 class="card-title mb-0">{{ $editKit ? 'Edit Kit' : 'Add Kit' }}</h4>
        <p class="text-muted mb-0 mt-1">Create or update kit master records.</p>
      </div>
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
            <a href="{{ route('iwrs.modules.drug-supply.kits') }}" class="btn btn-light border btn-admin-soft">Cancel</a>
          @endif
        </div>
      </form>
    </div>
  </div>
@endif
