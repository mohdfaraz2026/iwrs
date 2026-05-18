<div class="row">
  @foreach ($overviewCards as $card)
    <div class="col-xl-3 col-md-6">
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
  <div class="col-xl-4">
    <div class="card h-100">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Inventory Snapshot</h4>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-6">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Available</div>
              <div class="fs-4 fw-semibold">{{ $inventorySummary['available'] ?? 0 }}</div>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Quarantined</div>
              <div class="fs-4 fw-semibold">{{ $inventorySummary['quarantined'] ?? 0 }}</div>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Damaged</div>
              <div class="fs-4 fw-semibold">{{ $inventorySummary['damaged'] ?? 0 }}</div>
            </div>
          </div>
          <div class="col-6">
            <div class="border rounded-3 p-3">
              <div class="text-muted small">Expired</div>
              <div class="fs-4 fw-semibold">{{ $inventorySummary['expired'] ?? 0 }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-8">
    <div class="card h-100">
      <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">How To Use This Area</h4>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
              <h5 class="mb-2">Start with kits</h5>
              <p class="text-muted mb-0">Create kit master records in <strong>Kits</strong>, then manage placement and status in <strong>Inventory</strong>.</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
              <h5 class="mb-2">Then dispense</h5>
              <p class="text-muted mb-0">Use <strong>Dispensing</strong> once subject randomization is complete and a kit is ready.</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
              <h5 class="mb-2">Handle returns separately</h5>
              <p class="text-muted mb-0">Returns and replacements now live on their own page so accountability review is easier.</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="border rounded-3 p-3 h-100">
              <h5 class="mb-2">Review exceptions</h5>
              <p class="text-muted mb-0">Open <strong>Reconciliation</strong> when you want to spot mismatches across kit and inventory records.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
