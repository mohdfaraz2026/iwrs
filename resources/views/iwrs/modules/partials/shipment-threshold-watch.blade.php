<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header bg-transparent border-bottom">
        <div class="d-flex align-items-start justify-content-between gap-3">
          <div>
            <h4 class="card-title mb-0">Low Stock Watch</h4>
            <p class="text-muted mb-0 mt-1">Sites with two or fewer available kits currently in inventory.</p>
          </div>
          @if (iwrs_can('shipments.edit'))
            <form method="post" action="{{ route('iwrs.resupply.generate-threshold') }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-admin-soft">
                <i class="mdi mdi-auto-fix me-1"></i> Generate Threshold Requests
              </button>
            </form>
          @endif
        </div>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Study</th>
                <th>Site</th>
                <th>Available Kits</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($lowStockSites as $row)
                <tr>
                  <td>{{ $studyNames[$row->study_id] ?? 'Study '.$row->study_id }}</td>
                  <td>{{ $siteNames[$row->site_id] ?? 'Site '.$row->site_id }}</td>
                  <td><span class="badge bg-warning text-dark">{{ $row->available_kits }}</span></td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" class="text-center text-muted py-4">No low-stock site alerts right now.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
