<div class="row">
  <div class="col-xl-6">
    <div class="card">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Randomize Subject</h4>
      </div>
      <div class="card-body">
        <form method="post" action="{{ route('iwrs.randomize') }}">
          @csrf
          <div class="mb-3">
            <label class="form-label">EDC Subject</label>
            <select name="edc_subject_id" class="form-select" required>
              <option value="">Select subject</option>
              @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}">{{ $subject->study?->protocol_number }} / {{ $subject->site?->site_code }} / {{ $subject->subject_code }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="4"></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-admin-soft">
            <i class="mdi mdi-shuffle-variant me-1"></i> Randomize
          </button>
        </form>
      </div>
    </div>
  </div>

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
</div>
