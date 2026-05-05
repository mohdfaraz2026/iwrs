<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
        <div>
          <h4 class="card-title mb-0">{{ $section['title'] }}</h4>
          <p class="text-muted mb-0 mt-1">Total records: {{ $section['count'] }}</p>
        </div>
        <span class="badge bg-primary-subtle text-primary">Latest 25</span>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                @foreach ($section['columns'] as $column)
                  <th>{{ ucwords(str_replace('_', ' ', $column)) }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody>
              @forelse ($section['records'] as $record)
                <tr>
                  @foreach ($section['columns'] as $column)
                    <td>{{ filled($record[$column]) ? $record[$column] : '-' }}</td>
                  @endforeach
                </tr>
              @empty
                <tr>
                  <td colspan="{{ count($section['columns']) }}" class="text-center text-muted py-4">No records yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
