@extends('sponsor.layouts.main')

@section('title', $reportTitle)

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $reportTitle }}</li>
@endsection

@push('styles')
  <style>
    .report-table-wrap {
      max-height: 72vh;
      overflow: auto;
    }

    .report-table-wrap table {
      min-width: 1180px;
    }

    .report-table-wrap thead th {
      position: sticky;
      top: 0;
      z-index: 2;
      background: #0f6f9c !important;
      color: #fff !important;
      text-transform: none !important;
      font-size: 0.72rem !important;
      letter-spacing: 0 !important;
      padding: 0.38rem 0.4rem !important;
      line-height: 1.2;
      white-space: normal !important;
      word-break: break-word;
      vertical-align: top;
    }

    .report-filter-row th {
      position: sticky;
      top: 44px;
      z-index: 2;
      background: #fff !important;
      box-shadow: inset 0 -1px 0 #dce5f0;
      padding: 0.25rem !important;
    }

    .report-filter-input {
      min-width: 90px;
      border: 1px solid #d5dfeb;
      border-radius: 0.22rem;
      padding: 0.16rem 0.28rem;
      font-size: 0.7rem;
      line-height: 1.1;
      height: 1.7rem;
    }

    .report-table-wrap tbody td {
      font-size: 0.72rem;
      padding: 0.28rem 0.4rem !important;
      line-height: 1.2;
      white-space: nowrap;
    }
  </style>
@endpush

@section('content')
  <div class="panel">
    <div class="panel-title d-flex align-items-center justify-content-between gap-3">
      <span>{{ strtoupper($reportTitle) }}</span>
      <a href="{{ route('sponsor.report.download', [$study, $reportSlug]) }}" class="btn btn-primary btn-sm">Download</a>
    </div>
    <div class="report-table-wrap p-3">
      <table class="table table-bordered align-middle mb-0" id="sponsorReportTable">
        <thead>
          <tr>
            @foreach ($columns as $column)
              <th>{{ $column }}</th>
            @endforeach
          </tr>
          <tr class="report-filter-row">
            @foreach ($columns as $index => $column)
              <th><input type="text" class="report-filter-input" data-column="{{ $index }}" placeholder="Filter..."></th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @forelse ($rows as $row)
            <tr>
              @foreach ($row as $cell)
                <td>{{ $cell }}</td>
              @endforeach
            </tr>
          @empty
            <tr>
              <td colspan="{{ count($columns) }}" class="sponsor-empty-state">
                <div class="sponsor-empty-state-inner">
                  <i class="mdi mdi-file-search-outline"></i>
                  <strong>No report records available</strong>
                  <span>This report will populate as sponsor-visible study activity is recorded in EDC and IWRS.</span>
                </div>
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <script>
    (function() {
      const table = document.getElementById('sponsorReportTable');
      if (!table) return;

      const inputs = table.querySelectorAll('.report-filter-input');
      const rows = Array.from(table.querySelectorAll('tbody tr'));

      function applyFilters() {
        rows.forEach((row) => {
          const cells = Array.from(row.children).map((cell) => cell.textContent.trim().toLowerCase());
          const visible = Array.from(inputs).every((input) => {
            const value = input.value.trim().toLowerCase();
            if (!value) return true;
            const column = Number(input.dataset.column);
            return (cells[column] || '').includes(value);
          });

          row.style.display = visible ? '' : 'none';
        });
      }

      inputs.forEach((input) => input.addEventListener('input', applyFilters));
    })();
  </script>
@endsection
