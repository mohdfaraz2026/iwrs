<div class="card" id="inventory-table-section">
  <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
    <div>
      <h4 class="card-title mb-0">Inventory</h4>
      <p class="text-muted mb-0 mt-1">Current location and status rows. Latest {{ $inventoryItems->count() }} inventory rows.</p>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Kit</th>
            <th>Study</th>
            <th>Site</th>
            <th>Location</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($inventoryItems as $inventory)
            <tr>
              <td>{{ $inventory->drugKit?->kit_number ?? 'Kit' }}</td>
              <td>{{ $studyNames[$inventory->study_id] ?? ('Study '.$inventory->study_id) }}</td>
              <td>{{ $siteNames[$inventory->site_id] ?? 'Depot / Unassigned' }}</td>
              <td>{{ ucfirst((string) $inventory->location_type) }} / {{ $inventory->location_name ?: '-' }}</td>
              <td>{{ ucfirst(str_replace('_', ' ', (string) $inventory->status)) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-muted py-4">No inventory rows found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
