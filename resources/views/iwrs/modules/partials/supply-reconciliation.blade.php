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
