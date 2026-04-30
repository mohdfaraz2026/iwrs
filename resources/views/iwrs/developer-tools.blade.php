@extends('iwrs.layouts.main')

@section('title', 'Developer Tools')

@section('main-section')
  <div class="row">
    <div class="col-12">
      <div class="page-title-box d-sm-flex align-items-center justify-content-between mb-4">
        <div>
          <h4 class="mb-sm-0">Developer Tools</h4>
          <p class="text-muted mb-0 mt-1">
            Hidden internal utilities for development, QA, and demo setup. This page is intentionally not linked in the main product navigation.
          </p>
        </div>
        <div class="page-title-right">
          <ol class="breadcrumb m-0">
            <li class="breadcrumb-item"><a href="{{ admin_url('dashboard') }}">IWRS</a></li>
            <li class="breadcrumb-item active">Developer Tools</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <x-result-notification-field />

  <div class="row">
    <div class="col-12">
      <div class="alert alert-warning border-0 shadow-sm">
        <div class="d-flex gap-3 align-items-start">
          <i class="mdi mdi-alert-circle-outline fs-3"></i>
          <div>
            <h5 class="mb-2">Internal Use Only</h5>
            <p class="mb-2">
              This page is for developer and sandbox support tasks only. It should not be used as part of normal study operations or client workflow.
            </p>
            <p class="mb-0">
              Hidden URL: <code>{{ $hiddenUrl }}</code>
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">EDC Snapshot</h4>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach ($edcCounts as $item)
              <div class="col-sm-4">
                <div class="border rounded-3 p-3 h-100">
                  <div class="text-muted small">{{ $item['label'] }}</div>
                  <div class="fs-3 fw-semibold mt-1">{{ number_format($item['count']) }}</div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
    <div class="col-xl-6">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <h4 class="card-title mb-0">IWRS Snapshot</h4>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach ($iwrsCounts as $item)
              <div class="col-sm-6">
                <div class="border rounded-3 p-3 h-100">
                  <div class="text-muted small">{{ $item['label'] }}</div>
                  <div class="fs-4 fw-semibold mt-1">{{ number_format($item['count']) }}</div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header bg-transparent border-bottom">
          <div>
            <h4 class="card-title mb-0">Utilities</h4>
            <p class="text-muted mb-0 mt-1">Move all demo and verification actions here instead of exposing them in product modules.</p>
          </div>
        </div>
        <div class="card-body">
          <div class="row g-3">
            @foreach ($tools as $tool)
              <div class="col-lg-6">
                <div class="border rounded-3 p-4 h-100 d-flex flex-column justify-content-between">
                  <div>
                    <h5 class="mb-2">{{ $tool['title'] }}</h5>
                    <p class="text-muted mb-0">{{ $tool['description'] }}</p>
                  </div>
                  <div class="mt-4">
                    <form method="post" action="{{ $tool['action'] }}">
                      @csrf
                      <button class="btn btn-primary btn-admin-soft" type="submit">
                        <i class="{{ $tool['icon'] }} me-1"></i>{{ $tool['button'] }}
                      </button>
                    </form>
                  </div>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
