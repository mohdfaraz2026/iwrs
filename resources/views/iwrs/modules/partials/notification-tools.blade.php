@if (iwrs_can('notifications.view'))
  <div class="row">
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted small">Pending</div>
          <div class="fs-4 fw-semibold">{{ $summary['pending'] }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted small">Sent</div>
          <div class="fs-4 fw-semibold">{{ $summary['sent'] }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted small">Failed</div>
          <div class="fs-4 fw-semibold text-danger">{{ $summary['failed'] }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted small">Exception Alerts</div>
          <div class="fs-4 fw-semibold text-warning">{{ $summary['alerts'] }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-4">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Outbox Actions</h4>
        </div>
        <div class="card-body">
          <form method="post" action="{{ route('iwrs.notifications.process') }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-admin-soft">
              <i class="mdi mdi-send-check-outline me-1"></i> Process Pending Notifications
            </button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">Failed Notifications</h4>
        </div>
        <div class="card-body">
          @forelse ($failedNotifications as $notification)
            <form method="post" action="{{ route('iwrs.notifications.retry') }}" class="border rounded p-3 mb-3">
              @csrf
              <input type="hidden" name="notification_id" value="{{ $notification->id }}">
              <div class="fw-semibold">{{ $notification->subject }}</div>
              <div class="small text-muted mb-2">{{ $notification->recipient_email }}</div>
              <div class="small text-danger mb-3">{{ $notification->failure_reason ?: 'Failed without reason.' }}</div>
              <button type="submit" class="btn btn-sm btn-outline-primary">Retry</button>
            </form>
          @empty
            <div class="text-muted">No failed notifications right now.</div>
          @endforelse
        </div>
      </div>
    </div>

    <div class="col-xl-8">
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
