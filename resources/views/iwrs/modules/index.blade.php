@extends('iwrs.layouts.main')

@section('title', $title)

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">{{ $title }}</h4>
          {{-- <p class="text-muted mb-0 mt-1">{{ $description }}</p> --}}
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

  @if (!empty($subnav))
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-body py-3">
            <div class="d-flex flex-wrap gap-2">
              @foreach ($subnav as $item)
                <a href="{{ $item['url'] }}"
                  class="btn {{ $item['active'] ? 'btn-primary' : 'btn-light border' }} btn-admin-soft">
                  {{ $item['label'] }}
                </a>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if ($formPartial)
    @include($formPartial, $formData)
  @endif

  @foreach ($sections as $section)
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
                      <td colspan="{{ count($section['columns']) }}" class="text-center text-muted py-4">
                        No records yet.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endforeach
@endsection
