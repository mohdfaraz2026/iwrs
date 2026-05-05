@if (iwrs_can('notifications.view'))
  <div class="row">
    <div class="col-md-4">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Alert Summary</h4>
        </div>
        <div class="card-body">
          <div class="text-muted small">Operational Alerts</div>
          <div class="fs-2 fw-semibold text-warning mb-3">{{ $summary['alerts'] }}</div>
          <p class="text-muted mb-0">These alerts are derived from low stock, reconciliation exceptions, and threshold resupply monitoring.</p>
        </div>
      </div>
    </div>

    <div class="col-md-8">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Operational Exception Alerts</h4>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Level</th>
                  <th>Title</th>
                  <th>Message</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($exceptionAlerts as $alert)
                  <tr>
                    <td>
                      <span class="badge {{ $alert['level'] === 'critical' ? 'bg-danger' : ($alert['level'] === 'warning' ? 'bg-warning text-dark' : 'bg-info') }}">
                        {{ ucfirst($alert['level']) }}
                      </span>
                    </td>
                    <td>{{ $alert['title'] }}</td>
                    <td>{{ $alert['message'] }}</td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="3" class="text-center text-muted py-4">No operational alerts right now.</td>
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
