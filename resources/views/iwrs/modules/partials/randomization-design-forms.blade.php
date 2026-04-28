@if (iwrs_can('randomization.execute'))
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
        <h4 class="card-title mb-0">Design Notes</h4>
      </div>
      <div class="card-body">
        <p class="text-muted mb-0">
          Randomization designs define study-level numbering, method, blinding, and active scheme. Strata, blocks, and treatment arms are managed on their own setup pages.
        </p>
      </div>
    </div>
  </div>
</div>
@endif
