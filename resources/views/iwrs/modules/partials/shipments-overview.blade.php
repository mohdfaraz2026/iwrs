<div class="row">
  @foreach ($overviewCards as $card)
    <div class="col-xl-4 col-md-6">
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
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Open Shipments</h4>
      </div>
      <div class="card-body">
        <div class="fs-2 fw-semibold">{{ $openShipments->count() }}</div>
        <p class="text-muted mb-0">Shipments still in draft, shipped, or in-transit state.</p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Pending Resupply</h4>
      </div>
      <div class="card-body">
        <div class="fs-2 fw-semibold">{{ $pendingResupplyRequests->count() }}</div>
        <p class="text-muted mb-0">Requests waiting for approval or next supply action.</p>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Low Stock Sites</h4>
      </div>
      <div class="card-body">
        <div class="fs-2 fw-semibold">{{ $lowStockSites->count() }}</div>
        <p class="text-muted mb-0">Sites currently at or below the configured threshold.</p>
      </div>
    </div>
  </div>
</div>
