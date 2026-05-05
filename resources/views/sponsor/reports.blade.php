@extends('sponsor.layouts.main')

@section('title', 'Reports Center')

@section('breadcrumb')
  <li class="breadcrumb-item"><a href="{{ sponsor_url('dashboard') }}">Study List</a></li>
  <li class="breadcrumb-item"><a href="{{ route('sponsor.studies.show', $study) }}">{{ $study->protocol_number }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">Reports</li>
@endsection

@push('styles')
  <style>
    .report-toolbar {
      display: grid;
      grid-template-columns: minmax(0, 1fr) auto;
      gap: 1rem;
      align-items: end;
    }

    .report-search-input {
      height: 2.9rem;
      border-radius: 0.95rem;
      border: 1px solid #d7e2ee;
      padding: 0.7rem 1rem;
      width: 100%;
      background: rgba(255, 255, 255, 0.96);
    }

    .report-filter-pills {
      display: flex;
      flex-wrap: wrap;
      gap: 0.6rem;
    }

    .report-filter-pill {
      border: 1px solid #d8e3ef;
      border-radius: 999px;
      background: linear-gradient(180deg, #ffffff 0%, #f4f8fc 100%);
      color: #43586e;
      font-weight: 700;
      padding: 0.6rem 0.95rem;
      cursor: pointer;
    }

    .report-filter-pill.active {
      border-color: transparent;
      color: #fff;
      background: linear-gradient(135deg, #3159cf 0%, #5f5de7 100%);
      box-shadow: 0 10px 20px rgba(95, 93, 231, 0.22);
    }

    .report-group-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
    }

    .report-quick-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .report-link-list {
      display: grid;
      gap: 0.7rem;
    }

    .report-link-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 0.9rem 1rem;
      border-radius: 1rem;
      border: 1px solid #dce5f0;
      text-decoration: none;
      color: #243244;
      background: linear-gradient(180deg, rgba(255,255,255,0.96), rgba(247,251,255,0.92));
    }

    .report-link-copy {
      display: flex;
      flex-direction: column;
      gap: 0.18rem;
      min-width: 0;
    }

    .report-link-meta {
      color: #6d8096;
      font-size: 0.78rem;
      font-weight: 600;
    }

    .report-link-actions {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      flex-shrink: 0;
    }

    .report-favorite-btn {
      width: 2.25rem;
      height: 2.25rem;
      border-radius: 999px;
      border: 1px solid #d8e3ef;
      background: #fff;
      color: #8093a7;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .report-favorite-btn.active {
      border-color: rgba(245, 158, 11, 0.18);
      background: rgba(245, 158, 11, 0.12);
      color: #d97706;
    }

    .report-favorite-btn:hover {
      color: #d97706;
      border-color: rgba(245, 158, 11, 0.22);
    }

    .report-quick-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.8rem;
      padding: 0.85rem 0.95rem;
      border-radius: 0.95rem;
      border: 1px solid #dce5f0;
      background: linear-gradient(180deg, rgba(255,255,255,0.96), rgba(247,251,255,0.92));
    }

    .report-quick-item small {
      display: block;
      color: #6d8096;
      font-weight: 600;
      margin-top: 0.18rem;
    }

    .report-empty {
      padding: 1.5rem 1rem;
      text-align: center;
      color: #6d8096;
      display: none;
    }

    .report-empty.visible {
      display: block;
    }

    .report-link-item:hover {
      color: #0d3b66;
      border-color: #c9d8ea;
      background: rgba(255,255,255,0.98);
    }

    @media (max-width: 991px) {
      .report-toolbar {
        grid-template-columns: 1fr;
      }

      .report-group-grid {
        grid-template-columns: 1fr;
      }

      .report-quick-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
  @if ($favoriteReports->isNotEmpty() || $recentReports->isNotEmpty())
    <div class="report-quick-grid">
      <div class="panel">
        <div class="panel-title d-flex justify-content-between align-items-center">
          <span>Favorite Reports</span>
          <span>{{ $favoriteReports->count() }}</span>
        </div>
        <div class="p-3">
          @if ($favoriteReports->isEmpty())
            <div class="text-muted small">Mark frequently used reports with the star icon to keep them here.</div>
          @else
            <div class="report-link-list">
              @foreach ($favoriteReports as $report)
                <div class="report-quick-item">
                  <div>
                    <div class="fw-semibold">{{ $report['title'] }}</div>
                    <small>Saved for quick access</small>
                  </div>
                  <div class="report-link-actions">
                    <form method="POST" action="{{ route('sponsor.report.favorite', [$study, $report['slug']]) }}">
                      @csrf
                      <button type="submit" class="report-favorite-btn active" title="Remove favorite">
                        <i class="mdi mdi-star"></i>
                      </button>
                    </form>
                    <a href="{{ route('sponsor.report', [$study, $report['slug']]) }}" class="btn btn-sm btn-light">Open</a>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>

      <div class="panel">
        <div class="panel-title d-flex justify-content-between align-items-center">
          <span>Recent Reports</span>
          <span>{{ $recentReports->count() }}</span>
        </div>
        <div class="p-3">
          @if ($recentReports->isEmpty())
            <div class="text-muted small">Recent reports will appear here once a sponsor opens them.</div>
          @else
            <div class="report-link-list">
              @foreach ($recentReports as $report)
                <div class="report-quick-item">
                  <div>
                    <div class="fw-semibold">{{ $report['title'] }}</div>
                    <small>Last opened {{ $report['last_accessed_at']->diffForHumans() }}</small>
                  </div>
                  <a href="{{ route('sponsor.report', [$study, $report['slug']]) }}" class="btn btn-sm btn-light">Open</a>
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>
  @endif

  <div class="panel mb-4">
    <div class="panel-title">Reports Center</div>
    <div class="p-3">
      <div class="report-toolbar">
        <div>
          <label class="form-label fw-semibold">Find report</label>
          <input type="text" class="report-search-input" id="sponsorReportSearch" placeholder="Search by report name">
        </div>
        <div>
          <label class="form-label fw-semibold">Filter category</label>
          <div class="report-filter-pills">
            <button type="button" class="report-filter-pill active" data-category="all">All</button>
            @foreach ($reportGroups as $groupLabel => $groupReports)
              <button type="button" class="report-filter-pill" data-category="{{ \Illuminate\Support\Str::slug($groupLabel) }}">{{ $groupLabel }}</button>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="report-group-grid" id="sponsorReportGroups">
    @foreach ($reportGroups as $groupLabel => $groupReports)
      <div class="panel report-group-panel" data-category="{{ \Illuminate\Support\Str::slug($groupLabel) }}">
        <div class="panel-title d-flex justify-content-between align-items-center">
          <span>{{ $groupLabel }}</span>
          <span>{{ count($groupReports) }}</span>
        </div>
        <div class="p-3">
          <div class="report-link-list">
            @foreach ($groupReports as $slug)
              @php($reportPreference = $preferences->get($slug))
              <div class="report-link-item sponsor-report-card" data-report-title="{{ strtolower($reports[$slug]) }}" data-category="{{ \Illuminate\Support\Str::slug($groupLabel) }}">
                <a href="{{ route('sponsor.report', [$study, $slug]) }}" class="report-link-copy text-decoration-none">
                  <span>{{ $reports[$slug] }}</span>
                  <span class="report-link-meta">{{ $groupLabel }}</span>
                </a>
                <div class="report-link-actions">
                  <form method="POST" action="{{ route('sponsor.report.favorite', [$study, $slug]) }}">
                    @csrf
                    <button type="submit" class="report-favorite-btn {{ $reportPreference?->is_favorite ? 'active' : '' }}" title="{{ $reportPreference?->is_favorite ? 'Remove favorite' : 'Add favorite' }}">
                      <i class="mdi {{ $reportPreference?->is_favorite ? 'mdi-star' : 'mdi-star-outline' }}"></i>
                    </button>
                  </form>
                  <a href="{{ route('sponsor.report', [$study, $slug]) }}" class="btn btn-sm btn-light">Open</a>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="panel report-empty" id="sponsorReportEmpty">
    No reports matched the current search or category filter.
  </div>

  <script>
    (function() {
      const searchInput = document.getElementById('sponsorReportSearch');
      const pills = Array.from(document.querySelectorAll('.report-filter-pill'));
      const groupPanels = Array.from(document.querySelectorAll('.report-group-panel'));
      const emptyState = document.getElementById('sponsorReportEmpty');
      let activeCategory = 'all';

      function applyFilters() {
        const term = (searchInput?.value || '').trim().toLowerCase();
        let visibleGroups = 0;

        groupPanels.forEach((panel) => {
          const category = panel.dataset.category;
          const reportCards = Array.from(panel.querySelectorAll('.sponsor-report-card'));
          let visibleCards = 0;

          reportCards.forEach((card) => {
            const title = card.dataset.reportTitle || '';
            const matchesCategory = activeCategory === 'all' || category === activeCategory;
            const matchesTerm = term === '' || title.includes(term);
            const visible = matchesCategory && matchesTerm;
            card.style.display = visible ? '' : 'none';
            if (visible) {
              visibleCards += 1;
            }
          });

          panel.style.display = visibleCards > 0 ? '' : 'none';
          if (visibleCards > 0) {
            visibleGroups += 1;
          }
        });

        emptyState.classList.toggle('visible', visibleGroups === 0);
      }

      pills.forEach((pill) => {
        pill.addEventListener('click', function() {
          activeCategory = this.dataset.category;
          pills.forEach((button) => button.classList.toggle('active', button === this));
          applyFilters();
        });
      });

      searchInput?.addEventListener('input', applyFilters);
    })();
  </script>
@endsection
