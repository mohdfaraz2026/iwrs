@if (iwrs_can('study_setup.manage'))
  <div class="row">
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Add Treatment Arm</h4>
      </div>
      <div class="card-body">
        <form method="post" action="{{ route('iwrs.arms.store') }}">
          @csrf
          <div class="mb-3">
            <label class="form-label">Study</label>
            <select name="edc_study_id" class="form-select" required>
              <option value="">Select study</option>
              @foreach ($studies as $study)
                <option value="{{ $study->id }}">{{ $study->protocol_number }} - {{ $study->title }}</option>
              @endforeach
            </select>
          </div>
          <div class="row">
            <div class="col-md-5 mb-3">
              <label class="form-label">Arm Name</label>
              <input name="name" class="form-control" required>
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label">Arm Code</label>
              <input name="code" class="form-control" required>
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label">Ratio</label>
              <input name="ratio" class="form-control" type="number" min="1" max="20" value="1" required>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-admin-soft">
            <i class="mdi mdi-content-save-outline me-1"></i> Save Arm
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-xl-6">
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Deactivate Treatment Arm</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.arms.deactivate') }}">
              @csrf
              <div class="mb-3">
                <label class="form-label">Treatment Arm</label>
                <select name="randomization_arm_id" class="form-select" required>
                  <option value="">Select arm</option>
                  @foreach ($manageableArms->where('is_active', true) as $arm)
                    <option value="{{ $arm->id }}">{{ $studies->firstWhere('id', $arm->edc_study_id)?->protocol_number ?? 'Study '.$arm->edc_study_id }} / {{ $arm->name }} / {{ $arm->code }}</option>
                  @endforeach
                </select>
              </div>
              <button type="submit" class="btn btn-warning btn-admin-soft">
                <i class="mdi mdi-toggle-switch-off-outline me-1"></i> Deactivate Arm
              </button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-12">
        <div class="card">
          <div class="card-header bg-transparent border-bottom">
            <h4 class="card-title mb-0">Delete Unused Treatment Arm</h4>
          </div>
          <div class="card-body">
            <form method="post" action="{{ route('iwrs.arms.delete') }}">
              @csrf
              <div class="mb-3">
                <label class="form-label">Treatment Arm</label>
                <select name="randomization_arm_id" class="form-select" required>
                  <option value="">Select arm</option>
                  @foreach ($manageableArms as $arm)
                    <option value="{{ $arm->id }}">{{ $studies->firstWhere('id', $arm->edc_study_id)?->protocol_number ?? 'Study '.$arm->edc_study_id }} / {{ $arm->name }} / {{ $arm->code }}</option>
                  @endforeach
                </select>
              </div>
              <p class="text-muted small mb-3">Only unused treatment arms can be deleted. If an arm is already referenced by randomization or supply records, deactivate it instead.</p>
              <button type="submit" class="btn btn-danger btn-admin-soft">
                <i class="mdi mdi-delete-outline me-1"></i> Delete Arm
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endif
