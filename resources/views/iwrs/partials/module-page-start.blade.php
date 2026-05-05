<div class="row">
  <div class="col-12">
    <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
      <div>
        <h4 class="mb-sm-0">{{ $title }}</h4>
        <p class="text-muted mb-0 mt-1">{{ $description }}</p>
        @if (!empty($sourceNote))
          <p class="text-muted mb-0 mt-1">{{ $sourceNote }}</p>
        @endif
      </div>
      <div class="page-title-right">
        <ol class="breadcrumb m-0">
          <li class="breadcrumb-item"><a href="{{ admin_url('dashboard') }}">IWRS</a></li>
          <li class="breadcrumb-item active">{{ $title }}</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<x-result-notification-field />

@if (! empty($subnav ?? []))
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-body py-3">
          <div class="d-flex flex-wrap gap-2">
            @foreach ($subnav as $item)
              <a href="{{ $item['url'] }}" class="btn {{ $item['active'] ? 'btn-primary' : 'btn-light border' }} btn-admin-soft">
                {{ $item['label'] }}
              </a>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>
@endif
