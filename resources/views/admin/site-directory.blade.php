@extends('admin.layouts.main')
@push('title')
  <title>{{ config('app.name') }} : Site Directory</title>
  <style>
    .builder-shell {
      width: 100%;
      margin-bottom: 24px;
      border: 0 !important;
      overflow: hidden;
    }

    .directory-list-shell {
      border: 0 !important;
      overflow: hidden;
    }

    .builder-shell .card-header,
    .directory-list-shell .card-header {
      background: linear-gradient(135deg, #26384a 0%, #2c4359 100%);
      color: #fff;
      border-bottom: 0;
      padding: 1rem 1.25rem;
    }

    .builder-shell .card-title,
    .directory-list-shell .card-title {
      color: #fff;
    }

    .builder-shell .btn-outline-primary {
      border-color: rgba(255, 255, 255, 0.28);
      color: #fff;
      background: rgba(255, 255, 255, 0.06);
    }

    .builder-shell .btn-outline-primary:hover {
      background: rgba(255, 255, 255, 0.14);
      border-color: rgba(255, 255, 255, 0.42);
    }

    .builder-shell .card-body,
    .directory-list-shell .card-body,
    .directory-list-shell .card-footer {
      background: rgba(255, 255, 255, 0.96);
    }

    .builder-helper {
      font-size: 0.88rem;
      color: #637487;
    }

    .builder-toggle {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-weight: 600;
    }

    .builder-panel.collapsed {
      display: none;
    }

    .directory-list-header {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }
  </style>
@endpush
@section('main-section')
  <div class="page-content">
    <div class="container-fluid">
      @include('admin.layouts.breadcrumbs', [
          'pageTitle' => 'Site Directory',
          'breadcrumbs' => [['label' => 'Admin', 'url' => admin_url('dashboard')], ['label' => 'Site Directory']],
      ])

      <x-result-notification-field />

      <div class="row">
        <div class="col-lg-12">
          <div class="card builder-shell">
            <div class="card-header">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <h4 class="card-title mb-1">{{ $siteMaster ? 'Update Site Directory Entry' : 'Create Site Directory Entry' }}</h4>
                  <div class="builder-helper">Maintain reusable hospital/site master records here. Study sites can then pick from this list and only assign PI plus status.</div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary builder-toggle" id="toggleSiteDirectoryBuilder">
                  <span id="siteDirectoryBuilderToggleIcon">{{ $siteMaster ? '-' : '+' }}</span>
                  <span>{{ $siteMaster ? 'Hide Builder' : 'Show Builder' }}</span>
                </button>
              </div>
            </div>
            <div class="card-body builder-panel {{ $siteMaster ? '' : 'collapsed' }}" id="siteDirectoryBuilderPanel">
              <form method="POST" action="{{ $siteMaster ? admin_url('site-directory/update/' . $siteMaster->id) : admin_url('site-directory/store') }}">
                @csrf
                <div class="row">
                  <div class="col-md-3 mb-3">
                    <label class="form-label">Site Code</label>
                    <input type="text" name="site_code" class="form-control" value="{{ old('site_code', $siteMaster?->site_code) }}">
                  </div>
                  <div class="col-md-5 mb-3">
                    <label class="form-label">Site Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $siteMaster?->name) }}">
                  </div>
                  <div class="col-md-4 mb-3">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="{{ old('city', $siteMaster?->city) }}">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">State</label>
                    <input type="text" name="state" class="form-control" value="{{ old('state', $siteMaster?->state) }}">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label class="form-label">Country</label>
                    <input type="text" name="country" class="form-control" value="{{ old('country', $siteMaster?->country) }}">
                  </div>
                </div>
                <div class="d-flex gap-2">
                  <button class="btn btn-primary" type="submit">{{ $siteMaster ? 'Update Site' : 'Save Site' }}</button>
                  @if ($siteMaster)
                    <a class="btn btn-light" href="{{ admin_url('site-directory') }}">Cancel</a>
                  @endif
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-12">
          <div class="card directory-list-shell">
            <div class="card-header directory-list-header">
              <h4 class="card-title mb-0">Site Directory List</h4>
              @if (!$siteMaster)
                <button type="button" class="btn btn-sm btn-primary" id="openSiteDirectoryBuilder">Create New Site</button>
              @endif
            </div>
            <div class="card-body table-responsive">
              <table class="table table-bordered align-middle mb-0 legacy-table">
                <thead>
                  <tr>
                    <th>Sr. No.</th>
                    <th>Site Code</th>
                    <th>Site Name</th>
                    <th>City</th>
                    <th>State</th>
                    <th>Country</th>
                    <th>Linked Study Sites</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($siteMasters as $row)
                    <tr>
                      <td>{{ ($siteMasters->firstItem() ?: 1) + $loop->index }}</td>
                      <td>{{ $row->site_code }}</td>
                      <td>{{ $row->name }}</td>
                      <td>{{ $row->city ?: 'N/A' }}</td>
                      <td>{{ $row->state ?: 'N/A' }}</td>
                      <td>{{ $row->country ?: 'N/A' }}</td>
                      <td>{{ $row->sites_count }}</td>
                      <td class="text-nowrap">
                        <x-edit-button :url="admin_url('site-directory/update/' . $row->id)" tooltip="Edit Site Directory Entry" />
                        <x-delete-button :id="$row->id" :url="admin_url('site-directory/delete/' . $row->id)"
                          module="site-directory" tooltip="Delete Site Directory Entry"
                          confirmMessage="Delete this site directory entry?" />
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="8" class="text-center text-muted">No site directory entries found.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            <div class="card-footer">{{ $siteMasters->links('pagination::bootstrap-5') }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script>
    const siteDirectoryBuilderPanel = document.getElementById('siteDirectoryBuilderPanel');
    const toggleSiteDirectoryBuilderButton = document.getElementById('toggleSiteDirectoryBuilder');
    const siteDirectoryBuilderToggleIcon = document.getElementById('siteDirectoryBuilderToggleIcon');
    const openSiteDirectoryBuilderButton = document.getElementById('openSiteDirectoryBuilder');

    function syncSiteDirectoryBuilderState() {
      const isCollapsed = siteDirectoryBuilderPanel.classList.contains('collapsed');
      siteDirectoryBuilderToggleIcon.textContent = isCollapsed ? '+' : '-';
      toggleSiteDirectoryBuilderButton.querySelector('span:last-child').textContent = isCollapsed ? 'Show Builder' : 'Hide Builder';
    }

    toggleSiteDirectoryBuilderButton.addEventListener('click', function() {
      siteDirectoryBuilderPanel.classList.toggle('collapsed');
      syncSiteDirectoryBuilderState();
    });

    if (openSiteDirectoryBuilderButton) {
      openSiteDirectoryBuilderButton.addEventListener('click', function() {
        siteDirectoryBuilderPanel.classList.remove('collapsed');
        syncSiteDirectoryBuilderState();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }

    syncSiteDirectoryBuilderState();
  </script>
  @include('admin.js.delete-data')
@endsection
