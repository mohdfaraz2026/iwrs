@extends('sponsor.layouts.main')

@section('title', $reportTitle)

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $reportTitle }}</li>
@endsection

@push('styles')
  <style>
    .report-toolbar-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 0.5rem;
      flex-wrap: wrap;
    }

    .report-favorite-btn {
      min-width: 2.1rem;
      height: 1.95rem;
      border-radius: 999px;
      border: 1px solid #d8e3ef;
      background: linear-gradient(180deg, #ffffff 0%, #f4f8fc 100%);
      color: #7b8ea3;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0 0.72rem;
      font-weight: 700;
      font-size: 0.72rem;
      gap: 0.28rem;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
    }

    .report-favorite-btn.active {
      border-color: rgba(245, 158, 11, 0.2);
      background: rgba(245, 158, 11, 0.12);
      color: #d97706;
    }

    .report-back-btn,
    .report-export-link {
      height: 1.95rem;
      border-radius: 999px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 0.72rem;
      text-decoration: none;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
    }

    .report-back-btn {
      padding: 0 0.9rem;
      border: 1px solid #d8e3ef;
      background: linear-gradient(180deg, #ffffff 0%, #f4f8fc 100%);
      color: #43586e;
    }

    .report-export-group {
      display: inline-flex;
      align-items: center;
      gap: 0.28rem;
      flex-wrap: wrap;
      padding: 0.18rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .report-export-link {
      min-width: 3.7rem;
      padding: 0 0.78rem;
      background: rgba(255, 255, 255, 0.96);
      color: #43586e;
      border: 1px solid rgba(216, 227, 239, 0.94);
    }

    .report-export-link.primary {
      background: linear-gradient(135deg, #4c5ce6 0%, #5c6bf2 100%);
      color: #fff;
      border-color: transparent;
      box-shadow: 0 8px 18px rgba(92, 107, 242, 0.22);
    }

    .report-export-link:hover,
    .report-back-btn:hover,
    .report-favorite-btn:hover {
      transform: translateY(-1px);
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .report-header-title {
      letter-spacing: 0.01em;
    }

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
      font-size: 0.82rem;
      padding: 0.42rem 0.52rem !important;
      line-height: 1.3;
      white-space: nowrap;
    }

    .report-table-wrap tbody::after {
      content: "";
      display: table-row;
      height: 1.1rem;
    }
    @media (max-width: 991px) {
      .report-toolbar-actions {
        justify-content: flex-start;
      }
    }
  </style>
@endpush

@section('content')
    <div class="panel">
    <div class="panel-title d-flex align-items-center justify-content-between gap-3">
      <span class="report-header-title">{{ strtoupper($reportTitle) }}</span>
      <div class="report-toolbar-actions">
        <a href="{{ route('sponsor.reports', $study) }}" class="report-back-btn">Reports Center</a>
        <form method="POST" action="{{ route('sponsor.report.favorite', [$study, $reportSlug]) }}">
          @csrf
          <button type="submit" class="report-favorite-btn {{ $isFavorite ? 'active' : '' }}">
            <i class="mdi {{ $isFavorite ? 'mdi-star' : 'mdi-star-outline' }}"></i>
            <span>{{ $isFavorite ? 'Favorite' : 'Save' }}</span>
          </button>
        </form>
        <div class="report-export-group">
          <a href="{{ route('sponsor.report.download', [$study, $reportSlug]) }}?format=csv" class="report-export-link primary">CSV</a>
          <a href="{{ route('sponsor.report.download', [$study, $reportSlug]) }}?format=xls" class="report-export-link">Excel</a>
          <a href="{{ route('sponsor.report.download', [$study, $reportSlug]) }}?format=pdf" class="report-export-link">PDF</a>
        </div>
      </div>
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
              <th><input type="text" class="report-filter-input" data-column="{{ $index + 1 }}" placeholder="Filter..."></th>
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
