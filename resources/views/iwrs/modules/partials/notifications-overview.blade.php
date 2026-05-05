<div class="row">
  @foreach ($overviewCards as $card)
    <div class="col-xl-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex align-items-start gap-3">
            <div class="avatar-sm flex-shrink-0">
              <span class="avatar-title rounded-circle bg-primary-subtle text-primary font-size-20">
                <i class="{{ $card['icon'] }}"></i>
              </span>
            </div>
            <div>
              <h5 class="mb-2">{{ $card['title'] }}</h5>
              <p class="text-muted mb-3">{{ $card['description'] }}</p>
              <a href="{{ $card['url'] }}" class="btn btn-primary btn-admin-soft">Open</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endforeach
</div>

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
